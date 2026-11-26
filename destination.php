<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

$slug = $_GET['slug'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM destinations WHERE slug = ? AND status = 1");
$stmt->execute([$slug]);
$place = $stmt->fetch();

if (!$place) {
    http_response_code(404);
    $pageTitle = "Place not found — Visit Bangladesh";
    $pageCss   = ['destinations.css', 'listing.css'];
    $bodyClass = "dest-page";
    include 'includes/header.php';
    ?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">404</p>
      <h1 class="dest-hero-title">Not found</h1>
      <p class="dest-hero-sub">That place does not exist or is not published yet.</p>
    </div>
  </section>
  <section class="section list-empty">
    <div class="section-inner">
      <a href="destinations.php" class="btn-primary">See all destinations</a>
    </div>
  </section>
    <?php
    include 'includes/footer.php';
    exit();
}

$list = add_images($pdo, [$place]);
$place = $list[0];

// all photos: cover, then gallery, then card
$photos = [];
if ($place['cover']) {
    $photos[] = $place['cover'];
}
foreach ($place['gallery'] as $img) {
    $photos[] = $img;
}
if ($place['card']) {
    $photos[] = $place['card'];
}

$stmt = $pdo->prepare("SELECT month FROM destination_months WHERE destination_id = ? ORDER BY month");
$stmt->execute([$place['id']]);
$monthRows = $stmt->fetchAll();
$names = month_names();
$bestMonths = [];
foreach ($monthRows as $row) {
    $bestMonths[] = $names[$row['month']];
}

$stmt = $pdo->prepare("SELECT i.name FROM interests i JOIN destination_interests x ON x.interest_id = i.id
                       WHERE x.destination_id = ? ORDER BY i.sort_order");
$stmt->execute([$place['id']]);
$goodFor = [];
foreach ($stmt->fetchAll() as $row) {
    $goodFor[] = $row['name'];
}

$stmt = $pdo->prepare("SELECT * FROM accommodations WHERE destination_id = ? AND status = 1 ORDER BY sort_order, name");
$stmt->execute([$place['id']]);
$hotels = $stmt->fetchAll();

$facts = [];
if (count($bestMonths) > 0) {
    $facts['Best season'] = implode(', ', $bestMonths);
}
if ($place['region']) {
    $facts['Region'] = $place['region'];
}
if ($place['from_dhaka']) {
    $facts['From Dhaka'] = $place['from_dhaka'];
}
if ($place['daily_budget_bdt']) {
    $facts['Budget / day'] = '৳' . number_format($place['daily_budget_bdt']);
}
if (count($goodFor) > 0) {
    $facts['Good for'] = implode(', ', $goodFor);
}
if ($place['permit_note']) {
    $facts['Permits'] = $place['permit_note'];
}

// nearby places: the other published places, closest first (straight-line distance)
$stmt = $pdo->prepare("SELECT * FROM destinations WHERE status = 1 AND id <> ?");
$stmt->execute([$place['id']]);
$others = add_images($pdo, $stmt->fetchAll());

foreach ($others as $i => $other) {
    $others[$i]['km'] = 99999;
    if ($place['latitude'] !== null && $other['latitude'] !== null) {
        $lat1 = deg2rad($place['latitude']);
        $lat2 = deg2rad($other['latitude']);
        $dLat = $lat2 - $lat1;
        $dLng = deg2rad($other['longitude'] - $place['longitude']);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos($lat1) * cos($lat2) * sin($dLng / 2) * sin($dLng / 2);
        $others[$i]['km'] = 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
usort($others, function ($a, $b) {
    if ($a['km'] == $b['km']) {
        return 0;
    }
    return ($a['km'] < $b['km']) ? -1 : 1;
});
$nearby = array_slice($others, 0, 3);

$pin = null;
if ($place['latitude'] !== null) {
    $pin = ['lat' => (float) $place['latitude'], 'lng' => (float) $place['longitude'], 'name' => $place['name']];
}

$lightbox = [];
foreach ($photos as $p) {
    $lightbox[] = ['src' => $p['path'], 'alt' => $p['alt_text'] ?: $place['name']];
}

$pageTitle = $place['name'] . " — Visit Bangladesh";
$pageCss   = ['destinations.css', 'listing.css'];
$pageJs    = ['destination.js'];
$bodyClass = "dest-page detail-page";
$activeNav = "destinations";
$useMap    = ($pin !== null);
include 'includes/header.php';
?>
  <section class="dest-hero detail-hero">
    <div class="dest-hero-inner">
      <nav class="breadcrumb">
        <a href="destinations.php">Destinations</a>
        <span>/</span>
        <span><?= htmlspecialchars($place['name']) ?></span>
      </nav>
      <h1 class="dest-hero-title"><?= htmlspecialchars($place['name']) ?></h1>
      <p class="dest-hero-sub"><?= htmlspecialchars($place['subtitle'] ?: $place['location']) ?></p>
    </div>
  </section>

  <?php if (count($photos) > 0): ?>
  <section class="dest-section detail-gallery">
    <div class="dest-inner dest-inner--normal">
      <button type="button" class="dest-big-img-wrap gallery-open" data-open-photo="0">
        <img src="<?= htmlspecialchars($photos[0]['path']) ?>" alt="<?= htmlspecialchars($photos[0]['alt_text'] ?: $place['name']) ?>" class="dest-big-img">
      </button>
      <?php if (count($photos) > 1): ?>
      <div class="dest-small-imgs detail-small">
        <?php for ($n = 1; $n < count($photos) && $n <= 2; $n++): ?>
        <button type="button" class="dest-small-img-wrap gallery-open" data-open-photo="<?= $n ?>">
          <img src="<?= htmlspecialchars($photos[$n]['path']) ?>" alt="<?= htmlspecialchars($photos[$n]['alt_text'] ?: $place['name']) ?>" class="dest-small-img">
          <?php if ($n === min(2, count($photos) - 1)): ?>
          <span class="gallery-all">View all <?= count($photos) ?> photos</span>
          <?php endif; ?>
        </button>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="section detail-body">
    <div class="section-inner detail-grid">
      <div class="detail-main">
        <h2 class="dest-title">Overview</h2>
        <?php if ($place['description']): ?>
        <p class="dest-para detail-para"><?= nl2br(htmlspecialchars($place['description'])) ?></p>
        <?php else: ?>
        <p class="dest-para detail-para">A full description of this place is coming soon.</p>
        <?php endif; ?>

        <h2 class="dest-title detail-h">Where to stay</h2>
        <?php if (count($hotels) > 0): ?>
        <div class="stay-list">
          <?php foreach ($hotels as $h): ?>
          <article class="stay-card">
            <?php if ($h['image']): ?>
            <img src="<?= htmlspecialchars($h['image']) ?>" alt="" class="stay-img" loading="lazy">
            <?php else: ?>
            <div class="stay-img stay-img--empty">&#8962;</div>
            <?php endif; ?>
            <div class="stay-body">
              <h3 class="stay-name"><?= htmlspecialchars($h['name']) ?></h3>
              <p class="stay-meta">
                <?php if ($h['area']): ?><?= htmlspecialchars($h['area']) ?> · <?php endif; ?>
                <?php if ($h['price_per_night'] !== null): ?>৳<?= number_format($h['price_per_night']) ?> / night<?php else: ?>Price on request<?php endif; ?>
              </p>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="dest-para">No places to stay listed yet.</p>
        <?php endif; ?>
      </div>

      <aside class="action-panel">
        <p class="action-label">Plan this trip</p>
        <button type="button" class="btn-primary action-btn" data-trip="<?= htmlspecialchars($place['slug']) ?>" data-name="<?= htmlspecialchars($place['name']) ?>" data-label="+ Add to my trip">+ Add to my trip</button>
        <button type="button" class="btn-ghost btn-ghost--dark action-btn" data-save="<?= htmlspecialchars($place['slug']) ?>">♡ Save</button>
        <?php if (count($facts) > 0): ?>
        <dl class="facts">
          <?php foreach ($facts as $label => $value): ?>
          <div class="fact-row">
            <dt><?= $label ?></dt>
            <dd><?= htmlspecialchars($value) ?></dd>
          </div>
          <?php endforeach; ?>
        </dl>
        <?php endif; ?>
      </aside>
    </div>
  </section>

  <section class="section detail-near">
    <div class="section-inner">
      <?php if ($pin): ?>
      <div class="detail-map" id="detail-map" data-pin='<?= htmlspecialchars(json_encode($pin)) ?>'></div>
      <?php endif; ?>
      <?php if (count($nearby) > 0): ?>
      <h2 class="dest-title detail-h">Nearby places</h2>
      <div class="place-grid">
        <?php foreach ($nearby as $d): ?>
        <?php $img = card_image($d); ?>
        <article class="place-card">
          <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="place-card-img-wrap" tabindex="-1">
            <?php if ($img): ?>
            <img src="<?= htmlspecialchars($img['path']) ?>" alt="" class="place-card-img" loading="lazy">
            <?php endif; ?>
          </a>
          <div class="place-card-body">
            <h3 class="place-card-name"><?= htmlspecialchars($d['name']) ?></h3>
            <p class="place-card-meta">
              <?= htmlspecialchars($d['location']) ?>
              <?php if ($d['km'] < 99999): ?> · ~<?= round($d['km']) ?> km away<?php endif; ?>
            </p>
            <div class="card-actions">
              <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="btn-learn btn-small">View</a>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <dialog class="lightbox" data-lightbox data-photos='<?= htmlspecialchars(json_encode($lightbox)) ?>'>
    <button type="button" class="lightbox-close" data-lightbox-close aria-label="Close">&times;</button>
    <button type="button" class="lightbox-nav lightbox-prev" data-lightbox-step="-1" aria-label="Previous photo">&#8249;</button>
    <img src="" alt="" class="lightbox-img" data-lightbox-img>
    <button type="button" class="lightbox-nav lightbox-next" data-lightbox-step="1" aria-label="Next photo">&#8250;</button>
    <p class="lightbox-count" data-lightbox-count></p>
  </dialog>

<?php include 'includes/footer.php'; ?>
