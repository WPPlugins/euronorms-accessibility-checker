<?php
/**
 * Dashboard view template.
 *
 * @package EAA_Accessibility_Checker
 *
 * @var bool                $has_api_key Whether API key is configured.
 * @var array<string,mixed> $results     Latest scan results.
 * @var array<string,mixed> $last_scan   Last scan metadata.
 * @var array<string,mixed> $current     Current scan state.
 * @var \WP_Post|null       $statement   Current statement post.
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
}

$score        = isset( $results['score'] ) ? absint( $results['score'] ) : 0;
$total_issues = isset( $results['total_issues'] ) ? absint( $results['total_issues'] ) : 0;
$critical     = isset( $results['issues_by_severity']['critical'] ) ? absint( $results['issues_by_severity']['critical'] ) : 0;
$serious      = isset( $results['issues_by_severity']['serious'] ) ? absint( $results['issues_by_severity']['serious'] ) : 0;
$moderate     = isset( $results['issues_by_severity']['moderate'] ) ? absint( $results['issues_by_severity']['moderate'] ) : 0;
$minor        = isset( $results['issues_by_severity']['minor'] ) ? absint( $results['issues_by_severity']['minor'] ) : 0;
$has_results  = ! empty( $results ) && isset( $results['score'] );
$is_scanning  = ! empty( $current ) && isset( $current['status'] ) && in_array( $current['status'], array( 'pending', 'running', 'processing' ), true );
$last_date    = isset( $last_scan['completed_at'] ) ? $last_scan['completed_at'] : '';
?>

<div class="wrap eaac-wrap">
	<h1><?php esc_html_e( 'EAA Accessibility Checker', 'euronorms-accessibility-checker' ); ?></h1>

	<?php if ( ! $has_api_key ) : ?>
		<!-- No API Key — Setup Prompt -->
		<div class="eaac-setup-prompt">
			<div class="eaac-setup-prompt__icon">
				<span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
			</div>
			<h2><?php esc_html_e( 'Connect to EuroNorms.eu', 'euronorms-accessibility-checker' ); ?></h2>
			<p>
				<?php esc_html_e( 'To start monitoring your site\'s accessibility, connect your EuroNorms account by adding your API key.', 'euronorms-accessibility-checker' ); ?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: URL to EuroNorms signup */
					wp_kses_post( __( 'Don\'t have an account? <a href="%s" target="_blank" rel="noopener noreferrer">Sign up at EuroNorms.eu</a>', 'euronorms-accessibility-checker' ) ),
					'https://euronorms.eu/register'
				);
				?>
			</p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-settings' ) ); ?>" class="button button-primary button-hero">
				<?php esc_html_e( 'Configure API Key', 'euronorms-accessibility-checker' ); ?>
			</a>
		</div>

	<?php else : ?>
		<!-- Status announcement region for screen readers -->
		<div id="eaac-scan-status" class="eaac-sr-only" aria-live="polite" role="status"></div>

		<!-- Dashboard Grid -->
		<div class="eaac-dashboard">

			<!-- Score Card -->
			<div class="eaac-card eaac-card--score">
				<h2 class="eaac-card__title"><?php esc_html_e( 'Compliance Score', 'euronorms-accessibility-checker' ); ?></h2>

				<?php if ( $has_results ) : ?>
					<?php
					$score_class = 'eaac-score--red';
					$score_label = __( 'Needs attention', 'euronorms-accessibility-checker' );
					if ( $score >= 80 ) {
						$score_class = 'eaac-score--green';
						$score_label = __( 'Good', 'euronorms-accessibility-checker' );
					} elseif ( $score >= 50 ) {
						$score_class = 'eaac-score--yellow';
						$score_label = __( 'Fair', 'euronorms-accessibility-checker' );
					}
					// CSS custom property for the donut.
					$score_degrees = intval( $score * 3.6 );
					?>
					<div class="eaac-score <?php echo esc_attr( $score_class ); ?>"
						style="--eaac-score-deg: <?php echo esc_attr( $score_degrees ); ?>deg;"
						role="img"
						aria-label="<?php echo esc_attr( sprintf( '%d out of 100 — %s', $score, $score_label ) ); ?>">
						<div class="eaac-score__donut">
							<span class="eaac-score__value"><?php echo esc_html( $score ); ?></span>
							<span class="eaac-score__max">/100</span>
						</div>
					</div>
					<p class="eaac-score__label">
						<span class="eaac-severity-icon eaac-severity-icon--<?php echo esc_attr( $score >= 80 ? 'pass' : ( $score >= 50 ? 'moderate' : 'critical' ) ); ?>" aria-hidden="true"></span>
						<?php echo esc_html( $score_label ); ?>
					</p>
				<?php else : ?>
					<div class="eaac-score eaac-score--empty" role="img" aria-label="<?php esc_attr_e( 'No scan data available', 'euronorms-accessibility-checker' ); ?>">
						<div class="eaac-score__donut">
							<span class="eaac-score__value">—</span>
						</div>
					</div>
					<p class="eaac-score__label"><?php esc_html_e( 'No scan data yet. Run your first scan.', 'euronorms-accessibility-checker' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- Issues Breakdown -->
			<div class="eaac-card eaac-card--issues">
				<h2 class="eaac-card__title"><?php esc_html_e( 'Issues by Severity', 'euronorms-accessibility-checker' ); ?></h2>

				<?php if ( $has_results ) : ?>
					<ul class="eaac-issues-list">
						<li class="eaac-issues-list__item">
							<span class="eaac-severity-icon eaac-severity-icon--critical" aria-hidden="true"></span>
							<span class="eaac-issues-list__label"><?php esc_html_e( 'Critical', 'euronorms-accessibility-checker' ); ?></span>
							<span class="eaac-issues-list__count eaac-count--critical"><?php echo esc_html( $critical ); ?></span>
						</li>
						<li class="eaac-issues-list__item">
							<span class="eaac-severity-icon eaac-severity-icon--serious" aria-hidden="true"></span>
							<span class="eaac-issues-list__label"><?php esc_html_e( 'Serious', 'euronorms-accessibility-checker' ); ?></span>
							<span class="eaac-issues-list__count eaac-count--serious"><?php echo esc_html( $serious ); ?></span>
						</li>
						<li class="eaac-issues-list__item">
							<span class="eaac-severity-icon eaac-severity-icon--moderate" aria-hidden="true"></span>
							<span class="eaac-issues-list__label"><?php esc_html_e( 'Moderate', 'euronorms-accessibility-checker' ); ?></span>
							<span class="eaac-issues-list__count eaac-count--moderate"><?php echo esc_html( $moderate ); ?></span>
						</li>
						<li class="eaac-issues-list__item">
							<span class="eaac-severity-icon eaac-severity-icon--minor" aria-hidden="true"></span>
							<span class="eaac-issues-list__label"><?php esc_html_e( 'Minor', 'euronorms-accessibility-checker' ); ?></span>
							<span class="eaac-issues-list__count eaac-count--minor"><?php echo esc_html( $minor ); ?></span>
						</li>
					</ul>
					<p class="eaac-issues-total">
						<?php
						printf(
							/* translators: %d: Total number of issues */
							esc_html__( '%d total issues', 'euronorms-accessibility-checker' ),
							absint( $total_issues )
						);
						?>
					</p>
				<?php else : ?>
					<p class="eaac-empty-state"><?php esc_html_e( 'Run a scan to see issue breakdown.', 'euronorms-accessibility-checker' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- Scan Actions -->
			<div class="eaac-card eaac-card--actions">
				<h2 class="eaac-card__title"><?php esc_html_e( 'Scan', 'euronorms-accessibility-checker' ); ?></h2>

				<?php if ( ! empty( $last_date ) ) : ?>
					<p class="eaac-last-scan">
						<?php
						printf(
							/* translators: %s: Date of last scan */
							esc_html__( 'Last scan: %s', 'euronorms-accessibility-checker' ),
							esc_html( $last_date )
						);
						?>
					</p>
				<?php endif; ?>

				<button
					type="button"
					id="eaac-scan-trigger"
					class="button button-primary button-hero eaac-scan-btn"
					<?php echo $is_scanning ? 'disabled' : ''; ?>
					aria-describedby="eaac-scan-status"
				>
					<span class="eaac-scan-btn__label">
						<?php echo $is_scanning ? esc_html__( 'Scanning...', 'euronorms-accessibility-checker' ) : esc_html__( 'Scan Now', 'euronorms-accessibility-checker' ); ?>
					</span>
					<span class="eaac-scan-btn__spinner <?php echo $is_scanning ? 'is-active' : ''; ?>" aria-hidden="true"></span>
				</button>

				<?php if ( $has_results ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-results' ) ); ?>" class="button eaac-view-results">
						<?php esc_html_e( 'View Full Results', 'euronorms-accessibility-checker' ); ?>
					</a>
				<?php endif; ?>
			</div>

			<!-- Statement Status -->
			<div class="eaac-card eaac-card--statement">
				<h2 class="eaac-card__title"><?php esc_html_e( 'Accessibility Statement', 'euronorms-accessibility-checker' ); ?></h2>

				<?php if ( null !== $statement ) : ?>
					<?php
					$is_published = 'publish' === $statement->post_status;
					$modified     = get_the_modified_date( get_option( 'date_format' ), $statement );
					?>
					<div class="eaac-statement-status">
						<span class="eaac-status-badge eaac-status-badge--<?php echo $is_published ? 'published' : 'draft'; ?>">
							<span class="eaac-severity-icon eaac-severity-icon--<?php echo $is_published ? 'pass' : 'moderate'; ?>" aria-hidden="true"></span>
							<?php echo $is_published ? esc_html__( 'Published', 'euronorms-accessibility-checker' ) : esc_html__( 'Draft', 'euronorms-accessibility-checker' ); ?>
						</span>
						<span class="eaac-statement-date">
							<?php
							printf(
								/* translators: %s: Date */
								esc_html__( 'Last updated: %s', 'euronorms-accessibility-checker' ),
								esc_html( $modified )
							);
							?>
						</span>
					</div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-statement' ) ); ?>" class="button">
						<?php esc_html_e( 'View Statement', 'euronorms-accessibility-checker' ); ?>
					</a>
				<?php else : ?>
					<p class="eaac-empty-state">
						<?php esc_html_e( 'No accessibility statement generated yet.', 'euronorms-accessibility-checker' ); ?>
					</p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-statement' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Create Statement', 'euronorms-accessibility-checker' ); ?>
					</a>
				<?php endif; ?>
			</div>

		</div><!-- .eaac-dashboard -->
	<?php endif; ?>
</div><!-- .wrap -->
