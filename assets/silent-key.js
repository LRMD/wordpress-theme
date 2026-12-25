/*
 * In Memoriam (LY Silent Key) index: filter by call sign (also former and foreign ones from data-calls),
 * name or place. Lithuanian letters match without diacritics (Ceponis = Čeponis). ?call=DK1XT prefills the box.
 */
(function () {
	'use strict';
	var box = document.querySelector('.lrmd-sk-filter');
	if (!box) { return; }
	var input = box.querySelector('.lrmd-sk-input');
	var count = box.querySelector('.lrmd-sk-count');
	var empty = document.querySelector('.lrmd-sk-empty');
	var root = box.parentNode;

	function fold(s) {
		// "LY2BO – Vardas" pasted from a page title is the same as "LY2BO Vardas".
		return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/(^|\s)[\-–—]+|[\-–—]+(?=\s|$)/g, ' ').replace(/\s+/g, ' ').trim();
	}
	function callNorm(s) {
		return String(s || '').replace(/[\s\-–—_\/]+/g, '').toUpperCase();
	}

	var items = [];
	var lists = root.querySelectorAll('.lrmd-obit-list');
	for (var i = 0; i < lists.length; i++) {
		var lis = lists[i].children;
		for (var j = 0; j < lis.length; j++) {
			var li = lis[j];
			items.push({ li: li, list: lists[i], calls: ' ' + (li.getAttribute('data-calls') || '') + ' ', text: fold(li.textContent) });
		}
	}

	function apply() {
		var raw = input.value.trim();
		var q = fold(raw);
		var qc = callNorm(raw);
		var shown = 0;
		for (var k = 0; k < items.length; k++) {
			var it = items[k];
			var ok = q === '' || it.text.indexOf(q) !== -1 || (qc.length >= 2 && it.calls.indexOf(qc) !== -1);
			it.li.hidden = !ok;
			if (ok) { shown++; }
		}
		// Hide year headings whose list has no visible entry.
		for (var n = 0; n < lists.length; n++) {
			var any = false;
			for (var c = 0; c < lists[n].children.length; c++) {
				if (!lists[n].children[c].hidden) { any = true; break; }
			}
			lists[n].hidden = !any;
			var h = lists[n].previousElementSibling;
			if (h && /^H[2-4]$/.test(h.tagName)) { h.hidden = !any; }
		}
		count.textContent = q ? count.getAttribute('data-found') + ': ' + shown + ' ' + count.getAttribute('data-of') + ' ' + items.length : '';
		empty.hidden = !(q !== '' && shown === 0);
	}

	input.addEventListener('input', apply);
	input.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && input.value) { input.value = ''; apply(); }
	});
	var pre = new URLSearchParams(window.location.search).get('call') || new URLSearchParams(window.location.search).get('q');
	if (pre) { input.value = pre; }
	box.hidden = false;
	apply();
})();
