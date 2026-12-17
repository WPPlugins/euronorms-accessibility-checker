<?php
/**
 * Accessibility statement management.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages the eaac_statement CPT and statement generation.
 */
class EAAC_Statement {

	/**
	 * CPT slug.
	 *
	 * @var string
	 */
	public const POST_TYPE = 'eaac_statement';

	/**
	 * API client.
	 *
	 * @var EAAC_API_Client
	 */
	private EAAC_API_Client $api_client;

	/**
	 * Constructor.
	 *
	 * @param EAAC_API_Client $api_client API client.
	 */
	public function __construct( EAAC_API_Client $api_client ) {
		$this->api_client = $api_client;
	}

	/**
	 * Register the statement custom post type.
	 *
	 * Can be called statically for activation hook.
	 *
	 * @return void
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Accessibility Statements', 'euronorms-accessibility-checker' ),
					'singular_name' => __( 'Accessibility Statement', 'euronorms-accessibility-checker' ),
				),
				'public'              => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => 'accessibility-statement',
					'with_front' => false,
				),
				'supports'            => array( 'title', 'editor', 'revisions' ),
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * Instance wrapper for the init hook.
	 *
	 * @return void
	 */
	public function register_cpt(): void {
		self::register_post_type();
	}

	/**
	 * Generate a statement via the API and store as CPT post.
	 *
	 * @param array<string, mixed> $form_data Sanitized form data.
	 * @return int|\WP_Error Post ID on success, error otherwise.
	 */
	public function generate( array $form_data ): int|\WP_Error {
		$api_data = $this->prepare_api_data( $form_data );

		$result = $this->api_client->create_statement( $api_data );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$html = isset( $result['html'] ) ? $result['html'] : '';
		if ( empty( $html ) && isset( $result['content'] ) ) {
			$html = $result['content'];
		}

		if ( empty( $html ) ) {
			return new \WP_Error(
				'eaac_no_statement_html',
				__( 'The API did not return statement content.', 'euronorms-accessibility-checker' )
			);
		}

		$post_id = $this->save_statement_post( $html, $form_data );

		if ( ! is_wp_error( $post_id ) ) {
			// Store the API statement ID for future reference.
			if ( isset( $result['id'] ) ) {
				update_post_meta( $post_id, '_eaac_statement_api_id', sanitize_text_field( $result['id'] ) );
			}
			update_post_meta( $post_id, '_eaac_statement_data', $form_data );
			update_option( 'eaac_statement_id', $post_id );
		}

		return $post_id;
	}

	/**
	 * Get the current published statement.
	 *
	 * @return \WP_Post|null
	 */
	public function get_current(): ?\WP_Post {
		$post_id = get_option( 'eaac_statement_id', 0 );

		if ( empty( $post_id ) ) {
			return null;
		}

		$post = get_post( absint( $post_id ) );

		if ( ! $post instanceof \WP_Post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}

		return $post;
	}

	/**
	 * Get the public URL of the statement page.
	 *
	 * @return string URL or empty string.
	 */
	public function get_public_url(): string {
		$post = $this->get_current();

		if ( null === $post ) {
			return '';
		}

		return get_permalink( $post->ID ) ?: '';
	}

	/**
	 * AJAX handler: generate statement.
	 *
	 * @return void
	 */
	public function ajax_generate_statement(): void {
		check_ajax_referer( 'eaac_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'euronorms-accessibility-checker' ) ),
				403
			);
		}

		$form_data = $this->sanitize_statement_form( $_POST );

