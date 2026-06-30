(function ($) {
	'use strict';

	var settings = window.doaAdminSettings || {};

	function normalizeHex(value) {
		value = $.trim(value || '');

		if (!value) {
			return '';
		}

		if (value.charAt(0) !== '#') {
			value = '#' + value;
		}

		if (!/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(value)) {
			return '';
		}

		if (value.length === 4) {
			value = '#' +
				value.charAt(1) + value.charAt(1) +
				value.charAt(2) + value.charAt(2) +
				value.charAt(3) + value.charAt(3);
		}

		return value.toUpperCase();
	}

	function expandHex(value) {
		value = normalizeHex(value);
		return value || '#000000';
	}

	function updateHexFieldUi($input) {
		var normalized = normalizeHex($input.val());
		var $field = $input.closest('.doa-hex-color-field');
		var placeholder = normalizeHex($field.data('placeholder')) || '#000000';
		var $picker = $field.find('.doa-hex-color-picker');
		var $swatch = $field.find('.doa-hex-color-swatch');
		var displayColor = normalized || placeholder;

		if (normalized) {
			$input.val(normalized);
		}

		$picker.val(displayColor);
		$swatch.css('background-color', displayColor);
	}

	function syncPickerToInput($picker) {
		var targetId = $picker.data('target');
		var $input = $('#' + targetId);

		if (!$input.length) {
			return;
		}

		$input.val(normalizeHex($picker.val()));
		updateHexFieldUi($input);
	}

	function setProgress(percent, message) {
		var $wrap = $('#doa-color-replace-progress');
		var $fill = $wrap.find('.doa-progress-fill');
		var $status = $wrap.find('.doa-progress-status');

		$wrap.prop('hidden', false);
		$fill.css('width', Math.max(0, Math.min(100, percent)) + '%');
		$status.text(message || '');
	}

	function hideProgress() {
		$('#doa-color-replace-progress').prop('hidden', true);
	}

	function showError(message) {
		var $error = $('.doa-color-replace-error');
		$error.text(message).prop('hidden', false);
	}

	function hideError() {
		$('.doa-color-replace-error').prop('hidden', true).text('');
	}

	function refreshHistory(html) {
		$('#doa-color-history-wrap').html(html || '');
	}

	function openMediaFrame(targetId) {
		var frame = wp.media({
			title: 'Select or Upload Image',
			button: {
				text: 'Use this image'
			},
			multiple: false
		});

		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			var $field = $('#' + targetId);
			var $wrapper = $field.closest('.doa-media-field');
			var $preview = $wrapper.find('.doa-media-preview');
			var previewUrl = attachment.sizes && attachment.sizes.medium
				? attachment.sizes.medium.url
				: attachment.url;

			$field.val(attachment.id);
			$preview
				.addClass('is-visible')
				.show()
				.html('<img src="' + previewUrl + '" alt="" />');
		});

		frame.open();
	}

	function clearMediaField(targetId) {
		var $field = $('#' + targetId);
		var $wrapper = $field.closest('.doa-media-field');
		var $preview = $wrapper.find('.doa-media-preview');

		$field.val('0');
		$preview.removeClass('is-visible').hide().empty();
	}

	function processReplaceStep(jobId, index, total) {
		return $.post(settings.ajaxUrl, {
			action: 'doa_branding_replace_step',
			nonce: settings.brandingNonce,
			job_id: jobId,
			index: index
		});
	}

	function runReplaceJob(jobId, total) {
		var deferred = $.Deferred();
		var current = 0;

		function next() {
			if (current >= total) {
				deferred.resolve();
				return;
			}

			processReplaceStep(jobId, current, total).done(function (response) {
				if (!response || !response.success) {
					deferred.reject((response && response.data && response.data.message) || settings.strings.replaceFailed);
					return;
				}

				setProgress(response.data.progress || 0, response.data.message || '');
				current += 1;
				next();
			}).fail(function () {
				deferred.reject(settings.strings.replaceFailed);
			});
		}

		next();
		return deferred.promise();
	}

	$(document).on('click', '.doa-media-upload', function (event) {
		event.preventDefault();
		openMediaFrame($(this).data('target'));
	});

	$(document).on('click', '.doa-media-remove', function (event) {
		event.preventDefault();
		clearMediaField($(this).data('target'));
	});

	$(document).on('click', '.doa-copy-button', function (event) {
		event.preventDefault();

		var targetId = $(this).data('copy-target');
		var $input = $('#' + targetId);

		if (!$input.length) {
			return;
		}

		$input.trigger('focus').trigger('select');

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText($input.val()).then(function () {
				window.alert(settings.strings.copied || 'Copied!');
			}).catch(function () {
				window.alert(settings.strings.copyFailed || 'Could not copy to clipboard.');
			});
			return;
		}

		try {
			document.execCommand('copy');
			window.alert(settings.strings.copied || 'Copied!');
		} catch (error) {
			window.alert(settings.strings.copyFailed || 'Could not copy to clipboard.');
		}
	});

	$(document).on('click', '#doa-regenerate-webhook-token', function (event) {
		event.preventDefault();

		if (!settings.ajaxUrl || !settings.webhookNonce) {
			return;
		}

		var $button = $(this);

		$button.prop('disabled', true);

		$.post(settings.ajaxUrl, {
			action: 'doa_regenerate_square_webhook_token',
			nonce: settings.webhookNonce
		}).done(function (response) {
			if (response && response.success && response.data && response.data.url) {
				$('#doa-square-webhook-url').val(response.data.url);
				updateSquareConnectionStatus(false, response.data.message || settings.strings.webhookRegenerated);
				window.alert(response.data.message || settings.strings.webhookRegenerated);
			} else {
				window.alert((response && response.data && response.data.message) || settings.strings.webhookRegenerateFailed);
			}
		}).fail(function () {
			window.alert(settings.strings.webhookRegenerateFailed);
		}).always(function () {
			$button.prop('disabled', false);
		});
	});

	$(document).on('click', '#doa-regenerate-bunny-webhook-token', function (event) {
		event.preventDefault();

		if (!settings.ajaxUrl || !settings.bunnyWebhookNonce) {
			return;
		}

		var $button = $(this);

		$button.prop('disabled', true);

		$.post(settings.ajaxUrl, {
			action: 'doa_regenerate_bunny_webhook_token',
			nonce: settings.bunnyWebhookNonce
		}).done(function (response) {
			if (response && response.success && response.data && response.data.url) {
				$('#doa-bunny-webhook-url').val(response.data.url);
				updateBunnyConnectionStatus(false, response.data.message || settings.strings.bunnyWebhookRegenerated);
				window.alert(response.data.message || settings.strings.bunnyWebhookRegenerated);
			} else {
				window.alert((response && response.data && response.data.message) || settings.strings.webhookRegenerateFailed);
			}
		}).fail(function () {
			window.alert(settings.strings.webhookRegenerateFailed);
		}).always(function () {
			$button.prop('disabled', false);
		});
	});

	function updateSquareConnectionStatus(success, message, checks) {
		var $status = $('#doa-square-connection-status');
		var $text = $status.find('.doa-connection-status-text');
		var $checks = $('#doa-square-connection-checks');

		$status.removeClass('is-success is-error is-pending');

		if (success) {
			$status.addClass('is-success');
		} else if (message) {
			$status.addClass('is-error');
		} else {
			$status.addClass('is-pending');
		}

		if (message) {
			$text.text(message);
		}

		$checks.empty();

		if (checks && typeof checks === 'object') {
			Object.keys(checks).forEach(function (key) {
				var item = checks[key];
				if (!item) {
					return;
				}

				$checks.append(
					$('<li>').toggleClass('is-ok', !!item.ok).toggleClass('is-fail', !item.ok).text(item.message || '')
				);
			});
			$checks.prop('hidden', false);
		} else {
			$checks.prop('hidden', true);
		}
	}

	window.updateSquareConnectionStatus = updateSquareConnectionStatus;

	$(document).on('click', '#doa-test-square-connection', function (event) {
		event.preventDefault();

		if (!settings.ajaxUrl || !settings.squareTestNonce) {
			window.alert('Settings script did not load. Please hard refresh this page (Ctrl+Shift+R) and try again.');
			return;
		}

		var $button = $(this);
		var $spinner = $('#doa-square-connection-spinner');

		$button.prop('disabled', true);
		$spinner.addClass('is-active').prop('hidden', false);
		updateSquareConnectionStatus(false, settings.strings.squareTesting || 'Testing Square connection...');

		$.post(settings.ajaxUrl, {
			action: 'doa_test_square_connection',
			nonce: settings.squareTestNonce,
			square_environment: $('#doa_api_square_environment').val() || '',
			square_application_id: $('#doa_api_square_application_id').val() || '',
			square_api_key: $('#doa_api_square_access_token').val() || '',
			square_location_id: $('#doa_api_square_location_id').val() || '',
			square_webhook_signature_key: $('#doa_api_square_webhook_signature').val() || ''
		}).done(function (response) {
			var data = response && response.data ? response.data : {};
			updateSquareConnectionStatus(true, data.message || 'Connected.', data.checks || null);
		}).fail(function (xhr) {
			var data = xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : {};
			updateSquareConnectionStatus(
				false,
				data.message || settings.strings.squareTestFailed || 'Square connection failed.',
				data.checks || null
			);
		}).always(function () {
			$button.prop('disabled', false);
			$spinner.removeClass('is-active').prop('hidden', true);
		});
	});

	function updateBunnyConnectionStatus(success, message, checks) {
		var $status = $('#doa-bunny-connection-status');
		var $text = $status.find('.doa-connection-status-text');
		var $checks = $('#doa-bunny-connection-checks');

		$status.removeClass('is-success is-error is-pending');

		if (success) {
			$status.addClass('is-success');
		} else if (message) {
			$status.addClass('is-error');
		} else {
			$status.addClass('is-pending');
		}

		if (message) {
			$text.text(message);
		}

		$checks.empty();

		if (checks && typeof checks === 'object') {
			Object.keys(checks).forEach(function (key) {
				var item = checks[key];
				if (!item) {
					return;
				}

				$checks.append(
					$('<li>').toggleClass('is-ok', !!item.ok).toggleClass('is-fail', !item.ok).text(item.message || '')
				);
			});
			$checks.prop('hidden', false);
		} else {
			$checks.prop('hidden', true);
		}
	}

	window.updateBunnyConnectionStatus = updateBunnyConnectionStatus;

	$(document).on('input change blur', '.doa-hex-color-input', function () {
		updateHexFieldUi($(this));
	});

	$(document).on('input change', '.doa-hex-color-picker', function () {
		syncPickerToInput($(this));
	});

	$('.doa-hex-color-input').each(function () {
		updateHexFieldUi($(this));
	});

	$(document).on('change', '.doa-google-font-select', function () {
		var font = $(this).val();
		$('.doa-font-preview')
			.attr('data-font', font)
			.css('font-family', "'" + font + "', sans-serif")
			.text(settings.strings.fontPreviewText || 'The quick brown fox jumps over the lazy dog.');
	});

	$('#doa-replace-color-btn').on('click', function (event) {
		event.preventDefault();

		if (!settings.brandingNonce) {
			return;
		}

		var findColor = normalizeHex($('#doa_branding_color_find').val());
		var replaceColor = normalizeHex($('#doa_branding_color_replace').val());
		var $button = $(this);

		hideError();

		if (!findColor || !replaceColor) {
			showError(settings.strings.invalidColor);
			return;
		}

		if (findColor === replaceColor) {
			showError(settings.strings.sameColor);
			return;
		}

		$button.prop('disabled', true);
		setProgress(0, settings.strings.scanning);

		$.post(settings.ajaxUrl, {
			action: 'doa_branding_replace_start',
			nonce: settings.brandingNonce,
			find: findColor,
			replace: replaceColor
		}).done(function (response) {
			if (!response || !response.success) {
				showError((response && response.data && response.data.message) || settings.strings.replaceFailed);
				hideProgress();
				$button.prop('disabled', false);
				return;
			}

			var jobId = response.data.job_id;
			var total = response.data.total || 0;

			if (!total) {
				setProgress(100, settings.strings.scanning);
			}

			runReplaceJob(jobId, total).done(function () {
				$.post(settings.ajaxUrl, {
					action: 'doa_branding_replace_finish',
					nonce: settings.brandingNonce,
					job_id: jobId
				}).done(function (finishResponse) {
					if (finishResponse && finishResponse.success) {
						setProgress(100, finishResponse.data.message || settings.strings.done.replace('%d', '0'));
						refreshHistory(finishResponse.data.history_html);
					} else {
						showError((finishResponse && finishResponse.data && finishResponse.data.message) || settings.strings.replaceFailed);
					}
				}).fail(function () {
					showError(settings.strings.replaceFailed);
				}).always(function () {
					$button.prop('disabled', false);
				});
			}).fail(function (message) {
				showError(message || settings.strings.replaceFailed);
				hideProgress();
				$button.prop('disabled', false);
			});
		}).fail(function () {
			showError(settings.strings.replaceFailed);
			hideProgress();
			$button.prop('disabled', false);
		});
	});

	$(document).on('click', '.doa-delete-history-entry', function (event) {
		event.preventDefault();

		if (!window.confirm(settings.strings.deleteConfirm)) {
			return;
		}

		var entryId = $(this).data('entry-id');
		var $button = $(this);

		$button.prop('disabled', true);

		$.post(settings.ajaxUrl, {
			action: 'doa_branding_delete_history',
			nonce: settings.brandingNonce,
			entry_id: entryId
		}).done(function (response) {
			if (response && response.success) {
				refreshHistory(response.data.history_html);
			} else {
				window.alert((response && response.data && response.data.message) || settings.strings.replaceFailed);
				$button.prop('disabled', false);
			}
		}).fail(function () {
			window.alert(settings.strings.replaceFailed);
			$button.prop('disabled', false);
		});
	});

	$(document).on('click', '#doa-clear-cache', function (event) {
		event.preventDefault();

		var $button = $(this);
		var $notice = $('#doa-clear-cache-notice');
		var strings = settings.strings || {};

		if (!settings.ajaxUrl || !settings.clearCacheNonce) {
			window.alert('Settings script did not load. Please hard refresh this page (Ctrl+Shift+R) and try again.');
			return;
		}

		$button.prop('disabled', true);
		$notice
			.removeClass('is-success is-error')
			.text(strings.cacheClearing || 'Clearing cache...')
			.prop('hidden', false);

		$.post(settings.ajaxUrl, {
			action: 'doa_clear_cache',
			nonce: settings.clearCacheNonce
		}).done(function (response) {
			if (response && response.success) {
				$notice
					.addClass('is-success')
					.text((response.data && response.data.message) || strings.cacheCleared || 'Cache cleared successfully.');
			} else {
				$notice
					.addClass('is-error')
					.text((response && response.data && response.data.message) || strings.cacheClearFailed || 'Could not clear cache. Please try again.');
			}
		}).fail(function () {
			$notice
				.addClass('is-error')
				.text(strings.cacheClearFailed || 'Could not clear cache. Please try again.');
		}).always(function () {
			$button.prop('disabled', false);
		});
	});
}(jQuery));
