<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

$newsletterMsg = $_SESSION['newsletter_msg'] ?? '';
$newsletterOk  = $_SESSION['newsletter_ok'] ?? false;
unset($_SESSION['newsletter_msg'], $_SESSION['newsletter_ok']);

// interests that have at least one published place, with a photo for the tile
$sql = "SELECT i.slug, i.name, i.image, COUNT(d.id) AS places,
               (SELECT di.path FROM destination_interests x
                  JOIN destinations d2 ON d2.id = x.destination_id AND d2.status = 1
                  JOIN destination_images di ON di.destination_id = d2.id
                 WHERE x.interest_id = i.id
                 ORDER BY FIELD(di.role, 'card', 'cover', 'gallery'), d2.sort_order
                 LIMIT 1) AS place_image
          FROM interests i
          JOIN destination_interests di2 ON di2.interest_id = i.id
          JOIN destinations d ON d.id = di2.destination_id AND d.status = 1
         GROUP BY i.id
         ORDER BY i.sort_order, i.id";
$interests = $pdo->query($sql)->fetchAll();

$stmt = $pdo->query("SELECT * FROM destinations WHERE status = 1 AND featured = 1 ORDER BY sort_order, id LIMIT 3");
$featured = add_images($pdo, $stmt->fetchAll());

$stmt = $pdo->query("SELECT * FROM destinations WHERE status = 1 AND latitude IS NOT NULL ORDER BY sort_order, id");
$pins = add_images($pdo, $stmt->fetchAll());

$pinData = [];
foreach ($pins as $d) {
    $img = card_image($d);
    $pinData[] = [
        'slug'  => $d['slug'],
        'name'  => $d['name'],
        'place' => $d['location'],
        'lat'   => (float) $d['latitude'],
        'lng'   => (float) $d['longitude'],
        'img'   => $img ? $img['path'] : null,
    ];
}

$sql = "SELECT d.slug, d.name, GROUP_CONCAT(m.month ORDER BY m.month) AS months
          FROM destinations d
          JOIN destination_months m ON m.destination_id = d.id
         WHERE d.status = 1
         GROUP BY d.id
         ORDER BY d.sort_order, d.id";
$bestTimes = $pdo->query($sql)->fetchAll();

$pageTitle = "Visit Bangladesh";
$bodyClass = "home-page";
$pageCss   = ['home.css'];
$pageJs    = ['home.js'];
$useMap    = true;
include 'includes/header.php';
?>
  <!-- ===== 2. HERO + START PLANNING BAR ===== -->
  <section class="hero">
    <video class="hero-video" autoplay muted loop playsinline>
      <source src="assets/images/Video/13134833_3840_2160_60fps.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>
    <div class="hero-content">
      <h1 class="hero-title">Bangladesh</h1>
      <p class="hero-subtitle">The Land Of Natural Wonders</p>

      <form class="hero-search" action="destinations.php" method="get">
        <label class="hero-search-field">
          <span class="hero-search-label">I'm into…</span>
          <select name="interest" data-interest-select>
            <option value="">Anything</option>
<?php foreach ($interests as $in): ?>
            <option value="<?= htmlspecialchars($in['slug']) ?>"><?= htmlspecialchars($in['name']) ?></option>
<?php endforeach; ?>
          </select>
        </label>
        <button type="submit" class="btn-primary hero-search-btn">Find places</button>
      </form>
    </div>
  </section>

  <section class="section reasons-section" id="reasons">
    <div class="section-inner">
      <h2 class="section-title">Why Bangladesh</h2>
      <div class="reasons-grid">
        <div class="reasons-big-img-wrap">
          <img src="assets/images/home page/Natural Beauty.jpg" alt="Bangladesh Nature" class="reasons-big-img" loading="lazy" />
        </div>
        <div class="reasons-stack">
          <div class="reasons-stack-img-wrap">
            <img src="assets/images/home page/Culture.webp" alt="Culture" class="reasons-stack-img" loading="lazy" />
          </div>
          <div class="reasons-stack-img-wrap">
            <img src="assets/images/home page/bangladeshi cuisine.jpg" alt="Cuisine" class="reasons-stack-img" loading="lazy" />
          </div>
        </div>
      </div>
      <div class="reasons-cards">
        <a class="reason-card" href="destinations.php">
          <h3 class="reason-card-title">Natural Beauty</h3>
          <p class="reason-card-body">From mangrove forests to sea beaches, Bangladesh's natural landscapes are breathtaking and diverse.</p>
        </a>
        <a class="reason-card" href="culture.php">
          <h3 class="reason-card-title">Rich Heritage</h3>
          <p class="reason-card-body">Explore ancient temples, mosques, and archaeological sites that span thousands of years of history.</p>
        </a>
        <a class="reason-card" href="culture.php#national-dish">
          <h3 class="reason-card-title">Vibrant Cuisine</h3>
          <p class="reason-card-body">Savor the unique flavors of Bengali cuisine — from hilsa fish to mouth-watering sweets and biryanis.</p>
        </a>
      </div>
    </div>
  </section>

