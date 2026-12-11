document.addEventListener('DOMContentLoaded', () => {
	const rows = document.querySelector('#ek00-packaging-settings tbody');
	const template = document.getElementById('ek00-packaging-row');
	const add = document.getElementById('ek00-add-packaging');
	if (!rows || !template || !add) return;

	add.addEventListener('click', () => {
		const row = template.content.cloneNode(true);
		const index = Number(rows.dataset.next);
		for (const input of row.querySelectorAll('input')) {
			input.name = input.name.replace('__index__', index);
		}
		rows.dataset.next = index + 1;
		rows.append(row);
		rows.lastElementChild.querySelector('input[type="text"]').focus();
	});

	rows.addEventListener('click', (event) => {
		const remove = event.target.closest('[data-remove-packaging]');
		if (remove) {
			remove.closest('tr').remove();
			add.focus();
		}
	});

	rows.addEventListener('click', (event) => {
		const button = event.target.closest('[data-select-packaging-image], [data-clear-packaging-image]');
		if (!button) return;

		const cell = button.closest('[data-packaging-image]');
		const field = cell.querySelector('[data-packaging-image-id]');
		const preview = cell.querySelector('.ek00-packaging-image-preview');
		const select = cell.querySelector('[data-select-packaging-image]');
		const clear = cell.querySelector('[data-clear-packaging-image]');

		if (button === clear) {
			field.value = '';
			preview.replaceChildren();
			clear.hidden = true;
			select.focus();
			return;
		}

		const frame = wp.media({
			title: select.textContent.trim(),
			button: { text: select.dataset.useImageLabel },
			library: { type: 'image' },
			multiple: false,
		});
		frame.on('open', () => {
			if (field.value && preview.firstElementChild) {
				const attachment = wp.media.attachment(Number(field.value));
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
			field.value = attachment.id;
			preview.replaceChildren(image);
			clear.hidden = false;
		});
		frame.on('close', () => select.focus());
		frame.open();
	});
});
