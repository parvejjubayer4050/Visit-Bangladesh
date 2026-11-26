(function () {
  function paint() {
    var saved = VB.getSaved();
    var shown = 0;
    document.querySelectorAll('[data-saved-item]').forEach(function (card) {
      var on = saved.indexOf(card.dataset.savedItem) !== -1;
      card.hidden = !on;
      if (on) shown++;
    });
    document.querySelector('[data-saved-empty]').hidden = shown > 0;
    document.querySelector('[data-saved-actions]').hidden = shown === 0;
  }
  // main.js toggles the heart first; repaint right after.
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-save]')) setTimeout(paint, 0);
  });
  // "Plan a trip with these": add every saved place to the trip, then go to the planner.
  var planBtn = document.querySelector('[data-saved-actions] a');
  if (planBtn) planBtn.addEventListener('click', function () {
    var trip;
    try { trip = JSON.parse(localStorage.getItem('vb_trip') || '[]'); } catch (e) { trip = []; }
    document.querySelectorAll('[data-saved-item]:not([hidden]) [data-trip]').forEach(function (b) {
      if (!trip.some(function (t) { return t.slug === b.dataset.trip; })) trip.push({ slug: b.dataset.trip, name: b.dataset.name });
    });
    try { localStorage.setItem('vb_trip', JSON.stringify(trip)); } catch (e) {}
  });
  paint();
})();
