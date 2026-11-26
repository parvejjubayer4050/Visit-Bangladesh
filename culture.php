<?php
session_start();
require 'includes/functions.php';

// months: [] = all year, null = changes every year (Eid)
$items = [
    [
        'id' => 'pohela-boishakh', 'tab' => 'festivals', 'title' => 'Pohela Boishakh',
        'subtitle' => 'Bengali New Year — 1st of Boishakh',
        'months' => [4], 'when' => '14 April',
        'where' => 'Ramna Batamul and the Mangal Shobhajatra procession, Dhaka',
        'big' => ['Pohela boishakh1.jpg', 'Pohela Boishakh'],
        'small' => [['pohela boishakh 2.jpg', 'Pohela Boishakh Procession'], ['pohela boishakh 3.jpeg', 'Pohela Boishakh Celebration']],
        'text' => 'Pohela Boishakh is the most celebrated cultural festival in Bangladesh — a jubilant welcome to the Bengali New Year that transcends religion, class, and age. Streets flood with colour as people dress in red and white, join the iconic Mangal Shobhajatra procession, and fill the air with music, laughter, and the scent of traditional foods. It is not just a day — it is the heartbeat of Bengali identity.',
    ],
    [
        'id' => 'jamdani', 'tab' => 'crafts', 'title' => 'Jamdani Saree',
        'subtitle' => 'UNESCO Intangible Cultural Heritage',
        'months' => [], 'when' => 'All year',
        'where' => 'Weaving villages of Rupganj and Demra, near Dhaka',
        'big' => ['Jamdani_saree_3.webp', 'Jamdani Saree'],
        'small' => [['Jamdani saree 1.jpeg', 'Jamdani Weaving'], ['jamdani saree 2.jpeg', 'Jamdani Detail']],
        'text' => 'The Jamdani is one of the finest muslin fabrics in the world, woven on a handloom with intricate geometric and floral motifs passed down through generations of weavers in Dhaka. Recognised by UNESCO as an Intangible Cultural Heritage of Humanity, each Jamdani saree can take weeks or even months to complete. Wearing one is not just fashion — it is carrying centuries of artistry on your shoulders.',
    ],
    [
        'id' => 'baul-music', 'tab' => 'crafts', 'title' => 'Baul Music',
        'subtitle' => 'The Mystic Song of the Soul',
        'months' => [10], 'when' => 'All year; Lalon festival in October',
        'where' => 'Lalon Shah\'s shrine, Kushtia',
        'big' => ['Baul 3.webp', 'Baul Music'],
        'small' => [['Baul 2.jpg', 'Baul Singer'], ['Baul 1.webp', 'Baul Ektara']],
        'text' => 'Baul is a deeply spiritual musical tradition born in the Bengal delta — wandering minstrels who carry their philosophy of love, devotion, and human connection through song. Armed with nothing but a simple one-stringed ektara and their voice, Baul singers have been enchanting listeners for centuries. Their music does not belong to a stage — it belongs to open fields, river banks, and the open sky. Also recognised by UNESCO, Baul is the living spirit of rural Bangladesh.',
    ],
    [
        'id' => 'eid', 'tab' => 'festivals', 'title' => 'Eid Festival',
        'subtitle' => 'The Greatest Celebration of the Year',
        'months' => null, 'when' => 'Moves each year (lunar calendar)',
        'where' => 'Everywhere — the biggest Eid prayer gathers at Sholakia, Kishoreganj',
        'big' => ['eid 1.jpeg', 'Eid Festival Bangladesh'],
        'small' => [['eid 2.webp', 'Eid Prayer'], ['eid 3.jpeg', 'Eid Celebration']],
        'text' => 'Eid ul-Fitr marks the end of Ramadan and explodes across Bangladesh in a wave of joy, generosity, and togetherness. Millions gather for the morning prayer in open fields, families reunite from across the country, and the air is thick with the aroma of sheer khurma, biryani, and sweet treats. Streets shimmer with new clothes, children run with laughter, and every home opens its door. In Bangladesh, Eid is not just a religious occasion — it is the country\'s largest and most heartfelt celebration.',
    ],
    [
        'id' => 'national-dish', 'tab' => 'food', 'title' => 'National Dish',
        'subtitle' => 'Ilish Bhuna — The Pride of Bengali Cuisine',
        'months' => [6, 7, 8, 9, 10], 'when' => 'Best in the monsoon (about Jun–Oct)',
        'where' => 'Chandpur, the "city of Ilish", on the Meghna river',
        'big' => ['national dish 1.webp', 'Ilish Bhuna'],
        'small' => [['national dish 2.jpg', 'Hilsa Fish'], ['National dish 3.webp', 'Bengali Cuisine']],
        'text' => 'The Hilsa — called Ilish in Bengali — is more than just a fish. It is a cultural symbol, a seasonal ritual, and the undisputed pride of Bangladeshi cuisine. Every monsoon season, when the Ilish runs upstream through the rivers, the entire country celebrates. Slow-cooked in mustard oil with green chillies and turmeric, Ilish Bhuna is a dish of extraordinary depth and flavour — served with steaming white rice, it is the taste of home for every Bangladeshi heart.',
    ],
];
$tabs = ['all' => 'All', 'festivals' => 'Festivals', 'food' => 'Food', 'crafts' => 'Arts & Crafts'];
$folder = 'assets/images/culture page/';

