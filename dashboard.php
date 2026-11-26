<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require 'includes/db.php';
require 'includes/functions.php';

$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// upcoming trips first, soonest at the top
$stmt = $pdo->prepare("SELECT * FROM trip_plans WHERE user_id = ? ORDER BY travel_date >= CURDATE() DESC, travel_date, id DESC");
$stmt->execute([$_SESSION['user_id']]);
$trips = $stmt->fetchAll();

foreach ($trips as $i => $trip) {
    $stmt = $pdo->prepare("SELECT s.nights, d.name, a.name AS hotel_name,
                                  (SELECT path FROM destination_images WHERE destination_id = d.id
                                    ORDER BY FIELD(role, 'card', 'cover', 'gallery'), sort_order LIMIT 1) AS image
                             FROM trip_stops s
                             JOIN destinations d ON d.id = s.destination_id
                             LEFT JOIN accommodations a ON a.id = s.accommodation_id
                            WHERE s.trip_id = ?
                            ORDER BY s.sort_order");
    $stmt->execute([$trip['id']]);
    $trips[$i]['stops'] = $stmt->fetchAll();
}

$statusLabel = ['draft' => 'Draft', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled'];

$pageTitle = "My account — Visit Bangladesh";
$pageCss   = ['destinations.css', 'listing.css', 'planner.css', 'account.css'];
$bodyClass = "dest-page account-page";
include 'includes/header.php';
?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></p>
      <h1 class="dest-hero-title">My account</h1>
      <nav class="chip-row account-tabs">
        <a class="chip is-active" href="dashboard.php">My trips</a>
        <a class="chip" href="saved.php">Saved places</a>
        <a class="chip" href="#profile">Profile</a>
      </nav>
    </div>
  </section>

  <section class="section account-section">
    <div class="section-inner">
      <?php if ($message !== ''): ?>
      <p class="planner-alert planner-alert--ok account-flash"><?= htmlspecialchars($message) ?></p>
      <?php endif; ?>

      <div class="account-head">
        <h2 class="dest-title">My trips</h2>
        <a href="planyourtrip.php" class="btn-primary btn-small">+ Plan a new trip</a>
      </div>

      <?php if (count($trips) === 0): ?>
      <div class="trip-empty">
        <h3 class="dest-title">No trips yet</h3>
        <p class="dest-para">Pick a few places and dates, and your plan will be kept here.</p>
        <a href="planyourtrip.php" class="btn-primary">Plan a trip</a>
      </div>
      <?php else: ?>
      <div class="trip-list">
        <?php foreach ($trips as $t): ?>
        <?php
            $nights = 0;
            $places = [];
            $hotels = [];
            foreach ($t['stops'] as $stop) {
                $nights += $stop['nights'];
                $places[] = $stop['name'];
                if ($stop['hotel_name']) {
                    $hotels[] = $stop['hotel_name'];
                }
            }
            $image = $t['stops'][0]['image'] ?? null;

            $days = (int) floor((strtotime($t['travel_date']) - strtotime(date('Y-m-d'))) / 86400);
            if ($days === 0) {
                $countdown = "Today";
            } elseif ($days === 1) {
                $countdown = "Tomorrow";
            } elseif ($days > 1) {
                $countdown = "In " . $days . " days";
            } elseif ($days === -1) {
                $countdown = "Yesterday";
            } else {
                $countdown = abs($days) . " days ago";
            }
        ?>
        <article class="trip-card trip-card--<?= $t['status'] ?>">
          <div class="trip-card-img">
            <?php if ($image): ?>
            <img src="<?= htmlspecialchars($image) ?>" alt="" loading="lazy">
            <?php endif; ?>
            <span class="trip-badge trip-badge--<?= $t['status'] ?>"><?= $statusLabel[$t['status']] ?></span>
          </div>

          <div class="trip-card-body">
            <p class="trip-when">
              <?= date('j M Y', strtotime($t['travel_date'])) ?>
              <span class="trip-countdown <?php if ($days < 0) echo 'is-past'; ?>"><?= $countdown ?></span>
            </p>
            <h3 class="trip-title"><?= htmlspecialchars($t['title'] ?: 'My trip') ?></h3>
            <p class="trip-meta"><?= htmlspecialchars(implode(' → ', $places)) ?></p>
            <p class="trip-meta">
              <?= $nights ?> nights · <?= (int) $t['number_of_people'] ?> travellers
              <?php if (count($hotels) > 0): ?> · <?= htmlspecialchars(implode(', ', $hotels)) ?><?php endif; ?>
            </p>
            <?php if ($t['notes']): ?>
            <p class="trip-notes"><?= nl2br(htmlspecialchars($t['notes'])) ?></p>
            <?php endif; ?>
          </div>

          <div class="trip-actions">
            <a href="planyourtrip.php?edit=<?= (int) $t['id'] ?>" class="btn-learn btn-small">Edit</a>

            <form method="POST" action="trip-status.php" class="trip-status-form">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <select name="status" class="plan-select" onchange="this.form.submit()">
                <?php foreach ($statusLabel as $value => $label): ?>
                <option value="<?= $value ?>" <?php if ($t['status'] === $value) echo 'selected'; ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </form>

            <form method="POST" action="trip-delete.php" onsubmit="return confirm('Delete this trip for good?');">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <button type="submit" class="btn-ghost btn-ghost--dark btn-small trip-delete-btn">Delete</button>
            </form>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="account-profile" id="profile">
        <h2 class="dest-title">Profile</h2>
        <dl class="facts">
          <div class="fact-row"><dt>Name</dt><dd><?= htmlspecialchars($_SESSION['user_name']) ?></dd></div>
          <div class="fact-row"><dt>Trips</dt><dd><?= count($trips) ?></dd></div>
        </dl>
        <a href="logout.php" class="btn-primary btn-small">Log out</a>
      </div>
    </div>
  </section>
<?php include 'includes/footer.php'; ?>
