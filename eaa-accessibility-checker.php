<?php
/**
 * Plugin Name:       EuroNorms Accessibility Checker
 * Plugin URI:        https://euronorms.eu/wordpress
 * Description:       Monitor WCAG 2.1/2.2 and European Accessibility Act (EAA) compliance. Automated audits, violation tracking, and legally-required accessibility statements for EU websites.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            EuroNorms
 * Author URI:        https://euronorms.eu
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       euronorms-accessibility-checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'EAAC_VERSION', '1.0.0' );
define( 'EAAC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EAAC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'EAAC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Check minimum requirements before loading.
 *
 * @return bool True if requirements met.
 */
function eaac_meets_requirements(): bool {
	$required_php = '8.1';
	$required_wp  = '6.4';

	if ( version_compare( PHP_VERSION, $required_php, '<' ) ) {
		add_action(
			'admin_notices',
			static function () use ( $required_php ) {
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					sprintf(
						/* translators: %s: Required PHP version */
						esc_html__( 'EAA Accessibility Checker requires PHP %s or higher. Please upgrade your PHP version.', 'euronorms-accessibility-checker' ),
						esc_html( $required_php )
					)
				);
			}
		);
		return false;
	}

	global $wp_version;
	if ( version_compare( $wp_version, $required_wp, '<' ) ) {
		add_action(
			'admin_notices',
			static function () use ( $required_wp ) {
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					sprintf(
						/* translators: %s: Required WordPress version */
						esc_html__( 'EAA Accessibility Checker requires WordPress %s or higher. Please upgrade WordPress.', 'euronorms-accessibility-checker' ),
						esc_html( $required_wp )
					)
				);
			}
		);
		return false;
	}

	return true;
}

/**
 * Load the plugin.
 *
 * @return void
 */
function eaac_load_plugin(): void {
	if ( ! eaac_meets_requirements() ) {
		return;
	}

	require_once EAAC_PLUGIN_DIR . 'includes/class-eaac-plugin.php';

	EAAC_Plugin::get_instance();
}
add_action( 'plugins_loaded', 'eaac_load_plugin' );

/**
 * Plugin activation callback.
 *
 * @return void
 */
function eaac_activate(): void {
	if ( ! eaac_meets_requirements() ) {
		return;
	}

	// Set default options if they don't exist.
	if ( false === get_option( 'eaac_settings' ) ) {
		$defaults = array(
			'site_url'           => get_site_url(),
			'notification_email' => get_option( 'admin_email' ),
			'scan_frequency'     => 'manual',
		);
		add_option( 'eaac_settings', $defaults );
	}

	// Register CPT so rewrite rules include it.
	require_once EAAC_PLUGIN_DIR . 'includes/class-eaac-statement.php';
	EAAC_Statement::register_post_type();

	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'eaac_activate' );

/**
 * Plugin deactivation callback.
 *
 * @return void
 */
function eaac_deactivate(): void {
	// Clear all scheduled cron events.
	wp_clear_scheduled_hook( 'eaac_scheduled_scan' );
	wp_clear_scheduled_hook( 'eaac_check_scan_result' );

	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'eaac_deactivate' );
