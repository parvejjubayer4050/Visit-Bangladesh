(function () {
  var tabs = document.querySelectorAll('[data-tab]');
  var tabbed = document.querySelectorAll('[data-tab-item]');

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var key = tab.dataset.tab;
      tabs.forEach(function (t) { t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
      tabbed.forEach(function (el) {
        el.hidden = key !== 'all' && el.dataset.tabItem !== key;
      });
    });
  });

  var chips = document.querySelectorAll('.month-chip[data-month]');
  var cards = document.querySelectorAll('[data-item]');
  var empty = document.querySelector('[data-culture-empty]');

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      var on = chip.getAttribute('aria-pressed') !== 'true';
      chips.forEach(function (c) { c.setAttribute('aria-pressed', 'false'); });
      chip.setAttribute('aria-pressed', on ? 'true' : 'false');
      var month = chip.dataset.month, matches = 0;
      cards.forEach(function (card) {
        var m = card.dataset.months;          // "" = all year, "varies" = Eid, "4" or "6,7,8"
        var hit = !on || m === '' || m.split(',').indexOf(month) !== -1;
        card.classList.toggle('is-dim', !hit);
        if (hit && m !== '') matches++;
      });
      if (empty) empty.hidden = !on || matches > 0;
    });
  });
})();