<?php if ($interests): ?>
  <section class="section interests-section" id="interests">
    <div class="section-inner">
      <h2 class="section-title">Explore By Interest</h2>
      <div class="interest-grid">
<?php foreach ($interests as $in): ?>
        <a class="interest-tile" href="destinations.php?interest=<?= urlencode($in['slug']) ?>">
<?php if ($in['image'] || $in['place_image']): ?>
          <img src="<?= htmlspecialchars($in['image'] ?: $in['place_image']) ?>" alt="" class="interest-img" loading="lazy" />
<?php endif; ?>
          <span class="interest-name"><?= htmlspecialchars($in['name']) ?></span>
          <span class="interest-count"><?= (int) $in['places'] ?> <?= (int) $in['places'] === 1 ? 'place' : 'places' ?></span>
        </a>
<?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="section about-section" id="about">
    <div class="section-inner">
      <h2 class="section-title">Where To Go</h2>
      <div class="about-grid">
        <div class="about-image-wrap map-wrap">
          <div id="home-map" class="home-map" data-pins='<?= htmlspecialchars(json_encode($pinData)) ?>'></div>
          <div class="map-preview" data-map-preview hidden>
            <img src="" alt="" class="map-preview-img" data-preview-img />
            <div class="map-preview-body">
              <span class="map-preview-name" data-preview-name></span>
              <span class="map-preview-place" data-preview-place></span>
              <div class="card-actions">
                <a href="#" class="btn-learn" data-preview-view>View place</a>
                <button type="button" class="btn-ghost" data-preview-trip>+ Trip</button>
              </div>
            </div>
          </div>
        </div>
        <div class="about-text">
          <p class="about-body">
            Bangladesh, officially the People's Republic of Bangladesh, is a South Asian nation known for its lush river delta, ancient history, and vibrant culture. Home to the world's largest mangrove forest — the Sundarbans — and the longest natural sea beach at Cox's Bazar, Bangladesh offers unparalleled natural wonders.
          </p>
          <p class="about-body">
            With a population of over 170 million people and a tradition of warm hospitality, Bangladesh invites travelers to explore its mosques and temples, colorful rickshaws, river life, and delicious cuisine. From the tea gardens of Sylhet to the tribal hills of Chittagong, every corner tells a different story.
          </p>
          <div class="about-stats">
            <div class="stat-item">
              <span class="stat-number">170M+</span>
              <span class="stat-label">Population</span>
            </div>
            <div class="stat-item">
              <span class="stat-number">56,000</span>
              <span class="stat-label">Rivers (km)</span>
            </div>
            <div class="stat-item">
              <span class="stat-number">120km</span>
              <span class="stat-label">Longest Beach</span>
            </div>
          </div>
          <p class="map-hint">Tap a pin to preview a place.</p>
        </div>
      </div>
    </div>
  </section>

<?php if ($featured): ?>
  <section class="section destinations-section" id="destinations">
    <div class="section-inner">
      <h2 class="section-title">Featured Destinations</h2>
      <div class="destinations-grid">
<?php foreach ($featured as $d): ?>
<?php $img = card_image($d); ?>
        <div class="dest-card dest-card--large">
<?php if ($img): ?>
          <img src="<?= htmlspecialchars($img['path']) ?>" alt="<?= htmlspecialchars($img['alt_text'] ?: $d['name']) ?>" class="dest-img" />
<?php endif; ?>
          <button type="button" class="save-btn" data-save="<?= htmlspecialchars($d['slug']) ?>" aria-pressed="false" aria-label="Save <?= htmlspecialchars($d['name']) ?>">&#9825;</button>
          <div class="dest-info-bar">
            <span class="dest-name"><?= htmlspecialchars($d['name']) ?></span>
<?php if ($d['location']): ?>
            <span class="dest-meta"><?= htmlspecialchars($d['location']) ?></span>
<?php endif; ?>
          </div>
          <div class="dest-footer">
            <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="btn-learn">View</a>
            <button type="button" class="btn-ghost" data-trip="<?= htmlspecialchars($d['slug']) ?>" data-name="<?= htmlspecialchars($d['name']) ?>">+ Trip</button>
          </div>
        </div>