$pageTitle = 'Culture & Cuisine — Visit Bangladesh';
$pageCss   = ['destinations.css', 'culture.css', 'culture-hub.css'];
$pageJs    = ['culture.js'];
$bodyClass = 'dest-page culture-page';
$activeNav = 'culture';
include 'includes/header.php';
?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">Discover Bangladesh</p>
      <h1 class="dest-hero-title">Culture &amp; Cuisine</h1>
      <p class="dest-hero-sub">Five traditions. One soul.</p>
      <div class="chip-row culture-tabs" role="tablist" aria-label="Show">
<?php foreach ($tabs as $key => $label): ?>
        <button type="button" class="chip" role="tab" data-tab="<?= $key ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= htmlspecialchars($label) ?></button>
<?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section culture-calendar">
    <div class="section-inner">
      <h2 class="dest-title">What's on when</h2>
      <p class="dest-para">Pick a month to see what you can experience.</p>
      <div class="months-row" role="group" aria-label="Month">
<?php foreach (month_names() as $n => $m): ?>
        <button type="button" class="month-chip" data-month="<?= $n ?>" aria-pressed="false"><?= $m ?></button>
<?php endforeach; ?>
      </div>
      <p class="calendar-note" data-calendar-note>Eid moves every year with the lunar calendar, so check the dates before you book.</p>
    </div>
  </section>

  <section class="section culture-cards-section">
    <div class="section-inner">
      <div class="place-grid culture-grid">
<?php foreach ($items as $it): ?>
        <article class="place-card culture-card" data-item data-tab-item="<?= $it['tab'] ?>"
                 data-months="<?php if ($it['months'] === null) { echo 'varies'; } else { echo implode(',', $it['months']); } ?>">
          <a href="#<?= htmlspecialchars($it['id']) ?>" class="place-card-img-wrap" tabindex="-1">
            <img src="<?= $folder . $it['big'][0] ?>" alt="" class="place-card-img" loading="lazy">
          </a>
          <div class="place-card-body">
            <p class="culture-tag"><?= htmlspecialchars($tabs[$it['tab']]) ?> · <?= htmlspecialchars($it['when']) ?></p>
            <h2 class="place-card-name"><?= htmlspecialchars($it['title']) ?></h2>
            <p class="place-card-meta"><?= htmlspecialchars($it['where']) ?></p>
            <div class="card-actions">
              <a href="#<?= htmlspecialchars($it['id']) ?>" class="btn-learn btn-small">See where &rarr;</a>
            </div>
          </div>
        </article>
<?php endforeach; ?>
      </div>
      <p class="list-none" data-culture-empty hidden>Nothing fixed in this month — Eid may fall in it, depending on the year.</p>
    </div>
  </section>

<?php foreach ($items as $i => $it): ?>
  <section class="dest-section <?php if ($i % 2 === 1) echo 'dest-section--alt'; ?>" id="<?= htmlspecialchars($it['id']) ?>" data-tab-item="<?= $it['tab'] ?>">
    <?php if ($i % 2 === 0): ?>
    <div class="dest-inner dest-inner--normal">
      <div class="dest-big-img-wrap">
        <img src="<?= $folder . $it['big'][0] ?>" alt="<?= htmlspecialchars($it['big'][1]) ?>" class="dest-big-img">
        <div class="dest-img-number"><?= sprintf('%02d', $i + 1) ?></div>
      </div>
      <?php include 'includes/culture_text.php'; ?>
    </div>
    <?php else: ?>
    <div class="dest-inner dest-inner--flipped">
      <?php include 'includes/culture_text.php'; ?>
      <div class="dest-big-img-wrap">
        <img src="<?= $folder . $it['big'][0] ?>" alt="<?= htmlspecialchars($it['big'][1]) ?>" class="dest-big-img">
        <div class="dest-img-number"><?= sprintf('%02d', $i + 1) ?></div>
      </div>
    </div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
  <section class="plan-cta">
    <div class="section-inner plan-cta-inner">
      <h2 class="plan-cta-title">Time your trip around a festival</h2>
      <a href="planyourtrip.php" class="btn-primary">Plan your trip</a>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
