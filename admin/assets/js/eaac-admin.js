/**
 * EAA Accessibility Checker — Admin JavaScript
 *
 * Handles AJAX scan triggers, status polling, settings test,
 * statement form repeaters, and accessibility announcements.
 *
 * @package EAA_Accessibility_Checker
 */

/* global jQuery, eaacAdmin */

(function ($) {
	'use strict';

	/**
	 * Announce a message to screen readers via aria-live region.
	 *
	 * @param {string} regionId ID of the aria-live element.
	 * @param {string} message  Text to announce.
	 */
	function announce(regionId, message) {
		var $region = $('#' + regionId);
		if ($region.length) {
			$region.text(message);
		}
	}

	/* ======================================================================
	   Scan Trigger & Status Polling
	   ====================================================================== */

	var scanPollTimer = null;
	var scanPollDelay = 5000; // 5 seconds initial.
	var scanPollMax   = 30000; // 30 seconds max.
	var scanPostId    = null;

	/**
	 * Trigger a new scan via AJAX.
	 */
	function triggerScan() {
		var $btn     = $('#eaac-scan-trigger');
		var $label   = $btn.find('.eaac-scan-btn__label');
		var $spinner = $btn.find('.eaac-scan-btn__spinner');

		$btn.prop('disabled', true);
		$label.text(eaacAdmin.strings.scanning);
		$spinner.addClass('is-active');
		announce('eaac-scan-status', eaacAdmin.strings.scanning);

		$.ajax({
			url: eaacAdmin.ajaxUrl,
			type: 'POST',
			data: {
				action: 'eaac_trigger_scan',
				nonce: eaacAdmin.nonce,
				url: eaacAdmin.siteUrl
			},
			success: function (response) {
				if (response.success) {
					scanPollDelay = 5000;
					pollScanStatus();
				} else {
					scanComplete(false, response.data ? response.data.message : eaacAdmin.strings.scanFailed);
				}
			},
			error: function () {
				scanComplete(false, eaacAdmin.strings.scanFailed);
			}
		});
	}

	/**
	 * Poll scan status with exponential backoff.
	 */
	function pollScanStatus() {
		if (scanPollTimer) {
			clearTimeout(scanPollTimer);
		}

		$.ajax({
			url: eaacAdmin.ajaxUrl,
			type: 'POST',
			data: {
				action: 'eaac_check_status',
				nonce: eaacAdmin.nonce
			},
			success: function (response) {
				if (!response.success) {
					scanComplete(false, response.data ? response.data.message : eaacAdmin.strings.scanFailed);
					return;
				}

				var status = response.data.status;

				if (status === 'completed' || status === 'complete') {
					scanComplete(true, eaacAdmin.strings.scanComplete);
					if (response.data.results) {
						updateDashboard(response.data.results);
					}
					return;
				}

				if (status === 'failed' || status === 'error') {
					scanComplete(false, eaacAdmin.strings.scanFailed);
					return;
				}

				// Still running — announce progress.
				announce('eaac-scan-status', response.data.message || eaacAdmin.strings.scanning);

				// Exponential backoff.
				scanPollDelay = Math.min(scanPollDelay * 1.5, scanPollMax);
				scanPollTimer = setTimeout(pollScanStatus, scanPollDelay);
			},
			error: function () {
				// Network issue — retry once more.
				scanPollTimer = setTimeout(pollScanStatus, scanPollDelay);
			}
		});
	}

	/**
	 * Handle scan completion.
	 *
	 * @param {boolean} success Whether the scan succeeded.
	 * @param {string}  message Status message.
	 */
	function scanComplete(success, message) {
		var $btn     = $('#eaac-scan-trigger');
		var $label   = $btn.find('.eaac-scan-btn__label');
		var $spinner = $btn.find('.eaac-scan-btn__spinner');

		$btn.prop('disabled', false);
		$label.text($btn.data('original-text') || 'Scan Now');
		$spinner.removeClass('is-active');

		announce('eaac-scan-status', message);

		// Move focus to the score card for completed scans.
		if (success) {
			var $scoreCard = $('.eaac-card--score');
			if ($scoreCard.length) {
				$scoreCard.attr('tabindex', '-1').trigger('focus');
			}
		}

		if (scanPollTimer) {
			clearTimeout(scanPollTimer);
			scanPollTimer = null;
		}
	}

	/**
	 * Update dashboard elements with new scan data.
	 *
	 * @param {Object} results Scan results object.
	 */
	function updateDashboard(results) {
		if (!results) {
			return;
		}

		// Reload the page to show updated data.
		// This is simpler and more reliable than updating individual DOM elements,
		// particularly for the donut chart which uses CSS custom properties.
		window.location.reload();
	}

	/* ======================================================================
	   Connection Test
	   ====================================================================== */

	function testConnection() {
		var $btn    = $('#eaac-test-connection');
		var $result = $('#eaac-connection-result');

		$btn.prop('disabled', true).text(eaacAdmin.strings.testingApi);
		$result.removeClass('is-success is-error').text('');
		announce('eaac-connection-status', eaacAdmin.strings.testingApi);

		var ajaxData = {
			action: 'eaac_test_connection',
			nonce: eaacAdmin.nonce
		};
		var inputKey = $('#eaac-api-key').val();
		if (inputKey && inputKey.length > 0) {
			ajaxData.api_key = inputKey;
		}

		$.ajax({
			url: eaacAdmin.ajaxUrl,
			type: 'POST',
			data: ajaxData,
			success: function (response) {
				if (response.success) {
					$result.addClass('is-success').text(eaacAdmin.strings.connectionOk);
					announce('eaac-connection-status', eaacAdmin.strings.connectionOk);
				} else {
					var msg = response.data ? response.data.message : eaacAdmin.strings.connectionFail;
					$result.addClass('is-error').text(msg);
					announce('eaac-connection-status', msg);
				}
			},
			error: function () {
				$result.addClass('is-error').text(eaacAdmin.strings.connectionFail);
				announce('eaac-connection-status', eaacAdmin.strings.connectionFail);
			},
			complete: function () {
				$btn.prop('disabled', false).text($btn.data('original-text') || 'Test Connection');
			}
		});
	}

	/* ======================================================================
	   API Key Toggle
	   ====================================================================== */

	function toggleApiKeyVisibility() {
		var $btn   = $('#eaac-toggle-key');
		var $input = $('#eaac-api-key');
		var $icon  = $btn.find('.dashicons');

		if ('password' === $input.attr('type')) {
			$input.attr('type', 'text');
			$icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
			$btn.attr('aria-label', eaacAdmin.strings.hideKey || 'Hide API key');
			$btn.attr('aria-pressed', 'true');
		} else {
			$input.attr('type', 'password');
			$icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
			$btn.attr('aria-label', eaacAdmin.strings.showKey || 'Show API key');
			$btn.attr('aria-pressed', 'false');
		}
	}

	/* ======================================================================
	   Repeater Fields (Statement form)
	   ====================================================================== */

	/**
	 * Add a repeater row.
	 *
	 * @param {string} containerId Container element ID.
	 * @param {string} type        'known_issues' or 'third_party_content'.
	 */
	function addRepeaterRow(containerId, type) {
		var $container = $('#' + containerId);
		var index      = $container.children('.eaac-repeater__row').length;
		var html       = '';

		var s = eaacAdmin.strings;

		if ('known_issues' === type) {
			html = '<div class="eaac-repeater__row" data-index="' + index + '">' +
				'<div class="eaac-repeater__fields">' +
				'<label>' + s.description + '<textarea name="known_issues[' + index + '][description]" rows="2" class="large-text"></textarea></label>' +
				'<label>' + s.reason + '<textarea name="known_issues[' + index + '][reason]" rows="2" class="large-text"></textarea></label>' +
				'<label>' + s.remediationDate + '<input type="date" name="known_issues[' + index + '][remediation_date]" class="regular-text" /></label>' +
				'</div>' +
				'<button type="button" class="button eaac-repeater__remove" aria-label="' + s.removeIssue + '"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>' +
				'</div>';
		} else if ('third_party_content' === type) {
			html = '<div class="eaac-repeater__row" data-index="' + index + '">' +
				'<div class="eaac-repeater__fields">' +
				'<label>' + s.name + '<input type="text" name="third_party_content[' + index + '][name]" class="regular-text" /></label>' +
				'<label>' + s.url + '<input type="url" name="third_party_content[' + index + '][url]" class="regular-text" /></label>' +
				'<label>' + s.description + '<textarea name="third_party_content[' + index + '][description]" rows="2" class="large-text"></textarea></label>' +
				'</div>' +
				'<button type="button" class="button eaac-repeater__remove" aria-label="' + s.removeItem + '"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>' +
				'</div>';
		}

		var $row = $(html);
		$container.append($row);

		// Focus the first input in the new row.
		$row.find('input, textarea').first().trigger('focus');
	}

	/**
	 * Remove a repeater row.
	 *
	 * @param {jQuery} $btn The remove button that was clicked.
	 */
	function removeRepeaterRow($btn) {
		var $row       = $btn.closest('.eaac-repeater__row');
		var $container = $row.parent();

		$row.remove();

		// Re-index remaining rows.
		$container.children('.eaac-repeater__row').each(function (i) {
			$(this).attr('data-index', i);
			$(this).find('input, textarea, select').each(function () {
				var name = $(this).attr('name');
				if (name) {
					$(this).attr('name', name.replace(/\[\d+\]/, '[' + i + ']'));
				}
			});
		});

		// Focus the add button or previous row.
		var $addBtn = $container.next('.eaac-repeater__add');
		if ($addBtn.length) {
			$addBtn.trigger('focus');
		}
	}

	/* ======================================================================
	   Statement Generation
	   ====================================================================== */

	function generateStatement() {
		var $form    = $('#eaac-statement-form');
		var $btn     = $('#eaac-generate-statement');
		var $preview = $('#eaac-statement-preview');
		var $content = $('#eaac-preview-content');

		$btn.prop('disabled', true).text(eaacAdmin.strings.generating);
		announce('eaac-statement-status', eaacAdmin.strings.generating);

		var formData = $form.serialize();
		formData += '&action=eaac_generate_statement&nonce=' + eaacAdmin.nonce;

		$.ajax({
			url: eaacAdmin.ajaxUrl,
			type: 'POST',
			data: formData,
			success: function (response) {
				if (response.success) {
					$content.html(response.data.html);
					$preview.removeAttr('hidden').show();
					scanPostId = response.data.post_id;
					announce('eaac-statement-status', eaacAdmin.strings.generated);

					// Scroll to preview.
					$('html, body').animate({
						scrollTop: $preview.offset().top - 50
					}, 300);

					// Focus the preview heading.
					$preview.find('.eaac-section-title').attr('tabindex', '-1').trigger('focus');
				} else {
					announce('eaac-statement-status', response.data ? response.data.message : eaacAdmin.strings.error);
				}
			},
			error: function () {
				announce('eaac-statement-status', eaacAdmin.strings.error);
			},
			complete: function () {
				$btn.prop('disabled', false).text($btn.data('original-text') || 'Generate Statement');
			}
		});
	}

	function publishStatement() {
		var $btn    = $('#eaac-publish-statement');
		var postId  = $btn.data('post-id') || scanPostId;

		if (!postId) {
			announce('eaac-statement-status', eaacAdmin.strings.error);
			return;
		}

		$btn.prop('disabled', true).text(eaacAdmin.strings.publishing);
		announce('eaac-statement-status', eaacAdmin.strings.publishing);

		$.ajax({
			url: eaacAdmin.ajaxUrl,
			type: 'POST',
			data: {
				action: 'eaac_publish_statement',
				nonce: eaacAdmin.nonce,
				post_id: postId
			},
			success: function (response) {
				if (response.success) {
					announce('eaac-statement-status', eaacAdmin.strings.published);

					if (response.data.url) {
						$btn.after(
							' <a href="' + response.data.url + '" target="_blank" rel="noopener noreferrer" class="button">' +
							'View Public Page</a>'
						);
					}

					$btn.text(eaacAdmin.strings.published).prop('disabled', true);
				} else {
					announce('eaac-statement-status', response.data ? response.data.message : eaacAdmin.strings.error);
					$btn.prop('disabled', false).text($btn.data('original-text') || 'Publish Statement');
				}
			},
			error: function () {
				announce('eaac-statement-status', eaacAdmin.strings.error);
				$btn.prop('disabled', false).text($btn.data('original-text') || 'Publish Statement');
			}
		});
	}

	/* ======================================================================
	   Table Filtering (client-side)
	   ====================================================================== */

	function filterTable() {
		var severity = $('[data-eaac-filter="severity"]').val();
		var wcag     = $('[data-eaac-filter="wcag"]').val();

		$('.eaac-issue-row').each(function () {
			var $row    = $(this);
			var show    = true;
			var $fixRow = $row.next('.eaac-fix-row');

			if (severity && $row.data('severity') !== severity) {
				show = false;
			}

			if (wcag && $row.data('wcag') !== wcag) {
				show = false;
			}

			if (show) {
				$row.show();
			} else {
				$row.hide();
				if ($fixRow.length) {
					$fixRow.hide();
				}
			}
		});
	}

	/* ======================================================================
	   How to Fix Toggle
	   ====================================================================== */

	function toggleFix($btn) {
		var expanded = 'true' === $btn.attr('aria-expanded');
		var targetId = $btn.attr('aria-controls');
		var $target  = $('#' + targetId);

		if (expanded) {
			$target.attr('hidden', 'hidden');
			$btn.attr('aria-expanded', 'false');
		} else {
			$target.removeAttr('hidden');
			$btn.attr('aria-expanded', 'true');
		}
	}

	/* ======================================================================
	   Disproportionate Burden Toggle
	   ====================================================================== */

	function toggleBurden() {
		var $checkbox = $('#eaac-burden');
		var $row      = $('#eaac-burden-explanation-row');

		if ($checkbox.is(':checked')) {
			$row.show();
		} else {
			$row.hide();
		}
	}

	/* ======================================================================
	   Initialize
	   ====================================================================== */

	$(function () {
		// Store original button texts.
		$('#eaac-scan-trigger').data('original-text', $('#eaac-scan-trigger .eaac-scan-btn__label').text());
		$('#eaac-test-connection').data('original-text', $('#eaac-test-connection').text());
		$('#eaac-generate-statement').data('original-text', $('#eaac-generate-statement').text());
		$('#eaac-publish-statement').data('original-text', $('#eaac-publish-statement').text());

		// Scan trigger.
		$('#eaac-scan-trigger').on('click', triggerScan);

		// Connection test.
		$('#eaac-test-connection').on('click', testConnection);

		// API key toggle.
		$('#eaac-toggle-key').on('click', toggleApiKeyVisibility);

		// Repeater add.
		$('#eaac-add-issue').on('click', function () {
			addRepeaterRow('eaac-known-issues', 'known_issues');
		});
		$('#eaac-add-third-party').on('click', function () {
			addRepeaterRow('eaac-third-party', 'third_party_content');
		});

		// Repeater remove (delegated).
		$(document).on('click', '.eaac-repeater__remove', function () {
			removeRepeaterRow($(this));
		});

		// Statement generation.
		$('#eaac-generate-statement').on('click', generateStatement);

		// Statement publish.
		$(document).on('click', '#eaac-publish-statement', publishStatement);

		// Table filters (client-side, instant).
		$('[data-eaac-filter]').on('change', filterTable);

		// How to Fix toggle (delegated).
		$(document).on('click', '.eaac-toggle-fix', function () {
			toggleFix($(this));
		});

		// Disproportionate burden toggle.
		$('#eaac-burden').on('change', toggleBurden);

		// If a scan is in progress on page load, start polling.
		if ($('.eaac-scan-btn__spinner.is-active').length) {
			scanPollDelay = 5000;
			pollScanStatus();
		}

		// Enable test connection button when API key field has value.
		$('#eaac-api-key').on('input', function () {
			var hasValue = $(this).val().length > 0;
			$('#eaac-test-connection').prop('disabled', !hasValue);
		});
	});

})(jQuery);
