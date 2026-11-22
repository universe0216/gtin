(function () {
	'use strict';

	const form = document.getElementById('barcodeGeneratorForm');
	const typeInput = document.getElementById('generatorType');
	const aiRow = document.getElementById('generatorAiRow');
	const aiInput = document.getElementById('generatorAi');
	const startInput = document.getElementById('generatorStart');
	const checksumInput = document.getElementById('generatorChecksum');
	const hint = document.getElementById('generatorHint');
	const previewImage = document.getElementById('generatorPreviewImage');
	const previewStatus = document.getElementById('generatorPreviewStatus');

	if (!typeInput || !startInput || !checksumInput) {
		return;
	}

	let previewTimer = 0;
	let previewController = null;
	let previewObjectUrl = '';
	let previewRequestId = 0;

	function gs1CheckDigit(dataDigits) {
		const digits = String(dataDigits);
		let sum = 0;

		for (let index = 0; index < digits.length; index++) {
			const digit = Number(digits.charAt(digits.length - 1 - index));
			sum += digit * (index % 2 === 0 ? 3 : 1);
		}

		return String((10 - (sum % 10)) % 10);
	}

	function selectedLength() {
		const option = typeInput.options[typeInput.selectedIndex];
		return option ? Number(option.getAttribute('data-length') || 0) : 0;
	}

	function isGs1128() {
		return String(typeInput.value || '').toLowerCase().replace(/[\s-]+/g, '') === 'gs1128';
	}

	function clearPreviewImage() {
		if (previewObjectUrl) {
			URL.revokeObjectURL(previewObjectUrl);
			previewObjectUrl = '';
		}

		if (previewImage) {
			previewImage.removeAttribute('src');
			previewImage.alt = '';
			previewImage.hidden = true;
		}
	}

	function cancelPreview() {
		window.clearTimeout(previewTimer);
		previewRequestId++;

		if (previewController) {
			previewController.abort();
			previewController = null;
		}
	}

	function showPreviewStatus(message) {
		if (previewStatus) {
			previewStatus.textContent = message;
		}
	}

	function schedulePreview() {
		window.clearTimeout(previewTimer);
		previewTimer = window.setTimeout(loadPreview, 250);
	}

	function loadPreview() {
		if (!form || !previewImage || !form.getAttribute('data-preview-url')) {
			return;
		}

		const length = selectedLength();
		const body = startInput.value;

		if (!body) {
			cancelPreview();
			clearPreviewImage();
			showPreviewStatus(t('generator_preview_empty'));
			return;
		}

		if (length > 0 && body.length !== length) {
			cancelPreview();
			clearPreviewImage();
			showPreviewStatus(t('generator_preview_incomplete'));
			return;
		}

		const params = new URLSearchParams();
		params.set('barcode_type', typeInput.value);
		params.set('start_number', body);

		if (isGs1128() && aiInput) {
			params.set('gs1_ai', aiInput.value);
		}

		['bar_height', 'bar_width', 'padding_top', 'padding_right', 'padding_bottom', 'padding_left', 'font', 'font_size', 'letter_spacing', 'text_gap', 'scale', 'background', 'barcode_color'].forEach(function (name) {
			const input = form.elements[name];

			if (input) {
				params.set(name, input.value);
			}
		});

		previewController = createAbortableRequest(previewController);
		const requestId = ++previewRequestId;
		showPreviewStatus(t('generator_preview_loading'));

		fetch(form.getAttribute('data-preview-url') + '?' + params.toString(), {
			headers: { Accept: 'image/png, application/json' },
			credentials: 'same-origin',
			signal: previewController.signal,
		}).then(function (response) {
			const contentType = response.headers.get('Content-Type') || '';

			if (response.ok && contentType.indexOf('image/png') !== -1) {
				const barcode = response.headers.get('X-Barcode') || '';
				return response.blob().then(function (blob) {
					return { blob: blob, barcode: barcode };
				});
			}

			return response.json().then(function (data) {
				const error = new Error((data && data.message) || t('generator_preview_failed'));
				throw error;
			});
		}).then(function (result) {
			if (requestId !== previewRequestId) {
				return;
			}

			clearPreviewImage();
			previewObjectUrl = URL.createObjectURL(result.blob);
			previewImage.src = previewObjectUrl;
			previewImage.alt = result.barcode;
			previewImage.hidden = false;
			showPreviewStatus(result.barcode);
		}).catch(function (error) {
			if (error.name === 'AbortError' || requestId !== previewRequestId) {
				return;
			}

			clearPreviewImage();
			showPreviewStatus(error.message || t('generator_preview_failed'));
		});
	}

	function updateForm() {
		const length = selectedLength();
		let body = startInput.value.replace(/\D/g, '');

		if (length > 0 && body.length > length) {
			body = body.slice(0, length);
		} else if (body.length > 48) {
			body = body.slice(0, 48);
		}

		if (startInput.value !== body) {
			startInput.value = body;
		}

		startInput.maxLength = length > 0 ? length : 48;

		if (aiRow) {
			aiRow.classList.toggle('d-none', !isGs1128());
		}

		if (hint) {
			if (isGs1128()) {
				hint.textContent = t('generator_hint_gsrn');
			} else if (length > 0) {
				hint.textContent = t('generator_hint_length', { count: length });
			} else {
				hint.textContent = t('generator_hint_plain');
			}
		}

		checksumInput.value = length > 0 && body.length === length ? gs1CheckDigit(body) : '';
		schedulePreview();
	}

	typeInput.addEventListener('change', updateForm);
	startInput.addEventListener('input', updateForm);

	if (aiInput) {
		aiInput.addEventListener('change', updateForm);
	}

	['bar_height', 'bar_width', 'padding_top', 'padding_right', 'padding_bottom', 'padding_left', 'font', 'font_size', 'letter_spacing', 'text_gap', 'scale', 'background', 'barcode_color'].forEach(function (name) {
		const input = form && form.elements[name];

		if (!input) {
			return;
		}

		input.addEventListener('input', schedulePreview);
		input.addEventListener('change', schedulePreview);
	});

	updateForm();
}());
