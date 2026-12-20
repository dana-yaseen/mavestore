/* MAVE theme: small behaviours the design needs (no frameworks). */
(function () {
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

	// Sections fade in as they scroll into view (same as the design)
	var sections = $$('.reveal-section');
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) {
				if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); }
			});
		}, { threshold: 0.12 });
		sections.forEach(function (s) { io.observe(s); });
	} else {
		sections.forEach(function (s) { s.classList.add('is-visible'); });
	}

	// Mobile menu
	var menu = $('#mave-menu'), openBtn = $('.mave-menu-open');
	function setMenu(open) {
		if (!menu) return;
		menu.classList.toggle('is-open', open);
		if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
		document.documentElement.style.overflow = open ? 'hidden' : '';
		if (open) { var c = $('.mave-menu-close'); if (c) c.focus(); } else if (openBtn) { openBtn.focus(); }
	}
	if (openBtn) openBtn.addEventListener('click', function () { setMenu(true); });
	$$('.mave-menu-close').forEach(function (b) { b.addEventListener('click', function () { setMenu(false); }); });
	if (menu) menu.addEventListener('click', function (e) { if (e.target === menu) setMenu(false); });

	// Search bar under the header
	var search = $('#mave-search'), searchBtn = $('.mave-search-open');
	if (searchBtn && search) {
		searchBtn.addEventListener('click', function () {
			var open = !search.classList.contains('is-open');
			search.classList.toggle('is-open', open);
			searchBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) $('input[type=search]', search).focus();
		});
	}

	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') return;
		if (menu && menu.classList.contains('is-open')) setMenu(false);
		if (search && search.classList.contains('is-open')) { search.classList.remove('is-open'); searchBtn.focus(); }
		$$('.mave-dropdown[open]').forEach(function (d) { d.removeAttribute('open'); });
	});
	// Close the categories dropdown when clicking elsewhere
	document.addEventListener('click', function (e) {
		$$('.mave-dropdown[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
	});

	// − / + buttons around WooCommerce quantity inputs (product page and cart)
	function addQtyButtons(root) {
		$$('.quantity', root).forEach(function (q) {
			var input = $('input.qty', q);
			if (!input || input.type === 'hidden' || q.querySelector('.mave-qty-btn')) return;
			function step(dir) {
				var v = parseFloat(input.value) || 0, st = parseFloat(input.step) || 1;
				var min = input.min === '' ? 0 : parseFloat(input.min), max = input.max === '' ? Infinity : parseFloat(input.max);
				input.value = Math.min(max, Math.max(min, v + dir * st));
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}
			var minus = document.createElement('button'), plus = document.createElement('button');
			minus.type = plus.type = 'button';
			minus.className = plus.className = 'mave-qty-btn';
			minus.setAttribute('aria-label', 'إنقاص الكمية'); minus.textContent = '−';
			plus.setAttribute('aria-label', 'زيادة الكمية'); plus.textContent = '+';
			minus.addEventListener('click', function () { step(-1); });
			plus.addEventListener('click', function () { step(1); });
			q.insertBefore(minus, input);
			q.appendChild(plus);
		});
	}
	addQtyButtons($('.mave-buy'));
	addQtyButtons($('.mave-wc'));
	if (window.jQuery) {
		// the cart table is redrawn after updates
		window.jQuery(document.body).on('updated_wc_div', function () { addQtyButtons($('.mave-wc')); });
	}

	/* ---------- Product page: photo slider ---------- */
	var gallery = $('.mave-gallery');
	var slider = null;
	if (gallery) {
		var img = $('.mave-main-image', gallery), tag = $('.mave-colour-tag', gallery);
		var prev = $('.mave-arrow-prev', gallery), next = $('.mave-arrow-next', gallery);
		var dotsBox = $('.mave-dots', gallery), count = $('.mave-count', gallery);
		var slides = JSON.parse(gallery.getAttribute('data-slides') || '[]');
		var index = 0, colourName = '';
		slider = {
			show: function (i) {
				if (!slides.length) return;
				index = (i + slides.length) % slides.length;
				var src = slides[index];
				if (img.getAttribute('src') !== src) {
					img.classList.add('is-loading');
					var pre = new Image();
					pre.onload = pre.onerror = function () { img.src = src; img.removeAttribute('srcset'); img.classList.remove('is-loading'); };
					pre.src = src;
				}
				// preload the neighbours so arrows feel instant
				[index + 1, index - 1].forEach(function (k) { (new Image()).src = slides[(k + slides.length) % slides.length]; });
				var many = slides.length > 1;
				prev.hidden = next.hidden = !many;
				dotsBox.innerHTML = '';
				if (many) slides.forEach(function (_, k) {
					var d = document.createElement('span');
					if (k === index) d.className = 'is-active';
					dotsBox.appendChild(d);
				});
				count.textContent = many ? 'صورة ' + (index + 1) + ' من ' + slides.length : '';
				// the colour name sits on the colour's own photo
				tag.hidden = !(colourName && index === 0);
				tag.textContent = colourName;
			},
			setColour: function (src, name) {
				colourName = name || '';
				if (src) slides[0] = src;
				this.show(0);
			}
		};
		prev.addEventListener('click', function () { slider.show(index - 1); });
		next.addEventListener('click', function () { slider.show(index + 1); });
		gallery.tabIndex = 0;
		gallery.addEventListener('keydown', function (e) {
			// right-to-left page: the left arrow goes forward
			if (e.key === 'ArrowLeft') { slider.show(index + 1); e.preventDefault(); }
			if (e.key === 'ArrowRight') { slider.show(index - 1); e.preventDefault(); }
		});
		var startX = null, startY = 0;
		gallery.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; startY = e.touches[0].clientY; }, { passive: true });
		gallery.addEventListener('touchend', function (e) {
			if (startX === null) return;
			var dx = e.changedTouches[0].clientX - startX, dy = e.changedTouches[0].clientY - startY;
			startX = null;
			if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) slider.show(index + (dx > 0 ? 1 : -1)); // swipe right = next (RTL)
		});
		slider.show(0);
	}

	/* ---------- Product page: colours as photo tiles with their names ---------- */
	var form = $('.mave-buy .variations_form');
	if (form) {
		var variations = [];
		try { variations = JSON.parse(form.getAttribute('data-product_variations') || '[]') || []; } catch (e) {}
		$$('table.variations select', form).forEach(function (select) {
			var row = select.closest('tr');
			var attrName = select.getAttribute('data-attribute_name') || select.name;
			var title = row && row.querySelector('th label') ? row.querySelector('th label').textContent.trim() : 'اللون';
			if (row && row.querySelector('th')) row.querySelector('th').classList.add('mave-visually-hidden');

			var heading = document.createElement('p');
			heading.className = 'mave-colour-label';
			heading.innerHTML = '<span></span> <strong></strong>';
			heading.firstChild.textContent = title + ':';
			var chosen = heading.lastChild;

			var group = document.createElement('div');
			group.className = 'mave-swatches';
			group.setAttribute('role', 'radiogroup');
			group.setAttribute('aria-label', title);

			Array.prototype.forEach.call(select.options, function (o) {
				if (!o.value) return;
				var v = variations.filter(function (x) { return x.attributes && x.attributes[attrName] === o.value; })[0];
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'mave-swatch';
				b.dataset.value = o.value;
				b.setAttribute('role', 'radio');
				b.setAttribute('aria-label', o.textContent + (v && !v.is_in_stock ? ' (نفد)' : ''));
				if (v && v.image && (v.image.gallery_thumbnail_src || v.image.thumb_src)) {
					var t = document.createElement('img');
					t.src = v.image.gallery_thumbnail_src || v.image.thumb_src;
					t.alt = '';
					t.loading = 'lazy';
					b.appendChild(t);
				}
				var n = document.createElement('span');
				n.textContent = o.textContent;
				b.appendChild(n);
				if (v && !v.is_in_stock) b.classList.add('is-out');
				b.addEventListener('click', function () {
					if (select.value === o.value) return; // a colour stays chosen
					select.value = o.value;
					if (window.jQuery) window.jQuery(select).trigger('change'); else select.dispatchEvent(new Event('change', { bubbles: true }));
				});
				group.appendChild(b);
			});

			// "please choose" message, shown when adding to cart without choosing
			var error = document.createElement('p');
			error.className = 'mave-choose-error';
			error.setAttribute('role', 'alert');
			error.hidden = true;
			error.textContent = 'الرجاء اختيار ' + title;
			select._mave = { group: group, error: error };

			function sync() {
				var current = select.options[select.selectedIndex];
				chosen.textContent = select.value && current ? current.textContent : 'اختاري من الخيارات';
				chosen.classList.toggle('is-empty', !select.value);
				if (select.value) { error.hidden = true; group.classList.remove('is-error'); }
				$$('.mave-swatch', group).forEach(function (b) {
					var on = b.dataset.value === select.value;
					b.classList.toggle('is-selected', on);
					b.setAttribute('aria-checked', on ? 'true' : 'false');
				});
			}
			select.addEventListener('change', sync);
			if (window.jQuery) window.jQuery(select).on('change', sync);
			select.classList.add('mave-visually-hidden');
			select.parentNode.insertBefore(heading, select);
			select.parentNode.insertBefore(group, select);
			select.parentNode.insertBefore(error, select);
			sync();
		});

		// Add to cart without choosing → a clear message under the option, not the browser's pop-up
		document.addEventListener('click', function (e) {
			var btn = e.target.closest && e.target.closest('.single_add_to_cart_button');
			if (!btn || !form.contains(btn)) return;
			var missing = $$('table.variations select', form).filter(function (sel) { return !sel.value; });
			if (!missing.length) return;
			e.preventDefault();
			e.stopPropagation();
			missing.forEach(function (sel) {
				var m = sel._mave;
				if (!m) return;
				m.error.hidden = false;
				m.group.classList.remove('is-error');
				void m.group.offsetWidth; // restart the little shake
				m.group.classList.add('is-error');
			});
			var first = missing[0]._mave;
			if (first) {
				first.group.scrollIntoView({ behavior: 'smooth', block: 'center' });
				var b = $('.mave-swatch', first.group);
				if (b) b.focus({ preventScroll: true });
			}
		}, true);
		if (window.jQuery && slider) {
			window.jQuery(form)
				.on('found_variation', function (e, v) {
					var sel = $('table.variations select', form);
					var name = sel && sel.value ? sel.options[sel.selectedIndex].textContent : '';
					slider.setColour(v && v.image && v.image.src, name);
				})
				.on('reset_image', function () { slider.setColour(null, ''); });
		}
	}
})();
