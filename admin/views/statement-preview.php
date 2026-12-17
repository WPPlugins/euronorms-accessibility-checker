<?php
/**
 * Statement preview/management view.
 *
 * @package EAA_Accessibility_Checker
 *
 * @var \WP_Post $statement Current statement post.
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
}

$is_published = 'publish' === $statement->post_status;
$public_url   = $is_published ? get_permalink( $statement->ID ) : '';
$modified     = get_the_modified_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $statement );
?>

<div class="wrap eaac-wrap">
	<h1>
		<?php esc_html_e( 'Accessibility Statement', 'euronorms-accessibility-checker' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-statement&action=edit' ) ); ?>" class="page-title-action">
			<?php esc_html_e( 'Edit', 'euronorms-accessibility-checker' ); ?>
		</a>
	</h1>

	<!-- Status bar -->
	<div class="eaac-statement-meta">
		<span class="eaac-status-badge eaac-status-badge--<?php echo $is_published ? 'published' : 'draft'; ?>">
			<span class="eaac-severity-icon eaac-severity-icon--<?php echo $is_published ? 'pass' : 'moderate'; ?>" aria-hidden="true"></span>
			<?php echo $is_published ? esc_html__( 'Published', 'euronorms-accessibility-checker' ) : esc_html__( 'Draft', 'euronorms-accessibility-checker' ); ?>
		</span>

		<span class="eaac-statement-date">
			<?php
			printf(
				/* translators: %s: Date */
				esc_html__( 'Last modified: %s', 'euronorms-accessibility-checker' ),
				esc_html( $modified )
			);
			?>
		</span>

		<?php if ( $is_published && ! empty( $public_url ) ) : ?>
			<a href="<?php echo esc_url( $public_url ); ?>" target="_blank" rel="noopener noreferrer" class="button">
				<?php esc_html_e( 'View Public Page', 'euronorms-accessibility-checker' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in new tab)', 'euronorms-accessibility-checker' ); ?></span>
			</a>
		<?php endif; ?>
	</div>

	<!-- Statement status region -->
	<div id="eaac-statement-status" aria-live="polite" role="status"></div>

	<!-- Preview -->
	<div class="eaac-statement-preview eaac-statement-preview--full">
		<div class="eaac-preview-content">
			<?php echo wp_kses_post( $statement->post_content ); ?>
		</div>
	</div>

	<!-- Actions -->
	<div class="eaac-statement-actions">
		<?php if ( ! $is_published ) : ?>
			<button type="button" id="eaac-publish-statement" class="button button-primary" data-post-id="<?php echo esc_attr( $statement->ID ); ?>">
				<?php esc_html_e( 'Publish Statement', 'euronorms-accessibility-checker' ); ?>
			</button>
		<?php endif; ?>

		<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-statement&action=edit' ) ); ?>" class="button">
			<?php esc_html_e( 'Edit Statement', 'euronorms-accessibility-checker' ); ?>
		</a>
	</div>
</div><!-- .wrap -->
