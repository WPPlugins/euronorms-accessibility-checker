<?php
/**
 * Scan lifecycle manager.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages scan creation, polling, and result storage.
 */
class EAAC_Scan_Manager {

	/**
	 * Transient key for cached results.
	 *
	 * @var string
	 */
	private const RESULTS_TRANSIENT = 'eaac_scan_results';

	/**
	 * Transient TTL in seconds (24 hours).
	 *
	 * @var int
	 */
	private const RESULTS_TTL = 86400;

	/**
	 * API client.
	 *
	 * @var EAAC_API_Client
	 */
	private EAAC_API_Client $api_client;

	/**
	 * Notifications manager.
	 *
	 * @var EAAC_Notifications
	 */
	private EAAC_Notifications $notifications;

	/**
	 * Constructor.
	 *
	 * @param EAAC_API_Client    $api_client    API client.
	 * @param EAAC_Notifications $notifications Notifications manager.
	 */
	public function __construct( EAAC_API_Client $api_client, EAAC_Notifications $notifications ) {
		$this->api_client    = $api_client;
		$this->notifications = $notifications;
	}

	/**
	 * Trigger a new scan via the API.
	 *
	 * @param string $url   URL to scan. Defaults to site URL.
	 * @param int    $depth Crawl depth.
	 * @return array<string, mixed>|\WP_Error Scan data or error.
	 */
	public function trigger_scan( string $url = '', int $depth = 1 ): array|\WP_Error {
		if ( empty( $url ) ) {
			$url = get_site_url();
		}

		$result = $this->api_client->create_scan( $url, array(), $depth );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$scan_id = isset( $result['scan_id'] ) ? sanitize_text_field( $result['scan_id'] ) : '';
		if ( empty( $scan_id ) && isset( $result['id'] ) ) {
			$scan_id = sanitize_text_field( (string) $result['id'] );
		}

		if ( empty( $scan_id ) ) {
			return new \WP_Error(
				'eaac_no_scan_id',
				__( 'Scan was created but no scan ID was returned.', 'euronorms-accessibility-checker' )
			);
		}

		update_option( 'eaac_current_scan', array(
			'scan_id'    => $scan_id,
			'status'     => 'pending',
			'started_at' => current_time( 'mysql' ),
			'url'        => esc_url_raw( $url ),
		) );

		return $result;
	}

	/**
	 * Get the status of the current scan.
	 *
	 * @return array<string, mixed>|\WP_Error Status data or error.
	 */
	public function get_scan_status(): array|\WP_Error {
		$current = get_option( 'eaac_current_scan', array() );

		if ( empty( $current ) || empty( $current['scan_id'] ) ) {
			return new \WP_Error(
				'eaac_no_current_scan',
				__( 'No scan is currently in progress.', 'euronorms-accessibility-checker' )
			);
		}

		$result = $this->api_client->get_scan( $current['scan_id'] );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$status = isset( $result['status'] ) ? sanitize_text_field( $result['status'] ) : 'unknown';

		// Update stored status.
		$current['status'] = $status;
		update_option( 'eaac_current_scan', $current );

		// If complete, save results.
		if ( 'completed' === $status || 'complete' === $status ) {
			$this->save_results( $result );
		}

		return $result;
	}

	/**
	 * Get the latest scan results from cache or API.
	 *
	 * @param bool $force_refresh Bypass transient cache.
	 * @return array<string, mixed> Results array (may be empty).
	 */
	public function get_latest_results( bool $force_refresh = false ): array {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::RESULTS_TRANSIENT );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		// Try fetching from the current scan.
		$current = get_option( 'eaac_current_scan', array() );
		if ( ! empty( $current['scan_id'] ) ) {
			$result = $this->api_client->get_scan( $current['scan_id'] );
			if ( ! is_wp_error( $result ) ) {
				$status = isset( $result['status'] ) ? $result['status'] : '';
				if ( 'completed' === $status || 'complete' === $status ) {
					$this->save_results( $result );
					return $result;
				}
			}
		}

		// Fall back to last saved results.
		$last = get_option( 'eaac_last_scan_results', array() );
		return is_array( $last ) ? $last : array();
	}

	/**
	 * Persist scan results.
	 *
	 * @param array<string, mixed> $results Full scan results.
	 * @return void
	 */
	public function save_results( array $results ): void {
		set_transient( self::RESULTS_TRANSIENT, $results, self::RESULTS_TTL );
		update_option( 'eaac_last_scan_results', $results );
		update_option( 'eaac_last_scan', array(
			'completed_at' => current_time( 'mysql' ),
			'score'        => isset( $results['score'] ) ? absint( $results['score'] ) : null,
			'total_issues' => isset( $results['total_issues'] ) ? absint( $results['total_issues'] ) : 0,
			'url'          => isset( $results['url'] ) ? esc_url_raw( $results['url'] ) : '',
		) );
	}

	/**
	 * AJAX handler: trigger a scan.
	 *
	 * @return void
	 */
	public function ajax_trigger_scan(): void {
		check_ajax_referer( 'eaac_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'euronorms-accessibility-checker' ) ),
				403
			);
		}

		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';

		$result = $this->trigger_scan( $url );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array(
			'message' => __( 'Scan started successfully.', 'euronorms-accessibility-checker' ),
			'scan'    => $result,
		) );
	}

	/**
	 * AJAX handler: check scan status.
	 *
	 * @return void
	 */
	public function ajax_check_status(): void {
		check_ajax_referer( 'eaac_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'euronorms-accessibility-checker' ) ),
				403
			);
		}

		$result = $this->get_scan_status();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$status = isset( $result['status'] ) ? sanitize_text_field( $result['status'] ) : 'unknown';

		$response = array(
			'status'  => $status,
			'message' => $this->get_status_message( $status ),
		);

		if ( 'completed' === $status || 'complete' === $status ) {
			$response['results'] = $result;
		}

		wp_send_json_success( $response );
	}

	/**
	 * Get a human-readable status message.
	 *
	 * @param string $status Scan status code.
	 * @return string
	 */
	private function get_status_message( string $status ): string {
		$messages = array(
			'pending'    => __( 'Scan is queued and will start shortly.', 'euronorms-accessibility-checker' ),
			'running'    => __( 'Scan is in progress. Analyzing pages...', 'euronorms-accessibility-checker' ),
			'processing' => __( 'Scan data is being processed.', 'euronorms-accessibility-checker' ),
			'completed'  => __( 'Scan completed successfully.', 'euronorms-accessibility-checker' ),
			'complete'   => __( 'Scan completed successfully.', 'euronorms-accessibility-checker' ),
			'failed'     => __( 'Scan failed. Please try again.', 'euronorms-accessibility-checker' ),
			'error'      => __( 'An error occurred during the scan.', 'euronorms-accessibility-checker' ),
		);

		return $messages[ $status ] ?? __( 'Checking scan status...', 'euronorms-accessibility-checker' );
	}
}
