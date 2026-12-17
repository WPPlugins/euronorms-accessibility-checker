<?php
/**
 * Accessibility statement form view.
 *
 * @package EAA_Accessibility_Checker
 *
 * @var array<string,mixed> $form_data Previously saved form data (empty for new).
 * @var \WP_Post|null       $statement Existing statement post (if editing).
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access this page.', 'euronorms-accessibility-checker' ) );
}

// Pre-fill defaults.
$org_name      = ! empty( $form_data['organization_name'] ) ? $form_data['organization_name'] : get_bloginfo( 'name' );
$org_url       = ! empty( $form_data['organization_url'] ) ? $form_data['organization_url'] : get_site_url();
$contact_email = ! empty( $form_data['contact_email'] ) ? $form_data['contact_email'] : get_option( 'admin_email' );
$contact_phone = ! empty( $form_data['contact_phone'] ) ? $form_data['contact_phone'] : '';
$compliance    = ! empty( $form_data['compliance_status'] ) ? $form_data['compliance_status'] : 'partially';
$burden        = ! empty( $form_data['disproportionate_burden'] );
$burden_text   = ! empty( $form_data['burden_explanation'] ) ? $form_data['burden_explanation'] : '';
$feedback      = ! empty( $form_data['feedback_mechanism'] ) ? $form_data['feedback_mechanism'] : '';
$eu_country    = ! empty( $form_data['eu_country'] ) ? $form_data['eu_country'] : '';
$stmt_date     = ! empty( $form_data['statement_date'] ) ? $form_data['statement_date'] : current_time( 'Y-m-d' );
$review_date   = ! empty( $form_data['last_review_date'] ) ? $form_data['last_review_date'] : current_time( 'Y-m-d' );
$known_issues  = ! empty( $form_data['known_issues'] ) && is_array( $form_data['known_issues'] ) ? $form_data['known_issues'] : array();
$third_party   = ! empty( $form_data['third_party_content'] ) && is_array( $form_data['third_party_content'] ) ? $form_data['third_party_content'] : array();

$eu_countries = array(
	''   => __( 'Select country', 'euronorms-accessibility-checker' ),
	'AT' => __( 'Austria', 'euronorms-accessibility-checker' ),
	'BE' => __( 'Belgium', 'euronorms-accessibility-checker' ),
	'BG' => __( 'Bulgaria', 'euronorms-accessibility-checker' ),
	'HR' => __( 'Croatia', 'euronorms-accessibility-checker' ),
	'CY' => __( 'Cyprus', 'euronorms-accessibility-checker' ),
	'CZ' => __( 'Czech Republic', 'euronorms-accessibility-checker' ),
	'DK' => __( 'Denmark', 'euronorms-accessibility-checker' ),
	'EE' => __( 'Estonia', 'euronorms-accessibility-checker' ),
	'FI' => __( 'Finland', 'euronorms-accessibility-checker' ),
	'FR' => __( 'France', 'euronorms-accessibility-checker' ),
	'DE' => __( 'Germany', 'euronorms-accessibility-checker' ),
	'GR' => __( 'Greece', 'euronorms-accessibility-checker' ),
	'HU' => __( 'Hungary', 'euronorms-accessibility-checker' ),
	'IE' => __( 'Ireland', 'euronorms-accessibility-checker' ),
	'IT' => __( 'Italy', 'euronorms-accessibility-checker' ),
	'LV' => __( 'Latvia', 'euronorms-accessibility-checker' ),
	'LT' => __( 'Lithuania', 'euronorms-accessibility-checker' ),
	'LU' => __( 'Luxembourg', 'euronorms-accessibility-checker' ),
	'MT' => __( 'Malta', 'euronorms-accessibility-checker' ),
	'NL' => __( 'Netherlands', 'euronorms-accessibility-checker' ),
	'PL' => __( 'Poland', 'euronorms-accessibility-checker' ),
	'PT' => __( 'Portugal', 'euronorms-accessibility-checker' ),
	'RO' => __( 'Romania', 'euronorms-accessibility-checker' ),
	'SK' => __( 'Slovakia', 'euronorms-accessibility-checker' ),
	'SI' => __( 'Slovenia', 'euronorms-accessibility-checker' ),
	'ES' => __( 'Spain', 'euronorms-accessibility-checker' ),
	'SE' => __( 'Sweden', 'euronorms-accessibility-checker' ),
);
?>

<div class="wrap eaac-wrap">
	<h1>
		<?php
		if ( isset( $statement ) && null !== $statement ) {
			esc_html_e( 'Edit Accessibility Statement', 'euronorms-accessibility-checker' );
		} else {
			esc_html_e( 'Create Accessibility Statement', 'euronorms-accessibility-checker' );
		}
		?>
	</h1>

	<p class="eaac-statement-intro">
		<?php esc_html_e( 'Fill in the details below to generate an accessibility statement compliant with EU Directive 2016/2102 and the European Accessibility Act.', 'euronorms-accessibility-checker' ); ?>
	</p>

	<!-- Statement generation status -->
	<div id="eaac-statement-status" aria-live="polite" role="status"></div>

	<form id="eaac-statement-form" class="eaac-settings-form">

		<h2 class="eaac-section-title"><?php esc_html_e( 'Organization', 'euronorms-accessibility-checker' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="eaac-org-name"><?php esc_html_e( 'Organization Name', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input type="text" id="eaac-org-name" name="organization_name" value="<?php echo esc_attr( $org_name ); ?>" class="regular-text" required />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="eaac-org-url"><?php esc_html_e( 'Organization URL', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input type="url" id="eaac-org-url" name="organization_url" value="<?php echo esc_attr( $org_url ); ?>" class="regular-text" required />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="eaac-contact-email"><?php esc_html_e( 'Contact Email', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input type="email" id="eaac-contact-email" name="contact_email" value="<?php echo esc_attr( $contact_email ); ?>" class="regular-text" required />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="eaac-contact-phone"><?php esc_html_e( 'Contact Phone', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input type="tel" id="eaac-contact-phone" name="contact_phone" value="<?php echo esc_attr( $contact_phone ); ?>" class="regular-text" />
				</td>
			</tr>
		</table>

		<h2 class="eaac-section-title"><?php esc_html_e( 'Compliance Status', 'euronorms-accessibility-checker' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Conformance Level', 'euronorms-accessibility-checker' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Conformance Level', 'euronorms-accessibility-checker' ); ?></legend>
						<label class="eaac-radio-label">
							<input type="radio" name="compliance_status" value="fully" <?php checked( $compliance, 'fully' ); ?> />
							<?php esc_html_e( 'Fully conformant — The content fully conforms to the standard without any exceptions.', 'euronorms-accessibility-checker' ); ?>
						</label>
						<br>
						<label class="eaac-radio-label">
							<input type="radio" name="compliance_status" value="partially" <?php checked( $compliance, 'partially' ); ?> />
							<?php esc_html_e( 'Partially conformant — Some parts of the content do not fully conform.', 'euronorms-accessibility-checker' ); ?>
						</label>
						<br>
						<label class="eaac-radio-label">
							<input type="radio" name="compliance_status" value="not" <?php checked( $compliance, 'not' ); ?> />
							<?php esc_html_e( 'Not conformant — The content does not conform to the standard.', 'euronorms-accessibility-checker' ); ?>
						</label>
					</fieldset>
				</td>
			</tr>
		</table>

		<h2 class="eaac-section-title"><?php esc_html_e( 'Known Issues', 'euronorms-accessibility-checker' ); ?></h2>
		<p class="description"><?php esc_html_e( 'List known accessibility issues, their reasons, and planned remediation dates.', 'euronorms-accessibility-checker' ); ?></p>

		<div id="eaac-known-issues" class="eaac-repeater">
			<?php if ( ! empty( $known_issues ) ) : ?>
				<?php foreach ( $known_issues as $i => $issue ) : ?>
					<div class="eaac-repeater__row" data-index="<?php echo esc_attr( $i ); ?>">
						<div class="eaac-repeater__fields">
							<label>
								<?php esc_html_e( 'Description', 'euronorms-accessibility-checker' ); ?>
								<textarea name="known_issues[<?php echo esc_attr( $i ); ?>][description]" rows="2" class="large-text"><?php echo esc_textarea( $issue['description'] ?? '' ); ?></textarea>
							</label>
							<label>
								<?php esc_html_e( 'Reason', 'euronorms-accessibility-checker' ); ?>
								<textarea name="known_issues[<?php echo esc_attr( $i ); ?>][reason]" rows="2" class="large-text"><?php echo esc_textarea( $issue['reason'] ?? '' ); ?></textarea>
							</label>
							<label>
								<?php esc_html_e( 'Planned Remediation Date', 'euronorms-accessibility-checker' ); ?>
								<input type="date" name="known_issues[<?php echo esc_attr( $i ); ?>][remediation_date]" value="<?php echo esc_attr( $issue['remediation_date'] ?? '' ); ?>" class="regular-text" />
							</label>
						</div>
						<button type="button" class="button eaac-repeater__remove" aria-label="<?php esc_attr_e( 'Remove this issue', 'euronorms-accessibility-checker' ); ?>">
							<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						</button>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<button type="button" id="eaac-add-issue" class="button eaac-repeater__add">
			<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'Add Known Issue', 'euronorms-accessibility-checker' ); ?>
		</button>

		<h2 class="eaac-section-title"><?php esc_html_e( 'Disproportionate Burden', 'euronorms-accessibility-checker' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Claim Disproportionate Burden', 'euronorms-accessibility-checker' ); ?></th>
				<td>
					<label>
						<input type="checkbox" id="eaac-burden" name="disproportionate_burden" value="1" <?php checked( $burden ); ?> />
						<?php esc_html_e( 'Check if any requirements impose a disproportionate burden on your organization.', 'euronorms-accessibility-checker' ); ?>
					</label>
				</td>
			</tr>
			<tr id="eaac-burden-explanation-row" <?php echo ! $burden ? 'style="display:none;"' : ''; ?>>
				<th scope="row">
					<label for="eaac-burden-text"><?php esc_html_e( 'Explanation', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<textarea id="eaac-burden-text" name="burden_explanation" rows="4" class="large-text"><?php echo esc_textarea( $burden_text ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Explain which requirements impose a disproportionate burden and why.', 'euronorms-accessibility-checker' ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="eaac-section-title"><?php esc_html_e( 'Third-Party Content', 'euronorms-accessibility-checker' ); ?></h2>
		<p class="description"><?php esc_html_e( 'List third-party content or functionality that may not be fully accessible.', 'euronorms-accessibility-checker' ); ?></p>

		<div id="eaac-third-party" class="eaac-repeater">
			<?php if ( ! empty( $third_party ) ) : ?>
				<?php foreach ( $third_party as $j => $tp ) : ?>
					<div class="eaac-repeater__row" data-index="<?php echo esc_attr( $j ); ?>">
						<div class="eaac-repeater__fields">
							<label>
								<?php esc_html_e( 'Name', 'euronorms-accessibility-checker' ); ?>
								<input type="text" name="third_party_content[<?php echo esc_attr( $j ); ?>][name]" value="<?php echo esc_attr( $tp['name'] ?? '' ); ?>" class="regular-text" />
							</label>
							<label>
								<?php esc_html_e( 'URL', 'euronorms-accessibility-checker' ); ?>
								<input type="url" name="third_party_content[<?php echo esc_attr( $j ); ?>][url]" value="<?php echo esc_attr( $tp['url'] ?? '' ); ?>" class="regular-text" />
							</label>
							<label>
								<?php esc_html_e( 'Description', 'euronorms-accessibility-checker' ); ?>
								<textarea name="third_party_content[<?php echo esc_attr( $j ); ?>][description]" rows="2" class="large-text"><?php echo esc_textarea( $tp['description'] ?? '' ); ?></textarea>
							</label>
						</div>
						<button type="button" class="button eaac-repeater__remove" aria-label="<?php esc_attr_e( 'Remove this item', 'euronorms-accessibility-checker' ); ?>">
							<span class="dashicons dashicons-trash" aria-hidden="true"></span>
						</button>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<button type="button" id="eaac-add-third-party" class="button eaac-repeater__add">
			<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
			<?php esc_html_e( 'Add Third-Party Content', 'euronorms-accessibility-checker' ); ?>
		</button>

		<h2 class="eaac-section-title"><?php esc_html_e( 'Feedback & Enforcement', 'euronorms-accessibility-checker' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="eaac-feedback"><?php esc_html_e( 'Feedback Mechanism', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<textarea id="eaac-feedback" name="feedback_mechanism" rows="4" class="large-text"><?php echo esc_textarea( $feedback ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Describe how users can report accessibility problems and request information in accessible formats.', 'euronorms-accessibility-checker' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="eaac-country"><?php esc_html_e( 'EU Country', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<select id="eaac-country" name="eu_country">
						<?php foreach ( $eu_countries as $code => $name ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $eu_country, $code ); ?>>
								<?php echo esc_html( $name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Determines the relevant enforcement body referenced in the statement.', 'euronorms-accessibility-checker' ); ?></p>
				</td>
			</tr>
		</table>

		<h2 class="eaac-section-title"><?php esc_html_e( 'Dates', 'euronorms-accessibility-checker' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="eaac-stmt-date"><?php esc_html_e( 'Statement Date', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input type="date" id="eaac-stmt-date" name="statement_date" value="<?php echo esc_attr( $stmt_date ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="eaac-review-date"><?php esc_html_e( 'Last Review Date', 'euronorms-accessibility-checker' ); ?></label>
				</th>
				<td>
					<input type="date" id="eaac-review-date" name="last_review_date" value="<?php echo esc_attr( $review_date ); ?>" class="regular-text" />
				</td>
			</tr>
		</table>

		<div class="eaac-statement-actions">
			<button type="button" id="eaac-generate-statement" class="button button-primary button-hero">
				<?php esc_html_e( 'Generate Statement', 'euronorms-accessibility-checker' ); ?>
			</button>
		</div>

		<!-- Preview area -->
		<div id="eaac-statement-preview" class="eaac-statement-preview" hidden>
			<h2 class="eaac-section-title"><?php esc_html_e( 'Preview', 'euronorms-accessibility-checker' ); ?></h2>
			<div id="eaac-preview-content" class="eaac-preview-content"></div>

			<button type="button" id="eaac-publish-statement" class="button button-primary">
				<?php esc_html_e( 'Publish Statement', 'euronorms-accessibility-checker' ); ?>
			</button>
		</div>
	</form>
</div><!-- .wrap -->
