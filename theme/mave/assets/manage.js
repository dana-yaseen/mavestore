/* MAVE phone panel: photo previews, adding colours, confirm before deleting, "saving…" on submit. */
(function () {
	'use strict';

	// Coming back to a list (or reloading) returns to the same place in it
	var main = document.querySelector('.m-main');
	var spot = 'm-scroll:' + location.pathname + location.search;
	var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
	try {
		if (nav && nav.type !== 'navigate' && !location.hash) main.scrollTop = +sessionStorage.getItem(spot) || 0;
		window.addEventListener('pagehide', function () { sessionStorage.setItem(spot, main.scrollTop); });
	} catch (e) { /* private mode */ }

	// Phone photos are 3–12 MB each: shrink them on the phone first, so saving is quick and never too big
	var MAX = 1600, busy = 0;
	function shrink(file) {
		if (!/^image\/(jpeg|png|webp|heic|heif)$/i.test(file.type) || file.size < 700 * 1024) return Promise.resolve(file);
		return new Promise(function (done) {
			var img = new Image(), url = URL.createObjectURL(file);
			img.onerror = function () { URL.revokeObjectURL(url); done(file); };
			img.onload = function () {
				var k = Math.min(1, MAX / Math.max(img.naturalWidth, img.naturalHeight));
				var c = document.createElement('canvas'), png = file.type === 'image/png';
				c.width = Math.max(1, Math.round(img.naturalWidth * k));
				c.height = Math.max(1, Math.round(img.naturalHeight * k));
				c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
				URL.revokeObjectURL(url);
				c.toBlob(function (b) {
					done(b && b.size < file.size ? new File([b], file.name.replace(/\.\w+$/, '') + (png ? '.png' : '.jpg'), { type: b.type }) : file);
				}, png ? 'image/png' : 'image/jpeg', 0.9);
			};
			img.src = url;
		});
	}
	document.addEventListener('change', function (e) {
		var input = e.target;
		if (input.type !== 'file' || !input.files || !input.files.length || !window.DataTransfer) return;
		var picked = input.files;
		busy++;
		input.mavePending = Array.prototype.reduce.call(picked, function (p, f) {
			return p.then(function (list) { return shrink(f).then(function (x) { list.push(x); return list; }); });
		}, Promise.resolve([])).then(function (list) {
			if (input.files !== picked) return; // she chose again meanwhile
			var dt = new DataTransfer();
			list.forEach(function (f) { dt.items.add(f); });
			input.files = dt.files;
		}).catch(function () {}).then(function () { busy--; });
	});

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
	// Back button after saving: the save button must work again
	window.addEventListener('pageshow', function (e) {
		if (!e.persisted) return;
		document.querySelectorAll('[data-saving][data-label]').forEach(function (b) { b.disabled = false; b.textContent = b.getAttribute('data-label'); });
	});

	document.addEventListener('submit', function (e) {
		var form = e.target;
		var q = form.getAttribute('data-confirm');
		if (q && !window.confirm(q)) {
			e.preventDefault();
			return;
		}
		var btn = form.querySelector('[data-saving]');
		if (busy) { // photos are still being shrunk: send as soon as they are ready
			e.preventDefault();
			if (form.maveWaiting) return;
			form.maveWaiting = true;
			if (btn) btn.classList.add('is-busy');
			(function wait() {
				if (busy) return setTimeout(wait, 80);
				form.maveWaiting = false;
				form.requestSubmit ? form.requestSubmit() : form.submit();
			})();
			return;
		}
		if (btn) {
			btn.setAttribute('data-label', btn.textContent);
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

	var body = document.body, home = body.getAttribute('data-url');
	function send(what, data) {
		var f = new FormData();
		f.append('do', what);
		f.append('_mave', body.getAttribute('data-nonce'));
		Object.keys(data || {}).forEach(function (k) { f.append(k, data[k]); });
		return fetch(home, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}

	/* ---------- Order notifications on this phone ---------- */
	var ios = /iPhone|iPad|iPod/.test(navigator.userAgent);
	var can = window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
	function subscription() {
		return navigator.serviceWorker.getRegistration(home).then(function (r) { return r ? r.pushManager.getSubscription() : null; });
	}
	function keyBytes(s) {
		s = s.replace(/-/g, '+').replace(/_/g, '/');
		return Uint8Array.from(atob(s + '==='.slice((s.length + 3) % 4)), function (c) { return c.charCodeAt(0); });
	}
	function details(sub) {
		var k = sub.toJSON();
		return { endpoint: k.endpoint, p256dh: k.keys.p256dh, auth: k.keys.auth };
	}
	var box = document.querySelector('[data-push]');
	if (box) {
		var say = box.querySelector('[data-push-msg]'), key = box.getAttribute('data-push');
		var state = function (s) {
			box.querySelectorAll('[data-push-state]').forEach(function (el) { el.hidden = el.getAttribute('data-push-state') !== s; });
		};
		var refresh = function () {
			if (!can || !key) { state(ios && window.isSecureContext && !navigator.standalone ? 'ios' : 'none'); return; }
			if (Notification.permission === 'denied') { state('blocked'); return; }
			subscription().then(function (sub) {
				if (sub) send('push_on', details(sub)); // keeps the store's list right
				state(sub ? 'on' : 'off');
			});
		};
		box.querySelector('[data-push-on]').addEventListener('click', function () {
			var btn = this;
			btn.disabled = true;
			say.textContent = '';
			Notification.requestPermission().then(function (p) {
				if (p !== 'granted') { refresh(); return; }
				return navigator.serviceWorker.register(home + '?v=sw', { scope: home }).then(function () {
					return navigator.serviceWorker.getRegistration(home);
				}).then(function (r) {
					if (r.active) return r;
					return new Promise(function (ok) { var w = r.installing || r.waiting; w.addEventListener('statechange', function () { if (w.state === 'activated') ok(r); }); });
				}).then(function (r) {
					return r.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(key) });
				}).then(function (sub) { return send('push_on', details(sub)); }).then(function (r) {
					if (!r.ok) throw new Error(r.msg);
					state('on');
					return send('push_test').then(function (t) { say.textContent = t.msg; });
				});
			}).catch(function (e) { say.textContent = 'ما زبط التفعيل: ' + (e && e.message || ''); }).then(function () { btn.disabled = false; });
		});
		box.querySelector('[data-push-test]').addEventListener('click', function () {
			say.textContent = 'عم يبعت…';
			send('push_test').then(function (t) { say.textContent = t.msg; });
		});
		box.querySelector('[data-push-off]').addEventListener('click', function () {
			subscription().then(function (sub) {
				if (!sub) return;
				var ep = sub.endpoint;
				return sub.unsubscribe().then(function () { return send('push_off', { endpoint: ep }); });
			}).then(refresh);
		});
		refresh();
	}
	var nudge = document.querySelector('[data-push-nudge]');
	if (nudge) {
		if (!can) nudge.hidden = !(ios && window.isSecureContext && !navigator.standalone);
		else if (Notification.permission !== 'denied') subscription().then(function (sub) { nudge.hidden = !!sub; });
	}

	/* ---------- Homepage products: search, and chosen ones move to the top in order ---------- */
	var picks = document.querySelector('[data-picks]');
	if (picks) {
		var rows = picks.querySelector('[data-pick-list]'), max = +picks.getAttribute('data-picks'), note = picks.querySelector('[data-pick-count]');
		var chosen = function () { return rows.querySelectorAll('input:checked').length; };
		var count = function () { var n = chosen(); note.textContent = n ? 'مختار: ' + n + ' من ' + max : 'الاختيار تلقائي'; };
		rows.addEventListener('change', function (e) {
			var row = e.target.closest('.m-pick');
			if (e.target.checked && chosen() > max) {
				e.target.checked = false;
				window.alert('أكتر إشي ' + max + ' منتجات. شيلي واحد وبعدين اختاري.');
				return;
			}
			var n = chosen();
			if (e.target.checked) rows.insertBefore(row, rows.children[n - 1] === row ? row.nextSibling : rows.children[n - 1]);
			else rows.insertBefore(row, rows.children[n + 1] || null);
			count();
		});
		picks.querySelector('[data-pick-search]').addEventListener('input', function () {
			var q = this.value.trim().toLowerCase();
			rows.querySelectorAll('.m-pick').forEach(function (r) { r.hidden = q && r.getAttribute('data-name').toLowerCase().indexOf(q) < 0; });
		});
		picks.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.matches('[data-pick-search]')) e.preventDefault(); });
		count();
	}

	var copy = document.querySelector('[data-copy]');
	if (copy) copy.addEventListener('click', function () {
		var text = document.querySelector('[data-copy-text]');
		navigator.clipboard && navigator.clipboard.writeText(text.textContent).then(function () { copy.textContent = 'انتسخت ✓'; });
	});

	// Once, quietly: photos an earlier version cut get their full shape back
	if (body.hasAttribute('data-photo-fix')) {
		(function step(n) {
			send('photo_fix').then(function (r) { if (r.left > 0 && n < 200) setTimeout(function () { step(n + 1); }, 400); }).catch(function () {});
		})(0);
	}
})();
