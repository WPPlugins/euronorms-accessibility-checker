<?php
/**
 * Public display of the accessibility statement.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles public-facing statement page rendering.
 */
class EAAC_Statement_Page {

	/**
	 * Constructor — register hooks.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_styles' ) );
		add_filter( 'the_content', array( $this, 'wrap_statement_content' ), 20 );
		add_filter( 'document_title_parts', array( $this, 'filter_title' ) );
	}

	/**
	 * Enqueue public CSS only on statement pages.
	 *
	 * @return void
	 */
	public function maybe_enqueue_styles(): void {
		if ( ! is_singular( EAAC_Statement::POST_TYPE ) ) {
			return;
		}

		wp_enqueue_style(
			'eaac-statement',
			EAAC_PLUGIN_URL . 'public/assets/css/eaac-statement.css',
			array(),
			EAAC_VERSION
		);
	}

	/**
	 * Wrap statement content in a semantic container.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function wrap_statement_content( string $content ): string {
		if ( ! is_singular( EAAC_Statement::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$wrapped  = '<div class="eaac-statement" aria-label="' . esc_attr__( 'Accessibility Statement', 'euronorms-accessibility-checker' ) . '">';
		$wrapped .= $content;
		$wrapped .= '<footer class="eaac-statement__footer">';
		$wrapped .= '<p class="eaac-statement__generated">';
		$wrapped .= sprintf(
			/* translators: %s: Link to EuroNorms.eu */
			wp_kses_post( __( 'This accessibility statement was generated with <a href="%s" rel="noopener noreferrer">EuroNorms.eu</a>.', 'euronorms-accessibility-checker' ) ),
			'https://euronorms.eu'
		);
		$wrapped .= '</p>';
		$wrapped .= '</footer>';
		$wrapped .= '</div>';

		return $wrapped;
	}

	/**
	 * Set a clear document title for the statement page.
	 *
	 * @param array<string, string> $title_parts Title parts.
	 * @return array<string, string>
	 */
	public function filter_title( array $title_parts ): array {
		if ( is_singular( EAAC_Statement::POST_TYPE ) ) {
			$title_parts['title'] = __( 'Accessibility Statement', 'euronorms-accessibility-checker' );
		}
		return $title_parts;
	}
}