		$result = $this->generate( $form_data );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$post = get_post( $result );
		wp_send_json_success( array(
			'message'  => __( 'Statement generated successfully.', 'euronorms-accessibility-checker' ),
			'post_id'  => $result,
			'html'     => $post ? wp_kses_post( $post->post_content ) : '',
			'edit_url' => get_permalink( $result ),
		) );
	}

	/**
	 * AJAX handler: publish statement.
	 *
	 * @return void
	 */
	public function ajax_publish_statement(): void {
		check_ajax_referer( 'eaac_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'euronorms-accessibility-checker' ) ),
				403
			);
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( empty( $post_id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No statement to publish.', 'euronorms-accessibility-checker' ) )
			);
		}

		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid statement.', 'euronorms-accessibility-checker' ) )
			);
		}

		wp_update_post( array(
			'ID'          => $post_id,
			'post_status' => 'publish',
		) );

		wp_send_json_success( array(
			'message' => __( 'Statement published.', 'euronorms-accessibility-checker' ),
			'url'     => get_permalink( $post_id ),
		) );
	}

	/**
	 * Sanitize the statement form data.
	 *
	 * @param array<string, mixed> $data Raw form data.
	 * @return array<string, mixed> Sanitized data.
	 */
	private function sanitize_statement_form( array $data ): array {
		$sanitized = array(
			'organization_name'    => isset( $data['organization_name'] ) ? sanitize_text_field( wp_unslash( $data['organization_name'] ) ) : '',
			'organization_url'     => isset( $data['organization_url'] ) ? esc_url_raw( wp_unslash( $data['organization_url'] ) ) : '',
			'contact_email'        => isset( $data['contact_email'] ) ? sanitize_email( wp_unslash( $data['contact_email'] ) ) : '',
			'contact_phone'        => isset( $data['contact_phone'] ) ? sanitize_text_field( wp_unslash( $data['contact_phone'] ) ) : '',
			'compliance_status'    => 'partially',
			'disproportionate_burden' => ! empty( $data['disproportionate_burden'] ),
			'burden_explanation'   => isset( $data['burden_explanation'] ) ? sanitize_textarea_field( wp_unslash( $data['burden_explanation'] ) ) : '',
			'feedback_mechanism'   => isset( $data['feedback_mechanism'] ) ? sanitize_textarea_field( wp_unslash( $data['feedback_mechanism'] ) ) : '',
			'eu_country'           => isset( $data['eu_country'] ) ? sanitize_text_field( wp_unslash( $data['eu_country'] ) ) : '',
			'statement_date'       => isset( $data['statement_date'] ) ? sanitize_text_field( wp_unslash( $data['statement_date'] ) ) : current_time( 'Y-m-d' ),
			'last_review_date'     => isset( $data['last_review_date'] ) ? sanitize_text_field( wp_unslash( $data['last_review_date'] ) ) : current_time( 'Y-m-d' ),
		);

		// Validate compliance status.
		$allowed_statuses = array( 'fully', 'partially', 'not' );
		if ( isset( $data['compliance_status'] ) ) {
			$status_val = sanitize_text_field( wp_unslash( $data['compliance_status'] ) );
			if ( in_array( $status_val, $allowed_statuses, true ) ) {
				$sanitized['compliance_status'] = $status_val;
			}
		}

		// Known issues repeater.
		$sanitized['known_issues'] = array();
		if ( isset( $data['known_issues'] ) && is_array( $data['known_issues'] ) ) {
			foreach ( $data['known_issues'] as $issue ) {
				if ( ! is_array( $issue ) ) {
					continue;
				}
				$clean_issue = array(
					'description'      => isset( $issue['description'] ) ? sanitize_textarea_field( wp_unslash( $issue['description'] ) ) : '',
					'reason'           => isset( $issue['reason'] ) ? sanitize_textarea_field( wp_unslash( $issue['reason'] ) ) : '',
					'remediation_date' => isset( $issue['remediation_date'] ) ? sanitize_text_field( wp_unslash( $issue['remediation_date'] ) ) : '',
				);
				if ( ! empty( $clean_issue['description'] ) ) {
					$sanitized['known_issues'][] = $clean_issue;
				}
			}
		}

		// Third-party content repeater.
		$sanitized['third_party_content'] = array();
		if ( isset( $data['third_party_content'] ) && is_array( $data['third_party_content'] ) ) {
			foreach ( $data['third_party_content'] as $tp ) {
				if ( ! is_array( $tp ) ) {
					continue;
				}
				$clean_tp = array(
					'name'        => isset( $tp['name'] ) ? sanitize_text_field( wp_unslash( $tp['name'] ) ) : '',
					'url'         => isset( $tp['url'] ) ? esc_url_raw( wp_unslash( $tp['url'] ) ) : '',
					'description' => isset( $tp['description'] ) ? sanitize_textarea_field( wp_unslash( $tp['description'] ) ) : '',
				);
				if ( ! empty( $clean_tp['name'] ) ) {
					$sanitized['third_party_content'][] = $clean_tp;
				}
			}
		}

		return $sanitized;
	}

	/**
	 * Prepare data for the API request.
	 *
	 * @param array<string, mixed> $form_data Sanitized form data.
	 * @return array<string, mixed>
	 */
	private function prepare_api_data( array $form_data ): array {
		return array(
			'organization_name'       => $form_data['organization_name'],
			'organization_url'        => $form_data['organization_url'],
			'contact_email'           => $form_data['contact_email'],
			'contact_phone'           => $form_data['contact_phone'],
			'compliance_status'       => $form_data['compliance_status'],
			'known_issues'            => $form_data['known_issues'],
			'disproportionate_burden' => $form_data['disproportionate_burden'],
			'burden_explanation'      => $form_data['burden_explanation'],
			'third_party_content'     => $form_data['third_party_content'],
			'feedback_mechanism'      => $form_data['feedback_mechanism'],
			'eu_country'              => $form_data['eu_country'],
			'statement_date'          => $form_data['statement_date'],
			'last_review_date'        => $form_data['last_review_date'],
			'site_url'                => get_site_url(),
			'site_name'               => get_bloginfo( 'name' ),
			'wordpress_version'       => get_bloginfo( 'version' ),
			'plugin_version'          => EAAC_VERSION,
		);
	}

	/**
	 * Save or update the statement CPT post.
	 *
	 * @param string               $html      Statement HTML content.
	 * @param array<string, mixed> $form_data Form data for title.
	 * @return int|\WP_Error Post ID or error.
	 */
	private function save_statement_post( string $html, array $form_data ): int|\WP_Error {
		$existing_id = get_option( 'eaac_statement_id', 0 );

		$post_data = array(
			'post_title'   => sprintf(
				/* translators: %s: Organization name */
				__( 'Accessibility Statement — %s', 'euronorms-accessibility-checker' ),
				$form_data['organization_name']
			),
			'post_content' => wp_kses_post( $html ),
			'post_type'    => self::POST_TYPE,
			'post_status'  => 'draft',
		);

		if ( ! empty( $existing_id ) ) {
			$existing = get_post( absint( $existing_id ) );
			if ( $existing && self::POST_TYPE === $existing->post_type ) {
				$post_data['ID'] = $existing->ID;
				$result          = wp_update_post( $post_data, true );
				return is_wp_error( $result ) ? $result : $existing->ID;
			}
		}

		return wp_insert_post( $post_data, true );
	}
}
