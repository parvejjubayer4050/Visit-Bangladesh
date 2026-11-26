(function () {
  document.querySelectorAll('[data-auto-submit] select').forEach(function (sel) {
    sel.addEventListener('change', function () { sel.form.submit(); });
  });

  var input = document.querySelector('[data-live-search]');
  if (!input) return;
  var places = Array.prototype.slice.call(document.querySelectorAll('[data-place]'));
  var count = document.querySelector('[data-result-count]');
  var none = document.querySelector('[data-no-results]');

  input.addEventListener('input', function () {
    var q = input.value.trim().toLowerCase();
    var shown = 0;
    places.forEach(function (el) {
      var match = !q || el.dataset.search.indexOf(q) !== -1;
      el.hidden = !match;
      if (match) shown++;
    });
    if (count) count.textContent = shown;
    if (none) none.hidden = shown !== 0;
  });
})();
