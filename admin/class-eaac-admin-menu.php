<?php
/**
 * Admin menu and page handler.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers admin menus, enqueues assets, and handles form submissions.
 */
class EAAC_Admin_Menu {

	/**
	 * Settings manager.
	 *
	 * @var EAAC_Settings
	 */
	private EAAC_Settings $settings;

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
	 * Menu hook suffixes for conditional asset loading.
	 *
	 * @var array<string>
	 */
	private array $hook_suffixes = array();

	/**
	 * Constructor.
	 *
	 * @param EAAC_Settings     $settings     Settings manager.
	 * @param EAAC_Scan_Manager $scan_manager Scan manager.
	 * @param EAAC_Statement    $statement    Statement manager.
	 */
	public function __construct(
		EAAC_Settings $settings,
		EAAC_Scan_Manager $scan_manager,
		EAAC_Statement $statement
	) {
		$this->settings     = $settings;
		$this->scan_manager = $scan_manager;
		$this->statement    = $statement;
	}

	/**
	 * Register admin menu pages.
	 *
	 * @return void
	 */
	public function register_menus(): void {
		$this->hook_suffixes[] = add_menu_page(
			__( 'EAA Accessibility', 'euronorms-accessibility-checker' ),
			__( 'EAA Accessibility', 'euronorms-accessibility-checker' ),
			'manage_options',
			'eaac-dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-universal-access',
			80
		);

		$this->hook_suffixes[] = add_submenu_page(
			'eaac-dashboard',
			__( 'Dashboard', 'euronorms-accessibility-checker' ),
			__( 'Dashboard', 'euronorms-accessibility-checker' ),
			'manage_options',
			'eaac-dashboard',
			array( $this, 'render_dashboard' )
		);

		$this->hook_suffixes[] = add_submenu_page(
			'eaac-dashboard',
			__( 'Scan Results', 'euronorms-accessibility-checker' ),
			__( 'Scan Results', 'euronorms-accessibility-checker' ),
			'manage_options',
			'eaac-results',
			array( $this, 'render_results' )
		);

		$this->hook_suffixes[] = add_submenu_page(
			'eaac-dashboard',
			__( 'Accessibility Statement', 'euronorms-accessibility-checker' ),
			__( 'Statement', 'euronorms-accessibility-checker' ),
			'manage_options',
			'eaac-statement',
			array( $this, 'render_statement' )
		);

		$this->hook_suffixes[] = add_submenu_page(
			'eaac-dashboard',
			__( 'Settings', 'euronorms-accessibility-checker' ),
			__( 'Settings', 'euronorms-accessibility-checker' ),
			'manage_options',
			'eaac-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Enqueue admin CSS and JS only on plugin pages.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, $this->hook_suffixes, true ) ) {
			return;
		}

		wp_enqueue_style(
			'eaac-admin',
			EAAC_PLUGIN_URL . 'admin/assets/css/eaac-admin.css',
			array(),
			EAAC_VERSION
		);

		wp_enqueue_script(
			'eaac-admin',
			EAAC_PLUGIN_URL . 'admin/assets/js/eaac-admin.js',
			array( 'jquery' ),
			EAAC_VERSION,
			true
		);

		wp_localize_script( 'eaac-admin', 'eaacAdmin', array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'eaac_admin_nonce' ),
			'siteUrl'  => get_site_url(),
			'strings'  => array(
				'scanning'       => __( 'Scanning...', 'euronorms-accessibility-checker' ),
				'scanComplete'   => __( 'Scan complete.', 'euronorms-accessibility-checker' ),
				'scanFailed'     => __( 'Scan failed. Please try again.', 'euronorms-accessibility-checker' ),
				'testingApi'     => __( 'Testing connection...', 'euronorms-accessibility-checker' ),
				'connectionOk'   => __( 'Connection successful.', 'euronorms-accessibility-checker' ),
				'connectionFail' => __( 'Connection failed.', 'euronorms-accessibility-checker' ),
				'generating'     => __( 'Generating statement...', 'euronorms-accessibility-checker' ),
				'generated'      => __( 'Statement generated.', 'euronorms-accessibility-checker' ),
				'publishing'     => __( 'Publishing...', 'euronorms-accessibility-checker' ),
				'published'      => __( 'Statement published.', 'euronorms-accessibility-checker' ),
				'confirm'        => __( 'Are you sure?', 'euronorms-accessibility-checker' ),
				'error'          => __( 'An error occurred.', 'euronorms-accessibility-checker' ),
				'description'    => __( 'Description', 'euronorms-accessibility-checker' ),
				'reason'         => __( 'Reason', 'euronorms-accessibility-checker' ),
				'remediationDate' => __( 'Planned Remediation Date', 'euronorms-accessibility-checker' ),
				'name'           => __( 'Name', 'euronorms-accessibility-checker' ),
				'url'            => __( 'URL', 'euronorms-accessibility-checker' ),
				'removeIssue'    => __( 'Remove this issue', 'euronorms-accessibility-checker' ),
				'removeItem'     => __( 'Remove this item', 'euronorms-accessibility-checker' ),
			),
		) );
	}

	/**
	 * Handle form submissions (settings save).
	 *
	 * @return void
	 */
	public function handle_form_submissions(): void {
		// Settings form.
		if (
			isset( $_POST['eaac_save_settings'] ) &&
			isset( $_POST['_wpnonce'] ) &&
			wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'eaac_settings_save' )
		) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			// Save API key separately (encrypted).
			if ( isset( $_POST['eaac_api_key'] ) ) {
				$api_key = sanitize_text_field( wp_unslash( $_POST['eaac_api_key'] ) );
				if ( ! empty( $api_key ) ) {
					$this->settings->set_api_key( $api_key );
				}
			}

			// Save other settings.
			$this->settings->save_settings( $_POST );

			// Handle cron scheduling.
			$frequency = isset( $_POST['scan_frequency'] ) ? sanitize_text_field( wp_unslash( $_POST['scan_frequency'] ) ) : 'manual';
			$cron      = new EAAC_Cron( $this->scan_manager, $this->settings );
			$cron->schedule( $frequency );

			// Redirect to avoid resubmission.
			wp_safe_redirect( add_query_arg( 'eaac-updated', '1', admin_url( 'admin.php?page=eaac-settings' ) ) );
			exit;
		}
	}

	/**
	 * Render the dashboard page.
	 *
	 * @return void
	 */
	public function render_dashboard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
		}

		$has_api_key = $this->settings->has_api_key();
		$results     = $this->scan_manager->get_latest_results();
		$last_scan   = get_option( 'eaac_last_scan', array() );
		$current     = get_option( 'eaac_current_scan', array() );
		$statement   = $this->statement->get_current();

		include EAAC_PLUGIN_DIR . 'admin/views/dashboard.php';
	}

	/**
	 * Render the scan results page.
	 *
	 * @return void
	 */
	public function render_results(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
		}

		$results   = $this->scan_manager->get_latest_results();
		$last_scan = get_option( 'eaac_last_scan', array() );

		include EAAC_PLUGIN_DIR . 'admin/views/scan-results.php';
	}

	/**
	 * Render the statement page.
	 *
	 * @return void
	 */
	public function render_statement(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
		}

		$statement = $this->statement->get_current();

		// Show preview if statement exists, form otherwise.
		if ( null !== $statement && isset( $_GET['action'] ) && 'edit' === sanitize_text_field( wp_unslash( $_GET['action'] ) ) ) {
			$form_data = get_post_meta( $statement->ID, '_eaac_statement_data', true );
			if ( ! is_array( $form_data ) ) {
				$form_data = array();
			}
			include EAAC_PLUGIN_DIR . 'admin/views/statement-form.php';
		} elseif ( null !== $statement ) {
			include EAAC_PLUGIN_DIR . 'admin/views/statement-preview.php';
		} else {
			$form_data = array();
			include EAAC_PLUGIN_DIR . 'admin/views/statement-form.php';
		}
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
		}

		$settings   = $this->settings->get_all_options();
		$has_key    = $this->settings->has_api_key();
		$updated    = isset( $_GET['eaac-updated'] ) && '1' === $_GET['eaac-updated'];

		include EAAC_PLUGIN_DIR . 'admin/views/settings.php';
	}
}
