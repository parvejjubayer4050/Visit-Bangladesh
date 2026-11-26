(function () {
  // Lightbox
  var box = document.querySelector('[data-lightbox]');
  if (box && typeof box.showModal === 'function') {
    var photos = JSON.parse(box.dataset.photos || '[]');
    var img = box.querySelector('[data-lightbox-img]');
    var counter = box.querySelector('[data-lightbox-count]');
    var index = 0;
    var show = function (i) {
      index = (i + photos.length) % photos.length;
      img.src = photos[index].src;
      img.alt = photos[index].alt;
      counter.textContent = (index + 1) + ' / ' + photos.length;
    };
    document.querySelectorAll('[data-open-photo]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        show(Number(btn.dataset.openPhoto) || 0);
        box.showModal();
      });
    });
    box.querySelectorAll('[data-lightbox-step]').forEach(function (btn) {
      btn.addEventListener('click', function () { show(index + Number(btn.dataset.lightboxStep)); });
    });
    box.querySelector('[data-lightbox-close]').addEventListener('click', function () { box.close(); });
    box.addEventListener('click', function (e) { if (e.target === box) box.close(); });
    box.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') show(index + 1);
      if (e.key === 'ArrowLeft') show(index - 1);
    });
    if (photos.length < 2) box.querySelectorAll('.lightbox-nav').forEach(function (b) { b.hidden = true; });
  }

  // Map
  var mapEl = document.getElementById('detail-map');
  function startMap() {
    if (!mapEl || typeof L === 'undefined') return;
    var pin = JSON.parse(mapEl.dataset.pin);
    var map = L.map(mapEl, { scrollWheelZoom: false }).setView([pin.lat, pin.lng], 9);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18, attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    L.marker([pin.lat, pin.lng], {
      icon: L.divIcon({ className: '', html: '<div class="map-pin"></div>', iconSize: [22, 22], iconAnchor: [11, 11] }),
      title: pin.name
    }).addTo(map);
  }
  if (document.readyState === 'complete') startMap(); else window.addEventListener('load', startMap);
})();