<?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="section experiences-section" id="experiences">
    <div class="section-inner">
      <h2 class="section-title">Popular Experiences</h2>
      <div class="experiences-grid">
        <a class="exp-card exp-card--large" href="destination.php?slug=sundarbans">
          <img src="assets/images/home page/cruise.webp" alt="River Cruise" class="exp-img" loading="lazy" />
          <div class="exp-overlay">
            <span class="exp-label">River Cruise</span>
          </div>
        </a>
        <div class="exp-right-col">
          <a class="exp-card exp-card--half" href="destinations.php?interest=tea-gardens">
            <img src="assets/images/home page/360_F_1332417163_w5N1HGpGMmQbSZ5A1K7rtA3k708j87x3.jpg" alt="Tea Gardens" class="exp-img" loading="lazy" />
            <div class="exp-overlay">
              <span class="exp-label">Tea Gardens</span>
            </div>
          </a>
          <a class="exp-card exp-card--half" href="destination.php?slug=sundarbans">
            <img src="assets/images/home page/tigress.jpg" alt="wildlife" class="exp-img" loading="lazy" />
            <div class="exp-overlay">
              <span class="exp-label">Wildlife</span>
            </div>
          </a>
        </div>
      </div>
    </div>
  </section>

<?php if ($bestTimes): ?>
  <section class="section months-section" id="best-time">
    <div class="section-inner">
      <h2 class="section-title">Best Time To Go</h2>
      <div class="chip-row months-places" role="group" aria-label="Choose a place">
<?php foreach ($bestTimes as $i => $bt): ?>
        <button type="button" class="chip" data-best-place="<?= htmlspecialchars($bt['slug']) ?>"
                data-best-months="<?= htmlspecialchars($bt['months']) ?>"
                aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><?= htmlspecialchars($bt['name']) ?></button>
<?php endforeach; ?>
      </div>
      <p class="months-note" data-months-note></p>
      <div class="months-row" data-months-row>
<?php foreach (month_names() as $n => $m): ?>
        <span class="month-chip" data-month="<?= $n ?>"><?= $m ?></span>
<?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="section reasons-section culture-teaser" id="culture">
    <div class="section-inner">
      <div class="teaser-grid">
        <div class="reasons-big-img-wrap teaser-img-wrap">
          <img src="assets/images/home page/Culture.webp" alt="Culture" class="reasons-big-img" loading="lazy" />
        </div>
        <div class="teaser-text">
          <h2 class="section-title teaser-title">Culture &amp; Cuisine</h2>
          <p class="about-body">Explore ancient temples, mosques, and archaeological sites that span thousands of years of history. Savor the unique flavors of Bengali cuisine — from hilsa fish to mouth-watering sweets and biryanis.</p>
          <a href="culture.php" class="btn-primary">Explore culture</a>
        </div>
      </div>
    </div>
  </section>

  <section class="section steps-section" id="how-it-works">
    <div class="section-inner">
      <h2 class="section-title">Plan In 3 Steps</h2>
      <ol class="steps-grid">
        <li class="step-card">
          <span class="step-no">01</span>
          <h3 class="step-title">Pick places</h3>
          <p class="step-body">Tap ♡ to save places you like, or <strong>+ Trip</strong> to add them to your plan.</p>
          <a href="destinations.php" class="step-link">Browse destinations →</a>
        </li>
        <li class="step-card">
          <span class="step-no">02</span>
          <h3 class="step-title">Choose dates and stays</h3>
          <p class="step-body">Set your travel date, how many are coming, nights per place and a hotel for each stop.</p>
          <a href="planyourtrip.php" class="step-link">Open the planner →</a>
        </li>
        <li class="step-card">
          <span class="step-no">03</span>
          <h3 class="step-title">Save your trip</h3>
          <p class="step-body">Log in once and your trip is kept in your account, ready to edit, confirm or share.</p>
          <?php if (isset($_SESSION['user_id'])): ?>
          <a href="dashboard.php" class="step-link">See my trips →</a>
          <?php else: ?>
          <a href="register.php" class="step-link">Create an account →</a>
          <?php endif; ?>
        </li>
      </ol>
    </div>
  </section>

  <section class="plan-cta">
    <div class="section-inner plan-cta-inner">
      <h2 class="plan-cta-title">Ready to plan your trip?</h2>
      <a href="planyourtrip.php" class="btn-primary">Start planning</a>
    </div>
  </section>


  <section class="newsletter-section" id="newsletter">
    <div class="section-inner newsletter-inner">
      <div>
        <h2 class="newsletter-title">Get travel ideas by email</h2>
        <p class="newsletter-sub">New places, festival dates and seasonal tips. No spam, unsubscribe any time.</p>
      </div>
<?php if ($newsletterMsg !== ''): ?>
      <p class="newsletter-msg<?= $newsletterOk ? ' is-ok' : '' ?>" role="status"><?= htmlspecialchars($newsletterMsg) ?></p>
<?php endif; ?>
<?php if (!$newsletterOk): ?>
      <form class="newsletter-form" method="post" action="subscribe.php">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>" />
        <label class="sr-only" for="newsletter-email">Email address</label>
        <input id="newsletter-email" type="email" name="email" required maxlength="150" placeholder="you@example.com" autocomplete="email" />
        <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true" />
        <button type="submit" class="btn-primary newsletter-btn">Subscribe</button>
      </form>
<?php endif; ?>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
