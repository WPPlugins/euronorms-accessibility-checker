<?php
/**
 * WP-Cron scheduled scan management.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages scheduled scans via WP-Cron.
 */
class EAAC_Cron {

	/**
	 * Scan manager.
	 *
	 * @var EAAC_Scan_Manager
	 */
	private EAAC_Scan_Manager $scan_manager;

	/**
	 * Settings manager.
	 *
	 * @var EAAC_Settings
	 */
	private EAAC_Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param EAAC_Scan_Manager $scan_manager Scan manager.
	 * @param EAAC_Settings     $settings     Settings manager.
	 */
	public function __construct( EAAC_Scan_Manager $scan_manager, EAAC_Settings $settings ) {
		$this->scan_manager = $scan_manager;
		$this->settings     = $settings;
	}

	/**
	 * Add custom cron intervals.
	 *
	 * @param array<string, array<string, mixed>> $schedules Existing schedules.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_intervals( array $schedules ): array {
		$schedules['eaac_weekly'] = array(
			'interval' => 7 * DAY_IN_SECONDS,
			'display'  => __( 'Weekly (EAA Accessibility Checker)', 'euronorms-accessibility-checker' ),
		);

		$schedules['eaac_monthly'] = array(
			'interval' => 30 * DAY_IN_SECONDS,
			'display'  => __( 'Monthly (EAA Accessibility Checker)', 'euronorms-accessibility-checker' ),
		);

		return $schedules;
	}

	/**
	 * Schedule recurring scans.
	 *
	 * @param string $frequency 'weekly', 'monthly', or 'manual'.
	 * @return bool True if scheduled, false if manual.
	 */
	public function schedule( string $frequency ): bool {
		// Always clear existing schedule first.
		$this->unschedule();

		$frequency = sanitize_text_field( $frequency );

		if ( 'manual' === $frequency ) {
			return false;
		}

		$recurrence = 'weekly' === $frequency ? 'eaac_weekly' : 'eaac_monthly';

		$scheduled = wp_schedule_event( time() + HOUR_IN_SECONDS, $recurrence, 'eaac_scheduled_scan' );

		return false !== $scheduled;
	}

	/**
	 * Clear all scheduled scan events.
	 *
	 * @return void
	 */
	public function unschedule(): void {
		wp_clear_scheduled_hook( 'eaac_scheduled_scan' );
		wp_clear_scheduled_hook( 'eaac_check_scan_result' );
	}

	/**
	 * Run a scheduled scan.
	 *
	 * Callback for the eaac_scheduled_scan cron event.
	 *
	 * @return void
	 */
	public function run_scheduled_scan(): void {
		// Only run if API key is configured.
		if ( ! $this->settings->has_api_key() ) {
			return;
		}

		$site_url = $this->settings->get_option( 'site_url', get_site_url() );
		$result   = $this->scan_manager->trigger_scan( $site_url );

		if ( is_wp_error( $result ) ) {
			// Log the error but don't halt — the next scheduled run will try again.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( 'EAAC scheduled scan failed: ' . $result->get_error_message() );
			}
			return;
		}

		// Schedule a follow-up check in 5 minutes.
		if ( false === wp_next_scheduled( 'eaac_check_scan_result' ) ) {
			wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'eaac_check_scan_result' );
		}
	}

	/**
	 * Check on a pending scan result.
	 *
	 * Callback for the eaac_check_scan_result cron event.
	 * Will reschedule itself if the scan is still running.
	 *
	 * @return void
	 */
	public function check_scan_result(): void {
		$result = $this->scan_manager->get_scan_status();

		if ( is_wp_error( $result ) ) {
			return;
		}

		$status = isset( $result['status'] ) ? $result['status'] : '';

		// Still running — check again in 2 minutes (max 10 retries = ~20 min).
		if ( in_array( $status, array( 'pending', 'running', 'processing' ), true ) ) {
			$check_count = absint( get_option( 'eaac_scan_check_count', 0 ) );

			if ( $check_count < 10 ) {
				update_option( 'eaac_scan_check_count', $check_count + 1 );
				wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, 'eaac_check_scan_result' );
			} else {
				// Give up after 10 checks.
				delete_option( 'eaac_scan_check_count' );
			}
			return;
		}

		// Scan finished — reset counter.
		delete_option( 'eaac_scan_check_count' );

		if ( 'completed' === $status || 'complete' === $status ) {
			// Check for regression against previous results.
			$last_scan    = get_option( 'eaac_last_scan', array() );
			$current_score = isset( $result['score'] ) ? absint( $result['score'] ) : 0;
			$previous_score = isset( $last_scan['score'] ) ? absint( $last_scan['score'] ) : 0;

			// Save new results.
			$this->scan_manager->save_results( $result );

			// Send notification.
			$notifications = new EAAC_Notifications( $this->settings );
			$notifications->send_scan_complete( $result );

			// Alert on regression (>5 point drop).
			if ( $previous_score > 0 && ( $previous_score - $current_score ) > 5 ) {
				$notifications->send_regression_alert( $result, $last_scan );
			}
		}
	}
}
