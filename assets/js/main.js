(function () {
  var nav = document.querySelector('.navbar');
  function onScroll() {
    if (nav) nav.classList.toggle('is-scrolled', window.scrollY > 40);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  window.VB = window.VB || {};
  VB.getSaved = function () {
    try { return JSON.parse(localStorage.getItem('vb_saved') || '[]'); } catch (e) { return []; }
  };
  VB.setSaved = function (list) {
    try { localStorage.setItem('vb_saved', JSON.stringify(list)); } catch (e) { /* private mode */ }
    VB.updateSavedCount();
  };
  VB.updateSavedCount = function () {
    var n = VB.getSaved().length;
    document.querySelectorAll('[data-saved-count]').forEach(function (el) { el.textContent = n; });
  };
  VB.updateSavedCount();
})();

// My trip tray (every page)
(function () {
  var base = document.querySelector('.nav-logo a').getAttribute('href').replace(/index\.php$/, '');

  function getTrip() {
    try { return JSON.parse(localStorage.getItem('vb_trip') || '[]'); } catch (e) { return []; }
  }
  function setTrip(list) {
    try { localStorage.setItem('vb_trip', JSON.stringify(list)); } catch (e) { /* private mode */ }
    paint();
  }

  var tray = document.createElement('div');
  tray.className = 'trip-tray';
  tray.hidden = true;
  tray.innerHTML =
    '<div class="trip-tray-text"><strong class="trip-tray-title"></strong><span class="trip-tray-names"></span></div>' +
    '<div class="trip-tray-actions"><button type="button" class="trip-tray-clear">Clear</button>' +
    '<a class="btn-primary trip-tray-btn" href="' + base + 'planyourtrip.php">Plan this trip</a></div>';
  document.body.appendChild(tray);

  function paint() {
    var trip = getTrip();
    tray.hidden = trip.length === 0;
    document.body.classList.toggle('has-trip-tray', trip.length > 0);
    tray.querySelector('.trip-tray-title').textContent = 'My trip (' + trip.length + ')';
    tray.querySelector('.trip-tray-names').textContent = trip.map(function (t) { return t.name; }).join(' · ');
    document.querySelectorAll('[data-trip]').forEach(function (btn) {
      var inTrip = trip.some(function (t) { return t.slug === btn.dataset.trip; });
      btn.classList.toggle('is-added', inTrip);
      btn.setAttribute('aria-pressed', inTrip ? 'true' : 'false');
      btn.textContent = inTrip ? '✓ In trip' : (btn.dataset.label || '+ Trip');
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-trip]');
    if (btn) {
      e.preventDefault();
      var trip = getTrip(), slug = btn.dataset.trip;
      var i = trip.findIndex(function (t) { return t.slug === slug; });
      if (i === -1) trip.push({ slug: slug, name: btn.dataset.name || slug }); else trip.splice(i, 1);
      setTrip(trip);
      return;
    }
    if (e.target.closest('.trip-tray-clear')) setTrip([]);
  });

  window.VB = window.VB || {};
  VB.paintTrip = paint;
  paint();
})();

// Save hearts (every page)
(function () {
  function paintHearts() {
    var saved = VB.getSaved();
    document.querySelectorAll('[data-save]').forEach(function (btn) {
      var on = saved.indexOf(btn.dataset.save) !== -1;
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      if (btn.classList.contains('save-btn')) btn.innerHTML = on ? '&#9829;' : '&#9825;';
      else btn.textContent = on ? '♥ Saved' : '♡ Save';
    });
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-save]');
    if (!btn) return;
    var slug = btn.dataset.save, saved = VB.getSaved(), i = saved.indexOf(slug);
    if (i === -1) saved.push(slug); else saved.splice(i, 1);
    VB.setSaved(saved);
    paintHearts();
  });
  VB.paintHearts = paintHearts;
  paintHearts();
})();
