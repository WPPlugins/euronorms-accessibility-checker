<?php
/**
 * Shared helper functions.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extract a human-readable WCAG criterion from raw axe-core tags.
 *
 * @param string $tags Raw tags like "cat.forms,wcag2a,wcag412,section508,...".
 * @return string E.g. "WCAG 4.1.2" or empty string.
 */
function eaac_parse_wcag_label( string $tags ): string {
	if ( preg_match_all( '/wcag(\d{3,})/', $tags, $matches ) ) {
		foreach ( $matches[1] as $num ) {
			if ( strlen( $num ) < 3 ) {
				continue;
			}
			$principle = $num[0];
			$guideline = $num[1];
			$criterion = substr( $num, 2 );
			return "WCAG $principle.$guideline.$criterion";
		}
	}
	return '';
}
