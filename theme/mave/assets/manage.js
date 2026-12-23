/* MAVE phone panel: photo previews, adding colours, confirm before deleting, "saving…" on submit. */
(function () {
	'use strict';

	// Show the chosen photo right away
	document.addEventListener('change', function (e) {
		var input = e.target;
		if (input.matches('[data-preview-input]') && input.files && input.files[0]) {
			var box = input.closest('label');
			var img = box && box.querySelector('[data-preview]');
			if (img) {
				img.src = URL.createObjectURL(input.files[0]);
				img.hidden = false;
				var empty = box.querySelector('.m-photo-empty');
				if (empty) empty.hidden = true;
				box.querySelectorAll(':scope > .mi').forEach(function (s) { s.style.display = 'none'; });
			}
		}
		if (input.matches('[data-count-input]')) {
			var n = input.files ? input.files.length : 0;
			var c = input.parentNode.querySelector('[data-count]');
			if (c) c.textContent = n ? n + (n === 1 ? ' صورة' : ' صور') : '';
		}
	});

	// Add / remove a new colour row
	var list = document.querySelector('[data-colours]');
	var tpl = document.querySelector('[data-colour-template]');
	var simpleOnly = document.querySelector('[data-simple-only]');
	var next = 0;
	function syncSimple() {
		if (!simpleOnly || !list) return;
		simpleOnly.hidden = list.children.length > 0;
	}
	var add = document.querySelector('[data-add-colour]');
	if (add && list && tpl) {
		add.addEventListener('click', function () {
			var html = tpl.innerHTML.replace(/__i__/g, String(next++));
			var wrap = document.createElement('div');
			wrap.innerHTML = html.trim();
			var row = wrap.firstElementChild;
			list.appendChild(row);
			syncSimple();
			var name = row.querySelector('input[type=text]');
			if (name) name.focus();
		});
		list.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-remove-new]');
			if (btn) {
				btn.closest('.m-colour').remove();
				syncSimple();
			}
		});
	}

	// Confirm before cancelling / deleting
	document.addEventListener('submit', function (e) {
		var form = e.target;
		var q = form.getAttribute('data-confirm');
		if (q && !window.confirm(q)) {
			e.preventDefault();
			return;
		}
		var btn = form.querySelector('[data-saving]');
		if (btn) {
			setTimeout(function () {
				btn.disabled = true;
				btn.textContent = btn.getAttribute('data-saving');
			}, 0);
		}
	});

	document.addEventListener('toggle', function (e) {
		var d = e.target;
		if (!d.matches || !d.matches('details[data-group]') || !d.open) return;
		var f = document.querySelector('[data-open-field]');
		if (f) f.value = d.getAttribute('data-group');
	}, true);
})();
