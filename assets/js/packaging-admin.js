document.addEventListener('DOMContentLoaded', () => {
	const catalog = document.getElementById('ek00-packaging-catalog');
	const rows = document.querySelector('#ek00-packaging-settings tbody');
	const template = document.getElementById('ek00-packaging-row');
	const add = document.getElementById('ek00-add-packaging');
	const editor = document.getElementById('ek00-packaging-editor');
	if (!catalog || !rows || !template || !add || !editor) return;

	const selectAll = document.getElementById('ek00-select-all');
	const removeSelected = document.getElementById('ek00-remove-selected');
	const feedback = document.getElementById('ek00-packaging-feedback');
	const heading = editor.querySelector('h2');
	const fields = editor.querySelectorAll('input[name]');
	const code = editor.elements.namedItem('code');
	const fixedQuantity = editor.elements.namedItem('fixed_quantity');
	const capacity = editor.elements.namedItem('capacity');
	const capacityRequired = capacity.required;
	const capacityHelp = document.getElementById('ek00-packaging-capacity-help');
	const capacityLabel = editor.querySelector('label[for="ek00-packaging-capacity"]');
	const imageField = editor.elements.namedItem('image_id');
	const preview = editor.querySelector('.ek00-packaging-image-preview');
	const selectImage = editor.querySelector('[data-select-packaging-image]');
	const clearImage = editor.querySelector('[data-clear-packaging-image]');
	let editingRow = null;
	let returnFocus = add;

	const rowField = (row, key) => row.querySelector(`[data-packaging-value="${key}"]`);
	const checkboxes = () => rows.querySelectorAll('[data-select-packaging]');

	function syncSelection() {
		const boxes = Array.from(checkboxes());
		const selected = boxes.filter((box) => box.checked).length;
		selectAll.disabled = boxes.length === 0;
		selectAll.checked = selected > 0 && selected === boxes.length;
		selectAll.indeterminate = selected > 0 && selected < boxes.length;
		removeSelected.disabled = selected === 0;
	}

	function removeRows(items) {
		for (const row of items) row.remove();
		syncSelection();
		feedback.textContent = feedback.dataset.removed;
	}

	selectAll.addEventListener('change', () => {
		for (const box of checkboxes()) box.checked = selectAll.checked;
		syncSelection();
	});

	rows.addEventListener('change', (event) => {
		if (event.target.matches('[data-select-packaging]')) syncSelection();
	});

	removeSelected.addEventListener('click', () => {
		removeRows(Array.from(rows.querySelectorAll('[data-select-packaging]:checked'), (box) => box.closest('tr')));
		(selectAll.disabled ? add : selectAll).focus();
	});
	window.addEventListener('pageshow', syncSelection);
	syncSelection();

	catalog.addEventListener('submit', () => {
		const values = Array.from(rows.rows, (row) => Object.fromEntries(
			Array.from(row.querySelectorAll('[data-packaging-value]'), (field) => [field.dataset.packagingValue, field.value])
		));
		catalog.elements.namedItem('rows').value = JSON.stringify(values);
	});

	function syncCapacityLabel() {
		capacity.required = capacityRequired || fixedQuantity.checked;
		if (capacityHelp) capacityHelp.hidden = fixedQuantity.checked;
		capacityLabel.textContent = fixedQuantity.checked ? capacityLabel.dataset.fixedLabel : capacityLabel.dataset.maxLabel;
	}

	fixedQuantity.addEventListener('change', syncCapacityLabel);

	function openEditor(row, trigger) {
		editingRow = row;
		returnFocus = trigger;
		heading.textContent = row ? heading.dataset.editTitle : heading.dataset.addTitle;
		code.setCustomValidity('');
		for (const field of fields) {
			const value = row ? rowField(row, field.name).value : '';
			if (field.type === 'checkbox') field.checked = value === '1';
			else field.value = value;
		}
		syncCapacityLabel();
		const image = row?.querySelector('.ek00-packaging-image-preview img');
		preview.replaceChildren();
		if (image) preview.append(image.cloneNode(true));
		if (clearImage) clearImage.hidden = !imageField.value;
		catalog.hidden = true;
		editor.hidden = false;
		code.focus();
	}

	function closeEditor() {
		editor.hidden = true;
		catalog.hidden = false;
		returnFocus.focus();
	}

	function positionActionsMenu() {
		const menu = rows.querySelector('.ek00-packaging-actions-menu:popover-open');
		if (!menu) return;

		const trigger = menu.previousElementSibling.getBoundingClientRect();
		const tableViewport = rows.closest('.ek00-packaging-table-scroll').getBoundingClientRect();
		const { clientWidth, clientHeight } = document.documentElement;
		if (trigger.right <= tableViewport.left || trigger.left >= tableViewport.right ||
			trigger.bottom <= 0 || trigger.top >= clientHeight) {
			menu.hidePopover();
			return;
		}

		const edge = 8;
		const gap = 6;
		const left = Math.max(edge, Math.min(trigger.right - menu.offsetWidth, clientWidth - menu.offsetWidth - edge));
		const below = trigger.bottom + gap;
		const top = below + menu.offsetHeight <= clientHeight - edge
			? below
			: Math.max(edge, trigger.top - menu.offsetHeight - gap);
		menu.style.setProperty('--ek00-menu-top', `${top}px`);
		menu.style.setProperty('--ek00-menu-left', `${left}px`);
	}

	if ('showPopover' in HTMLElement.prototype) {
		rows.addEventListener('toggle', (event) => {
			if (event.newState === 'open') positionActionsMenu();
		}, true);
		window.addEventListener('scroll', positionActionsMenu, { capture: true, passive: true });
		window.addEventListener('resize', positionActionsMenu);
	}

	add.addEventListener('click', () => openEditor(null, add));
	editor.querySelector('[data-cancel-packaging]').addEventListener('click', closeEditor);
	code.addEventListener('input', () => code.setCustomValidity(''));

	rows.addEventListener('click', (event) => {
		const action = event.target.closest('[data-edit-packaging], [data-remove-packaging]');
		if (!action) return;

		const row = action.closest('tr');
		if (action.hasAttribute('data-remove-packaging')) {
			removeRows([row]);
			add.focus();
			return;
		}

		action.closest('.ek00-packaging-actions-menu').hidePopover?.();
		openEditor(row, row.querySelector('.ek00-packaging-actions-trigger'));
	});

	editor.addEventListener('submit', (event) => {
		event.preventDefault();
		const normalizedCode = code.value.toUpperCase();
		const duplicate = Array.from(rows.rows).some((row) =>
			row !== editingRow && rowField(row, 'code').value.toUpperCase() === normalizedCode
		);
		if (duplicate) {
			code.setCustomValidity(code.dataset.duplicateMessage);
			code.reportValidity();
			return;
		}
		code.value = normalizedCode;

		const row = editingRow || template.content.firstElementChild.cloneNode(true);
		if (!editingRow) {
			const index = Number(rows.dataset.next);
			const menu = row.querySelector('.ek00-packaging-actions-menu');
			menu.id = menu.id.replace('__index__', index);
			row.querySelector('.ek00-packaging-actions-trigger').setAttribute('popovertarget', menu.id);
			rows.dataset.next = index + 1;
			rows.append(row);
			syncSelection();
		}

		for (const field of fields) {
			rowField(row, field.name).value = field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value.trim();
		}
		for (const label of row.querySelectorAll('[data-packaging-label]')) {
			label.textContent = rowField(row, label.dataset.packagingLabel).value;
		}
		const rule = row.querySelector('[data-capacity-rule]');
		rule.hidden = !rowField(row, 'capacity').value;
		rule.textContent = fixedQuantity.checked ? rule.dataset.fixedLabel : rule.dataset.maxLabel;
		row.querySelector('[data-select-packaging]').setAttribute('aria-label', selectAll.dataset.rowLabel.replace('%s', code.value));
		const image = preview.querySelector('img');
		const rowPreview = row.querySelector('.ek00-packaging-image-preview');
		rowPreview.replaceChildren();
		if (image) rowPreview.append(image.cloneNode(true));
		closeEditor();
		feedback.textContent = feedback.dataset.pending;
	});

	if (!selectImage) return;

	clearImage.addEventListener('click', () => {
		imageField.value = '';
		preview.replaceChildren();
		clearImage.hidden = true;
		selectImage.focus();
	});

	selectImage.addEventListener('click', () => {
		const frame = wp.media({
			title: selectImage.textContent.trim(),
			button: { text: selectImage.dataset.useImageLabel },
			library: { type: 'image' },
			multiple: false,
		});
		frame.on('open', () => {
			if (imageField.value && preview.firstElementChild) {
				const attachment = wp.media.attachment(Number(imageField.value));
				if (!attachment.get('url')) attachment.fetch();
				frame.state().get('selection').add(attachment);
			}
		});
		frame.on('select', () => {
			const attachment = frame.state().get('selection').first()?.toJSON();
			if (!attachment?.url) return;
			const image = document.createElement('img');
			image.src = attachment.sizes?.thumbnail?.url || attachment.url;
			image.alt = '';
			imageField.value = attachment.id;
			preview.replaceChildren(image);
			clearImage.hidden = false;
		});
		frame.on('close', () => selectImage.focus());
		frame.open();
	});
});
