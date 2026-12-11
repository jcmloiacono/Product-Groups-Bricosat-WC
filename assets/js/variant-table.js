(() => {
	const pending = new WeakMap();
	const cartSummaryState = new WeakMap();
	let cartRequest;
	let cartTimer;
	let cartNonces;
	let cartEdit;
	let waitingForCart = false;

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
			const canChangePackaging = item.packagingOptions.length > 0;
			line.querySelector('strong').textContent = item.sku;
			name.textContent = item.name;
			name.hidden = !item.name || item.name === item.sku;
			packagingLabel.textContent = item.packaging;
			packagingLabel.hidden = canChangePackaging;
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

	async function afterCartEdit(event, resume) {
		if (!cartEdit) return;
		event.preventDefault();
		event.stopImmediatePropagation();
		if (waitingForCart) return;
		waitingForCart = true;
		const saved = await cartEdit;
		waitingForCart = false;
		if (saved) resume();
	}

	document.addEventListener('submit', (event) => {
		const purchase = event.target;
		if (!purchase.matches('.ek00-purchase-form')) return;
		const submitter = event.submitter;
		afterCartEdit(event, () => {
			if (purchase.isConnected) purchase.requestSubmit(submitter ?? undefined);
		});
	}, true);
	document.addEventListener('click', (event) => {
		const link = event.target.closest('.ek00-cart-summary-heading a[href], a.ek00-add[href]');
		if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
		afterCartEdit(event, () => window.location.assign(link.href));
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
		document.querySelectorAll('.ek00-variant-row .ek00-confezione select').forEach(updatePackagingPreview);
		if (event.persisted) scheduleCartSummary();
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

	function updatePackagingPreview(select) {
		const preview = select.parentElement.querySelector('.ek00-confezione-preview');
		if (!preview) return;

		const option = select.selectedOptions[0];
		const description = preview.querySelector('.ek00-confezione-description');
		description.textContent = option?.dataset.description ?? '';

		const previousImage = preview.querySelector('img');
		const source = option?.dataset.image;
		preview.hidden = !source && !description.textContent;
		if (previousImage?.getAttribute('src') === source) return;
		previousImage?.remove();
		if (!source) return;

		const image = document.createElement('img');
		image.alt = option.dataset.imageAlt ?? '';
		image.width = 64;
		image.height = 64;
		image.decoding = 'async';
		image.addEventListener('error', () => image.remove(), { once: true });
		image.src = source;
		description.before(image);
	}

	function updateTotal(row) {
		const form = row.querySelector('.ek00-purchase-form');
		const output = row.querySelector('.ek00-price');
		if (!form || !output) return;

		const previous = pending.get(row);
		if (previous) {
			clearTimeout(previous.timer);
			previous.request.abort();
		}
		const choice = form.elements.ek00_packaging_code;
		const quantity = form.elements.quantity;
		if (!quantity.checkValidity()) {
			output.textContent = '–';
			output.removeAttribute('aria-busy');
			return;
		}

		const request = new AbortController();
		const data = new URLSearchParams({
			product_id: form.elements['add-to-cart'].value,
			quantity: quantity.value,
			ek00_packaging_code: choice?.value ?? '',
		});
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
		const minimum = Number(input.min) || 1;
		const maximum = Number(input.max) || Infinity;
		const next = (Number(input.value) || minimum) + Number(button.dataset.ek00Step);
		input.value = Math.max(minimum, Math.min(maximum, next));
		updateTotal(button.closest('tr'));
	});

	document.addEventListener('input', (event) => {
		const field = event.target;
		if (field.matches('.ek00-variant-row .ek00-confezione select')) {
			updatePackagingPreview(field);
		}
		if (field.matches('.ek00-variant-row input[name="quantity"], .ek00-variant-row select')) {
			updateTotal(field.closest('tr'));
		}
	});
})();
