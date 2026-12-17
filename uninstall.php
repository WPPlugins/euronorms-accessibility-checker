<?php
/**
 * Uninstall handler for EAA Accessibility Checker.
 *
 * Removes all plugin data from the database when the plugin is deleted
 * via the WordPress admin interface.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access — must be called by WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove all plugin options from wp_options.
 */
global $wpdb;

// Delete known options.
$option_keys = array(
	'eaac_settings',
	'eaac_api_key_encrypted',
	'eaac_current_scan',
	'eaac_last_scan',
	'eaac_last_scan_results',
	'eaac_statement_id',
);

foreach ( $option_keys as $key ) {
	delete_option( $key );
}

// Delete any remaining options with eaac_ prefix.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( 'eaac_' ) . '%'
	)
);

/**
 * Delete all transients with eaac_ prefix.
 */
// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_eaac_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_eaac_' ) . '%'
	)
);

/**
 * Delete all eaac_statement CPT posts and their meta.
 */
$statement_posts = get_posts(
	array(
		'post_type'      => 'eaac_statement',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);

foreach ( $statement_posts as $post_id ) {
	wp_delete_post( $post_id, true );
}

/**
 * Unschedule all cron events.
 */
$cron_hooks = array(
	'eaac_scheduled_scan',
	'eaac_check_scan_result',
);

foreach ( $cron_hooks as $hook ) {
	$timestamp = wp_next_scheduled( $hook );
	if ( false !== $timestamp ) {
		wp_unschedule_event( $timestamp, $hook );
	}
	wp_clear_scheduled_hook( $hook );
}
