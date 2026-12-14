(function () {
	'use strict';

	if (typeof window.PRODUCT_REGISTRATION_CONFIG === 'undefined') {
		return;
	}

	const config = window.PRODUCT_REGISTRATION_CONFIG;
	const baseUrl = config.baseUrl.replace(/\/$/, '');
	const ID_ATTR = 'data-product-registration-id';
	const BARCODE_FIELD_COLUMNS = {
		barcode_1d_type: ['type of 1d barcode'],
		barcode_1d: ['1d barcode'],
		barcode_2d_type: ['type of 2d barcode'],
		barcode_2d: ['2d barcode'],
	};
	const PRODUCT_FIELD_COLUMNS = {
		product_name: ['product name'],
		standard: ['standard'],
		size_of_brand: ['size of brand'],
		package_type: ['package type'],
		brand: ['brand'],
		effective_period: ['perios before expired', 'period before expired'],
		effect: ['effect'],
		usage: ['usage'],
		price: ['price'],
		notes: ['notes', 'description'],
	};
	const PRODUCT_FIELD_LIMITS = {
		product_name: 255,
		standard: 100,
		size_of_brand: 255,
		package_type: 100,
		brand: 255,
		effective_period: 255,
		effect: 65535,
		usage: 65535,
		price: 255,
		notes: 65535,
	};
	const PRODUCT_FIELD_MULTILINE = {
		effect: true,
		usage: true,
		notes: true,
	};
	const BARCODE_1D_TYPES = config.barcode1dTypes || [];
	const BARCODE_2D_TYPES = config.barcode2dTypes || [];

	const uploadForms = document.querySelectorAll('.procedure-upload-form');
	const uploadModalEl = document.getElementById('procedureUploadModal');
	const openUploadBtn = document.getElementById('btnOpenUploadModal');
	const openImportBtn = document.getElementById('btnOpenImportModal');
	const importModalEl = document.getElementById('procedureImportModal');
	const sendModalEl = document.getElementById('procedureSendModal');
	const sendUserList = document.getElementById('procedureSendUserList');
	const sendEmpty = document.getElementById('procedureSendEmpty');
	const sendLoading = document.getElementById('procedureSendLoading');
	const importLoadingEl = document.getElementById('procedureImportLoading');
	const importSearchInput = document.getElementById('procedureImportSearch');
	const tabsWrapper = document.getElementById('procedureTabsWrapper');
	const tabsNav = document.getElementById('procedureTabs');
	const tabsContent = document.getElementById('procedureTabContent');
	const initialUpload = document.getElementById('procedureInitialUpload');
	const tabCount = document.getElementById('procedureTabCount');
	const productModalEl = document.getElementById('procedureProductModal');
	const productModalTitle = document.getElementById('procedureProductModalLabel');
	const productDetailImageGallery = document.getElementById('procedureDetailImageGallery');
	const productDetailInfo = document.getElementById('procedureDetailInfo');
	const productDetailBarcodes = document.getElementById('procedureDetailBarcodes');
	const productDetailFooterMeta = document.getElementById('procedureDetailFooterMeta');
	const productDetailReason = document.getElementById('procedureDetailReason');
	const productDetailPrevBtn = document.getElementById('procedureDetailPrevBtn');
	const productDetailNextBtn = document.getElementById('procedureDetailNextBtn');
	const procedureBarcodeInput = document.getElementById('procedureBarcodeInput');
	const procedureBarcode2dInput = document.getElementById('procedureBarcode2dInput');
	const assignableBarcodeEl = document.getElementById('assignable_barcode');
	const procedureBarcodeFullValue = document.getElementById('procedureBarcodeFullValue');
	const procedureBarcode2dMeta = document.getElementById('procedureBarcode2dMeta');
	const procedureBarcodePreview = document.getElementById('procedureBarcodePreview');
	const procedureBarcodeSvg = document.getElementById('procedureBarcodeSvg');
	const procedureBarcodeEmpty = document.getElementById('procedureBarcodeEmpty');
	const procedureQrCode = document.getElementById('procedureQrCode');
	const procedureQrEmpty = document.getElementById('procedureQrEmpty');
	const procedureDetailTabsEl = document.getElementById('procedureDetailTabs');
	const detailMessageList = document.getElementById('procedureDetailMessageList');
	const detailMessageEmpty = document.getElementById('procedureDetailMessageEmpty');
	const rejectModalEl = document.getElementById('procedureRejectModal');
	const rejectModalMeta = document.getElementById('procedureRejectModalMeta');
	const rejectMessagesWrap = document.getElementById('procedureRejectMessages');
	const rejectMessageList = document.getElementById('procedureRejectMessageList');
	const rejectReasonInput = document.getElementById('procedureRejectReasonInput');
	const rejectReasonError = document.getElementById('procedureRejectReasonError');
	const confirmRejectBtn = document.getElementById('procedureConfirmRejectBtn');
	const productDetailRejectBtn = document.getElementById('procedureDetailRejectBtn');
	const productDetailAcceptBtn = document.getElementById('procedureDetailAcceptBtn');
	const productDetailSaveBtn = document.getElementById('procedureDetailSaveBtn');
	const productDetailCheckAcceptBtn = document.getElementById('procedureDetailCheckAcceptBtn');
	const productDetailResetBtn = document.getElementById('procedureDetailResetBtn');
	const similarSearchInput = document.getElementById('procedureSimilarSearch');
	const similarClearBtn = document.getElementById('procedureSimilarClearBtn');
	const similarSearchBtn = document.getElementById('procedureSimilarSearchBtn');
	const similarOrgLabel = document.getElementById('procedureSimilarOrg');

	let importModal;
	let productModal;
	let rejectModal;
	let importGrid = null;
	let similarGrid = null;
	let similarGridBound = false;
	let similarReloadPending = false;
	let similarQuery = '';
	let similarMode = 'search';
	let productImageViewer = null;
	let productQrCodeInstance = null;
	let barcode1dPreviewToken = 0;
	let barcode2dRenderToken = 0;
	let barcodeTypingTimer = null;

	// Per-tab data + grids; the grid is the single source of truth for the
	// visible rows, while tabData keeps the columns/meta/barcodes for each tab.
	const tabData = new Map();
	const tabGrids = new Map();

	// The product currently shown in the detail modal: { regId, rowIndex }.
	let activeDetail = null;

	// ---------------------------------------------------------- status helpers

	const itemStatuses = Array.isArray(config.itemStatuses)
		? config.itemStatuses
		: ['pending', 'approved', 'rejected', 'warning'];

	function normalizeItemStatus(itemStatus) {
		const status = String(itemStatus || 'pending').toLowerCase();
		return itemStatuses.indexOf(status) >= 0 ? status : 'pending';
	}

	function statusIconRenderer(row, columnfield, value, defaultHtml, columnSettings, rowdata) {
		const status = normalizeItemStatus(value);
		let icon = '';

		if (status === 'rejected') {
			icon = '<i class="fas fa-times procedure-item-status-icon procedure-item-status-icon-rejected" aria-label="' + t('reg_rejected') + '"></i>';
		} else if (status === 'approved') {
			icon = '<i class="fas fa-check procedure-item-status-icon procedure-item-status-icon-approved" aria-label="' + t('reg_approved') + '"></i>';
		} else if (status === 'warning') {
			const label = (rowdata && rowdata.message) ? rowdata.message : t('reg_similar_warning');
			icon = '<i class="fas fa-exclamation-triangle procedure-item-status-icon procedure-item-status-icon-warning" title="' + escapeAttr(label) + '" aria-label="' + escapeAttr(label) + '"></i>';
		}

		return '<div style="text-align:center;margin-top:6px;">' + icon + '</div>';
	}

	function rowStateClass(row, columnfield, value, rowdata) {
		const status = normalizeItemStatus(rowdata.item_status);

		if (status === 'rejected') {
			return 'procedure-grid-row-rejected';
		}

		if (status === 'approved') {
			return 'procedure-grid-row-approved';
		}

		if (status === 'warning') {
			return 'procedure-grid-row-warning';
		}

		return '';
	}

	function normalizeColumnName(column) {
		return String(column || '').trim().toLowerCase().replace(/\s+/g, ' ');
	}

	function findColumnIndex(columns, names) {
		if (!Array.isArray(columns) || !Array.isArray(names)) {
			return -1;
		}

		const wanted = names.map(normalizeColumnName);

		for (let nameIndex = 0; nameIndex < wanted.length; nameIndex++) {
			for (let i = 0; i < columns.length; i++) {
				if (normalizeColumnName(columns[i]) === wanted[nameIndex]) {
					return i;
				}
			}
		}

		return -1;
	}

	function fieldForColumn(column, fieldMap) {
		const name = normalizeColumnName(column);
		const fields = Object.keys(fieldMap);

		for (let i = 0; i < fields.length; i++) {
			const aliases = fieldMap[fields[i]];

			for (let aliasIndex = 0; aliasIndex < aliases.length; aliasIndex++) {
				if (name === aliases[aliasIndex]) {
					return fields[i];
				}
			}
		}

		return '';
	}

	function barcodeFieldForColumn(column) {
		return fieldForColumn(column, BARCODE_FIELD_COLUMNS);
	}

	function productFieldForColumn(column) {
		return fieldForColumn(column, PRODUCT_FIELD_COLUMNS);
	}

	function fieldColumnAliases(field) {
		return BARCODE_FIELD_COLUMNS[field] || PRODUCT_FIELD_COLUMNS[field] || [];
	}

	function getBarcodeCellIndex(columns) {
		return findColumnIndex(columns, ['1d barcode', 'barcode']);
	}

	// --------------------------------------------------------------- tab grids

	function registerTabData(tab, context) {
		if (tab && tab.product_registration_id !== undefined) {
			if ((context && context.imported) || tab.imported) {
				tab.imported = true;
			}

			tabData.set(String(tab.product_registration_id), tab);
		}
	}

	function paneFor(registrationId) {
		return tabsContent
			? tabsContent.querySelector('.tab-pane[' + ID_ATTR + '="' + registrationId + '"]')
			: null;
	}

	function buildGridRowObject(tab, row, index) {
		const obj = {
			id: row.id,
			item_status: normalizeItemStatus(row.item_status || row.status || 'pending'),
			message: row.message || '',
			__num: index + 1,
			product_procedure_number: row.product_procedure_number,
		};

		(row.cells || []).forEach(function (cell, cellIndex) {
			obj['c' + cellIndex] = cell;
		});

		return obj;
	}

	function buildGrid(tab, container) {
		const regId = String(tab.product_registration_id);

		const columns = [
			{
				text: '', datafield: 'item_status', width: 44, pinned: true, sortable: false,
				filterable: false, cellsrenderer: statusIconRenderer, cellclassname: rowStateClass,
			},
			{
				text: '#', datafield: '__num', width: 56, pinned: true, sortable: false,
				filterable: false, align: 'center', cellsalign: 'center', cellclassname: rowStateClass,
			},
		];

		const datafields = [
			{ name: 'id', type: 'number' },
			{ name: 'item_status', type: 'string' },
			{ name: 'message', type: 'string' },
			{ name: '__num', type: 'number' },
			{ name: 'product_procedure_number', type: 'string' },
		];

		const spreadsheetColumns = tab.columns || [];
		// Pin by header alias when the name ma
		// tches, otherwise by column index.
		const pinnedColumns = [
			{ index: 1, aliases: ['process_number', 'process number', 'c_code', 'c code', 'global_id', 'global id'] },
			{ index: 4, aliases: ['product name'] },
			{ index: 5, aliases: ['standard'] }
		];
		const fixedIndexes = [];
		const pinnedLookup = {};

		pinnedColumns.forEach(function (pin) {
			const aliasIndex = findColumnIndex(spreadsheetColumns, pin.aliases || []);
			const index = aliasIndex >= 0 ? aliasIndex : pin.index;

			if (typeof index !== 'number' || index < 0 || index >= spreadsheetColumns.length || pinnedLookup[index]) {
				return;
			}

			pinnedLookup[index] = true;
			fixedIndexes.push(index);
		});

		const scrollingIndexes = [];

		spreadsheetColumns.forEach(function (column, index) {
			datafields.push({ name: 'c' + index, type: 'string' });

			if (!pinnedLookup[index] && !isSpreadsheetNumberColumn(column)) {
				scrollingIndexes.push(index);
			}
		});

		function pushSpreadsheetColumn(index, pinned) {
			if (isSpreadsheetNumberColumn(spreadsheetColumns[index])) {
				return;
			}

			columns.push({
				text: spreadsheetColumnLabel(spreadsheetColumns[index], index),
				datafield: 'c' + index,
				pinned: pinned,
				width: pinned ? 200 : 160,
				cellclassname: rowStateClass,
			});
		}

		fixedIndexes.forEach(function (index) {
			pushSpreadsheetColumn(index, true);
		});
		scrollingIndexes.forEach(function (index) {
			pushSpreadsheetColumn(index, false);
		});

		const data = (tab.rows || []).map(function (row, index) {
			return buildGridRowObject(tab, row, index);
		});

		const grid = JqxGrid.local(container, {
			id: 'id',
			data: data,
			datafields: datafields,
			columns: columns,
			sortable: false,
			selectionmode: 'singlerow',
			pageable: true,
			pagesize: 50,
			pagesizeoptions: ['50', '100', '200'],
			height: Math.max(360, window.innerHeight - 300),
			emptyMessage: t('reg_no_products'),
		});

		if (grid) {
			grid.$el.on('rowdoubleclick', function (event) {
				openProductDetailModal(regId, event.args.rowindex);
			});
		}

		return grid;
	}

	function ensureGrid(registrationId) {
		const key = String(registrationId);
		const pane = paneFor(key);

		if (!pane) {
			return;
		}

		const container = pane.querySelector('.product-registration-grid');

		if (!container) {
			return;
		}

		if (container.getAttribute('data-grid-ready') === '1') {
			const existing = tabGrids.get(key);
			if (existing) {
				existing.render();
			}
			return;
		}

		if (!container.offsetParent) {
			return;
		}

		const tab = tabData.get(key);

		if (!tab) {
			return;
		}

		const grid = buildGrid(tab, container);

		if (grid) {
			tabGrids.set(key, grid);
			container.setAttribute('data-grid-ready', '1');
		}
	}

	function refreshGridRow(regId, rowIndex) {
		const key = String(regId);
		const grid = tabGrids.get(key);
		const tab = tabData.get(key);

		if (!grid || !tab) {
			return;
		}

		const row = tab.rows[rowIndex];

		if (!row) {
			return;
		}

		grid.$el.jqxGrid('updaterow', row.id, buildGridRowObject(tab, row, rowIndex));
	}

	function activeRegistrationId() {
		const activePane = tabsContent ? tabsContent.querySelector('.tab-pane.active') : null;
		return activePane ? activePane.getAttribute(ID_ATTR) : null;
	}

	// ----------------------------------------------------------- detail modal

	function rowFactoryName(tab, row) {
		const columns = (tab && tab.columns) || [];
		const cells = (row && row.cells) || [];
		const index = findColumnIndex(columns, ['factory name']);

		if (index >= 0 && String(cells[index] || '').trim()) {
			return String(cells[index]).trim();
		}

		if (String(cells[22] || '').trim()) {
			return String(cells[22]).trim();
		}

		return tab && tab.organization_name ? String(tab.organization_name).trim() : '';
	}

	function rowGs1Prefix(tab, factoryName) {
		const prefixes = (tab && tab.factory_prefixes) || {};
		const name = String(factoryName || '').trim();

		if (!name) {
			return '';
		}

		if (prefixes[name]) {
			return String(prefixes[name]);
		}

		const match = Object.keys(prefixes).find(function (key) {
			return key.toLowerCase() === name.toLowerCase();
		});

		return match ? String(prefixes[match] || '') : '';
	}

	function buildRowPayload(tab, row, index) {
		const factoryName = rowFactoryName(tab, row);

		return {
			id: row.id,
			row_index: index + 1,
			product_procedure_number: row.product_procedure_number,
			cells: row.cells || [],
			columns: tab.columns || [],
			image_urls: row.image_urls || [],
			procedure_number: tab.procedure_number,
			organization_name: tab.organization_name,
			factory_name: factoryName,
			gs1_prefix: rowGs1Prefix(tab, factoryName),
			file_name: tab.file_name,
			processor_name: tab.processor_name || '',
			status: tab.status || 'uploaded',
			imported: !!tab.imported,
			item_status: normalizeItemStatus(row.item_status || row.status || 'pending'),
			rejection_reason: row.message || '',
			created_at: tab.created_at || '',
		};
	}

	function getActiveTab() {
		return activeDetail ? tabData.get(String(activeDetail.regId)) : null;
	}

	function getActiveRow() {
		const tab = getActiveTab();
		return tab && activeDetail ? tab.rows[activeDetail.rowIndex] : null;
	}

	function activeRowCount() {
		const tab = getActiveTab();
		return tab ? (tab.rows || []).length : 0;
	}

	function activeItemStatus() {
		const row = getActiveRow();
		return row ? normalizeItemStatus(row.item_status || row.status) : '';
	}

	function isActiveRowPending() {
		return activeItemStatus() === 'pending';
	}

	function registrationCanEdit(tab) {
		if (!tab) {
			return false;
		}

		if (tab.imported) {
			return true;
		}

		return String(tab.status || '').toLowerCase() !== 'completed';
	}

	function canReviewActiveRow() {
		const tab = getActiveTab();

		if (!registrationCanEdit(tab)) {
			return false;
		}

		const status = activeItemStatus();
		return status === 'pending' || status === 'approved' || status === 'warning';
	}

	function canAcceptActiveRow() {
		const tab = getActiveTab();

		if (!registrationCanEdit(tab)) {
			return false;
		}

		return canReviewActiveRow() || activeItemStatus() === 'rejected';
	}

	function selectGridRow(regId, rowIndex) {
		const grid = tabGrids.get(String(regId));

		if (!grid) {
			return;
		}

		grid.$el.jqxGrid('clearselection');
		grid.$el.jqxGrid('selectrow', rowIndex);
		grid.$el.jqxGrid('ensurerowvisible', rowIndex);
	}

	function clearActiveDetail() {
		if (activeDetail) {
			const grid = tabGrids.get(String(activeDetail.regId));
			if (grid) {
				grid.$el.jqxGrid('clearselection');
			}
			activeDetail = null;
		}

		updateDetailNavButtons();
	}

	function canResetActiveRow() {
		const tab = getActiveTab();

		return !!(registrationCanEdit(tab) && activeDetail);
	}

	function updateReviewButtonState() {
		const rejectable = canReviewActiveRow();
		const acceptable = canAcceptActiveRow();
		const resettable = canResetActiveRow();

		if (productDetailRejectBtn) {
			productDetailRejectBtn.disabled = !rejectable;
			productDetailRejectBtn.classList.toggle('d-none', !rejectable);
		}

		if (productDetailAcceptBtn) {
			productDetailAcceptBtn.disabled = !acceptable;
			productDetailAcceptBtn.classList.toggle('d-none', !acceptable);
		}

		if (productDetailSaveBtn) {
			productDetailSaveBtn.disabled = !acceptable;
			productDetailSaveBtn.classList.toggle('d-none', !acceptable);
		}

		if (productDetailCheckAcceptBtn) {
			productDetailCheckAcceptBtn.disabled = !acceptable || productDetailCheckAcceptBtn.getAttribute('data-running') === '1';
			productDetailCheckAcceptBtn.classList.toggle('d-none', !acceptable);
		}

		if (productDetailResetBtn) {
			productDetailResetBtn.disabled = !resettable;
			productDetailResetBtn.classList.toggle('d-none', !resettable);
		}
	}

	function updateDetailNavButtons() {
		const count = activeRowCount();
		const currentIndex = activeDetail ? activeDetail.rowIndex : -1;

		if (productDetailPrevBtn) {
			productDetailPrevBtn.disabled = currentIndex <= 0;
		}

		if (productDetailNextBtn) {
			productDetailNextBtn.disabled = currentIndex < 0 || currentIndex >= count - 1;
		}

		updateReviewButtonState();

		if (productDetailFooterMeta) {
			productDetailFooterMeta.textContent = currentIndex >= 0
				? t('reg_row_position', { current: currentIndex + 1, count: count })
				: '';
		}

		if (!activeDetail) {
			updateDetailReason(null);
		}
	}

	function getAssignableBarcode(regId, rowIndex) {
		const tab = tabData.get(String(regId));
		const barcodes = tab && tab.available_barcodes ? tab.available_barcodes : [];

		if (rowIndex < 0 || rowIndex >= barcodes.length) {
			return null;
		}

		return barcodes[rowIndex];
	}

	function updateAssignableBarcodeDisplay() {
		if (!assignableBarcodeEl) {
			return;
		}

		if (!activeDetail || !isActiveRowPending()) {
			assignableBarcodeEl.textContent = '';
			return;
		}

		const assignable = getAssignableBarcode(activeDetail.regId, activeDetail.rowIndex);

		if (!assignable || !assignable.ean13) {
			assignableBarcodeEl.innerHTML = '<span class="text-muted">' + t('reg_barcode_none') + '</span>';
			return;
		}

		assignableBarcodeEl.innerHTML =
			'EAN-13 to assign: <strong class="procedure-assignable-barcode-value">' +
			escapeHtml(assignable.ean13) +
			'</strong>';
	}

	function openProductDetailModal(regId, rowIndex) {
		const tab = tabData.get(String(regId));

		if (!productModal || !tab) {
			return;
		}

		const row = tab.rows[rowIndex];

		if (!row) {
			return;
		}

		flushBarcodeFieldSaves();
		cancelBarcodeTyping();

		activeDetail = { regId: String(regId), rowIndex: rowIndex };
		selectGridRow(regId, rowIndex);

		const payload = buildRowPayload(tab, row, rowIndex);

		renderModalHeader(payload);
		renderDetailImages(payload.image_urls || []);
		renderDetailInfo(payload);

		syncBarcodeTabFromFields();

		updateAssignableBarcodeDisplay();
		updateDetailNavButtons();
		refreshSimilarSearch();
		loadAvailableEan();

		const imageTabBtn = document.getElementById('procedureDetailTabImageBtn');

		if (imageTabBtn && typeof mdb !== 'undefined') {
			mdb.Tab.getOrCreateInstance(imageTabBtn).show();
		}

		productModal.show();
	}

	function detailRowIsCompleted() {
		const status = activeItemStatus();
		return status === 'approved' || status === 'rejected';
	}

	function navigateDetailRow(direction) {
		if (!activeDetail) {
			return;
		}

		const regId = activeDetail.regId;
		const nextIndex = activeDetail.rowIndex + direction;

		if (nextIndex < 0 || nextIndex >= activeRowCount()) {
			return;
		}

		const move = function () {
			openProductDetailModal(regId, nextIndex);
		};

		if (detailRowIsCompleted()) {
			move();
			return;
		}

		showConfirm({
			title: t('reg_move_incomplete_title'),
			message: t('reg_move_incomplete'),
			confirmLabel: t('common_confirm'),
			confirmClass: 'btn btn-primary',
		}).then(move).catch(function (error) {
			if (!window.isConfirmCancelled(error)) {
				throw error;
			}
		});
	}

	function advanceToNextRowAfterReview() {
		if (!activeDetail) {
			return;
		}

		const regId = activeDetail.regId;
		const nextIndex = activeDetail.rowIndex + 1;
		const count = activeRowCount();

		clearActiveDetail();

		if (nextIndex < count) {
			openProductDetailModal(regId, nextIndex);
			return;
		}

		if (productModal) {
			productModal.hide();
		}
	}

	// --------------------------------------------------------- accept / reject

	function markRowRejected(regId, rowIndex, reason) {
		const tab = tabData.get(String(regId));

		if (!tab || !tab.rows[rowIndex]) {
			return;
		}

		tab.rows[rowIndex].item_status = 'rejected';
		tab.rows[rowIndex].message = reason;
		refreshGridRow(regId, rowIndex);
		syncModalHeaderForRow(regId, rowIndex);
	}

	function markRowPending(regId, rowIndex) {
		const tab = tabData.get(String(regId));

		if (!tab || !tab.rows[rowIndex]) {
			return;
		}

		tab.rows[rowIndex].item_status = 'pending';
		tab.rows[rowIndex].message = '';
		refreshGridRow(regId, rowIndex);
		syncModalHeaderForRow(regId, rowIndex);
		updateAssignableBarcodeDisplay();
		updateReviewButtonState();
	}

	function markRowAccepted(regId, rowIndex) {
		const tab = tabData.get(String(regId));

		if (!tab || !tab.rows[rowIndex]) {
			return;
		}

		tab.rows[rowIndex].item_status = 'approved';
		tab.rows[rowIndex].message = '';
		refreshGridRow(regId, rowIndex);
		syncModalHeaderForRow(regId, rowIndex);
	}

	function markRowWarning(regId, rowIndex, message) {
		const tab = tabData.get(String(regId));

		if (!tab || !tab.rows[rowIndex]) {
			return;
		}

		tab.rows[rowIndex].item_status = 'warning';
		tab.rows[rowIndex].message = message || t('reg_similar_warning');
		refreshGridRow(regId, rowIndex);
		syncModalHeaderForRow(regId, rowIndex);
	}

	function updateRowBarcodeCell(regId, rowIndex, ean13) {
		const tab = tabData.get(String(regId));
		const barcodeValue = String(ean13 || '').replace(/\D/g, '');

		if (!tab || !tab.rows[rowIndex] || !barcodeValue) {
			return;
		}

		const cellIndex = getBarcodeCellIndex(tab.columns || []);

		if (cellIndex < 0) {
			return;
		}

		const cells = (tab.rows[rowIndex].cells || []).slice();

		while (cells.length <= cellIndex) {
			cells.push('');
		}

		cells[cellIndex] = barcodeValue;
		tab.rows[rowIndex].cells = cells;
		refreshGridRow(regId, rowIndex);

		const input = barcodeFieldInput('barcode_1d');

		if (input && String(input.getAttribute('data-item-id')) === String(tab.rows[rowIndex].id)) {
			input.value = barcodeValue;
			input.setAttribute('data-saved-value', barcodeValue);
		}
	}

	function normalizeBarcodeType(type) {
		return String(type || '').toLowerCase().replace(/[\s-]+/g, '');
	}

	function gs1CheckDigit(dataDigits) {
		const digits = String(dataDigits);
		let sum = 0;

		for (let i = 0; i < digits.length; i++) {
			const digit = parseInt(digits.charAt(digits.length - 1 - i), 10);
			sum += digit * (i % 2 === 0 ? 3 : 1);
		}

		return String((10 - (sum % 10)) % 10);
	}

	function gs1CheckValid(value) {
		if (!/^\d{2,}$/.test(value)) {
			return false;
		}

		return gs1CheckDigit(value.slice(0, -1)) === value.charAt(value.length - 1);
	}

	function upcEValid(value) {
		if (!/^[01]\d{7}$/.test(value)) {
			return false;
		}

		const numberSystem = value.charAt(0);
		const body = value.slice(1, 7);
		const check = value.charAt(7);
		const last = body.charAt(5);
		let manufacturer;
		let product;

		if (last === '0' || last === '1' || last === '2') {
			manufacturer = body.slice(0, 2) + last + '00';
			product = '00' + body.slice(2, 5);
		} else if (last === '3') {
			manufacturer = body.slice(0, 3) + '00';
			product = '000' + body.slice(3, 5);
		} else if (last === '4') {
			manufacturer = body.slice(0, 4) + '0';
			product = '0000' + body.charAt(4);
		} else {
			manufacturer = body.slice(0, 5);
			product = '0000' + last;
		}

		return gs1CheckDigit(numberSystem + manufacturer + product) === check;
	}

	function barcode1dMatches(typeKey, value) {
		switch (typeKey) {
			case 'ean13':
				return /^\d{13}$/.test(value) && gs1CheckValid(value);
			case 'ean8':
				return /^\d{8}$/.test(value) && gs1CheckValid(value);
			case 'upca':
				return /^\d{12}$/.test(value) && gs1CheckValid(value);
			case 'upce':
				return upcEValid(value);
			case 'itf14':
				return /^\d{14}$/.test(value) && gs1CheckValid(value);
			case 'gs1128':
				return /^(\(\d{2,4}\)[^\s()]{1,90})+$/.test(value) || /^\d{4,48}$/.test(value);
			case 'code128':
				return /^[\x20-\x7E]{1,80}$/.test(value) && value.trim() !== '';
			case 'code39':
				return /^[0-9A-Z\-. $\/+%]{1,80}$/.test(value) && value.trim() !== '';
			default:
				return false;
		}
	}

	function barcode1dProblem(type, value) {
		if (!value) {
			return { code: 'empty' };
		}

		const typeKey = normalizeBarcodeType(type);

		if (!typeKey) {
			return { code: 'type' };
		}

		if (!barcode1dMatches(typeKey, value)) {
			return { code: 'format', type: type, typeKey: typeKey };
		}

		return null;
	}

	function barcodeFieldInput(field) {
		const selector = '[data-barcode-field="' + field + '"]';

		if (productDetailBarcodes) {
			const input = productDetailBarcodes.querySelector(selector);

			if (input) {
				return input;
			}
		}

		return productDetailInfo ? productDetailInfo.querySelector(selector) : null;
	}

	function barcodeAcceptMessage(problem) {
		if (!problem || problem.code === 'empty') {
			return t('reg_barcode_1d_required');
		}

		if (problem.code === 'type') {
			return t('reg_barcode_1d_type_required');
		}

		const hintKeys = {
			ean13: 'reg_barcode_hint_ean13',
			ean8: 'reg_barcode_hint_ean8',
			upca: 'reg_barcode_hint_upca',
			upce: 'reg_barcode_hint_upce',
			itf14: 'reg_barcode_hint_itf14',
			gs1128: 'reg_barcode_hint_gs1128',
			code128: 'reg_barcode_hint_code128',
			code39: 'reg_barcode_hint_code39',
		};

		return t('reg_barcode_1d_format', {
			type: problem.type,
			hint: t(hintKeys[problem.typeKey] || 'reg_barcode_hint_unknown'),
		});
	}

	function clearBarcodeFieldInvalid() {
		[productDetailBarcodes, productDetailInfo].forEach(function (root) {
			if (!root) {
				return;
			}

			root.querySelectorAll('.is-invalid').forEach(function (input) {
				input.classList.remove('is-invalid');
			});
		});
	}

	function rejectAcceptBarcode(problem) {
		clearBarcodeFieldInvalid();

		const field = problem && problem.code === 'type' ? 'barcode_1d_type' : 'barcode_1d';
		const input = barcodeFieldInput(field);

		if (input) {
			input.classList.add('is-invalid');
		}

		const notify = window.showAlert
			? showAlert({ message: barcodeAcceptMessage(problem), variant: 'danger' })
			: Promise.resolve(window.alert(barcodeAcceptMessage(problem)));

		notify.then(function () {
			if (input) {
				input.focus();
			}
		});
	}

	function clearOpenBarcodeFields(regId, itemId) {
		Object.keys(BARCODE_FIELD_COLUMNS).forEach(function (field) {
			const key = String(itemId) + ':' + field;
			clearTimeout(barcodeSaveTimers.get(key));
			barcodeSaveTimers.delete(key);
			applyBarcodeFieldLocally(regId, itemId, field, '');

			const input = barcodeFieldInput(field);

			if (input && input.getAttribute('data-item-id') === String(itemId)) {
				input.value = '';
				input.setAttribute('data-saved-value', '');
				input.classList.remove('is-invalid');
			}
		});

		if (procedureBarcodeInput) {
			procedureBarcodeInput.value = '';
		}

		if (procedureBarcode2dInput) {
			procedureBarcode2dInput.value = '';
		}

		renderBarcodePreviews();
	}

	function resetProduct() {
		if (!activeDetail || !canResetActiveRow()) {
			return;
		}

		const regId = activeDetail.regId;
		const rowIndex = activeDetail.rowIndex;
		const row = getActiveRow();
		const itemId = row ? row.id : null;

		if (!itemId) {
			showToast(t('reg_reset_failed'), 'error');
			return;
		}

		showConfirm({
			title: t('common_reset'),
			message: t('reg_reset_confirm'),
			confirmLabel: t('common_reset'),
			confirmClass: 'btn btn-warning',
		}).then(function () {
			if (productDetailResetBtn) {
				productDetailResetBtn.disabled = true;
			}

			barcodeSaveQueue = barcodeSaveQueue.then(function () {
				return fetchApi(baseUrl + '/reset_item/' + itemId, { method: 'POST' });
			}).then(function (result) {
				clearOpenBarcodeFields(regId, itemId);
				markRowPending(regId, rowIndex);
				setRegistrationStatus(regId, result.data && result.data.registration_status);
				showToast(result.message || t('reg_reset_success'), 'success');
			}).catch(function (error) {
				showToast(error.message || t('reg_reset_failed'), 'error');
			}).finally(function () {
				updateReviewButtonState();
			});
		}).catch(function (error) {
			if (isConfirmCancelled(error)) {
				return;
			}

			showToast(error.message || t('reg_reset_failed'), 'error');
		});
	}

	function acceptProduct() {
		if (!activeDetail || !canAcceptActiveRow()) {
			return;
		}

		const regId = activeDetail.regId;
		const rowIndex = activeDetail.rowIndex;
		const row = getActiveRow();
		const itemId = row ? row.id : null;

		if (!itemId) {
			showToast(t('reg_unable_accept'), 'error');
			return;
		}

		const barcodeType = (barcodeFieldInput('barcode_1d_type') || { value: '' }).value.trim();
		const barcodeValue = (barcodeFieldInput('barcode_1d') || { value: '' }).value.trim();
		const problem = barcode1dProblem(barcodeType, barcodeValue);

		if (problem) {
			rejectAcceptBarcode(problem);
			return;
		}

		clearBarcodeFieldInvalid();

		if (productDetailSaveBtn) {
			productDetailSaveBtn.disabled = true;
		}

		const assignable = getAssignableBarcode(regId, rowIndex);
		const barcode2dType = (barcodeFieldInput('barcode_2d_type') || { value: '' }).value.trim();
		const barcode2dValue = (barcodeFieldInput('barcode_2d') || { value: '' }).value.trim();
		const formData = new FormData();
		formData.append('barcode_1d_type', barcodeType);
		formData.append('barcode_1d', barcodeValue);
		formData.append('barcode_2d_type', barcode2dType);
		formData.append('barcode_2d', barcode2dValue);

		if (assignable && assignable.ean13) {
			formData.append('barcode', assignable.ean13);
		}

		['barcode_1d_type', 'barcode_1d', 'barcode_2d_type', 'barcode_2d'].forEach(function (field) {
			const key = String(itemId) + ':' + field;
			clearTimeout(barcodeSaveTimers.get(key));
			barcodeSaveTimers.delete(key);
			applyBarcodeFieldLocally(
				regId,
				itemId,
				field,
				field === 'barcode_1d' ? barcodeValue : (field === 'barcode_2d' ? barcode2dValue : (field === 'barcode_2d_type' ? barcode2dType : barcodeType))
			);
		});

		barcodeSaveQueue = barcodeSaveQueue.then(function () {
			return fetchApi(baseUrl + '/accept_item/' + itemId, {
				method: 'POST',
				body: formData,
			});
		})
			.then(function (result) {
				['barcode_1d_type', 'barcode_1d', 'barcode_2d_type', 'barcode_2d'].forEach(function (field) {
					const input = barcodeFieldInput(field);

					if (input && String(input.getAttribute('data-item-id')) === String(itemId)) {
						input.setAttribute('data-saved-value', input.value.trim());
					}
				});

				markRowAccepted(regId, rowIndex);
				setRegistrationStatus(regId, result.data && result.data.registration_status);
				syncBarcodeTabFromFields();
				showToast(result.message, 'success');
			})
			.catch(function (error) {
				const message = error.message || t('reg_accept_failed');

				if (error.response && error.response.status === 422) {
					showAlert({ message: message, variant: 'danger' });
				} else {
					showToast(message, 'error');
				}
			})
			.finally(function () {
				updateReviewButtonState();
			});
	}

	function selectedBarcodeDecision() {
		const rejectBtn = productDetailBarcodes
			? productDetailBarcodes.querySelector('[data-decision="reject"]')
			: null;

		return rejectBtn && rejectBtn.getAttribute('aria-pressed') === 'true' ? 'reject' : 'accept';
	}

	function saveRejectedDetail() {
		if (!activeDetail || !canAcceptActiveRow()) {
			return;
		}

		const regId = activeDetail.regId;
		const rowIndex = activeDetail.rowIndex;
		const row = getActiveRow();
		const itemId = row ? row.id : null;

		if (!itemId) {
			showToast(t('reg_unable_reject'), 'error');
			return;
		}

		const input = document.getElementById('procedureBarcodeRejectReason');
		const reason = input ? input.value.trim() : '';

		if (!reason) {
			if (input) {
				input.classList.add('is-invalid');
				input.focus();
			}

			showToast(t('reg_reject_reason_required'), 'error');
			return;
		}

		if (input) {
			input.classList.remove('is-invalid');
		}

		if (productDetailSaveBtn) {
			productDetailSaveBtn.disabled = true;
		}

		const formData = new FormData();
		formData.append('reason', reason);

		fetchApi(baseUrl + '/reject_item/' + itemId, {
			method: 'POST',
			body: formData,
		}).then(function (result) {
			const reasonText = result.data && result.data.message ? result.data.message : reason;

			markRowRejected(regId, rowIndex, reasonText);
			setRegistrationStatus(regId, result.data && result.data.registration_status);
			showToast(result.message, 'success');
		}).catch(function (error) {
			showToast(error.message || t('reg_reject_failed'), 'error');
		}).finally(function () {
			updateReviewButtonState();
		});
	}

	function saveDetail() {
		if (selectedBarcodeDecision() === 'reject') {
			saveRejectedDetail();
			return;
		}

		acceptProduct();
	}

	function openRejectModal() {
		const modal = ensureRejectModal();

		if (!modal || !activeDetail || !canReviewActiveRow()) {
			return;
		}

		const row = getActiveRow();
		const productLabel = row
			? (row.product_procedure_number || 'Product #' + (activeDetail.rowIndex + 1))
			: 'this product';

		if (rejectModalMeta) {
			rejectModalMeta.textContent = t('reg_reject_meta', { product: productLabel });
		}

		resetRejectModal();
		loadRejectMessages();

		const draftReason = document.getElementById('procedureBarcodeRejectReason');

		if (rejectReasonInput && draftReason && draftReason.value.trim()) {
			rejectReasonInput.value = draftReason.value;
		}
		modal.show();

		if (rejectReasonInput) {
			rejectReasonInput.focus();
		}
	}

	function confirmRejectProduct() {
		if (!activeDetail) {
			return;
		}

		const reason = rejectReasonInput ? rejectReasonInput.value.trim() : '';

		if (!reason) {
			if (rejectReasonError) {
				rejectReasonError.classList.remove('d-none');
			}

			if (rejectReasonInput) {
				rejectReasonInput.focus();
			}

			return;
		}

		if (rejectReasonError) {
			rejectReasonError.classList.add('d-none');
		}

		const regId = activeDetail.regId;
		const rowIndex = activeDetail.rowIndex;
		const row = getActiveRow();
		const itemId = row ? row.id : null;

		if (!itemId) {
			showToast(t('reg_unable_reject'), 'error');
			return;
		}

		if (confirmRejectBtn) {
			confirmRejectBtn.disabled = true;
		}

		const formData = new FormData();
		formData.append('reason', reason);

		fetchApi(baseUrl + '/reject_item/' + itemId, {
			method: 'POST',
			body: formData,
		})
			.then(function (result) {
				const reasonText = result.data && result.data.message ? result.data.message : reason;

				if (rejectModal) {
					rejectModal.hide();
				}

				markRowRejected(regId, rowIndex, reasonText);
				setRegistrationStatus(regId, result.data && result.data.registration_status);
				advanceToNextRowAfterReview();
				showToast(result.message, 'success');
			})
			.catch(function (error) {
				showToast(error.message || t('reg_reject_failed'), 'error');
			})
			.finally(function () {
				if (confirmRejectBtn) {
					confirmRejectBtn.disabled = false;
				}
			});
	}

	// ------------------------------------------------------- detail modal init

	function initProductModal() {
		if (typeof mdb === 'undefined' || !productModalEl) {
			return;
		}

		productModal = mdb.Modal.getOrCreateInstance(productModalEl);
		productModalEl.addEventListener('hidden.mdb.modal', function () {
			flushBarcodeFieldSaves();
			cancelBarcodeTyping();
			clearActiveDetail();
		});
		initDetailTabs();
	}

	function ensureRejectModal() {
		if (rejectModal || typeof mdb === 'undefined' || !rejectModalEl) {
			return rejectModal;
		}

		rejectModal = mdb.Modal.getOrCreateInstance(rejectModalEl);
		rejectModalEl.addEventListener('hidden.mdb.modal', resetRejectModal);
		return rejectModal;
	}

	function rejectProductFields() {
		return {
			name: selectedProductName(),
			standard_number: selectedCell(['standard']),
			brand: selectedCell(['brand']),
			size_of_brand: selectedCell(['size of brand']),
			package_type: selectedCell(['package type']),
			effective_period: selectedCell(['perios before expired', 'period before expired']),
			effect: selectedCell(['effect']),
			usage: selectedCell(['usage']),
			price: selectedCell(['price']),
			factory_name: selectedFactoryName(),
			description: selectedCell(['notes', 'description']),
			barcode_1d: selectedCell(['1d barcode', 'barcode']),
			barcode_1d_type: selectedCell(['type of 1d barcode']),
			barcode_2d: selectedCell(['2d barcode']),
			barcode_2d_type: selectedCell(['type of 2d barcode']),
			request_org: selectedCell(['requet_org']),
		};
	}

	let rejectMessageRequest = 0;

	function clearRejectMessages() {
		rejectMessageRequest += 1;

		if (rejectMessageList) {
			rejectMessageList.innerHTML = '';
		}

		if (rejectMessagesWrap) {
			rejectMessagesWrap.classList.add('d-none');
		}
	}

	function loadRejectMessages() {
		clearRejectMessages();

		if (!config.messagesUrl) {
			return;
		}

		const requestId = rejectMessageRequest;
		const formData = new FormData();
		const fields = rejectProductFields();

		Object.keys(fields).forEach(function (key) {
			formData.append('fields[' + key + ']', fields[key] || '');
		});

		fetchApi(config.messagesUrl, {
			method: 'POST',
			body: formData,
		}).then(function (result) {
			if (requestId !== rejectMessageRequest || !rejectMessageList || !rejectMessagesWrap) {
				return;
			}

			const messages = (result && result.data) || [];

			if (!messages.length) {
				return;
			}

			rejectMessageList.innerHTML = messages.map(function (message) {
				return '<button type="button" class="btn btn-outline-secondary btn-sm procedure-reject-message" data-content="' +
					escapeAttr(message.content || '') + '">' +
					escapeHtml(message.content || '') +
				'</button>';
			}).join('');
			rejectMessagesWrap.classList.remove('d-none');
		}).catch(function () {
			if (requestId === rejectMessageRequest) {
				clearRejectMessages();
			}
		});
	}

	function resetRejectModal() {
		if (rejectReasonInput) {
			rejectReasonInput.value = '';
		}

		if (rejectReasonError) {
			rejectReasonError.classList.add('d-none');
		}

		if (confirmRejectBtn) {
			confirmRejectBtn.disabled = false;
		}

		clearRejectMessages();
	}

	function initDetailTabs() {
		if (typeof mdb === 'undefined' || !procedureDetailTabsEl) {
			return;
		}

		procedureDetailTabsEl.querySelectorAll('[data-mdb-tab-init]').forEach(function (element) {
			mdb.Tab.getOrCreateInstance(element);
		});
	}

	function selectedCell(names, fallbackIndex) {
		const tab = getActiveTab();
		const row = getActiveRow();

		if (!tab || !row) {
			return '';
		}

		let index = findColumnIndex(tab.columns || [], names);

		if (index < 0 && fallbackIndex !== undefined) {
			index = fallbackIndex;
		}

		if (index < 0 || !row.cells || row.cells[index] === undefined || row.cells[index] === null) {
			return '';
		}

		return String(row.cells[index]).trim();
	}

	function selectedProductName() {
		const name = selectedCell(['product name']);

		if (name) {
			return name;
		}

		const row = getActiveRow();
		return row && row.name ? String(row.name).trim() : '';
	}

	function selectedSimilarSearchFields() {
		return {
			name: selectedProductName(),
			standard_number: selectedCell(['standard']),
			brand: selectedCell(['brand', 'size of brand']),
			package_type: selectedCell(['package type']),
		};
	}

	function selectedFactoryName() {
		const factory = selectedCell(['factory name'], 22);

		if (factory) {
			return factory;
		}

		const tab = getActiveTab();
		return tab && tab.organization_name ? String(tab.organization_name).trim() : '';
	}

	function similarGridHeight() {
		const pane = document.getElementById('procedureDetailTabSimilar');
		const search = pane ? pane.querySelector('.procedure-similar-search') : null;

		if (!pane || pane.clientHeight < 160) {
			return Math.max(280, window.innerHeight - 320);
		}

		const available = pane.querySelector('.procedure-available-ean');

		return Math.max(220, pane.clientHeight - (search ? search.offsetHeight : 0) - (available ? available.offsetHeight : 0) - 24);
	}

	function similarIndexRenderer(row) {
		let number = row + 1;
		const host = $('#procedureSimilarGrid');

		if (host.length) {
			const paging = host.jqxGrid('getpaginginformation');

			if (paging && paging.pagesize && row < paging.pagesize) {
				number = (paging.pagenum || 0) * paging.pagesize + row + 1;
			}
		}

		return '<div class="jqx-grid-cell-middle-align" style="margin-top:6px;">' + number + '</div>';
	}

	function updateSimilarOrgLabel() {
		if (!similarOrgLabel) {
			return;
		}

		const factory = selectedFactoryName();
		similarOrgLabel.textContent = factory;
	}

	function toggleSimilarClear() {
		if (!similarClearBtn || !similarSearchInput) {
			return;
		}

		similarClearBtn.classList.toggle('d-none', similarSearchInput.value.trim() === '');
	}

	function similarRateRenderer(row, column, value) {
		const rate = value != null && value !== '' ? Number(value) : null;
		const label = rate != null && !Number.isNaN(rate) ? Math.round(rate) + '%' : '';

		return '<div class="jqx-grid-cell-right-align procedure-similar-rate" style="margin-top:6px;">' +
			escapeHtml(label) +
			'</div>';
	}

	function ensureSimilarGrid() {
		if (typeof JqxGrid === 'undefined' || !document.getElementById('procedureSimilarGrid')) {
			return;
		}

		if (!similarGrid) {
			similarGrid = JqxGrid.remote('#procedureSimilarGrid', {
				url: baseUrl + '/organization_products',
				enablebrowserselection: true,
				clipboard: false,
				pagesize: 10,
				pagesizeoptions: ['10', '20', '50'],
				height: similarGridHeight(),
				emptyMessage: similarEmptyMessage(),
				datafields: [
					{ name: 'id', type: 'number' },
					{ name: '__rownum', type: 'number' },
					{ name: 'name', type: 'string' },
					{ name: 'organization_name', type: 'string' },
					{ name: 'brand', type: 'string' },
					{ name: 'standard_number', type: 'string' },
					{ name: 'barcode_1d', type: 'string' },
					{ name: 'barcode_1d_type', type: 'string' },
					{ name: 'barcode_2d', type: 'string' },
					{ name: 'barcode_2d_type', type: 'string' },
					{ name: 'package_type', type: 'string' },
					{ name: 'price', type: 'string' },
					{ name: 'reg_date', type: 'string' },
					{ name: 'processor_name', type: 'string' },
				],
				columns: [
					{
						text: '#',
						datafield: '__rownum',
						width: 50,
						pinned: true,
						sortable: false,
						filterable: false,
						cellsalign: 'center',
						align: 'center',
						cellsrenderer: similarIndexRenderer,
					},
					{
						text: t('reg_action'),
						datafield: 'id',
						width: 80,
						pinned: true,
						sortable: false,
						filterable: false,
						cellsrenderer: similarReuseRenderer,
					},
					{ text: t('col_name'), datafield: 'name', width: 180 },

					{ text: t('col_barcode_1d'), datafield: 'barcode_1d', width: 170 },
					{ text: t('col_barcode_1d_type'), datafield: 'barcode_1d_type', width: 140 },
					{ text: t('col_barcode_2d'), datafield: 'barcode_2d', width: 170 },
					{ text: t('col_barcode_2d_type'), datafield: 'barcode_2d_type', width: 150 },
					{ text: t('col_organization_name'), datafield: 'organization_name', width: 200 },
					{ text: t('col_brand'), datafield: 'brand', width: 150 },
					{ text: t('col_standard_number'), datafield: 'standard_number', width: 170 },
					{ text: t('col_package_type'), datafield: 'package_type', width: 150 },
					{ text: t('col_price'), datafield: 'price', width: 120 },
					{ text: t('col_reg_date'), datafield: 'reg_date', width: 160 },
					{ text: t('col_processor_name'), datafield: 'processor_name', width: 160 },
				],
				getParams: function () {
					return {
						organization: selectedFactoryName(),
						mode: 'search',
						name: similarQuery,
					};
				},
				onError: function () {
					showToast(t('org_products_load_failed'), 'error');
				},
			});

			JqxGrid.bindCellButtons(similarGrid.$el, '.procedure-similar-reuse', function (id, event, button) {
				reuseCatalogBarcode(button);
			});

			similarGrid.$el.on('bindingcomplete', function () {
				similarGridBound = true;

				if (!similarReloadPending) {
					return;
				}

				similarReloadPending = false;
				applySimilarEmptyMessage();
				similarGrid.gotoFirst();
				similarGrid.reload();
			});
		}

		if (similarGrid) {
			similarGrid.$el.jqxGrid('height', similarGridHeight());
			similarGrid.render();
		}
	}

	function similarReuseRenderer(row, column, value, defaultHtml, columnSettings, rowdata) {
		const barcode = rowdata && rowdata.barcode_1d ? String(rowdata.barcode_1d).trim() : '';
		const barcodeType = rowdata && rowdata.barcode_1d_type ? String(rowdata.barcode_1d_type).trim() : '';
		const title = barcode ? t('reg_apply') : t('reg_reuse_no_barcode');

		return '<div class="jqx-action-cell">' +
			'<button type="button" class="btn btn-sm btn-outline-primary procedure-similar-reuse"' +
			' data-id="' + escapeAttr(rowdata && rowdata.id !== undefined ? rowdata.id : '') + '"' +
			' data-barcode="' + escapeAttr(barcode) + '"' +
			' data-barcode-type="' + escapeAttr(barcodeType) + '"' +
			' title="' + escapeAttr(title) + '"' +
			(barcode ? '' : ' disabled') + '>' +
			escapeHtml(t('reg_apply')) +
			'</button></div>';
	}

	function setBarcodeControl(input, value) {
		if (!input || input.disabled) {
			return;
		}

		const next = String(value == null ? '' : value);

		if (input.tagName === 'SELECT') {
			const match = Array.prototype.find.call(input.options, function (option) {
				return option.value.toLowerCase() === next.toLowerCase();
			});

			if (!match && next) {
				const option = document.createElement('option');
				option.value = next;
				option.textContent = next;
				input.appendChild(option);
			}

			input.value = match ? match.value : next;
		} else {
			input.value = next;
		}

		syncBarcodeTypeToggle(input);
		input.classList.remove('is-invalid');

		if ((input.getAttribute('data-saved-value') || '') !== input.value) {
			saveBarcodeField(input);
		}
	}

	function itf14FromEan13(ean13) {
		const digits = String(ean13 || '').replace(/\D/g, '');

		if (digits.length !== 13) {
			return '';
		}

		const oldCheck = parseInt(digits.charAt(12), 10);
		const newCheck = (oldCheck - 3 + 10) % 10;

		return '1' + digits.slice(0, 12) + String(newCheck);
	}

	function reuseCatalogBarcode(button) {
		const barcode = (button.getAttribute('data-barcode') || '').trim();
		const barcodeType = (button.getAttribute('data-barcode-type') || '').trim();
		const valueInput = barcodeFieldInput('barcode_1d');
		const typeInput = barcodeFieldInput('barcode_1d_type');
		const tab = getActiveTab();
		const selectedType = normalizeBarcodeType(typeInput ? typeInput.value : '');

		if (!barcode) {
			showToast(t('reg_reuse_no_barcode'), 'error');
			return;
		}

		if (!valueInput) {
			showToast(t('reg_barcode_field_missing'), 'error');
			return;
		}

		if (!registrationCanEdit(tab) || valueInput.disabled) {
			showToast(t('reg_completed_locked'), 'error');
			return;
		}

		if (selectedType === 'itf14') {
			const itf14 = itf14FromEan13(barcode);

			if (!itf14) {
				showToast(t('reg_apply_ean13_required'), 'error');
				return;
			}

			setBarcodeControl(valueInput, itf14);
			showToast(t('reg_reuse_assigned'), 'success');
			return;
		}

		if (barcodeType) {
			setBarcodeControl(typeInput, barcodeType);
		}

		setBarcodeControl(valueInput, barcode);
		showToast(t('reg_reuse_assigned'), 'success');
	}

	function similarEmptyMessage() {
		return similarQuery ? t('reg_no_similar') : t('org_products_empty');
	}

	function applySimilarEmptyMessage() {
		if (!similarGrid) {
			return;
		}

		similarGrid.$el.jqxGrid('localizestrings', { emptydatastring: similarEmptyMessage() });
	}

	function reloadSimilarGrid() {
		const created = !similarGrid;

		if (!similarGrid) {
			ensureSimilarGrid();
		}

		if (!similarGrid) {
			return;
		}

		if (created || !similarGridBound) {
			similarReloadPending = !created;
			return;
		}

		applySimilarEmptyMessage();
		similarGrid.gotoFirst();
		similarGrid.reload();
	}

	function resizeSimilarGrid() {
		if (!similarGrid) {
			return;
		}

		similarGrid.$el.jqxGrid('height', similarGridHeight());
	}

	function loadAvailableEan() {
		const list = document.getElementById('procedureAvailableEanList');

		if (!list) {
			return;
		}

		const organization = selectedFactoryName();
		const params = new URLSearchParams();
		params.set('organization', organization);
		reservedBarcodes(null).forEach(function (barcode) {
			params.append('reserved[]', barcode);
		});

		list.innerHTML = '<span class="text-muted small">' + escapeHtml(t('jqx_load')) + '</span>';

		fetchApi(baseUrl + '/available_ean13?' + params.toString()).then(function (result) {
			if (!activeDetail || selectedFactoryName() !== organization) {
				return;
			}

			const numbers = result.data || [];

			if (!numbers.length) {
				list.innerHTML = '<span class="text-muted small">' + escapeHtml(t('reg_ean_available_empty')) + '</span>';
				return;
			}

			list.innerHTML = numbers.map(function (ean) {
				return '<button type="button" class="btn btn-sm btn-outline-success procedure-available-ean-item" data-ean="' +
					escapeAttr(ean) + '">' + escapeHtml(ean) + '</button>';
			}).join('');
			resizeSimilarGrid();
		}).catch(function () {
			list.innerHTML = '<span class="text-muted small">' + escapeHtml(t('reg_ean_available_empty')) + '</span>';
			resizeSimilarGrid();
		});
	}

	function applyAvailableEan(button) {
		const ean = (button.getAttribute('data-ean') || '').trim();
		const valueInput = barcodeFieldInput('barcode_1d');
		const tab = getActiveTab();

		if (!ean || !valueInput) {
			return;
		}

		if (!registrationCanEdit(tab) || valueInput.disabled) {
			showToast(t('reg_completed_locked'), 'error');
			return;
		}

		const typeInput = barcodeFieldInput('barcode_1d_type');

		if (typeInput && !typeInput.disabled && !String(typeInput.value || '').trim()) {
			setBarcodeControl(typeInput, 'EAN-13');
		}

		setBarcodeControl(valueInput, ean);
		loadAvailableEan();
	}

	function runSimilarNameSearch() {
		similarMode = 'search';
		similarQuery = similarSearchInput ? similarSearchInput.value.trim() : '';
		toggleSimilarClear();
		updateSimilarOrgLabel();
		reloadSimilarGrid();
	}

	function refreshSimilarSearch() {
		if (similarSearchInput) {
			similarSearchInput.value = selectedProductName();
		}

		toggleSimilarClear();
		runSimilarNameSearch();
	}

	// ------------------------------------------------------------- modal header

	function productStatusLabel(status) {
		const normalized = normalizeItemStatus(status);

		if (normalized === 'rejected') {
			return t('reg_rejected');
		}

		if (normalized === 'approved') {
			return t('reg_approved');
		}

		if (normalized === 'warning') {
			return t('reg_warning');
		}

		return t('reg_data_pending');
	}

	function productStatusBadgeClass(status) {
		const normalized = normalizeItemStatus(status);

		if (normalized === 'rejected') {
			return 'bg-danger';
		}

		if (normalized === 'approved') {
			return 'bg-success';
		}

		if (normalized === 'warning') {
			return 'bg-warning text-dark';
		}

		return 'bg-secondary';
	}

	function syncModalHeaderForRow(regId, rowIndex) {
		if (!activeDetail || String(activeDetail.regId) !== String(regId) || activeDetail.rowIndex !== rowIndex) {
			return;
		}

		const tab = tabData.get(String(regId));
		const row = tab && tab.rows[rowIndex];

		if (!tab || !row) {
			return;
		}

		const payload = buildRowPayload(tab, row, rowIndex);
		renderModalHeader(payload);
	}

	function warningMessageFor(payload) {
		const itemStatus = normalizeItemStatus(payload && payload.item_status || 'pending');

		if (itemStatus !== 'warning') {
			return '';
		}

		return String((payload && payload.rejection_reason) || '').trim() || t('reg_similar_warning');
	}

	function headerProcessNumber(payload) {
		const columns = (payload && payload.columns) || [];
		const cells = (payload && payload.cells) || [];
		const namedIndex = findColumnIndex(columns, ['process_number', 'process number', 'c_code', 'c code', 'global_id', 'global id']);
		const candidates = namedIndex >= 0 ? [cells[namedIndex], cells[1]] : [cells[1]];

		for (let i = 0; i < candidates.length; i++) {
			const value = String(candidates[i] == null ? '' : candidates[i]).trim();

			if (/^\d+$/.test(value)) {
				return value;
			}
		}

		return '';
	}

	function renderModalHeader(payload) {
		if (productModalTitle) {
			const processNumber = headerProcessNumber(payload);
			const name = payload.factory_name || payload.organization_name || '—';
			const prefix = String(payload.gs1_prefix || '').trim();
			const status = normalizeItemStatus(payload.item_status || 'pending');
			const warning = warningMessageFor(payload);

			productModalTitle.innerHTML =
				(processNumber ? '<span class="procedure-detail-header-process">' + escapeHtml(processNumber) + '</span>' : '') +
				'<span class="procedure-detail-header-product">' + escapeHtml(name) + '</span>' +
				(prefix ? '<span class="procedure-detail-header-prefix">' + escapeHtml(prefix) + '</span>' : '') +
				'<span class="procedure-detail-header-status procedure-detail-status-' + status + '">' +
					escapeHtml(productStatusLabel(status)) +
				'</span>' +
				(warning
					? '<span class="procedure-detail-header-warning"><i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i>' + escapeHtml(warning) + '</span>'
					: '');
		}

		updateDetailReason(payload);
	}

	function updateDetailReason(payload) {
		if (!productDetailReason) {
			return;
		}

		productDetailReason.textContent = '';
		productDetailReason.hidden = true;
	}

	function rejectionReasonText(payload) {
		const itemStatus = normalizeItemStatus(payload.item_status || 'pending');
		return itemStatus === 'rejected' ? String(payload.rejection_reason || '').trim() : '';
	}

	function saveRejectReason(input) {
		const itemId = input.getAttribute('data-item-id');
		const regId = input.getAttribute('data-reg-id');
		const value = input.value.trim();
		const saved = input.getAttribute('data-saved-value') || '';

		if (!itemId || input.readOnly || value === saved) {
			return;
		}

		if (!value) {
			input.classList.add('is-invalid');
			showToast(t('reg_reject_reason_required'), 'error');
			return;
		}

		const formData = new FormData();
		formData.append('reason', value);
		formData.append('update_reason', '1');

		barcodeSaveQueue = barcodeSaveQueue.then(function () {
			return fetchApi(baseUrl + '/reject_item/' + itemId, {
				method: 'POST',
				body: formData,
			});
		}).then(function (result) {
			if (result && result.data && result.data.skipped) {
				return;
			}

			if (input.value.trim() !== value) {
				return;
			}

			input.value = value;
			input.setAttribute('data-saved-value', value);
			input.classList.remove('is-invalid');

			const rowIndex = rowIndexForItem(regId, itemId);
			const tab = tabData.get(String(regId));

			if (rowIndex >= 0 && tab && tab.rows[rowIndex]) {
				tab.rows[rowIndex].message = value;
				tab.rows[rowIndex].item_status = 'rejected';
				refreshGridRow(regId, rowIndex);
			}

			if (result && result.data && result.data.registration_status) {
				setRegistrationStatus(regId, result.data.registration_status);
			}

			if (result && result.message) {
				showToast(result.message, 'success');
			}
		}).catch(function (error) {
			showToast(error.message || t('reg_reject_failed'), 'error');
		});
	}

	function scheduleRejectReasonSave(input) {
		const key = (input.getAttribute('data-item-id') || '') + ':reject_reason';

		clearTimeout(barcodeSaveTimers.get(key));
		barcodeSaveTimers.set(key, setTimeout(function () {
			barcodeSaveTimers.delete(key);
			saveRejectReason(input);
		}, 400));
	}

	function flushRejectReasonSave() {
		if (!productDetailInfo) {
			return;
		}

		const input = productDetailInfo.querySelector('.procedure-detail-reject-reason-input');

		if (!input) {
			return;
		}

		const key = (input.getAttribute('data-item-id') || '') + ':reject_reason';

		if (!barcodeSaveTimers.has(key)) {
			return;
		}

		clearTimeout(barcodeSaveTimers.get(key));
		barcodeSaveTimers.delete(key);
		saveRejectReason(input);
	}

	function barcodeTypeOptions(field, currentValue) {
		const options = (field === 'barcode_2d_type' ? BARCODE_2D_TYPES : BARCODE_1D_TYPES).slice();
		const value = String(currentValue || '');

		if (value && options.indexOf(value) === -1) {
			options.unshift(value);
		}

		return options;
	}

	function defaultBarcodeType(field) {
		if (field === 'barcode_2d_type') {
			return 'QR';
		}

		return 'EAN-13';
	}

	function selectedBarcodeType(field, value) {
		const options = barcodeTypeOptions(field, value);
		const current = String(value || '').trim();
		const match = options.find(function (option) {
			return option.toLowerCase() === current.toLowerCase();
		});

		if (match) {
			return match;
		}

		const fallback = defaultBarcodeType(field);

		return options.indexOf(fallback) === -1 ? (options[0] || fallback) : fallback;
	}

	function syncBarcodeTypeToggle(input) {
		if (!input) {
			return;
		}

		const field = input.getAttribute('data-barcode-field');

		if (field !== 'barcode_1d_type' && field !== 'barcode_2d_type') {
			return;
		}

		const group = input.parentElement
			? input.parentElement.querySelector('.procedure-barcode-type-toggle')
			: null;

		if (!group) {
			return;
		}

		const current = String(input.value || '');
		let matched = false;

		group.querySelectorAll('[data-barcode-type]').forEach(function (button) {
			const selected = button.getAttribute('data-barcode-type') === current;

			matched = matched || selected;
			button.classList.toggle('btn-primary', selected);
			button.classList.toggle('btn-outline-secondary', !selected);
			button.setAttribute('aria-pressed', selected ? 'true' : 'false');
		});

		if (!matched && current) {
			const button = document.createElement('button');

			button.type = 'button';
			button.className = 'btn btn-sm btn-primary';
			button.setAttribute('data-barcode-type', current);
			button.setAttribute('aria-pressed', 'true');
			button.textContent = current;
			button.disabled = input.disabled;
			group.appendChild(button);
		}

		if (field === 'barcode_1d_type') {
			syncGs1AiSelector(input);
		}
	}

	function renderBarcodeFieldControl(field, value, editable, itemId, regId) {
		const inputId = 'procedureBarcodeField_' + field;
		const saved = escapeAttr(value);
		const disabled = editable ? '' : ' disabled';
		const dataAttrs =
			' id="' + inputId + '"' +
			' data-barcode-field="' + field + '"' +
			' data-item-id="' + escapeAttr(itemId) + '"' +
			' data-reg-id="' + escapeAttr(regId) + '"' +
			' data-saved-value="' + saved + '"' +
			disabled;

		if (field === 'barcode_2d') {
			return '<textarea rows="3" maxlength="255" class="form-control form-control-sm procedure-detail-info-input"' +
				dataAttrs + '>' + escapeHtml(value) + '</textarea>';
		}

		if (field === 'barcode_1d') {
			return '<div class="procedure-barcode-value-control">' +
				'<input type="text" maxlength="255" class="form-control form-control-sm procedure-detail-info-input"' +
					dataAttrs + ' value="' + saved + '">' +
				'<button type="button" class="btn btn-sm btn-outline-secondary procedure-barcode-check">' +
					escapeHtml(t('reg_check_barcode')) +
				'</button>' +
			'</div>';
		}

		if (field === 'barcode_1d_type' || field === 'barcode_2d_type') {
			return renderBarcodeTypeControl(field, value, editable, itemId, regId);
		}

		return '';
	}

	function renderBarcodeTypeControl(field, value, editable, itemId, regId) {
		const selected = selectedBarcodeType(field, value);
		const inputId = 'procedureBarcodeField_' + field;
		const disabled = editable ? '' : ' disabled';
		const buttons = barcodeTypeOptions(field, value).map(function (option) {
			const pressed = option === selected;

			return '<button type="button" class="btn btn-sm ' + (pressed ? 'btn-primary' : 'btn-outline-secondary') + '"' +
				' data-barcode-type="' + escapeAttr(option) + '"' +
				' aria-pressed="' + (pressed ? 'true' : 'false') + '"' +
				disabled + '>' +
				escapeHtml(option) +
			'</button>';
		}).join('');
		const hidden = '<input type="hidden"' +
			' id="' + inputId + '"' +
			' data-barcode-field="' + field + '"' +
			' data-item-id="' + escapeAttr(itemId) + '"' +
			' data-reg-id="' + escapeAttr(regId) + '"' +
			' data-saved-value="' + escapeAttr(value) + '"' +
			' value="' + escapeAttr(selected) + '"' +
			disabled + '>';
		const group = '<div class="btn-group procedure-barcode-type-toggle" role="group" aria-label="' + escapeAttr(field) + '">' +
			buttons +
		'</div>';

		if (field === 'barcode_1d_type' && editable) {
			const showAi = normalizeBarcodeType(selected) === 'gs1128';

			return '<div class="procedure-barcode-value-control procedure-barcode-type-control">' +
				hidden +
				group +
				'<select class="form-select form-select-sm procedure-detail-info-input procedure-gs1-ai-select' + (showAi ? '' : ' d-none') + '"' +
					' aria-label="' + escapeAttr(t('reg_gs1_ai')) + '">' +
					'<option value="">' + escapeHtml(t('reg_gs1_ai')) + '</option>' +
					'<option value="8017">8017</option>' +
					'<option value="8018">8018</option>' +
				'</select>' +
				'<button type="button" class="btn btn-sm btn-outline-primary procedure-barcode-auto-assign">' +
					escapeHtml(t('reg_auto_assign')) +
				'</button>' +
			'</div>';
		}

		if (field === 'barcode_2d_type' && editable) {
			return '<div class="procedure-barcode-value-control procedure-barcode-type-control">' +
				hidden +
				group +
				'<button type="button" class="btn btn-sm btn-outline-primary procedure-barcode-auto-generate">' +
					escapeHtml(t('reg_auto_generate')) +
				'</button>' +
			'</div>';
		}

		return '<div class="procedure-barcode-value-control procedure-barcode-type-control">' +
			hidden +
			group +
		'</div>';
	}

	function renderProductFieldControl(field, value, editable, itemId, regId) {
		const inputId = 'procedureProductField_' + field;
		const maxLength = PRODUCT_FIELD_LIMITS[field] || 255;
		const disabled = editable ? '' : ' disabled';
		const dataAttrs =
			' id="' + inputId + '"' +
			' data-barcode-field="' + field + '"' +
			' data-item-id="' + escapeAttr(itemId) + '"' +
			' data-reg-id="' + escapeAttr(regId) + '"' +
			' data-saved-value="' + escapeAttr(value) + '"' +
			' maxlength="' + maxLength + '"' +
			disabled;
		const classes = 'form-control form-control-sm procedure-detail-info-input';

		if (PRODUCT_FIELD_MULTILINE[field]) {
			return '<textarea rows="3" class="' + classes + '"' + dataAttrs + '>' + escapeHtml(value) + '</textarea>';
		}

		return '<input type="text" class="' + classes + '"' + dataAttrs + ' value="' + escapeAttr(value) + '">';
	}

	const barcodeSaveTimers = new Map();
	let barcodeSaveQueue = Promise.resolve();

	function applyBarcodeFieldLocally(regId, itemId, field, value) {
		const tab = tabData.get(String(regId));

		if (!tab) {
			return;
		}

		const rowIndex = (tab.rows || []).findIndex(function (row) {
			return String(row.id) === String(itemId);
		});

		if (rowIndex < 0) {
			return;
		}

		const cellIndex = findColumnIndex(tab.columns || [], fieldColumnAliases(field));

		if (cellIndex < 0) {
			return;
		}

		const cells = (tab.rows[rowIndex].cells || []).slice();

		while (cells.length <= cellIndex) {
			cells.push('');
		}

		cells[cellIndex] = value;
		tab.rows[rowIndex].cells = cells;

		if (field === 'product_name') {
			tab.rows[rowIndex].name = value;
		}

		refreshGridRow(regId, rowIndex);
	}

	function saveBarcodeField(input) {
		const field = input.getAttribute('data-barcode-field');
		const itemId = input.getAttribute('data-item-id');
		const regId = input.getAttribute('data-reg-id');
		const value = input.value;

		if (!field || !itemId || value === (input.getAttribute('data-saved-value') || '')) {
			return;
		}

		applyBarcodeFieldLocally(regId, itemId, field, value);

		if (field === 'barcode_1d' || field === 'barcode_1d_type' || field === 'barcode_2d' || field === 'barcode_2d_type') {
			syncBarcodeTabFromFields({
				showTab: field === 'barcode_1d' || field === 'barcode_2d',
			});
		}

		const formData = new FormData();
		formData.append(field, value);

		barcodeSaveQueue = barcodeSaveQueue.then(function () {
			return fetchApi(baseUrl + '/update_item_barcodes/' + itemId, {
				method: 'POST',
				body: formData,
			});
		}).then(function (result) {
			if (input.getAttribute('data-saved-value') !== null && input.value === value) {
				input.setAttribute('data-saved-value', value);
			}

			const status = result && result.data && result.data.registration_status;

			if (status) {
				setRegistrationStatus(regId, status);
			}
		}).catch(function (error) {
			showToast(error.message || t('reg_barcode_save_failed'), 'error');
		});
	}

	function reservedBarcodes(exceptItemId) {
		const tab = getActiveTab();
		const values = [];

		if (!tab) {
			return values;
		}

		const cellIndex = findColumnIndex(tab.columns || [], ['1d barcode', 'barcode']);

		if (cellIndex < 0) {
			return values;
		}

		(tab.rows || []).forEach(function (row) {
			if (String(row.id) === String(exceptItemId)) {
				return;
			}

			const value = String((row.cells || [])[cellIndex] || '').trim();

			if (value) {
				values.push(value);
			}
		});

		return values;
	}

	function productFieldValue(field, columnNames) {
		const input = barcodeFieldInput(field);

		if (input) {
			return String(input.value || '').trim();
		}

		return selectedCell(columnNames || []);
	}

	function ean13FromStoredBarcode(value) {
		const digits = String(value || '').replace(/\D/g, '');

		if (digits.length === 13) {
			return digits;
		}

		if (digits.length === 14 && digits.charAt(0) === '1') {
			const body = digits.slice(1, 13);
			const oldCheck = (parseInt(digits.charAt(13), 10) + 3) % 10;

			return body + String(oldCheck);
		}

		return digits;
	}

	function buildAutoGeneratedBarcode2d() {
		const name = productFieldValue('product_name', ['product name']);
		const expert = name.toLowerCase().indexOf('(expert)') !== -1;
		const barcodeType = normalizeBarcodeType(productFieldValue('barcode_1d_type', ['type of 1d barcode']));
		const barcode = productFieldValue('barcode_1d', ['1d barcode', 'barcode']);

		if (barcodeType === 'itf14' && !expert) {
			const packageSize = productFieldValue('package_type', ['package size', 'package type', 'size of brand']);

			return {
				type: 'PDF417',
				content: '(01)' + ean13FromStoredBarcode(barcode) + '(10)' + packageSize + '/X',
			};
		}

		if (expert) {
			return {
				type: barcodeType === 'itf14' ? 'QR' : '',
				content: 'Tel:' + selectedCell(['intertele phone', 'phone', 'tel']) +
					';Fax:' + selectedCell(['fax']) +
					';E-mail:' + selectedCell(['email', 'e-mail']),
			};
		}

		return {
			type: '',
			content: [
				name,
				productFieldValue('package_type', ['package type']),
				productFieldValue('effective_period', ['perios before expired', 'period before expired', 'expiry date', 'expirydate']),
			].join(';'),
		};
	}

	function persistUnsetBarcodeTypes() {
		['barcode_1d_type', 'barcode_2d_type'].forEach(function (field) {
			const input = barcodeFieldInput(field);

			if (!input || input.disabled) {
				return;
			}

			if (String(input.getAttribute('data-saved-value') || '').trim() !== '') {
				return;
			}

			if (String(input.value || '').trim() === '') {
				return;
			}

			const key = (input.getAttribute('data-item-id') || '') + ':' + field;

			clearTimeout(barcodeSaveTimers.get(key));
			barcodeSaveTimers.delete(key);
			saveBarcodeField(input);
		});
	}

	function autoGenerateBarcode2d(button) {
		const valueInput = barcodeFieldInput('barcode_2d');

		if (!valueInput || !activeDetail || valueInput.disabled) {
			return;
		}

		persistUnsetBarcodeTypes();

		const generated = buildAutoGeneratedBarcode2d();
		const content = String(generated.content || '').slice(0, 255);

		if (generated.type) {
			setBarcodeControl(barcodeFieldInput('barcode_2d_type'), generated.type);
		}

		valueInput.value = content;
		valueInput.classList.remove('is-invalid');
		saveBarcodeField(valueInput);
	}

	function checkBarcode(button) {
		const wrap = button.closest('.procedure-barcode-value-control');
		const input = wrap ? wrap.querySelector('[data-barcode-field="barcode_1d"]') : null;

		if (!input) {
			return;
		}

		const itemId = input.getAttribute('data-item-id');
		const typeInput = document.getElementById('procedureBarcodeField_barcode_1d_type');
		const formData = new FormData();

		formData.append('barcode_1d', input.value.trim());
		formData.append('barcode_1d_type', typeInput ? typeInput.value : '');
		button.disabled = true;

		fetchApi(baseUrl + '/check_barcode/' + itemId, {
			method: 'POST',
			body: formData,
		}).then(function (result) {
			const valid = !!(result.data && result.data.valid);

			input.classList.toggle('is-invalid', !valid);
			showToast(result.message || t(valid ? 'reg_barcode_valid' : 'reg_barcode_check_failed'), valid ? 'success' : 'error');
		}).catch(function (error) {
			input.classList.add('is-invalid');
			showToast(error.message || t('reg_barcode_check_failed'), 'error');
		}).finally(function () {
			button.disabled = false;
		});
	}

	function syncGs1AiSelector(typeInput) {
		if (!typeInput) {
			return;
		}

		const wrap = typeInput.closest('.procedure-barcode-value-control');
		const aiSelect = wrap ? wrap.querySelector('.procedure-gs1-ai-select') : null;

		if (!aiSelect) {
			return;
		}

		const show = normalizeBarcodeType(typeInput.value) === 'gs1128';

		aiSelect.classList.toggle('d-none', !show);

		if (!show) {
			aiSelect.value = '';
		}
	}

	function requestAutoAssignedBarcode() {
		const typeInput = barcodeFieldInput('barcode_1d_type');
		const valueInput = barcodeFieldInput('barcode_1d');
		const barcodeType = typeInput ? typeInput.value.trim() : '';
		const aiSelect = typeInput ? typeInput.parentElement.querySelector('.procedure-gs1-ai-select') : null;
		const gs1Ai = aiSelect ? aiSelect.value : '';

		if (!valueInput || !activeDetail) {
			return Promise.resolve('');
		}

		if (!barcodeType) {
			return Promise.reject(new Error(t('reg_barcode_1d_type_required')));
		}

		if (normalizeBarcodeType(barcodeType) === 'gs1128' && gs1Ai !== '8017' && gs1Ai !== '8018') {
			return Promise.reject(new Error(t('reg_gs1_ai_required')));
		}

		const itemId = valueInput.getAttribute('data-item-id');
		const saveKey = (itemId || '') + ':barcode_1d';
		const formData = new FormData();

		formData.append('barcode_1d_type', barcodeType);
		formData.append('gs1_ai', gs1Ai);
		reservedBarcodes(itemId).forEach(function (barcode) {
			formData.append('reserved[]', barcode);
		});
		clearTimeout(barcodeSaveTimers.get(saveKey));
		barcodeSaveTimers.delete(saveKey);

		return fetchApi(baseUrl + '/auto_assign_barcode/' + itemId, {
			method: 'POST',
			body: formData,
		}).then(function (result) {
			const barcode = result.data && result.data.barcode ? result.data.barcode : '';

			if (!barcode || valueInput.getAttribute('data-item-id') !== itemId) {
				return '';
			}

			valueInput.value = barcode;
			valueInput.classList.remove('is-invalid');
			saveBarcodeField(valueInput);

			return barcode;
		});
	}

	function autoAssignBarcode(button) {
		button.disabled = true;
		persistUnsetBarcodeTypes();
		requestAutoAssignedBarcode().catch(function (error) {
			showAlert({
				message: error.message || t('reg_barcode_save_failed'),
				variant: 'danger',
			});
		}).finally(function () {
			button.disabled = false;
		});
	}

	function applySelectedBarcode2d() {
		const valueInput = barcodeFieldInput('barcode_2d');

		if (!valueInput || !activeDetail || valueInput.disabled) {
			return;
		}

		const generated = buildAutoGeneratedBarcode2d();
		const content = String(generated.content || '').slice(0, 255);

		valueInput.value = content;
		valueInput.classList.remove('is-invalid');
		saveBarcodeField(valueInput);
	}

	function autoAssignSelectedBarcodes(button) {
		button.disabled = true;
		persistUnsetBarcodeTypes();
		requestAutoAssignedBarcode().then(function (barcode) {
			if (!barcode) {
				return;
			}

			applySelectedBarcode2d();
		}).catch(function (error) {
			showAlert({
				message: error.message || t('reg_barcode_save_failed'),
				variant: 'danger',
			});
		}).finally(function () {
			button.disabled = false;
		});
	}

	function scheduleBarcodeFieldSave(input) {
		const key = (input.getAttribute('data-item-id') || '') + ':' + (input.getAttribute('data-barcode-field') || '');
		const delay = input.tagName === 'SELECT' || input.type === 'hidden' ? 0 : 400;

		clearTimeout(barcodeSaveTimers.get(key));
		barcodeSaveTimers.set(key, setTimeout(function () {
			barcodeSaveTimers.delete(key);
			saveBarcodeField(input);
		}, delay));
	}

	function flushBarcodeFieldSaves() {
		flushRejectReasonSave();

		const pendingKeys = [];

		barcodeSaveTimers.forEach(function (timer, key) {
			clearTimeout(timer);
			pendingKeys.push(key);
		});
		barcodeSaveTimers.clear();

		[productDetailBarcodes, productDetailInfo].forEach(function (root) {
			if (!root) {
				return;
			}

			root.querySelectorAll('[data-barcode-field]').forEach(function (input) {
				const key = (input.getAttribute('data-item-id') || '') + ':' + (input.getAttribute('data-barcode-field') || '');

				if (pendingKeys.indexOf(key) !== -1) {
					saveBarcodeField(input);
				}
			});
		});
	}

	const DETAIL_PRIMARY_COLUMN_NAMES = [
		['requet_org'],
		['product name'],
		['standard'],
		['size of brand'],
		['package type'],
		['brand'],
		['perios before expired', 'period before expired'],
		['effect'],
		['usage'],
		['price'],
		['factory name'],
		['intertele phone'],
		['fax'],
		['email'],
	];

	const DETAIL_BARCODE_COLUMN_NAMES = [
		['type of 1d barcode'],
		['1d barcode', 'barcode'],
		['type of 2d barcode'],
		['2d barcode'],
	];

	function isSpreadsheetNumberColumn(column) {
		return normalizeColumnName(column) === 'number';
	}

	function spreadsheetColumnLabel(column, index) {
		const name = normalizeColumnName(column);

		if (
			index === 1 ||
			name === 'process_number' ||
			name === 'process number'
		) {
			return t('col_process_number');
		}

		return column;
	}

	function detailFieldFromColumn(column, value, index) {
		return {
			label: spreadsheetColumnLabel(column, index),
			value: value == null ? '' : value,
			field: barcodeFieldForColumn(column),
			productField: productFieldForColumn(column),
		};
	}

	function renderDetailField(field, editable, itemId, extraClass) {
		const regId = activeDetail ? activeDetail.regId : '';
		let control = '<span class="procedure-detail-info-value">' + escapeHtml(field.value) + '</span>';
		let labelTag = 'span';
		let labelFor = '';

		if (field.field) {
			control = renderBarcodeFieldControl(field.field, field.value, editable, itemId, regId);
			labelTag = 'label';
			labelFor = ' for="procedureBarcodeField_' + field.field + '"';
		} else if (field.productField) {
			control = renderProductFieldControl(field.productField, field.value, editable, itemId, regId);
			labelTag = 'label';
			labelFor = ' for="procedureProductField_' + field.productField + '"';
		}

		return '<div class="procedure-detail-info-item' + (extraClass ? ' ' + extraClass : '') + '">' +
			'<' + labelTag + ' class="procedure-detail-info-label"' + labelFor + '>' + escapeHtml(field.label) + '</' + labelTag + '>' +
			control +
		'</div>';
	}

	function renderDetailInfo(payload) {
		const columns = payload.columns || [];
		const cells = payload.cells || [];
		const editable = payload.imported || String(payload.status || '').toLowerCase() !== 'completed';
		const used = {};
		const primary = [];
		const barcodes = [];
		const extra = [];

		function takeDetailFields(names, target) {
			names.forEach(function (columnNames) {
				const index = findColumnIndex(columns, columnNames);

				if (index < 0 || used[index]) {
					return;
				}

				used[index] = true;
				target.push(detailFieldFromColumn(columns[index], cells[index], index));
			});
		}

		takeDetailFields(DETAIL_PRIMARY_COLUMN_NAMES, primary);
		takeDetailFields(DETAIL_BARCODE_COLUMN_NAMES, barcodes);

		columns.forEach(function (column, index) {
			if (used[index]) {
				return;
			}

			extra.push(detailFieldFromColumn(column, cells[index], index));
		});

		extra.push(
			{ label: t('reg_procedure'), value: payload.procedure_number || '', field: '', productField: '' },
			{ label: t('reg_zip_file'), value: payload.file_name || '', field: '', productField: '' },
			{ label: t('reg_processor'), value: payload.processor_name || '', field: '', productField: '' },
			{ label: t('reg_uploaded'), value: payload.created_at || '', field: '', productField: '' }
		);

		const primaryHtml = primary.map(function (field) {
			return renderDetailField(field, editable, payload.id, '');
		}).join('');
		const extraHtml = extra.map(function (field) {
			return renderDetailField(field, editable, payload.id, 'procedure-detail-extra d-none');
		}).join('');
		const moreButton = extra.length
			? '<button type="button" class="btn btn-sm btn-outline-secondary procedure-detail-more-toggle" aria-expanded="false">' +
				escapeHtml(t('reg_show_more')) +
			'</button>'
			: '';

		productDetailInfo.innerHTML =
			'<div class="procedure-detail-info-grid">' +
				primaryHtml +
				moreButton +
				extraHtml +
			'</div>';

		if (productDetailBarcodes) {
			const rejected = normalizeItemStatus(payload.item_status || 'pending') === 'rejected';
			const reason = rejectionReasonText(payload);
			const regId = activeDetail ? activeDetail.regId : '';
			const fieldsHtml = barcodes.map(function (field) {
				return renderDetailField(field, editable, payload.id, '');
			}).join('');

			if (productDetailSaveBtn) {
				productDetailSaveBtn.remove();
			}

			productDetailBarcodes.innerHTML =
				
				'<div class="procedure-detail-info-grid procedure-barcode-fields' + (rejected ? ' d-none' : '') + '">' +
					fieldsHtml +
				'</div>' +
				'<div class="procedure-barcode-reject' + (rejected ? '' : ' d-none') + '">' +
					'<label class="form-label procedure-detail-reject-reason-label" for="procedureBarcodeRejectReason">' +
						escapeHtml(t('common_reason')) +
					'</label>' +
					'<textarea id="procedureBarcodeRejectReason" class="form-control procedure-detail-info-input" rows="4"' +
						' placeholder="' + escapeAttr(t('reg_reject_placeholder')) + '"' +
						' data-item-id="' + escapeAttr(payload.id) + '"' +
						' data-reg-id="' + escapeAttr(regId) + '"' +
						(editable ? '' : ' readonly') + '>' +
						escapeHtml(reason) +
					'</textarea>' +
				'</div>' +
				'<div class="procedure-barcode-decision">' +
					'<div class="btn-group procedure-barcode-decision-toggle" role="group" aria-label="' + escapeAttr(t('common_accept') + ' / ' + t('common_reject')) + '">' +
						'<button type="button" class="btn btn-sm ' + (rejected ? 'btn-outline-success' : 'btn-success') + '" data-decision="accept" aria-pressed="' + (rejected ? 'false' : 'true') + '">' +
							escapeHtml(t('common_accept')) +
						'</button>' +
						'<button type="button" class="btn btn-sm ' + (rejected ? 'btn-danger' : 'btn-outline-danger') + '" data-decision="reject" aria-pressed="' + (rejected ? 'true' : 'false') + '">' +
							escapeHtml(t('common_reject')) +
						'</button>' +
					'</div>' +
					'<div class="procedure-barcode-decision-actions">' +
						(editable
							? '<button type="button" class="btn btn-sm btn-outline-primary procedure-barcode-decision-assign' + (rejected ? ' d-none' : '') + '">' +
								escapeHtml(t('reg_auto_assign')) +
							'</button>'
							: '') +
					'</div>' +
				'</div>';

			const decisionActions = productDetailBarcodes.querySelector('.procedure-barcode-decision-actions');

			if (decisionActions && productDetailSaveBtn) {
				decisionActions.appendChild(productDetailSaveBtn);
			}
		}
	}

	// ---------------------------------------------------------------- images

	function destroyProductImageViewer() {
		if (productImageViewer) {
			productImageViewer.destroy();
			productImageViewer = null;
		}
	}

	function initProductImageViewer() {
		destroyProductImageViewer();

		const viewport = document.getElementById('procedureImageViewport');

		if (!viewport || typeof ImageViewer === 'undefined') {
			return;
		}

		productImageViewer = new ImageViewer(viewport);
	}

	function renderDetailImages(imageUrls) {
		destroyProductImageViewer();

		if (!Array.isArray(imageUrls) || !imageUrls.length) {
			productDetailImageGallery.innerHTML =
				'<div class="procedure-detail-empty-image">' +
					'<i class="fas fa-image d-block"></i>' +
					'<p class="mb-0">No design image found for this product.</p>' +
				'</div>';
			return;
		}

		const mainUrl = imageUrls[0];
		let thumbsHtml = '';

		imageUrls.forEach(function (url, index) {
			thumbsHtml +=
				'<button type="button" class="procedure-detail-thumb-btn' + (index === 0 ? ' active' : '') + '" data-image-url="' + escapeAttr(url) + '">' +
					'<img src="' + escapeAttr(url) + '" alt="">' +
				'</button>';
		});

		productDetailImageGallery.innerHTML =
			'<div class="procedure-image-viewport image-viewer" id="procedureImageViewport">' +
				'<div class="image-viewer-stage procedure-image-stage">' +
					'<img src="' + escapeAttr(mainUrl) + '" alt="" class="image-viewer-target procedure-detail-main-image" id="procedureDetailMainImage" draggable="false">' +
				'</div>' +
			'</div>' +
			'<div class="procedure-image-viewer-toolbar">' +
				'<span class="text-muted small"><i class="fas fa-mouse me-1"></i>Scroll to zoom</span>' +
				'<span class="text-muted small"><i class="fas fa-hand-pointer me-1"></i>Drag to move</span>' +
				'<button type="button" class="btn btn-sm btn-outline-secondary" id="procedureImageResetBtn" data-mdb-ripple-init>Reset View</button>' +
			'</div>' +
			(imageUrls.length > 1
				? '<div class="procedure-detail-thumb-list" id="procedureDetailThumbList">' + thumbsHtml + '</div>'
				: '');

		initProductImageViewer();
	}

	// --------------------------------------------------------------- barcodes

	function resetBarcode1dPreview() {
		barcode1dPreviewToken++;

		if (procedureBarcodePreview) {
			procedureBarcodePreview.removeAttribute('src');
			procedureBarcodePreview.alt = '';
			procedureBarcodePreview.classList.add('d-none');
		}

		if (procedureBarcodeSvg) {
			procedureBarcodeSvg.innerHTML = '';
			procedureBarcodeSvg.classList.add('d-none');
		}

		if (procedureBarcodeEmpty) {
			procedureBarcodeEmpty.textContent = t('reg_barcode_empty');
			procedureBarcodeEmpty.classList.remove('d-none');
		}
	}

	function resetBarcode2dPreview() {
		if (procedureQrCode) {
			procedureQrCode.innerHTML = '';
		}

		if (procedureQrEmpty) {
			procedureQrEmpty.textContent = t('reg_barcode_empty');
			procedureQrEmpty.classList.remove('d-none');
		}

		productQrCodeInstance = null;
	}

	function resetBarcodePreview() {
		resetBarcode1dPreview();
		resetBarcode2dPreview();
	}

	function currentBarcodeFieldValue(field) {
		const input = barcodeFieldInput(field);
		return input ? String(input.value || '').trim() : '';
	}

	function syncBarcodeTabFromFields(options) {
		const opts = options || {};
		const barcode1d = currentBarcodeFieldValue('barcode_1d');
		const barcode2d = currentBarcodeFieldValue('barcode_2d');

		if (procedureBarcodeInput && !procedureBarcodeInput.classList.contains('is-typing-barcode')) {
			procedureBarcodeInput.value = barcode1d;
		}

		if (procedureBarcode2dInput) {
			procedureBarcode2dInput.value = barcode2d;
		}

		renderBarcodePreviews();

		if (opts.showTab) {
			showBarcodesTab();
		}
	}

	function applyBarcodeTextSpacing(svgEl) {
		if (!svgEl) {
			return;
		}

		svgEl.querySelectorAll('text').forEach(function (textEl) {
			textEl.setAttribute('font-family', 'Courier New, monospace');
			textEl.setAttribute('letter-spacing', '0.32em');
			textEl.setAttribute('fill', '#000000');
		});
	}

	function cancelBarcodeTyping() {
		if (barcodeTypingTimer) {
			clearTimeout(barcodeTypingTimer);
			barcodeTypingTimer = null;
		}

		if (procedureBarcodeInput) {
			procedureBarcodeInput.classList.remove('is-typing-barcode');
		}
	}

	function typeBarcodeIntoInput(value, onComplete) {
		cancelBarcodeTyping();

		if (!procedureBarcodeInput) {
			if (typeof onComplete === 'function') {
				onComplete();
			}
			return;
		}

		const target = String(value || '').replace(/\D/g, '').slice(0, 12);

		procedureBarcodeInput.value = '';
		procedureBarcodeInput.classList.add('is-typing-barcode');
		renderBarcode1dPreview('');

		if (!target) {
			procedureBarcodeInput.classList.remove('is-typing-barcode');
			renderBarcode1dPreview('');

			if (typeof onComplete === 'function') {
				onComplete();
			}
			return;
		}

		let index = 0;

		function typeNextCharacter() {
			if (index >= target.length) {
				procedureBarcodeInput.classList.remove('is-typing-barcode');
				renderBarcode1dPreview(procedureBarcodeInput.value);

				if (typeof onComplete === 'function') {
					onComplete();
				}
				return;
			}

			procedureBarcodeInput.value += target.charAt(index);
			renderBarcode1dPreview(procedureBarcodeInput.value);
			index += 1;
			barcodeTypingTimer = setTimeout(typeNextCharacter, 45 + Math.floor(Math.random() * 35));
		}

		typeNextCharacter();
	}

	function showMessagesTab() {
		const messagesTabBtn = document.getElementById('procedureDetailTabMessagesBtn');

		if (messagesTabBtn && typeof mdb !== 'undefined') {
			mdb.Tab.getOrCreateInstance(messagesTabBtn).show();
		}
	}

	let detailMessageRequest = 0;

	function loadDetailMessages() {
		detailMessageRequest += 1;
		const requestId = detailMessageRequest;

		if (detailMessageList) {
			detailMessageList.innerHTML = '';
		}

		if (detailMessageEmpty) {
			detailMessageEmpty.classList.add('d-none');
		}

		if (!config.messagesUrl) {
			if (detailMessageEmpty) {
				detailMessageEmpty.classList.remove('d-none');
			}

			return;
		}

		const formData = new FormData();
		const fields = rejectProductFields();

		Object.keys(fields).forEach(function (key) {
			formData.append('fields[' + key + ']', fields[key] || '');
		});

		fetchApi(config.messagesUrl, {
			method: 'POST',
			body: formData,
		}).then(function (result) {
			if (requestId !== detailMessageRequest || !detailMessageList) {
				return;
			}

			const messages = (result && result.data) || [];

			if (!messages.length) {
				if (detailMessageEmpty) {
					detailMessageEmpty.classList.remove('d-none');
				}

				return;
			}

			detailMessageList.innerHTML = messages.map(function (message) {
				return '<button type="button" class="btn btn-outline-secondary btn-sm procedure-reject-message" data-content="' +
					escapeAttr(message.content || '') + '">' +
					escapeHtml(message.content || '') +
				'</button>';
			}).join('');
		}).catch(function () {
			if (requestId === detailMessageRequest && detailMessageEmpty) {
				detailMessageEmpty.classList.remove('d-none');
			}
		});
	}

	function applyRejectMessageContent(content) {
		const input = document.getElementById('procedureBarcodeRejectReason');

		if (input && !input.readOnly) {
			input.value = content;
			input.focus();
		}

		const saved = productDetailInfo
			? productDetailInfo.querySelector('.procedure-detail-reject-reason-input')
			: null;

		if (saved && !saved.readOnly) {
			saved.value = content;
			saved.classList.remove('is-invalid');
			scheduleRejectReasonSave(saved);
		}
	}

	function setBarcodeDecision(mode, openMessages) {
		if (!productDetailBarcodes) {
			return;
		}

		const rejecting = mode === 'reject';
		const acceptBtn = productDetailBarcodes.querySelector('[data-decision="accept"]');
		const rejectBtn = productDetailBarcodes.querySelector('[data-decision="reject"]');
		const fields = productDetailBarcodes.querySelector('.procedure-barcode-fields');
		const reason = productDetailBarcodes.querySelector('.procedure-barcode-reject');
		const assignBtn = productDetailBarcodes.querySelector('.procedure-barcode-decision-assign');

		if (acceptBtn) {
			acceptBtn.classList.toggle('btn-success', !rejecting);
			acceptBtn.classList.toggle('btn-outline-success', rejecting);
			acceptBtn.setAttribute('aria-pressed', rejecting ? 'false' : 'true');
		}

		if (rejectBtn) {
			rejectBtn.classList.toggle('btn-danger', rejecting);
			rejectBtn.classList.toggle('btn-outline-danger', !rejecting);
			rejectBtn.setAttribute('aria-pressed', rejecting ? 'true' : 'false');
		}

		if (fields) {
			fields.classList.toggle('d-none', rejecting);
		}

		if (assignBtn) {
			assignBtn.classList.toggle('d-none', rejecting);
		}

		if (reason) {
			reason.classList.toggle('d-none', !rejecting);
		}

		if (!rejecting || !openMessages) {
			return;
		}

		showMessagesTab();
		loadDetailMessages();

		const input = document.getElementById('procedureBarcodeRejectReason');

		if (input) {
			input.focus();
		}
	}

	function showBarcodesTab() {
		const barcodesTabBtn = document.getElementById('procedureDetailTabBarcodesBtn');

		if (barcodesTabBtn && typeof mdb !== 'undefined') {
			mdb.Tab.getOrCreateInstance(barcodesTabBtn).show();
		}
	}

	function currentBarcode1dType() {
		return currentBarcodeFieldValue('barcode_1d_type');
	}

	function currentBarcode2dType() {
		return currentBarcodeFieldValue('barcode_2d_type');
	}

	const GS1_FIXED_AI = {
		'00': 18, '01': 14, '02': 14,
		'11': 6, '12': 6, '13': 6, '14': 6, '15': 6, '16': 6, '17': 6, '18': 6, '19': 6,
		'20': 2,
		'402': 17,
		'410': 13, '411': 13, '412': 13, '413': 13, '414': 13, '415': 13, '416': 13, '417': 13, '418': 13, '419': 13,
		'422': 3, '424': 3, '426': 3,
		'7001': 13, '7003': 10, '7006': 6, '7007': 6, '7040': 4,
		'8001': 14, '8005': 6, '8006': 18, '8017': 18, '8018': 18, '8026': 18, '8111': 4,
	};

	(function addGs1MeasureAis() {
		const prefixes = ['310', '311', '312', '313', '314', '315', '316', '320', '321', '322', '323', '324', '325', '326', '327', '328', '329', '330', '331', '332', '333', '334', '335', '336', '337', '340', '341', '342', '343', '344', '345', '346', '347', '348', '349', '350', '351', '352', '353', '354', '355', '356', '357', '360', '361', '362', '363', '364', '365', '366', '367', '368', '369'];

		prefixes.forEach(function (prefix) {
			for (let decimal = 0; decimal <= 9; decimal++) {
				GS1_FIXED_AI[prefix + decimal] = 6;
			}
		});
	}());

	function gs1Parenthesize(value) {
		const text = String(value || '').trim();

		if (text.indexOf('(') !== -1 || !/^\d+$/.test(text)) {
			return text;
		}

		function parse(index) {
			if (index === text.length) {
				return '';
			}

			const widths = [4, 3, 2];

			for (let widthIndex = 0; widthIndex < widths.length; widthIndex++) {
				const width = widths[widthIndex];

				if (index + width > text.length) {
					continue;
				}

				const ai = text.slice(index, index + width);
				const dataLength = GS1_FIXED_AI[ai];

				if (!dataLength || index + width + dataLength > text.length) {
					continue;
				}

				const rest = parse(index + width + dataLength);

				if (rest !== null) {
					return '(' + ai + ')' + text.slice(index + width, index + width + dataLength) + rest;
				}
			}

			return null;
		}

		return parse(0) || text;
	}

	function barcode1dSymbol(type) {
		const symbols = {
			ean13: 'ean13',
			ean8: 'ean8',
			upca: 'upca',
			upce: 'upce',
			itf14: 'itf14',
			gs1128: 'gs1-128',
			code128: 'code128',
			code39: 'code39',
		};

		return symbols[normalizeBarcodeType(type)] || '';
	}

	function barcode2dSymbol(type) {
		const key = String(type || '').toLowerCase().replace(/[^a-z0-9]/g, '');
		const symbols = {
			qr: 'qrcode',
			qrcode: 'qrcode',
			datamatrix: 'datamatrix',
			gs1datamatrix: 'gs1datamatrix',
			pdf417: 'pdf417',
			aztec: 'azteccode',
		};

		return symbols[key] || '';
	}

	function barcodePreviewSpec(type, value) {
		const typeKey = normalizeBarcodeType(type);
		const text = String(value || '').trim();
		const formats = {
			ean13: 'EAN13',
			ean8: 'EAN8',
			upca: 'UPC',
			upce: 'UPCE',
			itf14: 'ITF14',
			code128: 'CODE128',
			code39: 'CODE39',
			gs1128: 'CODE128',
		};
		const bodyLengths = { ean13: 12, ean8: 7, upca: 11, itf14: 13 };
		const format = formats[typeKey];

		if (!format || !text) {
			return null;
		}

		const valid = barcode1dMatches(typeKey, text);
		const bodyReady = !!bodyLengths[typeKey] && new RegExp('^\\d{' + bodyLengths[typeKey] + '}$').test(text);

		if (!valid && !bodyReady) {
			return null;
		}

		if (typeKey === 'gs1128') {
			return {
				format: format,
				value: text.replace(/[()]/g, ''),
				text: text,
				ean128: true,
			};
		}

		return {
			format: format,
			value: text,
			wideText: typeKey === 'ean13' || typeKey === 'ean8' || typeKey === 'upca' || typeKey === 'upce' || typeKey === 'itf14',
		};
	}

	function barcodeValueStillShort(type, value) {
		const fullLengths = { ean13: 13, ean8: 8, upca: 12, upce: 8, itf14: 14 };
		const fullLength = fullLengths[normalizeBarcodeType(type)];

		return !!fullLength && String(value || '').length < fullLength;
	}

	function serverBarcodePreviewUrl(type, value) {
		const typeKey = normalizeBarcodeType(type);
		const serverTypes = { ean13: true, itf14: true, gs1128: true, code128: true, code39: true };

		if (!config.barcodePreviewUrl || !serverTypes[typeKey] || !barcodePreviewSpec(type, value)) {
			return '';
		}

		const params = new URLSearchParams();
		params.set('barcode_type', type);
		params.set('start_number', String(value || '').trim());
		params.set('bar_height', '60');
		params.set('bar_width', '2');
		params.set('padding_top', '8');
		params.set('padding_right', '6');
		params.set('padding_bottom', '8');
		params.set('padding_left', '6');
		params.set('font', 'arial');
		params.set('font_size', '14');
		params.set('letter_spacing', '0');
		params.set('text_gap', typeKey === 'itf14' ? '6' : '4');
		params.set('scale', '1');
		params.set('background', '#ffffff');
		params.set('barcode_color', '#000000');

		return config.barcodePreviewUrl + '?' + params.toString();
	}

	function showServerBarcodePreview(url, barcodeValue) {
		const token = barcode1dPreviewToken;

		if (!procedureBarcodePreview) {
			return;
		}

		if (procedureBarcodeEmpty) {
			procedureBarcodeEmpty.classList.add('d-none');
		}

		procedureBarcodePreview.onload = function () {
			if (token !== barcode1dPreviewToken) {
				return;
			}

			procedureBarcodePreview.classList.remove('d-none');

			if (procedureBarcodeEmpty) {
				procedureBarcodeEmpty.classList.add('d-none');
			}
		};
		procedureBarcodePreview.onerror = function () {
			if (token !== barcode1dPreviewToken) {
				return;
			}

			procedureBarcodePreview.classList.add('d-none');

			if (procedureBarcodeEmpty) {
				procedureBarcodeEmpty.textContent = t('reg_barcode_render_failed');
				procedureBarcodeEmpty.classList.remove('d-none');
			}
		};
		procedureBarcodePreview.alt = barcodeValue;
		procedureBarcodePreview.src = url;
	}

	function renderBarcode1dPreview(value) {
		const barcodeValue = (value || '').trim();
		const barcodeType = currentBarcode1dType();
		const spec = barcodePreviewSpec(barcodeType, barcodeValue);
		const previewUrl = serverBarcodePreviewUrl(barcodeType, barcodeValue);

		resetBarcode1dPreview();

		if (procedureBarcodeFullValue) {
			if (barcodeType && barcodeValue) {
				procedureBarcodeFullValue.textContent = t('reg_barcode_typed', {
					type: barcodeType,
					value: barcodeValue,
				});
			} else if (barcodeType) {
				procedureBarcodeFullValue.textContent = t('reg_barcode_typed_empty', { type: barcodeType });
			} else {
				procedureBarcodeFullValue.textContent = t('reg_barcode_full');
			}
		}

		if (!barcodeValue) {
			return;
		}

		if (previewUrl) {
			showServerBarcodePreview(previewUrl, barcodeValue);
			return;
		}

		if (typeof bwipjs !== 'undefined' && procedureBarcodeSvg && spec) {
			try {
				const canvas = document.createElement('canvas');
				const typeKey = normalizeBarcodeType(barcodeType);
				const retailText = typeKey === 'ean13' || typeKey === 'ean8' || typeKey === 'upca' || typeKey === 'upce';
				const options = {
					bcid: barcode1dSymbol(barcodeType),
					text: spec.ean128 ? gs1Parenthesize(barcodeValue) : spec.value,
					scale: 3,
					height: 12,
					includetext: true,
					textfont: 'OCR-B',
					textsize: 9,
				};

				if (retailText) {
					options.text1font = 'OCR-B';
					options.text1size = 11;
				} else {
					options.textxalign = 'center';
				}

				if (spec.ean128) {
					options.dontlint = true;
				}

				bwipjs.toCanvas(canvas, options);
				procedureBarcodeSvg.innerHTML = '';
				procedureBarcodeSvg.appendChild(canvas);
				procedureBarcodeSvg.classList.remove('d-none');

				if (procedureBarcodeEmpty) {
					procedureBarcodeEmpty.classList.add('d-none');
				}
			} catch (error) {
				if (procedureBarcodeEmpty && !barcodeValueStillShort(barcodeType, barcodeValue)) {
					procedureBarcodeEmpty.textContent = t('reg_barcode_render_failed');
					procedureBarcodeEmpty.classList.remove('d-none');
				}
			}

			return;
		}

		if (typeof JsBarcode !== 'undefined' && procedureBarcodeSvg && spec) {
			try {
				const options = {
					format: spec.format,
					lineColor: '#000000',
					background: '#ffffff',
					width: 2,
					height: 72,
					displayValue: true,
					font: 'Courier New, monospace',
					fontSize: 16,
					textMargin: 6,
					margin: 8,
				};

				if (spec.text) {
					options.text = spec.text;
				}

				if (spec.ean128) {
					options.ean128 = true;
				}

				const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
				procedureBarcodeSvg.innerHTML = '';
				procedureBarcodeSvg.appendChild(svg);
				JsBarcode(svg, spec.value, options);

				if (spec.wideText) {
					applyBarcodeTextSpacing(svg);
				}

				procedureBarcodeSvg.classList.remove('d-none');

				if (procedureBarcodeEmpty) {
					procedureBarcodeEmpty.classList.add('d-none');
				}
			} catch (error) {
				if (procedureBarcodeEmpty) {
					procedureBarcodeEmpty.textContent = t('reg_barcode_render_failed');
					procedureBarcodeEmpty.classList.remove('d-none');
				}
			}
		} else if (procedureBarcodeEmpty && barcodeType && !barcodeValueStillShort(barcodeType, barcodeValue)) {
			procedureBarcodeEmpty.textContent = t('reg_barcode_render_failed');
			procedureBarcodeEmpty.classList.remove('d-none');
		}
	}

	function showBarcode2dFailure() {
		if (procedureQrEmpty) {
			procedureQrEmpty.textContent = t('reg_barcode_render_failed');
			procedureQrEmpty.classList.remove('d-none');
		}
	}

	function showBarcode2dCanvas(canvas) {
		if (!procedureQrCode) {
			return;
		}

		procedureQrCode.innerHTML = '';
		procedureQrCode.appendChild(canvas);

		if (procedureQrEmpty) {
			procedureQrEmpty.classList.add('d-none');
		}
	}

	function renderBarcode2dWithQrCode(barcodeValue) {
		if (typeof QRCode === 'undefined' || !procedureQrCode) {
			showBarcode2dFailure();
			return;
		}

		try {
			procedureQrCode.innerHTML = '';
			productQrCodeInstance = new QRCode(procedureQrCode, {
				text: barcodeValue,
				width: 180,
				height: 180,
				colorDark: '#000000',
				colorLight: '#ffffff',
				correctLevel: QRCode.CorrectLevel.M,
			});

			if (procedureQrEmpty) {
				procedureQrEmpty.classList.add('d-none');
			}
		} catch (error) {
			showBarcode2dFailure();
		}
	}

	function renderBarcode2dPreview(value) {
		const barcodeValue = (value || '').trim();
		const barcodeType = currentBarcode2dType();
		const symbol = barcode2dSymbol(barcodeType) || (barcodeType ? '' : 'qrcode');
		const typeLabel = barcodeType || (symbol === 'qrcode' ? 'QR' : '');
		const renderToken = ++barcode2dRenderToken;

		resetBarcode2dPreview();

		if (procedureBarcode2dMeta) {
			if (barcodeValue && typeLabel) {
				procedureBarcode2dMeta.textContent = t('reg_barcode_2d_typed', {
					type: typeLabel,
					value: barcodeValue,
				});
			} else if (typeLabel) {
				procedureBarcode2dMeta.textContent = t('reg_barcode_2d_typed_empty', { type: typeLabel });
			} else {
				procedureBarcode2dMeta.textContent = t('reg_barcode_2d_meta');
			}
		}

		if (!barcodeValue) {
			return;
		}

		if (!symbol) {
			showBarcode2dFailure();
			return;
		}

		if (typeof bwipjs !== 'undefined' && procedureQrCode) {
			try {
				const canvas = document.createElement('canvas');
				const rendered = bwipjs.toCanvas(canvas, {
					bcid: symbol,
					text: barcodeValue,
					scale: symbol === 'pdf417' ? 2 : 3,
					paddingwidth: 1,
					paddingheight: 1,
				});

				if (rendered && typeof rendered.then === 'function') {
					rendered.then(function () {
						if (renderToken !== barcode2dRenderToken) {
							return;
						}

						showBarcode2dCanvas(canvas);
					}).catch(function () {
						if (renderToken === barcode2dRenderToken) {
							showBarcode2dFailure();
						}
					});
					return;
				}

				showBarcode2dCanvas(canvas);
			} catch (error) {
				showBarcode2dFailure();
			}

			return;
		}

		if (symbol === 'qrcode') {
			renderBarcode2dWithQrCode(barcodeValue);
			return;
		}

		showBarcode2dFailure();
	}

	function renderBarcodePreviews() {
		const barcode1d = procedureBarcodeInput ? procedureBarcodeInput.value : currentBarcodeFieldValue('barcode_1d');
		const barcode2d = procedureBarcode2dInput ? procedureBarcode2dInput.value : currentBarcodeFieldValue('barcode_2d');

		renderBarcode1dPreview(barcode1d);
		renderBarcode2dPreview(barcode2d);
	}

	function renderBarcodePreview(value) {
		if (value !== undefined && value !== null && procedureBarcodeInput) {
			procedureBarcodeInput.value = value;
		}

		renderBarcodePreviews();
	}

	// ---------------------------------------------------------- import modal

	function initImportModal() {
		if (typeof mdb === 'undefined' || !importModalEl) {
			return;
		}

		importModal = mdb.Modal.getOrCreateInstance(importModalEl);
		importModalEl.addEventListener('shown.mdb.modal', openImportGrid);
		importModalEl.addEventListener('hidden.mdb.modal', resetImportModal);
	}

	function setImportLoading(isLoading) {
		if (importLoadingEl) {
			importLoadingEl.classList.toggle('d-none', !isLoading);
		}
	}

	function fileRenderer(row, columnfield, value) {
		return JqxGrid.htmlCellRenderer(
			'<i class="fas fa-file-zipper me-1 text-primary"></i>' + JqxGrid.escapeAttr(value)
		);
	}

	function createImportGrid() {
		importGrid = JqxGrid.remote('#procedureImportGrid', {
			url: baseUrl + '/import_list',
			root: 'registrations',
			pagesize: 10,
			pagesizeoptions: ['10', '20', '50'],
			height: Math.max(320, window.innerHeight - 240),
			emptyMessage: t('reg_no_completed'),
			datafields: [
				{ name: 'id', type: 'number' },
				{ name: 'file_name', type: 'string' },
				{ name: 'procedure_number', type: 'string' },
				{ name: 'organization_name', type: 'string' },
				{ name: 'processor_name', type: 'string' },
				{ name: 'total_products', type: 'number' },
				{ name: 'approved', type: 'number' },
				{ name: 'rejected', type: 'number' },
				{ name: 'created_at', type: 'string' },
			],
			columns: [
				{ text: '#', datafield: '__rownum', sortable: false, filterable: false, width: 60, align: 'center', cellsalign: 'center', cellsrenderer: JqxGrid.rowNumberRenderer },
				{ text: t('reg_file'), datafield: 'file_name', width: 240, cellsrenderer: fileRenderer },
				{ text: t('reg_procedure'), datafield: 'procedure_number', width: 130 },
				{ text: t('reg_organization'), datafield: 'organization_name' },
				{ text: t('reg_processor'), datafield: 'processor_name', width: 150 },
				{ text: t('reg_products'), datafield: 'total_products', width: 100, cellsalign: 'right' },
				{ text: t('reg_approved'), datafield: 'approved', width: 100, cellsalign: 'right' },
				{ text: t('reg_rejected'), datafield: 'rejected', width: 100, cellsalign: 'right' },
				{ text: t('reg_completed'), datafield: 'created_at', width: 160 },
			],
			getParams: function () {
				const search = importSearchInput ? importSearchInput.value.trim() : '';
				return search ? { q: search } : {};
			},
			onLoad: function () {
				setImportLoading(false);
			},
			onError: function () {
				setImportLoading(false);
				showToast(t('reg_load_completed_failed'), 'error');
			},
		});

		if (importGrid) {
			importGrid.$el.on('rowclick', function (event) {
				const args = event.args;
				const rowdata = args.row && args.row.bounddata
					? args.row.bounddata
					: importGrid.$el.jqxGrid('getrowdata', args.rowindex);

				if (rowdata && rowdata.id) {
					importRegistrationTab(rowdata.id);
				}
			});
		}
	}

	function openImportGrid() {
		if (!importGrid) {
			createImportGrid();
		} else {
			importGrid.gotoFirst();
			importGrid.reload();
		}
	}

	function resetImportModal() {
		scheduleImportSearch.cancel();

		if (importSearchInput) {
			importSearchInput.value = '';
		}

		setImportLoading(false);
	}

	const scheduleImportSearch = debounce(function () {
		if (importGrid) {
			importGrid.gotoFirst();
			importGrid.reload();
		}
	}, 300);

	function refreshImportedTab(tab) {
		const key = String(tab.product_registration_id);
		tab.imported = true;
		tabData.set(key, tab);

		const tabButton = document.getElementById('product-registration-tab-' + key + '-tab');
		const pane = paneFor(key);

		if (tabButton) {
			tabButton.removeAttribute('data-completed');
			tabButton.setAttribute('data-imported', 'true');

			const completedIcon = tabButton.querySelector('.procedure-tab-completed-icon');

			if (completedIcon) {
				completedIcon.remove();
			}
		}

		if (pane) {
			pane.setAttribute('data-imported', 'true');
			const actions = pane.querySelector('.procedure-tab-meta .ms-auto');

			if (actions) {
				actions.outerHTML = buildTabActionButton(tab, true);
			}

			ensureGrid(key);
		}
	}

	function importRegistrationTab(registrationId) {
		if (!registrationId) {
			return;
		}

		setImportLoading(true);

		fetchApi(baseUrl + '/import_tab/' + registrationId)
			.then(function (result) {
				const tab = result.tab;

				if (procedureTabs.tabExists(registrationId)) {
					refreshImportedTab(tab);
					procedureTabs.activateTab(registrationId);
				} else {
					procedureTabs.prependTabs([tab], { imported: true });
				}

				if (importModal) {
					importModal.hide();
				}

				showToast(result.message || t('reg_imported'), 'success');
			})
			.catch(function (error) {
				showToast(error.message || t('reg_import_failed'), 'error');
			})
			.finally(function () {
				setImportLoading(false);
			});
	}

	// --------------------------------------------------------------- tab html

	function buildTableHtml() {
		return '<div class="product-registration-grid"></div>';
	}

	function buildFactoryAlert(tab) {
		if (!tab || !Array.isArray(tab.unregistered_factories) || !tab.unregistered_factories.length) {
			return '';
		}

		return '<div class="procedure-factory-alert" role="alert">' +
			'<i class="fas fa-exclamation-triangle me-2" aria-hidden="true"></i>' +
			escapeHtml(t('reg_factory_not_registered')) +
		'</div>';
	}

	function buildTabNavCloseButton(tab, isCompleted) {
		if (isCompleted) {
			return '<button type="button" class="procedure-tab-nav-close product-registration-tab-close-btn"' +
				' data-product-registration-id="' + tab.product_registration_id + '"' +
				' data-file-name="' + escapeAttr(tab.file_name) + '"' +
				' aria-label="' + t('reg_close_tab') + '"' +
				' data-mdb-ripple-init>' +
				'<i class="fas fa-times" aria-hidden="true"></i>' +
			'</button>';
		}

		return '<button type="button" class="procedure-tab-nav-close product-registration-tab-delete-btn"' +
			' data-product-registration-id="' + tab.product_registration_id + '"' +
			' data-file-name="' + escapeAttr(tab.file_name) + '"' +
			' aria-label="' + t('reg_close_tab') + '"' +
			' data-mdb-ripple-init>' +
			'<i class="fas fa-times" aria-hidden="true"></i>' +
		'</button>';
	}

	function buildTabButton(tab, isActive, isImported) {
		const isCompleted = String(tab.status || '').toLowerCase() === 'completed';
		const showSavedCheck = isCompleted || String(tab.status || '').toLowerCase() === 'saved';
		const showProcessing = !showSavedCheck && String(tab.status || '').toLowerCase() === 'processing';

		return '<li class="nav-item procedure-tab-nav-item" role="presentation">' +
			'<div class="procedure-tab-nav-wrap">' +
				'<button class="nav-link' + (isActive ? ' active' : '') + '" ' +
					'id="product-registration-tab-' + tab.product_registration_id + '-tab" ' +
					'data-mdb-tab-init ' +
					'data-mdb-target="#product-registration-tab-' + tab.product_registration_id + '" ' +
					'type="button" role="tab" ' +
					'aria-controls="product-registration-tab-' + tab.product_registration_id + '" ' +
					'aria-selected="' + (isActive ? 'true' : 'false') + '" ' +
					'data-product-registration-id="' + tab.product_registration_id + '"' +
					(isImported ? ' data-imported="true"' : '') +
					(isCompleted ? ' data-completed="true"' : '') + '>' +
					'<i class="fas ' + (/\.(xls|xlsx)$/i.test(tab.file_name || '') ? 'fa-file-excel' : 'fa-file-zipper') + ' me-1"></i>' + escapeHtml(tab.file_name) +
					'<span class="badge bg-secondary ms-2">' + (tab.rows || []).length + '</span>' +
					(showSavedCheck
						? '<i class="fas fa-check ms-2 procedure-tab-completed-icon" aria-hidden="true"></i>'
						: '') +
					(showProcessing
						? '<i class="fas fa-spinner fa-spin ms-2 procedure-tab-processing-icon" title="' + escapeAttr(t('reg_processing')) + '" aria-label="' + escapeAttr(t('reg_processing')) + '"></i>'
						: '') +
				'</button>' +
				buildTabNavCloseButton(tab, isCompleted || isImported) +
			'</div>' +
		'</li>';
	}

	function setRegistrationStatus(registrationId, status) {
		const nextStatus = String(status || '');

		if (!nextStatus) {
			return;
		}

		const key = String(registrationId);
		const tab = tabData.get(key);

		if (tab) {
			tab.status = nextStatus;
		}

		const pane = paneFor(key);
		const statusEl = pane ? pane.querySelector('.procedure-tab-status-value') : null;

		if (statusEl) {
			statusEl.textContent = nextStatus;
		}

		syncTabStatusIcon(key, nextStatus);
		syncTabActions(key);
	}

	function syncTabStatusIcon(registrationId, status) {
		const tabButton = document.getElementById('product-registration-tab-' + registrationId + '-tab');

		if (!tabButton) {
			return;
		}

		const normalized = String(status || '').toLowerCase();
		const processingIcon = tabButton.querySelector('.procedure-tab-processing-icon');

		if (normalized === 'processing') {
			tabButton.removeAttribute('data-completed');
			const completedIcon = tabButton.querySelector('.procedure-tab-completed-icon');

			if (completedIcon) {
				completedIcon.remove();
			}

			if (processingIcon) {
				return;
			}

			const icon = document.createElement('i');
			icon.className = 'fas fa-spinner fa-spin ms-2 procedure-tab-processing-icon';
			icon.title = t('reg_processing');
			icon.setAttribute('aria-label', t('reg_processing'));
			tabButton.appendChild(icon);
			return;
		}

		if (processingIcon) {
			processingIcon.remove();
		}
	}

	function markRegistrationSaved(registrationId, status) {
		const key = String(registrationId);
		const savedStatus = status || 'completed';
		const tab = tabData.get(key);

		if (tab) {
			tab.status = savedStatus;
		}

		const pane = paneFor(key);
		const statusEl = pane ? pane.querySelector('.procedure-tab-status-value') : null;

		if (statusEl) {
			statusEl.textContent = savedStatus;
		}

		const tabButton = document.getElementById('product-registration-tab-' + key + '-tab');

		if (tabButton) {
			tabButton.setAttribute('data-completed', 'true');
			syncTabStatusIcon(key, savedStatus);

			if (!tabButton.querySelector('.procedure-tab-completed-icon')) {
				const icon = document.createElement('i');
				icon.className = 'fas fa-check ms-2 procedure-tab-completed-icon';
				icon.setAttribute('aria-hidden', 'true');
				tabButton.appendChild(icon);
			}
		}

		const actions = pane ? pane.querySelector('.procedure-tab-meta .ms-auto') : null;

		if (actions && tab) {
			actions.outerHTML = buildCompletedTabActions(tab);
		}

		document.querySelectorAll('.product-registration-tab-delete-btn[' + ID_ATTR + '="' + key + '"]').forEach(function (button) {
			button.classList.remove('product-registration-tab-delete-btn', 'btn-outline-danger', 'btn-outline-secondary');
			button.classList.add('product-registration-tab-close-btn');

			if (button.classList.contains('procedure-tab-nav-close')) {
				button.setAttribute('aria-label', t('reg_close_tab'));
				return;
			}

			button.classList.add('btn-outline-secondary');
			button.innerHTML = '<i class="fas fa-times me-1"></i> ' + escapeHtml(t('common_close'));
		});

		if (activeDetail && String(activeDetail.regId) === key && productModalTitle) {
			const badge = productModalTitle.querySelector('.badge');

			if (badge) {
				badge.textContent = savedStatus;
			}

			updateReviewButtonState();
		}
	}

	function rowIndexForItem(registrationId, itemId) {
		const tab = tabData.get(String(registrationId));

		if (!tab) {
			return -1;
		}

		return (tab.rows || []).findIndex(function (row) {
			return String(row.id) === String(itemId);
		});
	}

	function syncOpenBarcodeInputs(itemId, typeValue, barcodeValue) {
		const typeInput = barcodeFieldInput('barcode_1d_type');
		const valueInput = barcodeFieldInput('barcode_1d');

		if (typeInput && typeInput.getAttribute('data-item-id') === String(itemId)) {
			typeInput.value = typeValue;
			typeInput.setAttribute('data-saved-value', typeValue);
			syncGs1AiSelector(typeInput);
		}

		if (valueInput && valueInput.getAttribute('data-item-id') === String(itemId)) {
			valueInput.value = barcodeValue;
			valueInput.setAttribute('data-saved-value', barcodeValue);
			syncBarcodeTabFromFields({ showTab: true });
		}
	}

	function syncOpenBarcode2dInputs(itemId, typeValue, barcodeValue) {
		const typeInput = barcodeFieldInput('barcode_2d_type');
		const valueInput = barcodeFieldInput('barcode_2d');
		let changed = false;

		if (typeInput && typeInput.getAttribute('data-item-id') === String(itemId)) {
			typeInput.value = typeValue;
			typeInput.setAttribute('data-saved-value', typeValue);
			changed = true;
		}

		if (valueInput && valueInput.getAttribute('data-item-id') === String(itemId)) {
			valueInput.value = barcodeValue;
			valueInput.setAttribute('data-saved-value', barcodeValue);
			changed = true;
		}

		if (changed) {
			syncBarcodeTabFromFields({ showTab: true });
		}
	}

	function applyAutoProcessResult(registrationId, data) {
		const payload = data || {};

		(payload.assigned || []).forEach(function (item) {
			const assignedType = item.barcode_1d_type || 'EAN-13';

			applyBarcodeFieldLocally(registrationId, item.id, 'barcode_1d_type', assignedType);
			applyBarcodeFieldLocally(registrationId, item.id, 'barcode_1d', item.barcode);
			const assigned2dType = item.barcode_2d_type || 'QR';
			applyBarcodeFieldLocally(registrationId, item.id, 'barcode_2d_type', assigned2dType);
			applyBarcodeFieldLocally(registrationId, item.id, 'barcode_2d', item.barcode_2d || '');
			syncOpenBarcodeInputs(item.id, assignedType, item.barcode);
			syncOpenBarcode2dInputs(item.id, assigned2dType, item.barcode_2d || '');

			const rowIndex = rowIndexForItem(registrationId, item.id);

			if (rowIndex >= 0) {
				markRowAccepted(registrationId, rowIndex);
			}
		});

		(payload.approved || []).forEach(function (item) {
			if (item.barcode_2d) {
				applyBarcodeFieldLocally(registrationId, item.id, 'barcode_2d_type', item.barcode_2d_type || 'QR');
				applyBarcodeFieldLocally(registrationId, item.id, 'barcode_2d', item.barcode_2d);
				syncOpenBarcode2dInputs(item.id, item.barcode_2d_type || 'QR', item.barcode_2d);
			}

			const rowIndex = rowIndexForItem(registrationId, item.id);

			if (rowIndex >= 0) {
				markRowAccepted(registrationId, rowIndex);
			}
		});

		(payload.rejected || []).forEach(function (item) {
			const rowIndex = rowIndexForItem(registrationId, item.id);

			if (rowIndex >= 0) {
				markRowRejected(registrationId, rowIndex, item.message);
			}
		});

		(payload.cleared || []).forEach(function (item) {
			applyBarcodeFieldLocally(registrationId, item.id, 'barcode_1d_type', '');
			applyBarcodeFieldLocally(registrationId, item.id, 'barcode_1d', '');
			syncOpenBarcodeInputs(item.id, '', '');
		});

		(payload.warned || []).forEach(function (item) {
			const rowIndex = rowIndexForItem(registrationId, item.id);

			if (rowIndex >= 0) {
				markRowWarning(registrationId, rowIndex, item.message);
			}
		});

		if (payload.registration_status) {
			setRegistrationStatus(registrationId, payload.registration_status);
		}

		if (activeDetail && String(activeDetail.regId) === String(registrationId)) {
			syncModalHeaderForRow(activeDetail.regId, activeDetail.rowIndex);
			updateReviewButtonState();
		}
	}

	function autoProcessPayload(errorOrResult) {
		const body = errorOrResult && errorOrResult.response && errorOrResult.response.data;

		if (body && body.data) {
			return body.data;
		}

		return errorOrResult && errorOrResult.data ? errorOrResult.data : {};
	}

	const AUTO_PROCESS_STEP_MS = 100;
	const autoProcessRuns = new Map();

	function autoProcessButton(registrationId) {
		return document.querySelector('.product-registration-tab-auto-process-btn[' + ID_ATTR + '="' + registrationId + '"]');
	}

	function setAutoProcessButtonRunning(button, running) {
		if (!button) {
			return;
		}

		button.setAttribute('data-auto-process-state', running ? 'running' : 'idle');
		button.classList.toggle('btn-outline-danger', running);
		button.classList.toggle('btn-outline-secondary', !running);
		button.innerHTML = '<i class="fas ' + (running ? 'fa-stop' : 'fa-barcode') + ' me-1"></i> ' +
			escapeHtml(t(running ? 'reg_auto_process_stop' : 'reg_auto_process'));
	}

	function wait(ms) {
		return new Promise(function (resolve) {
			setTimeout(resolve, ms);
		});
	}

	function focusAutoProcessRow(registrationId, data) {
		const payload = data || {};
		const changed = (payload.assigned && payload.assigned[0])
			|| (payload.approved && payload.approved[0])
			|| (payload.rejected && payload.rejected[0])
			|| (payload.cleared && payload.cleared[0])
			|| (payload.warned && payload.warned[0]);

		if (!changed) {
			return;
		}

		const rowIndex = rowIndexForItem(registrationId, changed.id);

		if (rowIndex >= 0) {
			selectGridRow(registrationId, rowIndex);
		}
	}

	function runAutoProcess(button) {
		const registrationId = button.getAttribute(ID_ATTR);
		const tab = tabData.get(String(registrationId));

		if (!registrationId) {
			return Promise.resolve();
		}

		const maxSteps = ((tab && tab.rows) ? tab.rows.length : 0) + 1;
		let assignedCount = 0;
		let approvedCount = 0;
		let rejectedCount = 0;
		let clearedCount = 0;
		let warnedCount = 0;
		let step = 0;
		const run = { stop: false };

		autoProcessRuns.set(String(registrationId), run);
		setAutoProcessButtonRunning(button, true);

		function finish(stopped) {
			if (assignedCount) {
				showToast(t('reg_auto_process_done').replace('%d', String(assignedCount)), 'success');
			}

			if (approvedCount) {
				showToast(t('reg_auto_process_accepted').replace('%d', String(approvedCount)), 'success');
			}

			if (rejectedCount) {
				showToast(t('reg_auto_process_rejected').replace('%d', String(rejectedCount)), 'success');
			}

			if (clearedCount) {
				showToast(t('reg_auto_process_cleared'), 'success');
			}

			if (warnedCount) {
				showToast(t('reg_auto_process_similar').replace('%d', String(warnedCount)), 'success');
			}

			if (stopped) {
				showToast(t('reg_auto_process_stopped'), 'success');
				return;
			}

			if (!assignedCount && !approvedCount && !rejectedCount && !clearedCount && !warnedCount) {
				showToast(t('reg_auto_process_none'), 'success');
			}
		}

		function next() {
			if (run.stop) {
				finish(true);
				return Promise.resolve();
			}

			if (step >= maxSteps) {
				finish(false);
				return Promise.resolve();
			}

			step += 1;

			return fetchApi(baseUrl + '/auto_process/' + registrationId, {
				method: 'POST',
			}).then(function (result) {
				const data = result.data || {};

				if (data.done) {
					finish(false);
					return;
				}

				if (data.confirm_overwrite) {
					if (run.stop) {
						finish(true);
						return;
					}

					return confirmGlobalIdOverwrite(registrationId, data.confirm_overwrite).then(function (followData) {
						if (!followData) {
							finish(!!run.stop);
							return;
						}

						focusAutoProcessRow(registrationId, followData);
						applyAutoProcessResult(registrationId, followData);
						assignedCount += (followData.assigned || []).length;
						approvedCount += (followData.approved || []).length;
						rejectedCount += (followData.rejected || []).length;
						clearedCount += (followData.cleared || []).length;
						warnedCount += (followData.warned || []).length;

						if (run.stop || followData.done) {
							finish(!!run.stop && !followData.done);
							return;
						}

						return wait(AUTO_PROCESS_STEP_MS).then(next);
					});
				}

				focusAutoProcessRow(registrationId, data);

				return wait(1).then(function () {
					applyAutoProcessResult(registrationId, data);
					assignedCount += (data.assigned || []).length;
					approvedCount += (data.approved || []).length;
					rejectedCount += (data.rejected || []).length;
					clearedCount += (data.cleared || []).length;
					warnedCount += (data.warned || []).length;

					if (run.stop) {
						finish(true);
						return;
					}

					return wait(AUTO_PROCESS_STEP_MS).then(next);
				});
			});
		}

		return next().catch(function (error) {
			if (!run.stop) {
				applyAutoProcessResult(registrationId, autoProcessPayload(error));
				showAlert({
					message: error.message || t('reg_barcode_save_failed'),
					variant: 'danger',
				});
			}
		}).finally(function () {
			autoProcessRuns.delete(String(registrationId));
			setAutoProcessButtonRunning(autoProcessButton(registrationId) || button, false);
		});
	}

	function overwriteComparisonTable(rows) {
		const body = (rows || []).map(function (row) {
			const changed = String(row.old || '') !== String(row.new || '');

			return '<tr>' +
				'<th scope="row">' + escapeHtml(row.label || '') + '</th>' +
				'<td>' + escapeHtml(row.old || '') + '</td>' +
				'<td class="' + (changed ? 'global-id-overwrite-changed' : '') + '">' + escapeHtml(row.new || '') + '</td>' +
			'</tr>';
		}).join('');

		return '<div class="table-responsive">' +
			'<table class="table table-sm global-id-overwrite-table mb-0">' +
				'<thead><tr>' +
					'<th>' + escapeHtml(t('reg_global_id_field')) + '</th>' +
					'<th>' + escapeHtml(t('reg_global_id_current')) + '</th>' +
					'<th>' + escapeHtml(t('reg_global_id_incoming')) + '</th>' +
				'</tr></thead>' +
				'<tbody>' + body + '</tbody>' +
			'</table>' +
		'</div>';
	}

	function confirmGlobalIdOverwrite(registrationId, prompt) {
		const message = '<p class="mb-3">' + escapeHtml((prompt && prompt.message) || t('reg_global_id_overwrite')) + '</p>' +
			overwriteComparisonTable(prompt && prompt.rows);

		return showConfirm({
			title: t('reg_global_id_overwrite_title'),
			message: message,
			allowHtml: true,
			size: 'lg',
			confirmLabel: t('common_confirm'),
			confirmClass: 'btn btn-primary',
		}).then(function () {
			return true;
		}).catch(function (error) {
			if (window.isConfirmCancelled(error)) {
				return false;
			}

			throw error;
		}).then(function (confirmed) {
			const run = autoProcessRuns.get(String(registrationId));

			if (run && run.stop) {
				return null;
			}

			const body = new FormData();
			body.append(confirmed ? 'overwrite_item' : 'skip_overwrite_item', String(prompt.item_id));

			return fetchApi(baseUrl + '/auto_process/' + registrationId, {
				method: 'POST',
				body: body,
			}).then(function (result) {
				return result.data || {};
			});
		});
	}

	function confirmAutoProcess(button) {
		const registrationId = button.getAttribute(ID_ATTR);
		const run = autoProcessRuns.get(String(registrationId));

		if (run) {
			run.stop = true;
			return;
		}

		const tab = tabData.get(String(registrationId));

		showConfirm({
			title: (tab && tab.file_name) || t('reg_auto_process'),
			message: t('reg_auto_process_confirm'),
			confirmLabel: t('reg_auto_process'),
			confirmClass: 'btn btn-primary',
		}).then(function () {
			return runAutoProcess(button);
		}).catch(function (error) {
			if (window.isConfirmCancelled(error)) {
				return;
			}

			showAlert({
				message: error.message || t('reg_barcode_save_failed'),
				variant: 'danger',
			});
		});
	}

	function registrationHasPendingItems(registrationId) {
		const tab = tabData.get(String(registrationId));

		if (!tab || !Array.isArray(tab.rows)) {
			return false;
		}

		return tab.rows.some(function (row) {
			const status = normalizeItemStatus(row.item_status || row.status || 'pending');
			return status !== 'approved' && status !== 'rejected';
		});
	}

	function saveRegistrationProducts(button) {
		const registrationId = button.getAttribute(ID_ATTR);

		if (!registrationId) {
			return;
		}

		if (registrationHasPendingItems(registrationId)) {
			showAlert({
				message: t('reg_save_pending'),
				variant: 'danger',
			});
			return;
		}

		button.disabled = true;

		fetchApi(baseUrl + '/save_products/' + registrationId, {
			method: 'POST',
		}).then(function (result) {
			markRegistrationSaved(registrationId, result.data && result.data.status);
			showToast(result.message || t('reg_save_success', { count: result.data && result.data.saved }), 'success');
		}).catch(function (error) {
			button.disabled = false;
			showAlert({
				message: error.message || t('reg_save_failed'),
				variant: 'danger',
			});
		});
	}

	function buildSendButton(tab) {
		return '<button type="button" class="btn btn-sm btn-outline-success product-registration-tab-send-btn"' +
			' data-product-registration-id="' + tab.product_registration_id + '"' +
			' data-mdb-ripple-init>' +
			'<i class="fas fa-paper-plane me-1"></i> ' + escapeHtml(t('reg_send')) +
		'</button>';
	}

	function buildDownloadButton(tab) {
		return '<button type="button" class="btn btn-sm btn-outline-primary product-registration-tab-download-btn"' +
			' data-product-registration-id="' + tab.product_registration_id + '"' +
			' data-mdb-ripple-init>' +
			'<i class="fas fa-download me-1"></i> ' + escapeHtml(t('common_download')) +
		'</button>';
	}

	function buildResetAllButton(tab) {
		return '<button type="button" class="btn btn-sm btn-outline-warning product-registration-tab-reset-all-btn"' +
			' data-product-registration-id="' + tab.product_registration_id + '"' +
			' data-mdb-ripple-init>' +
			'<i class="fas fa-undo me-1"></i> ' + escapeHtml(t('reg_reset_all')) +
		'</button>';
	}

	function buildWorkingTabActions(tab) {
		return '<div class="ms-auto d-flex gap-2">' +
			buildSendButton(tab) +
			'<button type="button" class="btn btn-sm btn-outline-secondary product-registration-tab-auto-process-btn"' +
				' data-product-registration-id="' + tab.product_registration_id + '"' +
				' data-mdb-ripple-init>' +
				'<i class="fas fa-barcode me-1"></i> ' + escapeHtml(t('reg_auto_process')) +
			'</button>' +
			'<button type="button" class="btn btn-sm btn-outline-primary product-registration-tab-save-btn"' +
				' data-product-registration-id="' + tab.product_registration_id + '"' +
				' data-mdb-ripple-init>' +
				'<i class="fas fa-save me-1"></i> ' + escapeHtml(t('common_save')) +
			'</button>' +
			buildResetAllButton(tab) +
		'</div>';
	}

	function buildCompletedTabActions(tab) {
		return '<div class="ms-auto d-flex gap-2">' +
			buildDownloadButton(tab) +
			buildResetAllButton(tab) +
		'</div>';
	}

	function syncTabActions(registrationId) {
		const key = String(registrationId);
		const tab = tabData.get(key);
		const pane = paneFor(key);

		if (!tab || !pane) {
			return;
		}

		const actions = pane.querySelector('.procedure-tab-meta .ms-auto');

		if (!actions) {
			return;
		}

		const isCompleted = String(tab.status || '').toLowerCase() === 'completed';
		const showingCompleted = !!actions.querySelector('.product-registration-tab-download-btn');

		if (isCompleted === showingCompleted) {
			return;
		}

		actions.outerHTML = isCompleted ? buildCompletedTabActions(tab) : buildWorkingTabActions(tab);
	}

	function downloadFileName(disposition, fallback) {
		const header = String(disposition || '');
		const encoded = /filename\*=UTF-8''([^;]+)/i.exec(header);
		const plain = /filename="([^"]+)"/i.exec(header);

		if (encoded) {
			try {
				return decodeURIComponent(encoded[1]);
			} catch (error) {
				return encoded[1];
			}
		}

		if (plain) {
			return plain[1];
		}

		return fallback;
	}

	function downloadRegistration(button) {
		const registrationId = button.getAttribute(ID_ATTR);

		if (!registrationId || button.disabled) {
			return;
		}

		button.disabled = true;

		fetch(baseUrl + '/download/' + registrationId, {
			credentials: 'same-origin',
		}).then(function (response) {
			const type = response.headers.get('content-type') || '';

			if (type.indexOf('application/json') !== -1) {
				return response.json().then(function (data) {
					throw new Error((data && data.message) || t('reg_download_failed'));
				});
			}

			if (!response.ok) {
				throw new Error(t('reg_download_failed'));
			}

			return response.blob().then(function (blob) {
				return {
					blob: blob,
					filename: downloadFileName(response.headers.get('content-disposition'), 'DONE_registration.zip'),
				};
			});
		}).then(function (file) {
			const url = URL.createObjectURL(file.blob);
			const link = document.createElement('a');
			link.href = url;
			link.download = file.filename;
			document.body.appendChild(link);
			link.click();
			link.remove();
			URL.revokeObjectURL(url);
		}).catch(function (error) {
			showToast(error.message || t('reg_download_failed'), 'error');
		}).finally(function () {
			button.disabled = false;
		});
	}

	function buildTabActionButton(tab) {
		if (String(tab.status || '').toLowerCase() === 'completed') {
			return buildCompletedTabActions(tab);
		}

		return buildWorkingTabActions(tab);
	}

	function clearRowBarcodeCells(tab, row) {
		const cells = (row.cells || []).slice();

		[
			['type of 1d barcode'],
			['1d barcode', 'barcode'],
			['type of 2d barcode'],
			['2d barcode'],
		].forEach(function (names) {
			const cellIndex = findColumnIndex(tab.columns || [], names);

			if (cellIndex < 0) {
				return;
			}

			while (cells.length <= cellIndex) {
				cells.push('');
			}

			cells[cellIndex] = '';
		});

		row.cells = cells;
	}

	function applyResetAll(regId) {
		const tab = tabData.get(String(regId));

		if (!tab) {
			return;
		}

		(tab.rows || []).forEach(function (row, rowIndex) {
			row.item_status = 'pending';
			row.status = 'pending';
			row.message = '';
			clearRowBarcodeCells(tab, row);
			refreshGridRow(regId, rowIndex);
		});

		if (activeDetail && String(activeDetail.regId) === String(regId)) {
			const row = getActiveRow();

			if (row) {
				clearOpenBarcodeFields(regId, row.id);
				syncModalHeaderForRow(regId, activeDetail.rowIndex);
			}

			updateAssignableBarcodeDisplay();
			updateReviewButtonState();
		}
	}

	function resetAllProducts(button) {
		const registrationId = button.getAttribute(ID_ATTR);

		if (!registrationId || button.disabled) {
			return;
		}

		showConfirm({
			title: t('reg_reset_all'),
			message: t('reg_reset_all_confirm'),
			confirmLabel: t('reg_reset_all'),
			confirmClass: 'btn btn-warning',
		}).then(function () {
			button.disabled = true;
			flushBarcodeFieldSaves();

			barcodeSaveQueue = barcodeSaveQueue.then(function () {
				return fetchApi(baseUrl + '/reset_all/' + registrationId, { method: 'POST' });
			}).then(function (result) {
				applyResetAll(registrationId);
				setRegistrationStatus(registrationId, result.data && result.data.registration_status);
				showToast(result.message || t('reg_reset_all_success'), 'success');
			}).catch(function (error) {
				showToast(error.message || t('reg_reset_all_failed'), 'error');
			}).finally(function () {
				button.disabled = false;
			});
		}).catch(function (error) {
			if (isConfirmCancelled(error)) {
				return;
			}

			showToast(error.message || t('reg_reset_all_failed'), 'error');
		});
	}

	function buildTabPane(tab, isActive, isImported) {
		return '<div class="tab-pane fade' + (isActive ? ' show active' : '') + '" ' +
			'id="product-registration-tab-' + tab.product_registration_id + '" role="tabpanel" ' +
			'aria-labelledby="product-registration-tab-' + tab.product_registration_id + '-tab" ' +
			'data-product-registration-id="' + tab.product_registration_id + '" ' +
			(isImported ? ' data-imported="true"' : '') + '>' +
			'<div class="procedure-tab-meta d-flex flex-wrap gap-3 mb-3 small text-muted align-items-center">' +
				'<span><strong>' + escapeHtml(t('reg_procedure')) + ':</strong> ' + escapeHtml(tab.procedure_number) + '</span>' +
				'<span><strong>' + escapeHtml(t('reg_factory_name')) + ':</strong> ' + escapeHtml(tab.factory_name || tab.organization_name || '') + '</span>' +
				'<span><strong>' + escapeHtml(t('reg_uploaded')) + ':</strong> ' + escapeHtml(tab.created_at || '') + '</span>' +
				buildTabActionButton(tab, isImported) +
			'</div>' +
			buildFactoryAlert(tab) +
			buildTableHtml(tab) +
		'</div>';
	}

	const procedureTabs = ProcedureTabs.create({
		tabsWrapper: tabsWrapper,
		tabsNav: tabsNav,
		tabsContent: tabsContent,
		initialUpload: initialUpload,
		openUploadBtn: openUploadBtn,
		tabCountEl: tabCount,
		idAttribute: ID_ATTR,
		getTabId: function (tab) {
			return tab.product_registration_id;
		},
		buildTabButton: buildTabButton,
		buildTabPane: buildTabPane,
		deleteUrl: function (registrationId) {
			return baseUrl + '/delete/' + registrationId;
		},
		deleteConfirm: {
			message: t('reg_unassign_confirm'),
			confirmLabel: t('reg_unassign_label'),
			errorMessage: t('reg_delete_failed'),
		},
		deleteConfirmFor: function (registrationId) {
			const tab = tabData.get(String(registrationId));

			if (String(tab && tab.status || '').toLowerCase() === 'completed') {
				return {
					skip: true,
				};
			}

			return null;
		},
		onDelete: function (registrationId) {
			const tab = tabData.get(String(registrationId));

			if (String(tab && tab.status || '').toLowerCase() !== 'completed') {
				return false;
			}

			if (activeDetail && String(activeDetail.regId) === String(registrationId) && productModal) {
				productModal.hide();
			}

			tabData.delete(String(registrationId));
			procedureTabs.closeTab(registrationId);
		},
		deleteBtnSelector: '.product-registration-tab-delete-btn',
		closeBtnSelector: '.product-registration-tab-close-btn',
		closeConfirms: true,
		onBeforePrepend: registerTabData,
		onAfterPrepend: function (tab) {
			ensureGrid(tab.product_registration_id);
		},
	});

	const procedureUpload = ProcedureUpload.create({
		forms: uploadForms,
		uploadModalEl: uploadModalEl,
		openUploadBtn: openUploadBtn,
		uploadUrl: baseUrl + '/upload',
		fileItemStyle: 'span',
		clearInputAfterSelect: true,
		uploadErrorMessage: t('reg_upload_error'),
		hints: {
			empty: t('reg_select_files'),
			selected: function (count) {
				return t('reg_files_ready', { count: count });
			},
			uploading: t('reg_uploading'),
		},
		normalizeFiles: function (fileList) {
			const files = Array.from(fileList || []).filter(function (file) {
				return /\.(zip|xls|xlsx)$/i.test(file.name);
			});

			if (!files.length && fileList && fileList.length) {
				showToast(t('reg_files_only'), 'error');
				return null;
			}

			return files;
		},
		onSuccess: function (result) {
			procedureTabs.prependTabs(result.tabs || []);
		},
	});

	let sendModal = null;
	let pendingSendId = null;
	let incomingRequest = null;

	function sendUserLabel(user) {
		const name = String(user.full_name || '').trim();

		return name || String(user.username || '');
	}

	function renderSendUser(user) {
		const label = sendUserLabel(user);
		const username = String(user.username || '');

		return '<button type="button" class="btn btn-outline-secondary text-start procedure-send-user"' +
			' data-account-id="' + escapeAttr(user.id) + '"' +
			' data-user-name="' + escapeAttr(label) + '">' +
			'<span class="d-block fw-semibold">' + escapeHtml(label) + '</span>' +
			(username && username !== label
				? '<span class="small text-muted">' + escapeHtml(username) + '</span>'
				: '') +
		'</button>';
	}

	function initSendModal() {
		if (typeof mdb === 'undefined' || !sendModalEl) {
			return;
		}

		sendModal = mdb.Modal.getOrCreateInstance(sendModalEl);
	}

	function openSendModal(registrationId) {
		if (!sendModal || !registrationId) {
			return;
		}

		pendingSendId = String(registrationId);

		if (sendUserList) {
			sendUserList.innerHTML = '';
		}

		if (sendEmpty) {
			sendEmpty.classList.add('d-none');
		}

		if (sendLoading) {
			sendLoading.classList.remove('d-none');
		}

		sendModal.show();

		fetchApi(baseUrl + '/assignees').then(function (result) {
			if (pendingSendId !== String(registrationId)) {
				return;
			}

			const users = result.users || [];

			if (sendLoading) {
				sendLoading.classList.add('d-none');
			}

			if (!users.length) {
				if (sendEmpty) {
					sendEmpty.classList.remove('d-none');
				}
				return;
			}

			if (sendUserList) {
				sendUserList.innerHTML = users.map(renderSendUser).join('');
			}
		}).catch(function (error) {
			if (sendModal) {
				sendModal.hide();
			}

			showAlert({
				message: error.message || t('reg_send_failed'),
				variant: 'danger',
			});
		});
	}

	function finishSend(registrationId) {
		if (activeDetail && String(activeDetail.regId) === String(registrationId) && productModal) {
			productModal.hide();
		}

		tabData.delete(String(registrationId));
		procedureTabs.closeTab(registrationId);
	}

	function confirmSend(accountId, userName) {
		const registrationId = pendingSendId;

		if (!registrationId || !accountId || !sendModalEl) {
			return;
		}

		function ask() {
			showConfirm({
				title: t('reg_send'),
				message: t('reg_send_confirm', { name: userName }),
				confirmLabel: t('reg_send'),
				confirmClass: 'btn btn-primary',
			}).then(function () {
				const formData = new FormData();
				formData.append('account_id', accountId);

				return fetchApi(baseUrl + '/assign/' + registrationId, {
					method: 'POST',
					body: formData,
				});
			}).then(function (result) {
				if (!result) {
					return;
				}

				finishSend(registrationId);
				showToast(result.message || t('reg_send_success'), 'success');
			}).catch(function (error) {
				if (window.isConfirmCancelled(error)) {
					return;
				}

				showAlert({
					message: error.message || t('reg_send_failed'),
					variant: 'danger',
				});
			});
		}

		sendModalEl.addEventListener('hidden.mdb.modal', function onHidden() {
			sendModalEl.removeEventListener('hidden.mdb.modal', onHidden);
			ask();
		});
		sendModal.hide();
	}

	function currentRegistrationIds() {
		if (!tabsNav) {
			return [];
		}

		return Array.from(tabsNav.querySelectorAll('.nav-link[' + ID_ATTR + ']')).map(function (button) {
			return button.getAttribute(ID_ATTR);
		}).filter(Boolean);
	}

	function pullIncomingRegistrations() {
		if (incomingRequest || document.hidden) {
			return;
		}

		const ids = currentRegistrationIds().join(',');
		incomingRequest = fetchApi(baseUrl + '/incoming?ids=' + encodeURIComponent(ids)).then(function (result) {
			const tabs = result.tabs || [];

			if (!tabs.length) {
				return;
			}

			procedureTabs.prependTabs(tabs, { activate: false });
			showToast(t('reg_send_received'), 'success');
		}).catch(function () {
			return null;
		}).finally(function () {
			incomingRequest = null;
		});
	}

	function watchIncomingRegistrations() {
		window.setInterval(pullIncomingRegistrations, 10000);
		window.addEventListener('focus', pullIncomingRegistrations);
		document.addEventListener('visibilitychange', function () {
			if (!document.hidden) {
				pullIncomingRegistrations();
			}
		});
	}

	if (sendUserList) {
		sendUserList.addEventListener('click', function (event) {
			const button = event.target.closest('.procedure-send-user');

			if (!button) {
				return;
			}

			confirmSend(button.getAttribute('data-account-id'), button.getAttribute('data-user-name') || '');
		});
	}

	if (tabsContent) {
		tabsContent.addEventListener('click', function (event) {
			const downloadButton = event.target.closest('.product-registration-tab-download-btn');

			if (downloadButton) {
				downloadRegistration(downloadButton);
				return;
			}

			const sendButton = event.target.closest('.product-registration-tab-send-btn');

			if (sendButton) {
				openSendModal(sendButton.getAttribute(ID_ATTR));
				return;
			}

			const autoButton = event.target.closest('.product-registration-tab-auto-process-btn');

			if (autoButton) {
				if (!autoButton.disabled) {
					confirmAutoProcess(autoButton);
				}

				return;
			}

			const resetAllButton = event.target.closest('.product-registration-tab-reset-all-btn');

			if (resetAllButton) {
				resetAllProducts(resetAllButton);
				return;
			}

			const button = event.target.closest('.product-registration-tab-save-btn');

			if (!button || button.disabled) {
				return;
			}

			saveRegistrationProducts(button);
		});
	}

	procedureUpload.init();
	procedureTabs.init();
	initSendModal();
	watchIncomingRegistrations();

	initImportModal();
	initProductModal();
	ensureRejectModal();

	// Build a tab's grid when it becomes visible (and the similar-products grid).
	document.addEventListener('shown.mdb.tab', function (event) {
		const tabButton = event.target.closest('[' + ID_ATTR + ']');

		if (tabButton && tabsNav && tabsNav.contains(tabButton)) {
			ensureGrid(tabButton.getAttribute(ID_ATTR));
		}

		if (event.target.id === 'procedureDetailTabSimilarBtn') {
			ensureSimilarGrid();
			loadAvailableEan();
		}
	});

	const availableEanList = document.getElementById('procedureAvailableEanList');

	if (availableEanList) {
		availableEanList.addEventListener('click', function (event) {
			const button = event.target.closest('.procedure-available-ean-item');

			if (button) {
				applyAvailableEan(button);
			}
		});
	}

	if (similarSearchInput) {
		similarSearchInput.addEventListener('input', function () {
			toggleSimilarClear();
		});

		similarSearchInput.addEventListener('keydown', function (event) {
			if (event.key === 'Enter') {
				event.preventDefault();
				runSimilarNameSearch();
			}
		});
	}

	if (similarSearchBtn) {
		similarSearchBtn.addEventListener('click', function () {
			runSimilarNameSearch();
		});
	}

	if (similarClearBtn) {
		similarClearBtn.addEventListener('click', function () {
			if (similarSearchInput) {
				similarSearchInput.value = '';
			}

			runSimilarNameSearch();
		});
	}

	window.addEventListener('resize', function () {
		if (similarGrid) {
			similarGrid.$el.jqxGrid('height', similarGridHeight());
		}
	});

	if (confirmRejectBtn) {
		confirmRejectBtn.addEventListener('click', confirmRejectProduct);
	}

	if (rejectMessageList) {
		rejectMessageList.addEventListener('click', function (event) {
			const button = event.target.closest('.procedure-reject-message');

			if (!button || !rejectReasonInput) {
				return;
			}

			rejectReasonInput.value = button.getAttribute('data-content') || '';
			rejectMessageList.querySelectorAll('.procedure-reject-message').forEach(function (item) {
				item.classList.toggle('active', item === button);
			});

			if (rejectReasonError) {
				rejectReasonError.classList.add('d-none');
			}

			rejectReasonInput.focus();
		});
	}

	if (detailMessageList) {
		detailMessageList.addEventListener('click', function (event) {
			const button = event.target.closest('.procedure-reject-message');

			if (!button) {
				return;
			}

			applyRejectMessageContent(button.getAttribute('data-content') || '');
			detailMessageList.querySelectorAll('.procedure-reject-message').forEach(function (item) {
				item.classList.toggle('active', item === button);
			});
		});
	}

	function refreshOpenDetailForm(registrationId) {
		if (!activeDetail || String(activeDetail.regId) !== String(registrationId)) {
			return;
		}

		const tab = tabData.get(String(registrationId));
		const row = tab && tab.rows[activeDetail.rowIndex];

		if (!tab || !row) {
			return;
		}

		renderDetailInfo(buildRowPayload(tab, row, activeDetail.rowIndex));
		syncBarcodeTabFromFields();
		updateReviewButtonState();
	}

	function applyCheckAcceptResult(registrationId, data, message) {
		applyAutoProcessResult(registrationId, data);
		refreshOpenDetailForm(registrationId);

		if (message) {
			showToast(message, (data.rejected || []).length ? 'error' : 'success');
		}
	}

	function confirmCheckAcceptOverwrite(registrationId, itemId, prompt) {
		const message = '<p class="mb-3">' + escapeHtml((prompt && prompt.message) || t('reg_global_id_overwrite')) + '</p>' +
			overwriteComparisonTable(prompt && prompt.rows);

		return showConfirm({
			title: t('reg_global_id_overwrite_title'),
			message: message,
			allowHtml: true,
			size: 'lg',
			confirmLabel: t('common_confirm'),
			confirmClass: 'btn btn-primary',
		}).then(function () {
			return true;
		}).catch(function (error) {
			if (window.isConfirmCancelled(error)) {
				return false;
			}

			throw error;
		}).then(function (confirmed) {
			const body = new FormData();
			body.append('item_id', String(itemId));
			body.append(confirmed ? 'overwrite_item' : 'skip_overwrite_item', String(prompt.item_id));

			return fetchApi(baseUrl + '/check_accept/' + registrationId, {
				method: 'POST',
				body: body,
			}).then(function (result) {
				return result;
			});
		});
	}

	function checkAcceptProduct() {
		const row = getActiveRow();
		const registrationId = activeDetail && activeDetail.regId;

		if (!registrationId || !row || !row.id || !canAcceptActiveRow() || !productDetailCheckAcceptBtn) {
			return;
		}

		const itemId = row.id;
		productDetailCheckAcceptBtn.setAttribute('data-running', '1');
		productDetailCheckAcceptBtn.disabled = true;
		persistUnsetBarcodeTypes();
		flushBarcodeFieldSaves();

		barcodeSaveQueue.then(function () {
			const body = new FormData();
			body.append('item_id', String(itemId));

			return fetchApi(baseUrl + '/check_accept/' + registrationId, {
				method: 'POST',
				body: body,
			});
		}).then(function (result) {
			const data = result.data || {};

			if (data.confirm_overwrite) {
				return confirmCheckAcceptOverwrite(registrationId, itemId, data.confirm_overwrite).then(function (follow) {
					if (!follow) {
						return;
					}

					applyCheckAcceptResult(registrationId, follow.data || {}, follow.message);
				});
			}

			applyCheckAcceptResult(registrationId, data, result.message);
		}).catch(function (error) {
			applyAutoProcessResult(registrationId, autoProcessPayload(error));
			refreshOpenDetailForm(registrationId);
			showAlert({
				message: error.message || t('reg_barcode_save_failed'),
				variant: 'danger',
			});
		}).finally(function () {
			if (productDetailCheckAcceptBtn) {
				productDetailCheckAcceptBtn.removeAttribute('data-running');
			}

			updateReviewButtonState();
		});
	}

	if (productDetailCheckAcceptBtn) {
		productDetailCheckAcceptBtn.addEventListener('click', checkAcceptProduct);
	}

	if (productDetailSaveBtn) {
		productDetailSaveBtn.addEventListener('click', saveDetail);
	}

	if (productDetailResetBtn) {
		productDetailResetBtn.addEventListener('click', resetProduct);
	}

	if (rejectReasonInput) {
		rejectReasonInput.addEventListener('input', function () {
			if (rejectReasonError && rejectReasonInput.value.trim()) {
				rejectReasonError.classList.add('d-none');
			}
		});
	}

	if (productDetailPrevBtn) {
		productDetailPrevBtn.addEventListener('click', function () {
			navigateDetailRow(-1);
		});
	}

	if (productDetailNextBtn) {
		productDetailNextBtn.addEventListener('click', function () {
			navigateDetailRow(1);
		});
	}

	if (productDetailImageGallery) {
		productDetailImageGallery.addEventListener('click', function (event) {
			const resetBtn = event.target.closest('#procedureImageResetBtn');

			if (resetBtn) {
				if (productImageViewer) {
					productImageViewer.reset();
				}
				return;
			}

			const thumbBtn = event.target.closest('.procedure-detail-thumb-btn');

			if (!thumbBtn) {
				return;
			}

			const imageUrl = thumbBtn.getAttribute('data-image-url');

			if (productImageViewer && imageUrl) {
				productImageViewer.setImage(imageUrl);
			}

			productDetailImageGallery.querySelectorAll('.procedure-detail-thumb-btn').forEach(function (button) {
				button.classList.remove('active');
			});
			thumbBtn.classList.add('active');
		});
	}

	function handleBarcodeFieldInput(event) {
		const input = event.target.closest('[data-barcode-field]');

		if (!input || input.disabled || input.tagName === 'SELECT') {
			return;
		}

		input.classList.remove('is-invalid');

		const field = input.getAttribute('data-barcode-field');

		if (field === 'barcode_1d' || field === 'barcode_2d') {
			syncBarcodeTabFromFields({ showTab: true });
		}

		scheduleBarcodeFieldSave(input);
	}

	function handleBarcodeFieldClick(event) {
		const typeBtn = event.target.closest('[data-barcode-type]');

		if (typeBtn && !typeBtn.disabled) {
			const group = typeBtn.closest('.procedure-barcode-type-toggle');
			const input = group && group.parentElement
				? group.parentElement.querySelector('[data-barcode-field]')
				: null;

			if (!input || input.disabled) {
				return;
			}

			input.value = typeBtn.getAttribute('data-barcode-type') || '';
			input.classList.remove('is-invalid');
			syncBarcodeTypeToggle(input);
			scheduleBarcodeFieldSave(input);
			return;
		}

		const checkBtn = event.target.closest('.procedure-barcode-check');

		if (checkBtn && !checkBtn.disabled) {
			checkBarcode(checkBtn);
			return;
		}

		const decisionAssignBtn = event.target.closest('.procedure-barcode-decision-assign');

		if (decisionAssignBtn && !decisionAssignBtn.disabled) {
			autoAssignSelectedBarcodes(decisionAssignBtn);
			return;
		}

		const assignBtn = event.target.closest('.procedure-barcode-auto-assign');

		if (assignBtn && !assignBtn.disabled) {
			autoAssignBarcode(assignBtn);
			return;
		}

		const generateBtn = event.target.closest('.procedure-barcode-auto-generate');

		if (generateBtn && !generateBtn.disabled) {
			autoGenerateBarcode2d(generateBtn);
		}
	}

	function handleBarcodeFieldChange(event) {
		const input = event.target.closest('[data-barcode-field]');

		if (!input || input.disabled || input.tagName !== 'SELECT') {
			return;
		}

		input.classList.remove('is-invalid');
		scheduleBarcodeFieldSave(input);

		const field = input.getAttribute('data-barcode-field');

		if (field === 'barcode_1d_type' || field === 'barcode_2d_type') {
			syncBarcodeTabFromFields();
		}

		if (field === 'barcode_1d_type') {
			syncGs1AiSelector(input);
		}
	}

	if (productDetailInfo) {
		productDetailInfo.addEventListener('input', function (event) {
			const reasonInput = event.target.closest('.procedure-detail-reject-reason-input');

			if (reasonInput && !reasonInput.readOnly) {
				reasonInput.classList.remove('is-invalid');
				scheduleRejectReasonSave(reasonInput);
				return;
			}

			handleBarcodeFieldInput(event);
		});

		productDetailInfo.addEventListener('click', function (event) {
			const moreBtn = event.target.closest('.procedure-detail-more-toggle');

			if (moreBtn) {
				const expanded = moreBtn.getAttribute('aria-expanded') === 'true';
				const next = !expanded;

				moreBtn.setAttribute('aria-expanded', next ? 'true' : 'false');
				moreBtn.textContent = t(next ? 'reg_show_less' : 'reg_show_more');
				productDetailInfo.querySelectorAll('.procedure-detail-extra').forEach(function (item) {
					item.classList.toggle('d-none', !next);
				});
				return;
			}

			handleBarcodeFieldClick(event);
		});

		productDetailInfo.addEventListener('change', function (event) {
			handleBarcodeFieldChange(event);
		});
	}

	if (productDetailBarcodes) {
		productDetailBarcodes.addEventListener('input', function (event) {
			if (event.target && event.target.id === 'procedureBarcodeRejectReason') {
				event.target.classList.remove('is-invalid');
				return;
			}

			handleBarcodeFieldInput(event);
		});

		productDetailBarcodes.addEventListener('click', function (event) {
			const decision = event.target.closest('[data-decision]');

			if (decision) {
				setBarcodeDecision(decision.getAttribute('data-decision'), true);
				return;
			}

			handleBarcodeFieldClick(event);
		});

		productDetailBarcodes.addEventListener('change', function (event) {
			handleBarcodeFieldChange(event);
		});
	}

	if (openImportBtn) {
		openImportBtn.addEventListener('click', function () {
			if (importModal) {
				importModal.show();
			}
		});
	}

	if (importSearchInput) {
		importSearchInput.addEventListener('input', scheduleImportSearch);
	}

	// Register server-rendered tabs and render the active one.
	(config.initialTabs || []).forEach(registerTabData);

	const activeId = activeRegistrationId();

	if (activeId) {
		ensureGrid(activeId);
	}
})();
