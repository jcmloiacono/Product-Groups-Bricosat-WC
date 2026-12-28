(() => {
	const pending = new WeakMap();
	const cartSummaryState = new WeakMap();
	let cartRequest;
	let cartTimer;
	let cartNonces;
	let cartEdit;
	let waitingForCart = false;
	let pendingPurchase;

	function renderCartSummary(summary, { items = [], total = '' }, failed = false) {
		const state = JSON.stringify([items, total, failed]);
		if (cartSummaryState.get(summary) === state) return;
		cartSummaryState.set(summary, state);

		const list = summary.querySelector('.ek00-cart-summary-lines');
		const message = summary.querySelector('.ek00-cart-summary-message');
		const template = summary.querySelector('template');
		const groupTotal = summary.querySelector('.ek00-cart-group-total');
		list.replaceChildren(...items.map((item) => {
			const line = template.content.firstElementChild.cloneNode(true);
			const form = line.querySelector('form');
			const quantity = form.elements.quantity;
			const packaging = form.elements.packaging;
			const update = form.querySelector('.ek00-cart-update');
			const name = line.querySelector('.ek00-cart-item-name');
			const packagingLabel = line.querySelector('.ek00-cart-item-packaging');
			const packingDetails = line.querySelector('.ek00-cart-item-packing');
			const canChangePackaging = item.packagingOptions.length > 0;
			line.querySelector('strong').textContent = item.sku;
			name.textContent = item.name;
			name.hidden = !item.name || item.name === item.sku;
			packagingLabel.textContent = item.packaging;
			packagingLabel.hidden = canChangePackaging;
			if (packingDetails) {
				packingDetails.textContent = item.packingDetails ?? '';
				packingDetails.hidden = !item.packingDetails;
			}
			line.querySelector('.ek00-cart-amount').innerHTML = item.subtotal;
			form.dataset.cartKey = item.key;
			form.dataset.quantity = item.quantity;
			form.dataset.packaging = item.packagingCode;
			form.setAttribute('aria-label', `${item.sku} · ${item.packaging}`);
			if (canChangePackaging) {
				for (const { code, label } of item.packagingOptions) {
					packaging.add(new Option(label, code));
				}
				if (![...packaging.options].some((option) => option.value === item.packagingCode)) {
					const unavailable = new Option(item.packaging, item.packagingCode);
					unavailable.disabled = true;
					packaging.add(unavailable, 0);
				}
				packaging.value = item.packagingCode;
				packaging.disabled = false;
				packaging.closest('label').hidden = false;
			}
			quantity.value = item.quantity;
			quantity.min = item.limits.minimum;
			quantity.max = item.limits.maximum;
			quantity.step = item.limits.multiple_of;
			quantity.readOnly = !item.limits.editable;
			update.hidden = !item.limits.editable;
			update.disabled = true;
			form.querySelector('fieldset').disabled = Boolean(cartEdit);
			return line;
		}));
		list.hidden = items.length === 0;
		message.hidden = items.length > 0;
		message.textContent = failed ? ek00VariantTable.cartUnavailable : ek00VariantTable.cartEmpty;
		groupTotal.hidden = failed;
		groupTotal.querySelector('.ek00-cart-amount').innerHTML = total;
		summary.hidden = !items.length && !summary.hasAttribute('data-show-empty');
	}

	async function refreshCartSummary() {
		const summaries = document.querySelectorAll('.ek00-cart-summary');
		if (!summaries.length) return;

		cartRequest?.abort();
		const request = new AbortController();
		cartRequest = request;
		try {
			const response = await fetch(ek00VariantTable.cartUrl, { method: 'POST', signal: request.signal, cache: 'no-store' });
			const result = await response.json();
			if (request.signal.aborted) return;
			if (!response.ok || !result.success) throw new Error('Cart unavailable');
			cartNonces = result.data.nonces;
			for (const summary of summaries) {
				renderCartSummary(summary, result.data.groups[summary.dataset.cartGroup] ?? { total: result.data.emptyTotal });
			}
		} catch (error) {
			if (!request.signal.aborted) {
				cartNonces = null;
				for (const summary of summaries) renderCartSummary(summary, {}, true);
			}
		}
	}

	function scheduleCartSummary() {
		clearTimeout(cartTimer);
		if (!cartEdit) cartTimer = setTimeout(refreshCartSummary, 100);
	}

	function setCartEditing(busy) {
		for (const fieldset of document.querySelectorAll('.ek00-cart-summary-controls fieldset')) {
			fieldset.disabled = busy;
		}
	}

	async function editCartLine(form, action) {
		if (!cartNonces) return false;
		const quantity = form.elements.quantity;
		const packaging = form.elements.packaging;
		const previousQuantity = Number(form.dataset.quantity);
		const remove = action === 'remove';
		const packagingChanged = action === 'packaging';
		if (action === 'quantity' && (quantity.valueAsNumber === previousQuantity || !quantity.reportValidity())) return false;
		if (packagingChanged && packaging.value === form.dataset.packaging) return false;

		const summary = form.closest('.ek00-cart-summary');
		const feedback = summary.querySelector('.ek00-cart-summary-feedback');
		const data = { key: form.dataset.cartKey };
		if (!remove) data.quantity = quantity.validity.valid ? quantity.valueAsNumber : previousQuantity;
		let url = remove ? ek00VariantTable.cartRemoveUrl : ek00VariantTable.cartUpdateUrl;
		let headers = {
			'Content-Type': 'application/json',
			'Nonce': cartNonces.cart,
			'X-WP-Nonce': cartNonces.rest,
		};
		let body = JSON.stringify(data);
		if (packagingChanged) {
			url = ek00VariantTable.cartPackagingUrl;
			headers = {};
			body = new URLSearchParams({
				...data,
				packaging: packaging.value,
				previous_quantity: form.dataset.quantity,
				nonce: cartNonces.packaging,
			});
		}
		feedback.textContent = ek00VariantTable.cartSaving;
		feedback.classList.remove('is-error');
		feedback.hidden = false;
		clearTimeout(cartTimer);
		cartRequest?.abort();
		setCartEditing(true);

		let saved = false;
		let updatedKey = data.key;
		let message = remove ? ek00VariantTable.cartRemoved : ek00VariantTable.cartUpdated;
		let errorMessage = ek00VariantTable.cartUpdateError;
		try {
			const response = await fetch(url, { method: 'POST', cache: 'no-store', headers, body, keepalive: packagingChanged });
			const result = await response.json();
			saved = response.ok && (!packagingChanged || result.success);
			if (packagingChanged && saved) {
				updatedKey = result.data.key;
				message = result.data.merged ? ek00VariantTable.cartPackagingMerged : ek00VariantTable.cartPackagingUpdated;
			}
			if (packagingChanged && !saved && result.data?.message) errorMessage = result.data.message;
		} catch (error) {
			saved = false;
		}

		if (!saved) {
			quantity.value = form.dataset.quantity;
			packaging.value = form.dataset.packaging;
			form.querySelector('.ek00-cart-update').disabled = true;
		}
		await refreshCartSummary();
		setCartEditing(false);
		feedback.textContent = saved ? message : errorMessage;
		feedback.hidden = false;
		feedback.classList.toggle('is-error', !saved);
		if (saved && window.jQuery) window.jQuery(document.body).trigger('wc_fragment_refresh');

		if (document.activeElement === document.body || summary.contains(document.activeElement)) {
			const sameLine = Array.from(summary.querySelectorAll('form')).find((candidate) => candidate.dataset.cartKey === updatedKey);
			const fallback = summary.hidden ? summary.nextElementSibling : summary;
			const target = sameLine?.querySelector(packagingChanged ? 'select' : 'input')
				?? fallback?.querySelector('.ek00-cart-remove, a[href], input[name="quantity"]');
			target?.focus();
		}
		return saved;
	}

	function saveCartLine(form, action) {
		if (!cartEdit) {
			cartEdit = editCartLine(form, action).finally(() => { cartEdit = null; });
		}
	}

	async function afterCartEdit(event, finish) {
		if (!cartEdit) return;
		event.preventDefault();
		event.stopImmediatePropagation();
		if (waitingForCart) return;
		waitingForCart = true;
		let saved = false;
		try {
			saved = await cartEdit;
		} finally {
			waitingForCart = false;
			finish(saved);
		}
	}

	function setPurchasePending(form, busy) {
		pendingPurchase = busy ? form : null;
		const button = form.querySelector('.ek00-add');
		const status = form.querySelector('.ek00-add-status');
		if (status) status.textContent = busy ? status.dataset.pendingText : '';
		button.disabled = busy;
		if (busy) {
			button.setAttribute('aria-busy', 'true');
		} else {
			button.removeAttribute('aria-busy');
			syncPacking(form.closest('.ek00-variant-row'), form);
		}
	}

	document.addEventListener('submit', (event) => {
		const purchase = event.target;
		if (!purchase.matches('.ek00-purchase-form')) return;
		if (pendingPurchase || waitingForCart) {
			event.preventDefault();
			event.stopImmediatePropagation();
			return;
		}
		setPurchasePending(purchase, true);
		if (cartEdit) {
			afterCartEdit(event, (saved) => {
				setPurchasePending(purchase, false);
				if (saved && purchase.isConnected) purchase.requestSubmit(event.submitter ?? undefined);
			});
			return;
		}
		setTimeout(() => {
			if (event.defaultPrevented && pendingPurchase === purchase) setPurchasePending(purchase, false);
		});
	}, true);
	document.addEventListener('click', (event) => {
		const link = event.target.closest('.ek00-cart-summary-heading a[href], a.ek00-add[href]');
		if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
		afterCartEdit(event, (saved) => {
			if (saved) window.location.assign(link.href);
		});
	}, true);
	document.addEventListener('submit', (event) => {
		if (!event.target.matches('.ek00-cart-summary-controls')) return;
		event.preventDefault();
		saveCartLine(event.target, 'quantity');
	});
	document.addEventListener('click', (event) => {
		const remove = event.target.closest('.ek00-cart-remove');
		if (remove) saveCartLine(remove.form, 'remove');
	});
	document.addEventListener('change', (event) => {
		const packaging = event.target;
		if (packaging.matches('.ek00-cart-summary-controls select[name="packaging"]')) {
			saveCartLine(packaging.form, 'packaging');
		}
	});
	document.addEventListener('input', (event) => {
		const quantity = event.target;
		if (!quantity.matches('.ek00-cart-summary-controls input[name="quantity"]')) return;
		const form = quantity.form;
		form.querySelector('.ek00-cart-update').disabled = !quantity.validity.valid || quantity.valueAsNumber === Number(form.dataset.quantity);
	});

	scheduleCartSummary();
	window.addEventListener('pageshow', (event) => {
		if (!event.persisted) return;
		if (pendingPurchase) setPurchasePending(pendingPurchase, false);
		scheduleCartSummary();
	});
	window.addEventListener('focus', scheduleCartSummary);
	document.addEventListener('visibilitychange', () => {
		if (document.visibilityState === 'visible') scheduleCartSummary();
	});
	document.body.addEventListener('wc-blocks_added_to_cart', scheduleCartSummary);
	document.body.addEventListener('wc-blocks_removed_from_cart', scheduleCartSummary);
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart removed_from_cart updated_wc_div', scheduleCartSummary);
		window.jQuery(document).on('wdShopPageInit wdBackHistory wdLoadMoreLoadProducts', scheduleCartSummary);
	}

	function syncPacking(row, form, changedField) {
		const status = row.querySelector('.ek00-packing-status');
		if (!status) return true;

		const { quantity, ek00_box_code: box, ek00_pack_size: units, ek00_packs_per_box: packs, ek00_box_count: boxCount } = form.elements;
		const packagingSelect = form.elements.ek00_packaging_code;
		const packaging = packagingSelect?.selectedOptions[0];
		const hasPackaging = Boolean(packaging?.value);
		const packCapacity = Number(packaging?.dataset.capacity ?? 0);
		const fixedPack = hasPackaging && packaging.dataset.fixedQuantity === '1';
		const hasBox = Boolean(box?.value);
		const capacity = Number(box?.selectedOptions[0]?.dataset.capacity ?? 0);
		const fixedBox = hasBox && box.selectedOptions[0].dataset.fixedQuantity === '1';
		const minimum = Number(row.dataset.minQuantity);
		const maximum = Number(row.dataset.maxQuantity);
		let error = '';
		let capacityInfo = '';

		if (units) {
			if (fixedPack) {
				units.value = packCapacity;
			} else if (units.readOnly || (fixedBox && changedField === box && capacity % units.valueAsNumber !== 0)) {
				units.value = 1;
			}
			units.readOnly = fixedPack;
			units.disabled = !hasPackaging;
			units.closest('label').hidden = !hasPackaging;
			if (packCapacity > 0) units.max = packCapacity;
			else units.removeAttribute('max');
			if (hasPackaging && (!units.checkValidity() || !Number.isSafeInteger(units.valueAsNumber))) {
				error = units.validity.rangeOverflow ? packaging.dataset.capacityError : ek00VariantTable.packingQuantity;
			}
		}
		const packSize = hasPackaging ? units.valueAsNumber : 1;
		if (box) {
			const packField = packs.closest('label');
			packField.hidden = !hasBox;
			boxCount.closest('label').hidden = !hasBox;
			packs.disabled = boxCount.disabled = !hasBox;
			if (packs.readOnly && !fixedBox) packs.value = 1;
			packs.readOnly = fixedBox;
			const label = packField.querySelector('[data-pack-label]');
			label.textContent = hasPackaging ? label.dataset.packLabel : label.dataset.pieceLabel;
			label.classList.toggle('screen-reader-text', hasPackaging && row.matches('.ek00-variant-row'));
		}
		row.classList.toggle('ek00-variant-boxed', hasBox);
		for (const step of row.querySelectorAll('[data-ek00-step]')) step.disabled = hasBox;

		if (hasBox && !quantity.readOnly) row.dataset.looseQuantity = quantity.value;
		if (!hasBox && quantity.readOnly) quantity.value = row.dataset.looseQuantity ?? minimum;
		quantity.readOnly = hasBox;
		if (!error && hasBox) {
			const maxPacks = packSize > 0 ? Math.floor(capacity / packSize) : 0;
			packs.max = maxPacks;
			if (fixedPack && !fixedBox && changedField === packagingSelect && packs.valueAsNumber > maxPacks) {
				packs.value = 1;
			}
			if (fixedBox) packs.value = capacity % packSize === 0 ? capacity / packSize : '';
			const boxUnits = packs.valueAsNumber * packSize;
			const totalUnits = boxUnits * boxCount.valueAsNumber;
			quantity.value = Number.isSafeInteger(totalUnits) ? totalUnits : '';

			if (maxPacks < 1) error = ek00VariantTable.boxTooSmall;
			else if (fixedBox && capacity % packSize !== 0) error = ek00VariantTable.boxFixedPackSize;
			else if (packs.valueAsNumber > maxPacks) error = ek00VariantTable.boxTooFull;
			else if (!packs.checkValidity() || !boxCount.checkValidity() || !Number.isSafeInteger(totalUnits) || totalUnits < minimum || (maximum > 0 && totalUnits > maximum)) error = ek00VariantTable.packingQuantity;
			else capacityInfo = fixedBox
				? ek00VariantTable.boxFixedQuantity.replace('%s', boxUnits)
				: ek00VariantTable.boxCapacity.replace('%1$s', boxUnits).replace('%2$s', capacity);
		} else if (!error) {
			const minPacked = Math.ceil(minimum / packSize) * packSize;
			quantity.min = minPacked;
			quantity.step = packSize;
			if (fixedPack && changedField !== quantity && (Number(quantity.value) < minPacked || Number(quantity.value) % packSize !== 0)) {
				quantity.value = minPacked;
			} else if (units && changedField === units && Number(quantity.value) < minPacked && (maximum <= 0 || minPacked <= maximum)) {
				quantity.value = minPacked;
			}
			if (!quantity.checkValidity() || Number(quantity.value) % packSize !== 0 || (maximum > 0 && Number(quantity.value) > maximum)) error = ek00VariantTable.packingQuantity;
		}
		status.textContent = error || capacityInfo;
		status.classList.toggle('is-error', Boolean(error));
		const boxedQuantity = row.querySelector('.ek00-boxed-total output');
		if (hasBox && boxedQuantity) boxedQuantity.value = error ? '–' : quantity.value;
		const submit = form.querySelector('.ek00-add, .single_add_to_cart_button');
		if (submit) submit.disabled = Boolean(error) || form === pendingPurchase;
		return !error;
	}

	function updateTotal(row, changedField) {
		const form = row.closest('form.cart') ?? row.querySelector('.ek00-purchase-form');
		const output = row.querySelector('.ek00-price');
		if (!form?.elements.quantity || !output) return;

		const previous = pending.get(row);
		if (previous) {
			clearTimeout(previous.timer);
			previous.request.abort();
		}
		const choice = form.elements.ek00_packaging_code;
		const quantity = form.elements.quantity;
		if (!syncPacking(row, form, changedField) || !quantity.checkValidity()) {
			output.textContent = '–';
			output.removeAttribute('aria-busy');
			return;
		}

		const request = new AbortController();
		const data = new URLSearchParams({
			product_id: row.dataset.productId ?? form.elements['add-to-cart'].value,
			quantity: quantity.value,
			ek00_packaging_code: choice?.value ?? '',
		});
		for (const name of ['ek00_box_code', 'ek00_pack_size', 'ek00_packs_per_box', 'ek00_box_count']) {
			const field = form.elements.namedItem(name);
			if (field && !field.disabled) data.set(name, field.value);
		}
		output.setAttribute('aria-busy', 'true');
		output.textContent = '…';
		const timer = setTimeout(async () => {
			try {
				const response = await fetch(ek00VariantTable.totalUrl, { method: 'POST', body: data, signal: request.signal });
				const result = await response.json();
				if (request.signal.aborted) return;
				if (result.success) output.innerHTML = result.data.total;
				else output.textContent = '–';
			} catch (error) {
				if (!request.signal.aborted) output.textContent = '–';
			} finally {
				if (!request.signal.aborted) output.removeAttribute('aria-busy');
			}
		}, 140);
		pending.set(row, { timer, request });
	}

	document.addEventListener('click', (event) => {
		const button = event.target.closest('.ek00-variant-row [data-ek00-step]');
		if (!button) return;
		const input = button.parentElement.querySelector('input');
		if ('1' === button.dataset.ek00Step) input.stepUp();
		else input.stepDown();
		updateTotal(button.closest('tr'));
	});

	document.addEventListener('input', (event) => {
		const field = event.target;
		if (!field.matches('input[name="quantity"], .ek00-packing-input, .ek00-confezione-layout select, .ek00-order-configuration select')) return;
		const row = field.closest('.ek00-variant-row, .ek00-standalone-packing')
			?? field.closest('form.cart')?.querySelector('.ek00-standalone-packing');
		if (row) updateTotal(row, field);
	});

	window.addEventListener('pageshow', () => {
		for (const row of document.querySelectorAll('.ek00-variant-row, .ek00-standalone-packing')) {
			const form = row.closest('form.cart') ?? row.querySelector('.ek00-purchase-form');
			if (form?.elements.ek00_box_code?.value || form?.elements.ek00_packaging_code?.value) updateTotal(row);
		}
	});
	if (window.jQuery) {
		window.jQuery(document).on('change', 'form.cart input.qty', (event) => {
			const panel = event.target.closest('form.cart')?.querySelector('.ek00-standalone-packing');
			if (panel) updateTotal(panel, event.target);
		});
	}
})();
