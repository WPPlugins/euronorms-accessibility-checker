<?php
/**
 * Email notifications.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends email notifications for scan results and regressions.
 */
class EAAC_Notifications {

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
	 * Send scan completion email.
	 *
	 * @param array<string, mixed> $results Scan results.
	 * @return bool True if sent.
	 */
	public function send_scan_complete( array $results ): bool {
		$to = $this->get_notification_email();
		if ( empty( $to ) ) {
			return false;
		}

		$score       = isset( $results['score'] ) ? absint( $results['score'] ) : 0;
		$total       = isset( $results['total_issues'] ) ? absint( $results['total_issues'] ) : 0;
		$url         = isset( $results['url'] ) ? esc_url( $results['url'] ) : get_site_url();
		$site_name   = get_bloginfo( 'name' );

		$subject = sprintf(
			/* translators: 1: Site name, 2: Score */
			__( '[EuroNorms] Scan complete for %1$s — Score: %2$d/100', 'euronorms-accessibility-checker' ),
			$site_name,
			$score
		);

		$data = array(
			'score'        => $score,
			'total_issues' => $total,
			'url'          => $url,
			'site_name'    => $site_name,
			'date'         => current_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
			'dashboard_url' => admin_url( 'admin.php?page=eaac-dashboard' ),
			'results_url'  => admin_url( 'admin.php?page=eaac-results' ),
		);

		$body = $this->get_email_template( 'scan_complete', $data );

		return $this->send( $to, $subject, $body );
	}

	/**
	 * Send regression alert email.
	 *
	 * @param array<string, mixed> $current  Current scan results.
	 * @param array<string, mixed> $previous Previous scan data.
	 * @return bool True if sent.
	 */
	public function send_regression_alert( array $current, array $previous ): bool {
		$to = $this->get_notification_email();
		if ( empty( $to ) ) {
			return false;
		}

		$current_score  = isset( $current['score'] ) ? absint( $current['score'] ) : 0;
		$previous_score = isset( $previous['score'] ) ? absint( $previous['score'] ) : 0;
		$drop           = $previous_score - $current_score;
		$site_name      = get_bloginfo( 'name' );

		$subject = sprintf(
			/* translators: 1: Site name, 2: Number of points dropped */
			__( '[EuroNorms] Accessibility regression alert for %1$s — Score dropped %2$d points', 'euronorms-accessibility-checker' ),
			$site_name,
			$drop
		);

		$data = array(
			'current_score'  => $current_score,
			'previous_score' => $previous_score,
			'drop'           => $drop,
			'site_name'      => $site_name,
			'date'           => current_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
			'dashboard_url'  => admin_url( 'admin.php?page=eaac-dashboard' ),
			'results_url'    => admin_url( 'admin.php?page=eaac-results' ),
		);

		$body = $this->get_email_template( 'regression_alert', $data );

		return $this->send( $to, $subject, $body );
	}

