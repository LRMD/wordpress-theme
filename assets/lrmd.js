/* LRMD 2027: A− / A+ šrifto dydžio mygtukai. Meniu sudaro WordPress (vieta „primary“). */
(function () {
  var d = document.documentElement;
  var sizes = ['', 'txt-1', 'txt-2'];
  var cur = 0;
  for (var i = 1; i < sizes.length; i++) if (d.classList.contains(sizes[i])) cur = i;

  var btns = document.querySelectorAll('.lrmd-size button');
  function sync() {
    for (var i = 0; i < btns.length; i++) {
      var s = +btns[i].getAttribute('data-step');
      btns[i].disabled = (s < 0 && cur === 0) || (s > 0 && cur === sizes.length - 1);
    }
  }
  for (var j = 0; j < btns.length; j++) {
    btns[j].addEventListener('click', function () {
      var next = cur + (+this.getAttribute('data-step'));
      if (next < 0 || next >= sizes.length) return;
      if (sizes[cur]) d.classList.remove(sizes[cur]);
      cur = next;
      if (sizes[cur]) d.classList.add(sizes[cur]);
      try { localStorage.setItem('lrmd-txt', sizes[cur]); } catch (e) {}
      sync();
    });
  }
  sync();
})();

/* Telefone: mygtukas „Meniu“ atidaro viršutinį meniu per visą ekraną. */
(function () {
  var d = document.documentElement;
  var btn = document.querySelector('.lrmd-menu-btn');
  var nav = document.getElementById('lrmd-topnav');
  if (!btn || !nav) { if (btn) btn.hidden = true; return; }
  function setOpen(o) {
    d.classList.toggle('lrmd-menu-open', o);
    btn.setAttribute('aria-expanded', o ? 'true' : 'false');
    btn.textContent = o ? 'Uždaryti' : 'Meniu';
    if (!o) btn.focus();
  }
  btn.addEventListener('click', function () {
    setOpen(!d.classList.contains('lrmd-menu-open'));
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && d.classList.contains('lrmd-menu-open')) setOpen(false);
  });
})();
