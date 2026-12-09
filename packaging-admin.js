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
		rows.lastElementChild.querySelector('input').focus();
	});

	rows.addEventListener('click', (event) => {
		const remove = event.target.closest('[data-remove-packaging]');
		if (remove) {
			remove.closest('tr').remove();
			add.focus();
		}
	});
});
