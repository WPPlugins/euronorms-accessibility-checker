<?php
/**
 * Scan results view template.
 *
 * @package EAA_Accessibility_Checker
 *
 * @var array<string,mixed> $results   Latest scan results.
 * @var array<string,mixed> $last_scan Last scan metadata.
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
}

$issues     = isset( $results['issues'] ) && is_array( $results['issues'] ) ? $results['issues'] : array();
$has_issues = ! empty( $issues );
$last_date  = isset( $last_scan['completed_at'] ) ? $last_scan['completed_at'] : '';
$score      = isset( $results['score'] ) ? absint( $results['score'] ) : 0;
$is_capped  = ! empty( $results['is_capped'] );
$total_all  = isset( $results['total_issues'] ) ? absint( $results['total_issues'] ) : count( $issues );

// Collect unique severities and parsed WCAG labels for filters.
$severities   = array();
$criteria_map = array();
foreach ( $issues as $issue ) {
	if ( isset( $issue['severity'] ) ) {
		$sev = sanitize_text_field( $issue['severity'] );
		$severities[ $sev ] = $sev;
	}
	$raw  = isset( $issue['wcag_criterion'] ) ? sanitize_text_field( $issue['wcag_criterion'] ) : '';
	$label = eaac_parse_wcag_label( $raw );
	if ( ! empty( $label ) ) {
		$criteria_map[ $raw ] = $label;
	}
}
$unique_labels = array_unique( array_values( $criteria_map ) );
sort( $unique_labels );

// Pagination.
$per_page     = 20;
$current_page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
$total_issues = count( $issues );
$total_pages  = max( 1, (int) ceil( $total_issues / $per_page ) );
$offset       = ( $current_page - 1 ) * $per_page;
$paged_issues = array_slice( $issues, $offset, $per_page );

// Selected filters.
$filter_severity = isset( $_GET['severity'] ) ? sanitize_text_field( wp_unslash( $_GET['severity'] ) ) : '';
$filter_wcag     = isset( $_GET['wcag'] ) ? sanitize_text_field( wp_unslash( $_GET['wcag'] ) ) : '';
?>

<div class="wrap eaac-wrap">
	<h1><?php esc_html_e( 'Scan Results', 'euronorms-accessibility-checker' ); ?></h1>

	<?php if ( ! empty( $last_date ) ) : ?>
		<p class="eaac-results-meta">
			<?php
			printf(
				/* translators: 1: Date, 2: Score */
				esc_html__( 'Last scan completed: %1$s — Score: %2$d/100', 'euronorms-accessibility-checker' ),
				esc_html( $last_date ),
				absint( $score )
			);
			?>
		</p>
	<?php endif; ?>

	<?php if ( ! $has_issues ) : ?>
		<div class="eaac-empty-results">
			<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No issues found', 'euronorms-accessibility-checker' ); ?></h2>
			<p>
				<?php
				if ( empty( $results ) ) {
					esc_html_e( 'Run a scan from the Dashboard to see results here.', 'euronorms-accessibility-checker' );
				} else {
					esc_html_e( 'No accessibility issues were detected. Keep monitoring to catch regressions.', 'euronorms-accessibility-checker' );
				}
				?>
			</p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-dashboard' ) ); ?>" class="button button-primary">
				<?php esc_html_e( 'Go to Dashboard', 'euronorms-accessibility-checker' ); ?>
			</a>
		</div>

	<?php else : ?>
		<!-- Filters -->
		<div class="eaac-filters" role="search" aria-label="<?php esc_attr_e( 'Filter results', 'euronorms-accessibility-checker' ); ?>">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="eaac-results" />

				<label for="eaac-filter-severity"><?php esc_html_e( 'Severity:', 'euronorms-accessibility-checker' ); ?></label>
				<select id="eaac-filter-severity" name="severity" data-eaac-filter="severity">
					<option value=""><?php esc_html_e( 'All severities', 'euronorms-accessibility-checker' ); ?></option>
					<?php foreach ( $severities as $sev ) : ?>
						<option value="<?php echo esc_attr( $sev ); ?>" <?php selected( $filter_severity, $sev ); ?>>
							<?php echo esc_html( ucfirst( $sev ) ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<label for="eaac-filter-wcag"><?php esc_html_e( 'WCAG Criterion:', 'euronorms-accessibility-checker' ); ?></label>
				<select id="eaac-filter-wcag" name="wcag" data-eaac-filter="wcag">
					<option value=""><?php esc_html_e( 'All criteria', 'euronorms-accessibility-checker' ); ?></option>
					<?php foreach ( $unique_labels as $label ) : ?>
						<option value="<?php echo esc_attr( $label ); ?>" <?php selected( $filter_wcag, $label ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<button type="submit" class="button"><?php esc_html_e( 'Filter', 'euronorms-accessibility-checker' ); ?></button>

				<?php if ( ! empty( $filter_severity ) || ! empty( $filter_wcag ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=eaac-results' ) ); ?>" class="button eaac-clear-filters">
						<?php esc_html_e( 'Clear Filters', 'euronorms-accessibility-checker' ); ?>
					</a>
				<?php endif; ?>
			</form>
		</div>

		<!-- Results Table -->
		<table class="wp-list-table widefat fixed striped eaac-results-table" role="table">
			<thead>
				<tr>
					<th scope="col" class="eaac-col-wcag"><?php esc_html_e( 'WCAG Criterion', 'euronorms-accessibility-checker' ); ?></th>
					<th scope="col" class="eaac-col-en"><?php esc_html_e( 'EN 301 549', 'euronorms-accessibility-checker' ); ?></th>
					<th scope="col" class="eaac-col-severity"><?php esc_html_e( 'Severity', 'euronorms-accessibility-checker' ); ?></th>
					<th scope="col" class="eaac-col-page"><?php esc_html_e( 'Page URL', 'euronorms-accessibility-checker' ); ?></th>
					<th scope="col" class="eaac-col-desc"><?php esc_html_e( 'Description', 'euronorms-accessibility-checker' ); ?></th>
					<th scope="col" class="eaac-col-actions"><?php esc_html_e( 'Actions', 'euronorms-accessibility-checker' ); ?></th>
				</tr>
			</thead>
			<tbody id="eaac-results-body">
				<?php
				foreach ( $paged_issues as $index => $issue ) :
					$severity    = isset( $issue['severity'] ) ? sanitize_text_field( $issue['severity'] ) : 'minor';
					$wcag_raw    = isset( $issue['wcag_criterion'] ) ? sanitize_text_field( $issue['wcag_criterion'] ) : '';
					$wcag_label  = eaac_parse_wcag_label( $wcag_raw );
					$en_clause   = isset( $issue['en301549_clause'] ) ? sanitize_text_field( $issue['en301549_clause'] ) : '';
					$en_name     = isset( $issue['en301549_name'] ) ? sanitize_text_field( $issue['en301549_name'] ) : '';
					$en_display  = ! empty( $en_clause ) ? $en_clause . ( ! empty( $en_name ) ? ' — ' . $en_name : '' ) : '—';
					$page_url    = isset( $issue['page_url'] ) ? esc_url( $issue['page_url'] ) : '';
					$description = isset( $issue['description'] ) ? sanitize_text_field( $issue['description'] ) : '';
					$how_to_fix  = '';
					if ( ! empty( $issue['remediation'] ) ) {
						$how_to_fix = wp_kses_post( $issue['remediation'] );
					} elseif ( ! empty( $issue['suggestion'] ) ) {
						$how_to_fix = wp_kses_post( $issue['suggestion'] );
					} elseif ( ! empty( $issue['how_to_fix'] ) ) {
						$how_to_fix = wp_kses_post( $issue['how_to_fix'] );
					}
					$row_id = 'eaac-issue-' . ( $offset + $index );

					// Try to find a matching WP post for the page URL.
					$edit_link = '';
					if ( ! empty( $page_url ) ) {
						$post_id = url_to_postid( $page_url );
						if ( $post_id > 0 ) {
							$edit_link = get_edit_post_link( $post_id );
						}
					}

					$row_classes = 'eaac-issue-row';
					?>
					<tr class="<?php echo esc_attr( $row_classes ); ?>"
						data-severity="<?php echo esc_attr( $severity ); ?>"
						data-wcag="<?php echo esc_attr( $wcag_label ); ?>">
						<td class="eaac-col-wcag">
							<?php if ( ! empty( $wcag_label ) ) : ?>
								<strong><?php echo esc_html( $wcag_label ); ?></strong>
							<?php else : ?>
								<?php echo esc_html( $wcag_raw ); ?>
							<?php endif; ?>
						</td>
						<td class="eaac-col-en"><?php echo esc_html( $en_display ); ?></td>
						<td class="eaac-col-severity">
							<span class="eaac-severity-badge eaac-severity-badge--<?php echo esc_attr( $severity ); ?>">
								<span class="eaac-severity-icon eaac-severity-icon--<?php echo esc_attr( $severity ); ?>" aria-hidden="true"></span>
								<?php echo esc_html( ucfirst( $severity ) ); ?>
							</span>
						</td>
						<td class="eaac-col-page">
							<?php if ( ! empty( $page_url ) ) : ?>
								<a href="<?php echo esc_url( $page_url ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html( wp_parse_url( $page_url, PHP_URL_PATH ) ?: '/' ); ?>
									<span class="screen-reader-text"><?php esc_html_e( '(opens in new tab)', 'euronorms-accessibility-checker' ); ?></span>
								</a>
								<?php if ( ! empty( $edit_link ) ) : ?>
									<br>
									<a href="<?php echo esc_url( $edit_link ); ?>" class="eaac-edit-link">
										<?php esc_html_e( 'Edit in WordPress', 'euronorms-accessibility-checker' ); ?>
									</a>
								<?php endif; ?>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td class="eaac-col-desc"><?php echo esc_html( $description ); ?></td>
						<td class="eaac-col-actions">
							<?php if ( ! empty( $how_to_fix ) ) : ?>
								<button
									type="button"
									class="button eaac-toggle-fix"
									aria-expanded="false"
									aria-controls="<?php echo esc_attr( $row_id ); ?>-fix"
								>
									<?php esc_html_e( 'How to Fix', 'euronorms-accessibility-checker' ); ?>
								</button>
							<?php endif; ?>
						</td>
					</tr>
					<?php if ( ! empty( $how_to_fix ) ) : ?>
						<tr id="<?php echo esc_attr( $row_id ); ?>-fix" class="eaac-fix-row" hidden>
							<td colspan="6">
								<div class="eaac-fix-content">
									<h4><?php esc_html_e( 'How to Fix', 'euronorms-accessibility-checker' ); ?></h4>
									<?php echo wp_kses_post( $how_to_fix ); ?>
								</div>
							</td>
						</tr>
					<?php endif; ?>
				<?php endforeach; ?>

				<?php
				// The EuroNorms.eu API returned only part of the issues for this account.
				if ( $is_capped && $total_all > $total_issues ) :
					?>
					<tr class="eaac-upgrade-row">
						<td colspan="6">
							<div class="eaac-upgrade-cta">
								<?php
								printf(
									/* translators: 1: Number of issues returned, 2: Total number of issues found */
									esc_html__( 'Your EuroNorms.eu account returned %1$d of the %2$d issues found in this scan.', 'euronorms-accessibility-checker' ),
									absint( $total_issues ),
									absint( $total_all )
								);
								?>
								<a href="https://euronorms.eu/pricing" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'See EuroNorms.eu plans', 'euronorms-accessibility-checker' ); ?>
									<span class="screen-reader-text"><?php esc_html_e( '(opens in new tab)', 'euronorms-accessibility-checker' ); ?></span>
								</a>
							</div>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>

		<!-- Pagination -->
		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<span class="displaying-num">
						<?php
						printf(
							/* translators: %d: Number of items */
							esc_html( _n( '%d item', '%d items', $total_issues, 'euronorms-accessibility-checker' ) ),
							absint( $total_issues )
						);
						?>
					</span>
					<span class="pagination-links">
						<?php if ( $current_page > 1 ) : ?>
							<a class="prev-page button" href="<?php echo esc_url( add_query_arg( 'paged', $current_page - 1 ) ); ?>">
								<span aria-hidden="true">&lsaquo;</span>
								<span class="screen-reader-text"><?php esc_html_e( 'Previous page', 'euronorms-accessibility-checker' ); ?></span>
							</a>
						<?php else : ?>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>
						<?php endif; ?>

						<span class="paging-input">
							<?php
							printf(
								/* translators: 1: Current page, 2: Total pages */
								esc_html__( '%1$d of %2$d', 'euronorms-accessibility-checker' ),
								absint( $current_page ),
								absint( $total_pages )
							);
							?>
						</span>

						<?php if ( $current_page < $total_pages ) : ?>
							<a class="next-page button" href="<?php echo esc_url( add_query_arg( 'paged', $current_page + 1 ) ); ?>">
								<span aria-hidden="true">&rsaquo;</span>
								<span class="screen-reader-text"><?php esc_html_e( 'Next page', 'euronorms-accessibility-checker' ); ?></span>
							</a>
						<?php else : ?>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>
						<?php endif; ?>
					</span>
				</div>
			</div>
		<?php endif; ?>

	<?php endif; ?>
</div><!-- .wrap -->
