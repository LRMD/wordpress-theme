/* wp-admin → Silent Key: filter the rows by call sign (also former ones), name, dates or place. Ceponis = Čeponis. */
(function () {
	'use strict';
	var input = document.getElementById('sk_find');
	var found = document.getElementById('sk_found');
	var body = document.getElementById('sk_rows');
	if (!input || !body) { return; }

	function fold(s) {
		return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
	}
	var rows = Array.prototype.map.call(body.rows, function (row) {
		var cells = Array.prototype.slice.call(row.cells, 0, 3).map(function (c) { return c.textContent.replace('Rodyti daugiau', ''); });
		return { row: row, text: fold(cells.join(' ')), calls: fold(row.getAttribute('data-calls')) };
	});

	function apply() {
		var words = fold(input.value).split(/\s+/).filter(function (w) { return /[^\s\-–—]/.test(w); });
		var shown = 0;
		rows.forEach(function (r) {
			var ok = words.every(function (w) {
				var call = w.replace(/[\-–—\/]/g, '');
				return r.text.indexOf(w) !== -1 || (call !== '' && r.calls.indexOf(call) !== -1);
			});
			r.row.hidden = !ok;
			if (ok) { shown++; }
		});
		found.textContent = words.length && !shown ? 'Nieko nerasta.' : 'Rodoma: ' + shown + ' iš ' + rows.length;
	}
	input.addEventListener('input', apply);
	apply();
})();
