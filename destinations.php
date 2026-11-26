<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

$interest = trim($_GET['interest'] ?? '');
$region   = trim($_GET['region'] ?? '');
$search   = trim($_GET['q'] ?? '');
$sort     = $_GET['sort'] ?? '';
$view     = $_GET['view'] ?? 'grid';

if ($sort !== 'name') {
    $sort = '';
}
if ($view !== 'feature') {
    $view = 'grid';
}

// build the query from the filters that were chosen
$sql = "SELECT d.* FROM destinations d WHERE d.status = 1";
$params = [];

if ($interest !== '') {
    $sql .= " AND d.id IN (SELECT x.destination_id FROM destination_interests x
                            JOIN interests i ON i.id = x.interest_id WHERE i.slug = ?)";
    $params[] = $interest;
}
if ($region !== '') {
    $sql .= " AND d.region = ?";
    $params[] = $region;
}
if ($search !== '') {
    $sql .= " AND (d.name LIKE ? OR d.location LIKE ? OR d.region LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($sort === 'name') {
    $sql .= " ORDER BY d.name";
} else {
    $sql .= " ORDER BY d.sort_order, d.id";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$places = add_images($pdo, $stmt->fetchAll());

$interests = $pdo->query("SELECT slug, name FROM interests ORDER BY sort_order, id")->fetchAll();
$regions = $pdo->query("SELECT DISTINCT region FROM destinations WHERE status = 1 AND region IS NOT NULL ORDER BY region")->fetchAll();

// the feature view needs a cover and two gallery photos
$featurePlaces = [];
foreach ($places as $d) {
    if ($d['cover'] && count($d['gallery']) >= 2) {
        $featurePlaces[] = $d;
    }
}

// link to this page with one filter changed
function filter_link($changes) {
    global $interest, $region, $search, $sort, $view;
    $values = ['interest' => $interest, 'region' => $region, 'q' => $search, 'sort' => $sort, 'view' => $view];
    foreach ($changes as $key => $value) {
        $values[$key] = $value;
    }
    if ($values['view'] === 'grid') {
        $values['view'] = '';
    }
    $query = http_build_query(array_filter($values));
    if ($query === '') {
        return "destinations.php";
    }
    return "destinations.php?" . $query;
}

$words = [1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight'];
$countWord = $words[count($places)] ?? count($places);

$pageTitle = "Destinations — Visit Bangladesh";
$pageCss   = ['destinations.css', 'listing.css'];
$pageJs    = ['destinations.js'];
$bodyClass = "dest-page";
$activeNav = "destinations";
include 'includes/header.php';
?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">Explore Bangladesh</p>
      <h1 class="dest-hero-title">Destinations</h1>
      <p class="dest-hero-sub"><?= $countWord ?> places. Countless memories.</p>

      <form class="list-search" action="destinations.php" method="get">
        <input type="hidden" name="interest" value="<?= htmlspecialchars($interest) ?>">
        <input type="hidden" name="region" value="<?= htmlspecialchars($region) ?>">
        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
        <?php if ($view === 'feature'): ?>
        <input type="hidden" name="view" value="feature">
        <?php endif; ?>
        <label class="sr-only" for="place-search">Search places</label>
        <input id="place-search" type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search places" autocomplete="off" data-live-search>
        <button type="submit" class="btn-primary list-search-btn">Search</button>
      </form>
    </div>
  </section>

  <section class="filter-bar">
    <div class="filter-inner">
      <div class="chip-row">
        <a class="chip <?php if ($interest === '') echo 'is-active'; ?>" href="<?= htmlspecialchars(filter_link(['interest' => ''])) ?>">All</a>
        <?php foreach ($interests as $in): ?>
        <a class="chip <?php if ($interest === $in['slug']) echo 'is-active'; ?>" href="<?= htmlspecialchars(filter_link(['interest' => $in['slug']])) ?>"><?= htmlspecialchars($in['name']) ?></a>
        <?php endforeach; ?>
      </div>

      <form class="filter-menus" action="destinations.php" method="get" data-auto-submit>
        <input type="hidden" name="interest" value="<?= htmlspecialchars($interest) ?>">
        <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
        <?php if ($view === 'feature'): ?>
        <input type="hidden" name="view" value="feature">
        <?php endif; ?>
        <label class="filter-select">
          <span class="sr-only">Region</span>
          <select name="region">
            <option value="">Region: all</option>
            <?php foreach ($regions as $r): ?>
            <option value="<?= htmlspecialchars($r['region']) ?>" <?php if ($region === $r['region']) echo 'selected'; ?>><?= htmlspecialchars($r['region']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="filter-select">
          <span class="sr-only">Sort</span>
          <select name="sort">
            <option value="">Sort: recommended</option>
            <option value="name" <?php if ($sort === 'name') echo 'selected'; ?>>Sort: A–Z</option>
          </select>
        </label>
        <noscript><button type="submit" class="chip">Apply</button></noscript>
      </form>

      <div class="view-toggle">
        <a class="chip <?php if ($view === 'grid') echo 'is-active'; ?>" href="<?= htmlspecialchars(filter_link(['view' => 'grid'])) ?>">Grid</a>
        <a class="chip <?php if ($view === 'feature') echo 'is-active'; ?>" href="<?= htmlspecialchars(filter_link(['view' => 'feature'])) ?>">Feature</a>
      </div>
    </div>

    <div class="filter-inner filter-summary">
      <span><strong data-result-count><?= count($places) ?></strong> places</span>
      <?php if ($interest !== '' || $region !== '' || $search !== '' || $sort !== ''): ?>
      <span>·</span>
      <a href="destinations.php" class="filter-clear">Clear filters</a>
      <?php endif; ?>
    </div>
  </section>

<?php if (count($places) === 0): ?>
  <section class="section list-empty">
    <div class="section-inner">
      <h2 class="dest-title">No places match</h2>
      <p class="dest-para">Try another filter or clear them all.</p>
      <a href="destinations.php" class="btn-primary">Show all places</a>
    </div>
  </section>

<?php elseif ($view === 'grid'): ?>
  <section class="section list-grid-section">
    <div class="section-inner">
      <div class="place-grid">
        <?php foreach ($places as $i => $d): ?>
        <?php $img = card_image($d); ?>
        <article class="place-card" data-place data-search="<?= htmlspecialchars(strtolower($d['name'] . ' ' . $d['location'] . ' ' . $d['region'])) ?>">
          <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="place-card-img-wrap" tabindex="-1">
            <?php if ($img): ?>
            <img src="<?= htmlspecialchars($img['path']) ?>" alt="" class="place-card-img" loading="lazy">
            <?php endif; ?>
            <span class="place-card-no"><?= sprintf('%02d', $i + 1) ?></span>
          </a>
          <button type="button" class="save-btn" data-save="<?= htmlspecialchars($d['slug']) ?>" aria-label="Save <?= htmlspecialchars($d['name']) ?>">&#9825;</button>
          <div class="place-card-body">
            <h2 class="place-card-name"><?= htmlspecialchars($d['name']) ?></h2>
            <p class="place-card-meta">
              <?= htmlspecialchars($d['location']) ?>
              <?php if ($d['daily_budget_bdt']): ?> · ৳<?= number_format($d['daily_budget_bdt']) ?>/day<?php endif; ?>
            </p>
            <div class="card-actions">
              <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="btn-learn btn-small">View</a>
              <button type="button" class="btn-ghost btn-small" data-trip="<?= htmlspecialchars($d['slug']) ?>" data-name="<?= htmlspecialchars($d['name']) ?>">+ Trip</button>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <p class="list-none" data-no-results hidden>No places match your search.</p>
    </div>
  </section>

<?php else: ?>
  <?php if (count($featurePlaces) < count($places)): ?>
  <p class="feature-note">Showing places that have their full photo set. Switch to <a href="<?= htmlspecialchars(filter_link(['view' => 'grid'])) ?>">Grid</a> to see all <?= count($places) ?>.</p>
  <?php endif; ?>

  <?php foreach ($featurePlaces as $i => $d): ?>
  <section class="dest-section <?php if ($i % 2 === 1) echo 'dest-section--alt'; ?>" id="<?= htmlspecialchars($d['slug']) ?>" data-place data-search="<?= htmlspecialchars(strtolower($d['name'] . ' ' . $d['location'] . ' ' . $d['region'])) ?>">
    <?php if ($i % 2 === 0): ?>
    <div class="dest-inner dest-inner--normal">
      <div class="dest-big-img-wrap">
        <img src="<?= htmlspecialchars($d['cover']['path']) ?>" alt="<?= htmlspecialchars($d['cover']['alt_text'] ?: $d['name']) ?>" class="dest-big-img">
        <div class="dest-img-number"><?= sprintf('%02d', $i + 1) ?></div>
      </div>
      <?php include 'includes/feature_text.php'; ?>
    </div>
    <?php else: ?>
    <div class="dest-inner dest-inner--flipped">
      <?php include 'includes/feature_text.php'; ?>
      <div class="dest-big-img-wrap">
        <img src="<?= htmlspecialchars($d['cover']['path']) ?>" alt="<?= htmlspecialchars($d['cover']['alt_text'] ?: $d['name']) ?>" class="dest-big-img">
        <div class="dest-img-number"><?= sprintf('%02d', $i + 1) ?></div>
      </div>
    </div>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
  <p class="list-none" data-no-results hidden>No places match your search.</p>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
