<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

// saved places are kept in the browser, so list every place and saved.js shows the hearted ones
$stmt = $pdo->query("SELECT * FROM destinations WHERE status = 1 ORDER BY sort_order, id");
$places = add_images($pdo, $stmt->fetchAll());

$pageTitle = "Saved places — Visit Bangladesh";
$pageCss   = ['destinations.css', 'listing.css'];
$pageJs    = ['saved.js'];
$bodyClass = "dest-page";
include 'includes/header.php';
?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">Your list</p>
      <h1 class="dest-hero-title">Saved</h1>
      <p class="dest-hero-sub"><span data-saved-count>0</span> saved places.</p>
    </div>
  </section>

  <section class="section list-grid-section">
    <div class="section-inner">
      <div class="saved-empty" data-saved-empty>
        <h2 class="dest-title">Nothing saved yet</h2>
        <p class="dest-para">Tap the ♡ on any place to keep it here.</p>
        <a href="destinations.php" class="btn-primary">Browse destinations</a>
      </div>

      <div class="place-grid">
<?php foreach ($places as $d): ?>
<?php $img = card_image($d); ?>
        <article class="place-card" data-saved-item="<?= htmlspecialchars($d['slug']) ?>" hidden>
          <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="place-card-img-wrap" tabindex="-1">
<?php if ($img): ?>
            <img src="<?= htmlspecialchars($img['path']) ?>" alt="" class="place-card-img" loading="lazy">
<?php endif; ?>
          </a>
          <button type="button" class="save-btn" data-save="<?= htmlspecialchars($d['slug']) ?>" aria-pressed="true" aria-label="Remove <?= htmlspecialchars($d['name']) ?> from saved">&#9829;</button>
          <div class="place-card-body">
            <h2 class="place-card-name"><?= htmlspecialchars($d['name']) ?></h2>
            <p class="place-card-meta"><?= htmlspecialchars($d['location']) ?></p>
            <div class="card-actions">
              <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="btn-learn btn-small">View</a>
              <button type="button" class="btn-ghost btn-small" data-trip="<?= htmlspecialchars($d['slug']) ?>" data-name="<?= htmlspecialchars($d['name']) ?>">+ Trip</button>
            </div>
          </div>
        </article>
<?php endforeach; ?>
      </div>

      <div class="saved-actions" data-saved-actions hidden>
        <a href="planyourtrip.php" class="btn-primary">Plan a trip with these</a>
      </div>
    </div>
  </section>
<?php include 'includes/footer.php'; ?>
