/**
 * Plan Set admin JavaScript.
 *
 * Handles file upload via FormData and AJAX progress polling.
 */
/* global jQuery, psAdmin */
(function ($) {
	'use strict';

	var progressInterval = null;

	/**
	 * Show the progress panel.
	 */
	function showProgress(label) {
		$('#ps-progress').show();
		$('.ps-progress-label').text(label);
		$('.ps-progress-percent').text('0%');
		$('.ps-progress-bar').css('width', '0%');
		$('.ps-progress-steps').empty();
		$('.ps-progress-messages').empty();
	}

	/**
	 * Update the progress display.
	 */
	function updateProgress(data) {
		if (!data) return;

		var pct = Math.round(data.percent || 0);
		$('.ps-progress-percent').text(pct + '%');
		$('.ps-progress-bar').css('width', pct + '%');

		if (data.current_step) {
			$('.ps-progress-label').text(data.current_step);
		}

		// Update step list.
		if (data.steps && data.steps.length) {
			var $steps = $('.ps-progress-steps');
			$steps.empty();
			data.steps.forEach(function (step) {
				var cls = step.status || 'pending';
				$steps.append('<div class="step-item ' + cls + '">' + step.label + '</div>');
			});
		}

		// Append new messages.
		if (data.messages && data.messages.length) {
			var $msgs = $('.ps-progress-messages');
			data.messages.forEach(function (msg) {
				var cls = msg.level || 'info';
				$msgs.append('<div class="msg ' + cls + '">' + msg.text + '</div>');
			});
			$msgs.scrollTop($msgs[0].scrollHeight);
		}
	}

	/**
	 * Start polling for progress.
	 */
	function startPolling() {
		progressInterval = setInterval(function () {
			$.post(psAdmin.ajaxUrl, {
				action: 'ps_import_progress',
				nonce: psAdmin.nonce
			}, function (resp) {
				if (resp.success) {
					updateProgress(resp.data);
				}
			});
		}, 2000);
	}

	/**
	 * Stop polling.
	 */
	function stopPolling() {
		if (progressInterval) {
			clearInterval(progressInterval);
			progressInterval = null;
		}
	}

	/**
	 * Display import results.
	 */
	function showImportResults(data) {
		var $results = $('#ps-import-results');
		var html = '<table><thead><tr><th>Type</th><th>Created</th><th>Updated</th><th>Skipped</th><th>Errors</th></tr></thead><tbody>';

		if (data.steps) {
			Object.keys(data.steps).forEach(function (key) {
				var s = data.steps[key];
				html += '<tr>';
				html += '<td>' + key + '</td>';
				html += '<td>' + (s.created || 0) + '</td>';
				html += '<td>' + (s.updated || 0) + '</td>';
				html += '<td>' + (s.skipped || 0) + '</td>';
				html += '<td>' + (s.errors || 0) + '</td>';
				html += '</tr>';
			});
		}

		html += '</tbody></table>';

		if (data.messages && data.messages.length) {
			html += '<h4>Messages</h4><ul>';
			data.messages.forEach(function (msg) {
				html += '<li class="' + (msg.level || 'info') + '">' + msg.text + '</li>';
			});
			html += '</ul>';
		}

		$results.find('.ps-results-body').html(html);
		$results.show();
	}

	// Import form handler.
	$(document).on('submit', '#ps-import-form', function (e) {
		e.preventDefault();

		var $file = $('#ps-import-file');
		if (!$file.val()) {
			alert(psAdmin.i18n.selectFile);
			return;
		}

		var mode = $('#ps-import-mode').val();
		if (mode === 'replace' && !confirm(psAdmin.i18n.confirmReplace)) {
			return;
		}

		var formData = new FormData();
		formData.append('action', 'ps_import');
		formData.append('nonce', psAdmin.nonce);
		formData.append('mode', mode);
		formData.append('file', $file[0].files[0]);

		$('#ps-import-btn').prop('disabled', true).text(psAdmin.i18n.importing);
		$('#ps-import-results').hide();
		showProgress(psAdmin.i18n.importing);
		startPolling();

		$.ajax({
			url: psAdmin.ajaxUrl,
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function (resp) {
				stopPolling();
				$('.ps-progress-percent').text('100%');
				$('.ps-progress-bar').css('width', '100%');
				$('.ps-progress-label').text(psAdmin.i18n.complete);

				if (resp.success) {
					showImportResults(resp.data);
				} else {
					var msg = resp.data && resp.data.message ? resp.data.message : psAdmin.i18n.error;
					$('#ps-import-results .ps-results-body').html('<p class="error">' + msg + '</p>');
					$('#ps-import-results').show();
				}
			},
			error: function () {
				stopPolling();
				$('.ps-progress-label').text(psAdmin.i18n.error);
				$('#ps-import-results .ps-results-body').html('<p class="error">' + psAdmin.i18n.error + '</p>');
				$('#ps-import-results').show();
			},
			complete: function () {
				$('#ps-import-btn').prop('disabled', false).text('Import');
			}
		});
	});

	// Export form handler.
	$(document).on('submit', '#ps-export-form', function (e) {
		e.preventDefault();

		var types = [];
		$('input[name="types[]"]:checked').each(function () {
			types.push($(this).val());
		});

		if (!types.length) {
			alert(psAdmin.i18n.selectType);
			return;
		}

		$('#ps-export-btn').prop('disabled', true).text(psAdmin.i18n.exporting);
		$('#ps-export-results').hide();

		$.post(psAdmin.ajaxUrl, {
			action: 'ps_export',
			nonce: psAdmin.nonce,
			types: types
		}, function (resp) {
			$('#ps-export-btn').prop('disabled', false).text('Export');

			if (resp.success && resp.data && resp.data.data) {
				var json = JSON.stringify(resp.data.data, null, 2);
				var blob = new Blob([json], { type: 'application/json' });
				var url = URL.createObjectURL(blob);
				var filename = 'plan-set-' + new Date().toISOString().slice(0, 10) + '.json';

				$('#ps-export-results .ps-results-body').html(
					'<a href="' + url + '" download="' + filename + '" class="ps-download-link">Download ' + filename + '</a>'
				);
				$('#ps-export-results').show();
			} else {
				var msg = resp.data && resp.data.message ? resp.data.message : psAdmin.i18n.error;
				$('#ps-export-results .ps-results-body').html('<p class="error">' + msg + '</p>');
				$('#ps-export-results').show();
			}
		});
	});
})(jQuery);