	/**
	 * Generate an HTML email template.
	 *
	 * @param string               $type Template type ('scan_complete' or 'regression_alert').
	 * @param array<string, mixed> $data Template data.
	 * @return string HTML email body.
	 */
	public function get_email_template( string $type, array $data ): string {
		$header = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
			. '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
			. '<title>' . esc_html( $data['site_name'] ?? '' ) . '</title></head>'
			. '<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;background-color:#f0f0f1;color:#1d2327;">'
			. '<div style="max-width:600px;margin:20px auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.1);">'
			. '<div style="background:#1d35b4;padding:24px 32px;color:#fff;">'
			. '<h1 style="margin:0;font-size:20px;font-weight:600;">EuroNorms.eu</h1>'
			. '</div>'
			. '<div style="padding:32px;">';

		$footer = '<hr style="border:none;border-top:1px solid #e0e0e0;margin:24px 0;">'
			. '<p style="font-size:13px;color:#646970;margin:0;">'
			. esc_html__( 'This email was sent by the EAA Accessibility Checker WordPress plugin.', 'euronorms-accessibility-checker' )
			. '</p>'
			. '</div></div></body></html>';

		$body = '';

		if ( 'scan_complete' === $type ) {
			$score_color = $data['score'] >= 80 ? '#00a32a' : ( $data['score'] >= 50 ? '#dba617' : '#d63638' );

			$body .= '<h2 style="margin:0 0 16px;font-size:18px;">'
				. esc_html__( 'Scan Complete', 'euronorms-accessibility-checker' )
				. '</h2>';
			$body .= '<p style="margin:0 0 24px;color:#50575e;">'
				. sprintf(
					/* translators: 1: URL, 2: Date */
					esc_html__( 'A scheduled accessibility scan of %1$s completed on %2$s.', 'euronorms-accessibility-checker' ),
					'<strong>' . esc_html( $data['url'] ) . '</strong>',
					esc_html( $data['date'] )
				)
				. '</p>';
			$body .= '<div style="text-align:center;padding:24px;background:#f6f7f7;border-radius:8px;margin-bottom:24px;">'
				. '<div style="font-size:48px;font-weight:700;color:' . esc_attr( $score_color ) . ';">'
				. esc_html( $data['score'] ) . '<span style="font-size:24px;">/100</span></div>'
				. '<div style="font-size:14px;color:#50575e;margin-top:4px;">'
				. sprintf(
					/* translators: %d: Number of issues */
					esc_html__( '%d issues found', 'euronorms-accessibility-checker' ),
					$data['total_issues']
				)
				. '</div></div>';
			$body .= '<a href="' . esc_url( $data['results_url'] ) . '" style="display:inline-block;background:#1d35b4;color:#fff;padding:10px 24px;border-radius:4px;text-decoration:none;font-size:14px;font-weight:500;">'
				. esc_html__( 'View Full Results', 'euronorms-accessibility-checker' )
				. '</a>';

		} elseif ( 'regression_alert' === $type ) {
			$body .= '<h2 style="margin:0 0 16px;font-size:18px;color:#d63638;">'
				. esc_html__( 'Accessibility Regression Detected', 'euronorms-accessibility-checker' )
				. '</h2>';
			$body .= '<p style="margin:0 0 24px;color:#50575e;">'
				. sprintf(
					/* translators: %s: Site name */
					esc_html__( 'The accessibility score for %s has dropped significantly since the last scan.', 'euronorms-accessibility-checker' ),
					'<strong>' . esc_html( $data['site_name'] ) . '</strong>'
				)
				. '</p>';
			$body .= '<div style="display:flex;gap:16px;margin-bottom:24px;">'
				. '<div style="flex:1;padding:16px;background:#f6f7f7;border-radius:8px;text-align:center;">'
				. '<div style="font-size:13px;color:#646970;">' . esc_html__( 'Previous', 'euronorms-accessibility-checker' ) . '</div>'
				. '<div style="font-size:32px;font-weight:700;color:#50575e;">' . esc_html( $data['previous_score'] ) . '</div>'
				. '</div>'
				. '<div style="flex:1;padding:16px;background:#fcf0f1;border-radius:8px;text-align:center;">'
				. '<div style="font-size:13px;color:#646970;">' . esc_html__( 'Current', 'euronorms-accessibility-checker' ) . '</div>'
				. '<div style="font-size:32px;font-weight:700;color:#d63638;">' . esc_html( $data['current_score'] ) . '</div>'
				. '</div>'
				. '</div>';
			$body .= '<p style="margin:0 0 24px;padding:12px 16px;background:#fcf0f1;border-left:4px solid #d63638;border-radius:0 4px 4px 0;color:#50575e;">'
				. sprintf(
					/* translators: %d: Number of points dropped */
					esc_html__( 'Score dropped by %d points. Please review the latest scan results for newly introduced issues.', 'euronorms-accessibility-checker' ),
					$data['drop']
				)
				. '</p>';
			$body .= '<a href="' . esc_url( $data['results_url'] ) . '" style="display:inline-block;background:#d63638;color:#fff;padding:10px 24px;border-radius:4px;text-decoration:none;font-size:14px;font-weight:500;">'
				. esc_html__( 'Review Results Now', 'euronorms-accessibility-checker' )
				. '</a>';
		}

		return $header . $body . $footer;
	}

	/**
	 * Send an email using wp_mail().
	 *
	 * @param string $to      Recipient email.
	 * @param string $subject Email subject.
	 * @param string $body    HTML email body.
	 * @return bool
	 */
	private function send( string $to, string $subject, string $body ): bool {
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: EuroNorms <noreply@' . wp_parse_url( get_site_url(), PHP_URL_HOST ) . '>',
		);

		return wp_mail( $to, $subject, $body, $headers );
	}

	/**
	 * Get the notification email address.
	 *
	 * @return string
	 */
	private function get_notification_email(): string {
		$email = $this->settings->get_option( 'notification_email', '' );
		if ( empty( $email ) ) {
			$email = get_option( 'admin_email', '' );
		}
		return sanitize_email( $email );
	}
}
