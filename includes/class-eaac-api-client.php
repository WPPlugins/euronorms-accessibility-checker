<?php
/**
 * API client for EuroNorms.eu.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTTP client for communicating with the EuroNorms API.
 *
 * Uses wp_remote_post/wp_remote_get exclusively — no cURL.
 */
class EAAC_API_Client {

	/**
	 * Maximum retry attempts for server errors.
	 *
	 * @var int
	 */
	private const MAX_RETRIES = 2;

	/**
	 * Settings manager.
	 *
	 * @var EAAC_Settings
	 */
	private EAAC_Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param EAAC_Settings $settings Settings manager.
	 */
	public function __construct( EAAC_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Make an API request with retry logic.
	 *
	 * @param string               $method   HTTP method (GET, POST, PUT, DELETE).
	 * @param string               $endpoint API endpoint (relative to base URL).
	 * @param array<string, mixed> $body     Request body for POST/PUT.
	 * @param int                  $timeout  Request timeout in seconds.
	 * @return array<string, mixed>|\WP_Error Decoded response or error.
	 */
	public function request( string $method, string $endpoint, array $body = array(), int $timeout = 15 ): array|\WP_Error {
		$api_key = $this->settings->get_api_key();

		if ( empty( $api_key ) ) {
			return new \WP_Error(
				'eaac_no_api_key',
				__( 'API key is not configured. Please add your API key in Settings.', 'euronorms-accessibility-checker' )
			);
		}

		$url = trailingslashit( $this->settings->get_api_base_url() ) . ltrim( $endpoint, '/' );

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => $timeout,
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
				'User-Agent'    => 'EuroNorms-WordPress/' . EAAC_VERSION,
			),
		);

		if ( ! empty( $body ) && in_array( $args['method'], array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		$last_error = null;

		for ( $attempt = 0; $attempt < self::MAX_RETRIES; $attempt++ ) {
			$response = wp_remote_request( $url, $args );

			if ( is_wp_error( $response ) ) {
				$last_error = $response;
				continue;
			}

			$code = wp_remote_retrieve_response_code( $response );
			$raw  = wp_remote_retrieve_body( $response );
			$data = json_decode( $raw, true );

			// Success.
			if ( $code >= 200 && $code < 300 ) {
				return is_array( $data ) ? $data : array( 'raw' => $raw );
			}

			// Client errors — do not retry (except 429).
			if ( $code >= 400 && $code < 500 && 429 !== $code ) {
				$message = isset( $data['detail'] ) ? sanitize_text_field( $data['detail'] ) : '';
				if ( empty( $message ) && isset( $data['message'] ) ) {
					$message = sanitize_text_field( $data['message'] );
				}

				return new \WP_Error(
					'eaac_api_error',
					sprintf(
						/* translators: 1: HTTP status code, 2: Error message */
						__( 'API error (%1$d): %2$s', 'euronorms-accessibility-checker' ),
						$code,
						$message ? $message : __( 'Unknown error', 'euronorms-accessibility-checker' )
					),
					array( 'status' => $code )
				);
			}

			// Server error or rate limit — retry.
			$last_error = new \WP_Error(
				'eaac_api_server_error',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Server error (%d). Retrying...', 'euronorms-accessibility-checker' ),
					$code
				),
				array( 'status' => $code )
			);
		}

		return $last_error ?? new \WP_Error(
			'eaac_api_unknown',
			__( 'Failed to connect to EuroNorms API after multiple attempts.', 'euronorms-accessibility-checker' )
		);
	}

	/**
	 * Create a new scan.
	 *
	 * @param string        $url   URL to scan.
	 * @param array<string> $pages Optional list of specific page URLs.
	 * @param int           $depth Crawl depth (default 1).
	 * @return array<string, mixed>|\WP_Error
	 */
	public function create_scan( string $url, array $pages = array(), int $depth = 1 ): array|\WP_Error {
		$body = array(
			'url'   => esc_url_raw( $url ),
			'depth' => absint( $depth ),
		);

		if ( ! empty( $pages ) ) {
			$body['pages'] = array_map( 'esc_url_raw', $pages );
		}

		return $this->request( 'POST', 'wp/scans', $body, 30 );
	}

	/**
	 * Get scan status and results.
	 *
	 * @param string $scan_id Scan identifier.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_scan( string $scan_id ): array|\WP_Error {
		$scan_id = sanitize_text_field( $scan_id );
		return $this->request( 'GET', 'wp/scans/' . $scan_id );
	}

	/**
	 * Create an accessibility statement.
	 *
	 * @param array<string, mixed> $data Statement data.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function create_statement( array $data ): array|\WP_Error {
		return $this->request( 'POST', 'wp/statements', $data, 30 );
	}

	/**
	 * Get an accessibility statement.
	 *
	 * @param string $id Statement identifier.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_statement( string $id ): array|\WP_Error {
		$id = sanitize_text_field( $id );
		return $this->request( 'GET', 'wp/statements/' . $id );
	}

	/**
	 * Get account information.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_account(): array|\WP_Error {
		return $this->request( 'GET', 'wp/account' );
	}
}
