<?php
/**
 * Main plugin bootstrap class.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton bootstrap for the EAA Accessibility Checker plugin.
 */
class EAAC_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var EAAC_Plugin|null
	 */
	private static ?EAAC_Plugin $instance = null;

	/**
	 * Settings manager.
	 *
	 * @var EAAC_Settings
	 */
	private EAAC_Settings $settings;

	/**
	 * API client.
	 *
	 * @var EAAC_API_Client
	 */
	private EAAC_API_Client $api_client;

	/**
	 * Scan manager.
	 *
	 * @var EAAC_Scan_Manager
	 */
	private EAAC_Scan_Manager $scan_manager;

	/**
	 * Statement manager.
	 *
	 * @var EAAC_Statement
	 */
	private EAAC_Statement $statement;

	/**
	 * Cron manager.
	 *
	 * @var EAAC_Cron
	 */
	private EAAC_Cron $cron;

	/**
	 * Notifications manager.
	 *
	 * @var EAAC_Notifications
	 */
	private EAAC_Notifications $notifications;

	/**
	 * Admin menu handler.
	 *
	 * @var EAAC_Admin_Menu|null
	 */
	private ?EAAC_Admin_Menu $admin_menu = null;

	/**
	 * Update checker (null when distributed via WordPress.org).
	 *
	 * @var EAAC_Updater|null
	 */
	private ?EAAC_Updater $updater = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return EAAC_Plugin
	 */
	public static function get_instance(): EAAC_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor — use get_instance().
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_components();
		$this->register_hooks();
	}

	/**
	 * Prevent cloning.
	 */
	private function __clone() {}

	/**
	 * Prevent unserialization.
	 *
	 * @throws \RuntimeException Always.
	 */
	public function __wakeup(): void {
		throw new \RuntimeException( 'Cannot unserialize singleton.' );
	}

	/**
	 * Load required class files.
	 *
	 * @return void
	 */
	private function load_dependencies(): void {
		$includes_dir = EAAC_PLUGIN_DIR . 'includes/';

		require_once $includes_dir . 'class-eaac-settings.php';
		require_once $includes_dir . 'class-eaac-api-client.php';
		require_once $includes_dir . 'class-eaac-scan-manager.php';
		require_once $includes_dir . 'class-eaac-statement.php';
		require_once $includes_dir . 'class-eaac-cron.php';
		require_once $includes_dir . 'class-eaac-notifications.php';
		require_once $includes_dir . 'functions-eaac-helpers.php';

		// Self-hosted updater — excluded from WordPress.org builds.
		if ( file_exists( $includes_dir . 'class-eaac-updater.php' ) ) {
			require_once $includes_dir . 'class-eaac-updater.php';
		}

		if ( is_admin() ) {
			require_once EAAC_PLUGIN_DIR . 'admin/class-eaac-admin-menu.php';
		}

		require_once EAAC_PLUGIN_DIR . 'public/class-eaac-statement-page.php';
	}

	/**
	 * Initialize component instances.
	 *
	 * @return void
	 */
	private function init_components(): void {
		$this->settings      = new EAAC_Settings();
		$this->api_client    = new EAAC_API_Client( $this->settings );
		$this->notifications = new EAAC_Notifications( $this->settings );
		$this->scan_manager  = new EAAC_Scan_Manager( $this->api_client, $this->notifications );
		$this->statement     = new EAAC_Statement( $this->api_client );
		$this->cron          = new EAAC_Cron( $this->scan_manager, $this->settings );

		if ( class_exists( 'EAAC_Updater' ) ) {
			$this->updater = new EAAC_Updater();
		}

		if ( is_admin() ) {
			$this->admin_menu = new EAAC_Admin_Menu(
				$this->settings,
				$this->scan_manager,
				$this->statement
			);
		}

		new EAAC_Statement_Page();
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	private function register_hooks(): void {
		// Register CPT early.
		add_action( 'init', array( $this->statement, 'register_cpt' ) );

		if ( null !== $this->updater ) {
			$this->updater->init();
		}

		// Cron hooks.
		add_filter( 'cron_schedules', array( $this->cron, 'add_intervals' ) );
		add_action( 'eaac_scheduled_scan', array( $this->cron, 'run_scheduled_scan' ) );
		add_action( 'eaac_check_scan_result', array( $this->cron, 'check_scan_result' ) );

		// AJAX handlers — authenticated only.
		add_action( 'wp_ajax_eaac_trigger_scan', array( $this->scan_manager, 'ajax_trigger_scan' ) );
		add_action( 'wp_ajax_eaac_check_status', array( $this->scan_manager, 'ajax_check_status' ) );
		add_action( 'wp_ajax_eaac_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_eaac_generate_statement', array( $this->statement, 'ajax_generate_statement' ) );
		add_action( 'wp_ajax_eaac_publish_statement', array( $this->statement, 'ajax_publish_statement' ) );

		// Admin hooks.
		if ( is_admin() && null !== $this->admin_menu ) {
			add_action( 'admin_menu', array( $this->admin_menu, 'register_menus' ) );
			add_action( 'admin_enqueue_scripts', array( $this->admin_menu, 'enqueue_assets' ) );
			add_action( 'admin_init', array( $this->admin_menu, 'handle_form_submissions' ) );
		}
	}

	/**
	 * AJAX handler for connection test.
	 *
	 * @return void
	 */
	public function ajax_test_connection(): void {
		check_ajax_referer( 'eaac_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'euronorms-accessibility-checker' ) ),
				403
			);
		}

		$api_key_input = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

		if ( ! empty( $api_key_input ) ) {
			$this->settings->set_api_key( $api_key_input );
		}

		$result = $this->api_client->get_account();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() )
			);
		}

		wp_send_json_success(
			array(
				'message' => __( 'Connection successful.', 'euronorms-accessibility-checker' ),
				'account' => $result,
			)
		);
	}

	/**
	 * Get the settings instance.
	 *
	 * @return EAAC_Settings
	 */
	public function get_settings(): EAAC_Settings {
		return $this->settings;
	}

	/**
	 * Get the API client instance.
	 *
	 * @return EAAC_API_Client
	 */
	public function get_api_client(): EAAC_API_Client {
		return $this->api_client;
	}
}
