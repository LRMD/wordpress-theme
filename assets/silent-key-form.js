/* wp-admin → Silent Key → Pridėti naują: the photo, and no publishing by accident. */
(function () {
	'use strict';
	var form = document.getElementById('sk_form');
	if (!form) { return; }

	// Enter in a one-line field would publish an unfinished page: only the buttons send the form.
	form.addEventListener('keydown', function (e) {
		if (e.key === 'Enter' && e.target.matches('input[type="text"]')) { e.preventDefault(); }
	});
	// The second click of a double click would report the call sign as already taken.
	var sent = false;
	form.addEventListener('submit', function (e) {
		if (sent) { e.preventDefault(); return; }
		sent = true;
		// When loading is stopped (Esc), the buttons must work again.
		setTimeout(function () { sent = false; }, 5000);
	});
	window.addEventListener('pageshow', function () { sent = false; });

	var input = document.getElementById('sk_photo');
	var box = document.getElementById('sk_photo_box');
	var view = document.getElementById('sk_photo_view');
	// The saved photo may have its own crop in the list, any other one is shown from the top centre.
	var saved = { id: input.value, css: view.style.cssText };
	var clear = document.getElementById('sk_photo_clear');
	if (!window.wp || !wp.media) { return; }
	var frame;

	// After cropping, WordPress keeps larger sizes of the old picture: skip the files without the mark of the edit.
	function picture(a) {
		var edit = (/.*(-e\d{13})/.exec(a.url) || ['', ''])[1];
		var sizes = a.sizes || {};
		var name = ['medium_large', 'large', 'medium'].filter(function (n) { return sizes[n] && sizes[n].url.indexOf(edit) !== -1; })[0];
		return name ? sizes[name].url : a.url;
	}
	function show(a) {
		input.value = a ? a.id : '';
		if (a) { view.src = picture(a); } else { view.removeAttribute('src'); }
		view.style.cssText = saved.css;
		if (a && String(a.id) !== saved.id) {
			view.style.width = view.style.height = '100%';
			view.style.left = view.style.top = '0';
			view.style.objectPosition = '50% 0';
		}
		box.style.display = a ? 'block' : 'none';
		clear.hidden = !a;
	}
	// The media window keeps old data of a photo that was cropped in another tab, so ask the server.
	function refresh(photo) {
		photo.fetch().done(function () {
			if (String(input.value) === String(photo.id)) { show(photo.toJSON()); }
		});
	}

	document.getElementById('sk_photo_pick').addEventListener('click', function () {
		if (!frame) {
			frame = wp.media({ title: 'Nuotrauka', button: { text: 'Naudoti šią nuotrauką' }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var photo = frame.state().get('selection').first();
				if (!/^image\/(jpeg|png|webp|gif|avif)$/.test(photo.get('mime'))) {
					window.alert('Tinka tik JPG, PNG arba WebP nuotrauka.');
					return;
				}
				show(photo.toJSON());
				refresh(photo);
			});
		}
		frame.open();
	});
	clear.addEventListener('click', function () { show(null); });
	window.addEventListener('focus', function () {
		if (input.value) { refresh(wp.media.attachment(input.value)); }
	});
})();
