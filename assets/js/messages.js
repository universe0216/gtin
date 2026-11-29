(function () {
	'use strict';

	if (typeof window.MESSAGES_CONFIG === 'undefined') {
		return;
	}

	const config = window.MESSAGES_CONFIG;
	const records = {};

	(config.messages || []).forEach(function (message) {
		records[String(message.id)] = message;
	});

	const addBtn = document.getElementById('messagesAddBtn');
	const form = document.getElementById('messagesEditForm');
	const modalEl = document.getElementById('messagesEditModal');
	const titleEl = document.getElementById('messagesEditModalLabel');
	const idInput = document.getElementById('messagesId');
	const contentInput = document.getElementById('messagesContent');
	const conditionInput = document.getElementById('messagesCondition');
	const alertEl = document.getElementById('messagesFormAlert');
	const saveBtn = document.getElementById('messagesSaveBtn');
	let modal = null;

	function ensureModal() {
		if (modal || typeof mdb === 'undefined' || !modalEl) {
			return modal;
		}

		modal = mdb.Modal.getOrCreateInstance(modalEl);
		return modal;
	}

	function hideAlert() {
		if (!alertEl) {
			return;
		}

		alertEl.className = 'alert d-none';
		alertEl.textContent = '';
	}

	function showAlert(message) {
		if (!alertEl) {
			return;
		}

		alertEl.className = 'alert alert-danger';
		alertEl.textContent = message || '';
	}

	function openEditor(record) {
		hideAlert();

		if (idInput) {
			idInput.value = record ? String(record.id) : '';
		}

		if (contentInput) {
			contentInput.value = record ? record.content : '';
		}

		if (conditionInput) {
			conditionInput.value = record ? (record.condition || '') : '';
		}

		if (titleEl) {
			titleEl.textContent = record ? t('messages_edit') : t('messages_add');
		}

		const instance = ensureModal();

		if (instance) {
			instance.show();
		}

		if (contentInput) {
			contentInput.focus();
		}
	}

	function recordFromRow(button) {
		const id = button.getAttribute('data-id');
		return id ? records[id] : null;
	}

	if (addBtn) {
		addBtn.addEventListener('click', function () {
			openEditor(null);
		});
	}

	document.addEventListener('click', function (event) {
		const editBtn = event.target.closest('.messages-edit-btn');

		if (editBtn) {
			openEditor(recordFromRow(editBtn));
			return;
		}

		const deleteBtn = event.target.closest('.messages-delete-btn');

		if (!deleteBtn) {
			return;
		}

		const id = deleteBtn.getAttribute('data-id');

		if (!id || typeof showConfirm !== 'function') {
			return;
		}

		showConfirm({
			title: t('common_delete'),
			message: t('messages_delete_confirm'),
			confirmLabel: t('common_delete'),
			confirmClass: 'btn btn-danger',
		}).then(function () {
			deleteBtn.disabled = true;

			return fetchApi(config.deleteUrl + '/' + encodeURIComponent(id), { method: 'POST' });
		}).then(function (result) {
			if (!result) {
				return;
			}

			window.location.reload();
		}).catch(function (error) {
			deleteBtn.disabled = false;

			if (typeof isConfirmCancelled === 'function' && isConfirmCancelled(error)) {
				return;
			}

			if (error && error.message) {
				showToast(error.message, 'error');
			}
		});
	});

	if (form) {
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			hideAlert();

			const formData = new FormData();
			formData.append('id', idInput ? idInput.value : '');
			formData.append('content', contentInput ? contentInput.value : '');
			formData.append('condition', conditionInput ? conditionInput.value : '');

			if (saveBtn) {
				saveBtn.disabled = true;
			}

			fetchApi(config.saveUrl, {
				method: 'POST',
				body: formData,
			}).then(function () {
				window.location.reload();
			}).catch(function (error) {
				showAlert(error.message || t('messages_save_failed'));
			}).finally(function () {
				if (saveBtn) {
					saveBtn.disabled = false;
				}
			});
		});
	}
})();
