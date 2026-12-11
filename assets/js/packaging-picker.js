(() => {
	const selector = '.ek00-confezione-layout select';
	const pickers = new WeakMap();
	const supportsPopover = 'showPopover' in HTMLElement.prototype;

	function renderOption(button, option) {
		const label = document.createElement('span');
		label.textContent = option.label;
		if (option.dataset.size) {
			const size = document.createElement('span');
			size.className = 'ek00-confezione-size';
			size.textContent = `· ${option.dataset.size}`;
			label.textContent = `${option.value} `;
			label.append(size);
		}
		button.replaceChildren(label);

		if (!option.dataset.image) return;
		const image = document.createElement('img');
		image.alt = '';
		image.width = 32;
		image.height = 32;
		image.decoding = 'async';
		image.addEventListener('error', () => image.remove(), { once: true });
		image.src = option.dataset.image;
		button.prepend(image);
	}

	function syncPicker(select) {
		const option = select.selectedOptions[0];
		const description = select.parentElement.querySelector('.ek00-confezione-description');
		description.textContent = option?.dataset.description ?? '';

		const picker = pickers.get(select);
		if (!picker || !option) return;
		const { trigger, menu, name } = picker;
		renderOption(trigger, option);
		trigger.setAttribute('aria-label', `${name}: ${option.label}`);
		for (const [index, item] of Array.from(menu.children).entries()) {
			item.setAttribute('aria-selected', String(index === select.selectedIndex));
		}
	}

	function positionMenu(menu) {
		const trigger = menu.previousElementSibling;
		const rect = trigger.getBoundingClientRect();
		const region = trigger.closest('.ek00-scroll')?.getBoundingClientRect();
		const { clientWidth, clientHeight } = document.documentElement;
		if ((region && (rect.right <= region.left || rect.left >= region.right)) || rect.bottom <= 0 || rect.top >= clientHeight) {
			menu.hidePopover();
			return;
		}

		const edge = 8;
		const gap = 6;
		const left = Math.max(edge, Math.min(rect.left, clientWidth - menu.offsetWidth - edge));
		const below = rect.bottom + gap;
		const top = below + menu.offsetHeight <= clientHeight - edge
			? below
			: Math.max(edge, rect.top - menu.offsetHeight - gap);
		menu.style.setProperty('--ek00-picker-top', `${top}px`);
		menu.style.setProperty('--ek00-picker-left', `${left}px`);
	}

	function createPicker(select) {
		const name = select.getAttribute('aria-label');
		const trigger = document.createElement('button');
		const menu = document.createElement('div');
		menu.id = `${select.id}-options`;
		menu.className = 'ek00-confezione-options';
		menu.setAttribute('popover', 'auto');
		menu.setAttribute('role', 'listbox');
		menu.setAttribute('aria-label', name);
		trigger.type = 'button';
		trigger.className = 'ek00-confezione-trigger';
		trigger.setAttribute('popovertarget', menu.id);
		trigger.setAttribute('aria-haspopup', 'listbox');
		trigger.setAttribute('aria-expanded', 'false');
		trigger.setAttribute('aria-controls', menu.id);
		trigger.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));

		menu.addEventListener('beforetoggle', (event) => {
			if (event.newState !== 'open' || menu.childElementCount) return;
			for (const option of select.options) {
				const item = document.createElement('button');
				item.type = 'button';
				item.tabIndex = -1;
				item.setAttribute('role', 'option');
				item.setAttribute('aria-selected', String(option.selected));
				item.setAttribute('aria-label', [option.label, option.dataset.description].filter(Boolean).join(' – '));
				renderOption(item, option);
				menu.append(item);
			}
		});

		menu.addEventListener('toggle', (event) => {
			const open = event.newState === 'open';
			trigger.setAttribute('aria-expanded', String(open));
			if (open) {
				positionMenu(menu);
				menu.children[select.selectedIndex]?.focus();
			}
		});

		menu.addEventListener('click', (event) => {
			const item = event.target.closest('[role="option"]');
			if (!item) return;
			const index = Array.from(menu.children).indexOf(item);
			menu.hidePopover();
			trigger.focus({ preventScroll: true });
			if (index === select.selectedIndex) return;
			select.selectedIndex = index;
			select.dispatchEvent(new Event('input', { bubbles: true }));
			select.dispatchEvent(new Event('change', { bubbles: true }));
		});

		menu.addEventListener('keydown', (event) => {
			const item = event.target;
			const target = {
				ArrowDown: item.nextElementSibling,
				ArrowUp: item.previousElementSibling,
				Home: menu.firstElementChild,
				End: menu.lastElementChild,
			}[event.key];
			if (target) {
				event.preventDefault();
				target.focus();
			}
		});

		menu.addEventListener('focusout', (event) => {
			if (event.relatedTarget && event.relatedTarget !== trigger && !menu.contains(event.relatedTarget) && menu.matches(':popover-open')) {
				menu.hidePopover();
			}
		});

		select.after(trigger, menu);
		select.hidden = true;
		pickers.set(select, { trigger, menu, name });
	}

	function initPickers() {
		document.querySelectorAll(selector).forEach((select) => {
			if (supportsPopover && !pickers.has(select)) createPicker(select);
			syncPicker(select);
		});
	}

	document.addEventListener('input', (event) => {
		if (event.target.matches(selector)) syncPicker(event.target);
	});

	if (supportsPopover) {
		const positionOpenMenu = () => {
			const menu = document.querySelector('.ek00-confezione-options:popover-open');
			if (menu) positionMenu(menu);
		};
		window.addEventListener('scroll', positionOpenMenu, { capture: true, passive: true });
		window.addEventListener('resize', positionOpenMenu);
	}

	initPickers();
	window.addEventListener('pageshow', initPickers);
	if (window.jQuery) {
		window.jQuery(document).on('wdShopPageInit wdBackHistory wdLoadMoreLoadProducts', initPickers);
	}
})();
