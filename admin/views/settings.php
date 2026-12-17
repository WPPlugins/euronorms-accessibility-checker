<?php
/**
 * Settings view template.
 *
 * @package EAA_Accessibility_Checker
 *
 * @var array<string,mixed> $settings Plugin settings.
 * @var bool                $has_key  Whether API key exists.
 * @var bool                $updated  Whether settings were just saved.
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
}

$site_url    = isset( $settings['site_url'] ) ? $settings['site_url'] : get_site_url();
$notif_email = isset( $settings['notification_email'] ) ? $settings['notification_email'] : get_option( 'admin_email' );
$frequency   = isset( $settings['scan_frequency'] ) ? $settings['scan_frequency'] : 'manual';
?>

<div class="wrap eaac-wrap">
	<h1><?php esc_html_e( 'EAA Accessibility Checker Settings', 'euronorms-accessibility-checker' ); ?></h1>

	<?php if ( $updated ) : ?>
		<div class="notice notice-success is-dismissible" role="alert">
			<p><?php esc_html_e( 'Settings saved successfully.', 'euronorms-accessibility-checker' ); ?></p>
		</div>
	<?php endif; ?>

	<!-- Connection test status -->
	<div id="eaac-connection-status" class="eaac-sr-only" aria-live="polite" role="status"></div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=eaac-settings' ) ); ?>" class="eaac-settings-form">
		<?php wp_nonce_field( 'eaac_settings_save' ); ?>

		<table class="form-table" role="presentation">
			<!-- API Key -->
			<tr>
				<th scope="row">
					<label for="eaac-api-key"><?php esc_html_e( 'API Key', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<div class="eaac-api-key-field">
						<input
							type="password"
							id="eaac-api-key"
							name="eaac_api_key"
							value=""
							class="regular-text"
							autocomplete="off"
							placeholder="<?php echo $has_key ? esc_attr__( 'Key is saved (enter new key to replace)', 'euronorms-accessibility-checker' ) : esc_attr__( 'Enter your API key', 'euronorms-accessibility-checker' ); ?>"
						/>
						<button
							type="button"
							id="eaac-toggle-key"
							class="button eaac-toggle-visibility"
							aria-label="<?php esc_attr_e( 'Show API key', 'euronorms-accessibility-checker' ); ?>"
							aria-pressed="false"
						>
							<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
						</button>
						<button
							type="button"
							id="eaac-test-connection"
							class="button eaac-test-btn"
							<?php echo ! $has_key ? 'disabled' : ''; ?>
						>
							<?php esc_html_e( 'Test Connection', 'euronorms-accessibility-checker' ); ?>
						</button>
					</div>
					<div id="eaac-connection-result" class="eaac-connection-result" aria-live="polite"></div>
					<p class="description">
						<?php
						printf(
							/* translators: %s: URL to EuroNorms settings */
							wp_kses_post( __( 'Find your API key in your <a href="%s" target="_blank" rel="noopener noreferrer">EuroNorms account settings</a>.', 'euronorms-accessibility-checker' ) ),
							'https://euronorms.eu/settings'
						);
						?>
					</p>
				</td>
			</tr>

			<!-- Site URL -->
			<tr>
				<th scope="row">
					<label for="eaac-site-url"><?php esc_html_e( 'Site URL', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input
						type="url"
						id="eaac-site-url"
						name="site_url"
						value="<?php echo esc_attr( $site_url ); ?>"
						class="regular-text"
					/>
					<p class="description">
						<?php esc_html_e( 'The URL to scan. Usually your site\'s home page.', 'euronorms-accessibility-checker' ); ?>
					</p>
				</td>
			</tr>

			<!-- Notification Email -->
			<tr>
				<th scope="row">
					<label for="eaac-notif-email"><?php esc_html_e( 'Notification Email', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input
						type="email"
						id="eaac-notif-email"
						name="notification_email"
						value="<?php echo esc_attr( $notif_email ); ?>"
						class="regular-text"
					/>
					<p class="description">
						<?php esc_html_e( 'Email address for scan completion and regression alerts.', 'euronorms-accessibility-checker' ); ?>
					</p>
				</td>
			</tr>

			<!-- Scan Frequency -->
			<tr>
				<th scope="row">
					<label for="eaac-frequency"><?php esc_html_e( 'Scan Frequency', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<select id="eaac-frequency" name="scan_frequency">
						<option value="manual" <?php selected( $frequency, 'manual' ); ?>>
							<?php esc_html_e( 'Manual only', 'euronorms-accessibility-checker' ); ?>
						</option>
						<option value="weekly" <?php selected( $frequency, 'weekly' ); ?>>
							<?php esc_html_e( 'Weekly', 'euronorms-accessibility-checker' ); ?>
						</option>
						<option value="monthly" <?php selected( $frequency, 'monthly' ); ?>>
							<?php esc_html_e( 'Monthly', 'euronorms-accessibility-checker' ); ?>
						</option>
					</select>

					<p class="description">
						<?php esc_html_e( 'How often to automatically scan your site for accessibility issues. Each scheduled scan sends your site URL to the EuroNorms.eu API, like a manual scan.', 'euronorms-accessibility-checker' ); ?>
					</p>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Settings', 'euronorms-accessibility-checker' ), 'primary', 'eaac_save_settings' ); ?>
	</form>
</div><!-- .wrap -->
