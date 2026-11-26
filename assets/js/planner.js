(function () {
  var form = document.querySelector('[data-planner]');
  if (!form) return;

  var catalog = JSON.parse(form.dataset.catalog || '[]');
  var bySlug = {};
  catalog.forEach(function (p) { bySlug[p.slug] = p; });

  var $ = function (sel) { return form.querySelector(sel); };
  var money = function (n) { return '৳' + Math.round(n).toLocaleString('en-US'); };

  function load() {
    try { return JSON.parse(localStorage.getItem('vb_trip') || '[]'); } catch (e) { return []; }
  }
  function store(list) {
    if ('editing' in form.dataset) return;   // editing a saved trip: leave the browser's trip list alone
    try { localStorage.setItem('vb_trip', JSON.stringify(list)); } catch (e) { /* private mode */ }
  }

  // Start from: a plan kept by the server (after login / an error) > the browser list.
  var stops = [];
  try { stops = JSON.parse(form.dataset.kept || 'null') || load(); } catch (e) { stops = load(); }
  if (!Array.isArray(stops)) stops = [];
  stops = stops.filter(function (s) { return bySlug[s.slug]; }).map(function (s) {
    return { slug: s.slug, name: bySlug[s.slug].name, nights: Math.max(1, parseInt(s.nights, 10) || 1), hotel: s.hotel || null };
  });
  // Arriving from a place's "+ Trip" link pre-selects it.
  if (form.dataset.add && bySlug[form.dataset.add] && !stops.some(function (s) { return s.slug === form.dataset.add; })) {
    stops.push({ slug: form.dataset.add, name: bySlug[form.dataset.add].name, nights: 1, hotel: null });
  }

  function addStop(slug) {
    if (!bySlug[slug] || stops.some(function (s) { return s.slug === slug; })) return;
    stops.push({ slug: slug, name: bySlug[slug].name, nights: 1, hotel: null });
    render();
  }

  function render() {
    store(stops);
    $('[data-stops-field]').value = JSON.stringify(stops.map(function (s) {
      return { slug: s.slug, nights: s.nights, hotel: s.hotel };
    }));

    // Step 1: chosen places with nights and remove
    var list = $('[data-chosen]');
    list.innerHTML = '';
    stops.forEach(function (s, i) {
      var li = document.createElement('li');
      li.className = 'chosen-item';
      li.innerHTML =
        '<span class="chosen-name"></span>' +
        '<label class="chosen-nights">Nights <input type="number" min="1" max="30"></label>' +
        '<button type="button" class="chosen-remove" aria-label="Remove">×</button>';
      li.querySelector('.chosen-name').textContent = (i + 1) + '. ' + s.name;
      var input = li.querySelector('input');
      input.value = s.nights;
      input.setAttribute('aria-label', 'Nights in ' + s.name);
      input.addEventListener('change', function () {
        s.nights = Math.min(30, Math.max(1, parseInt(input.value, 10) || 1));
        render();
      });
      li.querySelector('button').setAttribute('aria-label', 'Remove ' + s.name);
      li.querySelector('button').addEventListener('click', function () {
        stops.splice(i, 1);
        render();
      });
      list.appendChild(li);
    });
    $('[data-chosen-empty]').hidden = stops.length > 0;

    // "Browse all" menu lists the places not chosen yet
    var sel = $('[data-add-select]');
    sel.length = 1;
    catalog.forEach(function (p) {
      if (stops.some(function (s) { return s.slug === p.slug; })) return;
      sel.add(new Option(p.name, p.slug));
    });

    // Step 3: hotels for each chosen place
    var stays = $('[data-stays]');
    stays.innerHTML = '';
    stops.forEach(function (s) {
      var place = bySlug[s.slug];
      var group = document.createElement('div');
      group.className = 'stay-group';
      var h = document.createElement('h3');
      h.className = 'stay-group-title';
      h.textContent = place.name;
      group.appendChild(h);
      if (!place.hotels.length) {
        var p = document.createElement('p');
        p.className = 'plan-empty';
        p.textContent = 'No places to stay listed yet.';
        group.appendChild(p);
      }
      place.hotels.forEach(function (hotel) {
        var card = document.createElement('label');
        card.className = 'stay-card stay-option';
        card.innerHTML =
          '<input type="radio">' +
          (hotel.img ? '<img class="stay-img" alt="">' : '<div class="stay-img stay-img--empty" aria-hidden="true">&#8962;</div>') +
          '<div class="stay-body"><span class="stay-name"></span><span class="stay-meta"></span></div>' +
          '<span class="stay-pick">Select</span>';
        var radio = card.querySelector('input');
        radio.name = 'hotel-' + s.slug;
        radio.checked = s.hotel === hotel.id;
        radio.addEventListener('change', function () { s.hotel = hotel.id; render(); });
        if (hotel.img) card.querySelector('img').src = hotel.img;
        card.querySelector('.stay-name').textContent = hotel.name;
        card.querySelector('.stay-meta').textContent =
          [hotel.area, hotel.price !== null ? money(hotel.price) + ' / night' : 'Price on request'].filter(Boolean).join(' · ');
        card.querySelector('.stay-pick').textContent = radio.checked ? 'Selected' : 'Select';
        card.classList.toggle('is-selected', radio.checked);
        group.appendChild(card);
      });
      if (s.hotel) {
        var clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'stay-clear';
        clear.textContent = 'No hotel for now';
        clear.addEventListener('click', function () { s.hotel = null; render(); });
        group.appendChild(clear);
      }
      stays.appendChild(group);
    });
    $('[data-stays-empty]').hidden = stops.length > 0;

    summary();
    if (window.VB && VB.paintTrip && !('editing' in form.dataset)) VB.paintTrip();
  }

  // Live summary + rough budget
  function summary() {
    var people = Math.max(1, parseInt($('[data-people]').value, 10) || 1);
    var nights = 0, budget = 0, complete = stops.length > 0;
    var ol = $('[data-summary-stops]').parentNode.querySelector('[data-summary-stops]');
    ol.innerHTML = '';
    stops.forEach(function (s) {
      var place = bySlug[s.slug];
      nights += s.nights;
      var hotel = place.hotels.filter(function (h) { return h.id === s.hotel; })[0];
      var li = document.createElement('li');
      li.textContent = s.name + ' · ' + s.nights + (s.nights === 1 ? ' night' : ' nights') + (hotel ? ' · ' + hotel.name : '');
      ol.appendChild(li);
      // daily spend per person, plus the hotel per night (one room, as a rough guide)
      if (place.budget === null) complete = false; else budget += place.budget * s.nights * people;
      if (hotel && hotel.price !== null) budget += hotel.price * s.nights;
      else if (s.hotel) complete = false;
    });
    var date = $('[data-date]').value;
    form.querySelector('[data-sum-date]').textContent = date ? new Date(date + 'T00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
    form.querySelector('[data-sum-nights]').textContent = nights;
    form.querySelector('[data-sum-people]').textContent = people;
    form.querySelector('[data-sum-budget]').textContent = complete ? '≈ ' + money(budget) : '—';
    form.querySelector('[data-budget-note]').hidden = complete;
  }

  $('[data-add-select]').addEventListener('change', function (e) {
    addStop(e.target.value);
  });
  $('[data-add-saved]').addEventListener('click', function () {
    var saved = (window.VB && VB.getSaved) ? VB.getSaved() : [];
    if (!saved.length) { alertBox('You have no saved places yet. Tap ♡ on a place to save it.'); return; }
    saved.forEach(addStop);
  });
  $('[data-date]').addEventListener('input', summary);
  $('[data-people]').addEventListener('input', summary);

  form.addEventListener('submit', function (e) {
    if (!stops.length) {
      e.preventDefault();
      alertBox('Add at least one place to your trip.');
      document.getElementById('step-places').scrollIntoView({ behavior: 'smooth' });
    }
  });

  function alertBox(msg) {
    var box = form.querySelector('.planner-alert--js');
    if (!box) {
      box = document.createElement('div');
      box.className = 'planner-alert planner-alert--js';
      box.setAttribute('role', 'alert');
      form.querySelector('.planner-main').prepend(box);
    }
    box.textContent = msg;
  }

  // The trip tray would repeat this page, so hide it here.
  document.body.classList.add('is-planner');
  render();
})();
