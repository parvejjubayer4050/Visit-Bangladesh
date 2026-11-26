(function () {
  var base = document.querySelector('.nav-logo a').getAttribute('href').replace(/index\.php$/, '');

  // Best time to go: pick a place, its months light up
  var placeBtns = document.querySelectorAll('[data-best-place]');
  var monthRow = document.querySelector('[data-months-row]');
  var note = document.querySelector('[data-months-note]');
  var names = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function showPlace(btn) {
    var list = btn.dataset.bestMonths.split(',').map(Number);
    placeBtns.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
    monthRow.querySelectorAll('.month-chip').forEach(function (chip) {
      chip.classList.toggle('is-best', list.indexOf(Number(chip.dataset.month)) !== -1);
    });
    note.textContent = 'Best months for ' + btn.textContent + ': ' + list.map(function (m) { return names[m]; }).join(', ');
  }
  placeBtns.forEach(function (btn) { btn.addEventListener('click', function () { showPlace(btn); }); });
  if (placeBtns.length && monthRow) showPlace(placeBtns[0]);

  // Map
  var mapEl = document.getElementById('home-map');
  function startMap() {
    if (!mapEl || typeof L === 'undefined') return;
    var pins = JSON.parse(mapEl.dataset.pins || '[]');
    var map = L.map(mapEl, { scrollWheelZoom: false }).setView([23.7, 90.35], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var card = document.querySelector('[data-map-preview]');
    var active = null;
    var icon = function (cls) {
      return L.divIcon({ className: '', html: '<div class="map-pin ' + cls + '"></div>', iconSize: [22, 22], iconAnchor: [11, 11] });
    };

    pins.forEach(function (p) {
      var marker = L.marker([p.lat, p.lng], { icon: icon(''), title: p.name, keyboard: true }).addTo(map);
      marker.on('click', function () {
        if (active) active.setIcon(icon(''));
        marker.setIcon(icon('is-active'));
        active = marker;
        var img = card.querySelector('[data-preview-img]');
        if (p.img) { img.src = p.img; img.alt = p.name; img.hidden = false; } else { img.hidden = true; }
        card.querySelector('[data-preview-name]').textContent = p.name;
        card.querySelector('[data-preview-place]').textContent = p.place || '';
        card.querySelector('[data-preview-view]').href = base + 'destination.php?slug=' + encodeURIComponent(p.slug);
        var tb = card.querySelector('[data-preview-trip]'); tb.dataset.trip = p.slug; tb.dataset.name = p.name; if (VB.paintTrip) VB.paintTrip();
        card.hidden = false;
      });
    });
    if (pins.length > 1) map.fitBounds(pins.map(function (p) { return [p.lat, p.lng]; }), { padding: [40, 40] });
  }
  // Leaflet is loaded with "defer", so wait for the page to finish loading.
  if (document.readyState === 'complete') startMap(); else window.addEventListener('load', startMap);
})();
