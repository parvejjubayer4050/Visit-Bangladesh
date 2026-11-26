<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

// Checks a plan sent by the planner. Places and hotels are looked up again in the database.
function check_trip($pdo, $data) {
    $errors = [];
    $date   = $data['travel_date'] ?? '';
    $people = (int) ($data['number_of_people'] ?? 0);
    $notes  = trim($data['notes'] ?? '');
    $title  = trim($data['title'] ?? '');

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors[] = "Choose a travel date.";
    } elseif ($date < date('Y-m-d')) {
        $errors[] = "The travel date cannot be in the past.";
    }
    if ($people < 1 || $people > 50) {
        $errors[] = "Travellers must be between 1 and 50.";
    }

    $input = json_decode($data['stops'] ?? '[]', true);
    if (!is_array($input)) {
        $input = [];
    }

    $stops = [];
    $names = [];
    foreach ($input as $s) {
        if (!is_array($s)) {
            continue;
        }
        $stmt = $pdo->prepare("SELECT id, name FROM destinations WHERE slug = ? AND status = 1");
        $stmt->execute([$s['slug'] ?? '']);
        $place = $stmt->fetch();
        if (!$place || isset($stops[$place['id']]) || count($stops) >= 10) {
            continue;
        }

        $nights = (int) ($s['nights'] ?? 1);
        if ($nights < 1 || $nights > 30) {
            $nights = 1;
        }

        // a hotel is only kept if it belongs to this place
        $hotelId = null;
        if (!empty($s['hotel'])) {
            $stmt = $pdo->prepare("SELECT id FROM accommodations WHERE id = ? AND destination_id = ? AND status = 1");
            $stmt->execute([(int) $s['hotel'], $place['id']]);
            $hotel = $stmt->fetch();
            if ($hotel) {
                $hotelId = $hotel['id'];
            }
        }

        $stops[$place['id']] = ['destination_id' => $place['id'], 'accommodation_id' => $hotelId, 'nights' => $nights];
        $names[] = $place['name'];
    }

    if (count($stops) === 0) {
        $errors[] = "Add at least one place.";
    }
    if ($title === '') {
        $title = implode(' + ', $names);
    }

    $plan = [
        'title'  => substr($title, 0, 150),
        'date'   => $date,
        'people' => $people,
        'notes'  => substr($notes, 0, 2000),
        'stops'  => array_values($stops),
    ];
    return [$plan, $errors];
}

// Inserts a new trip, or replaces an existing one when $tripId is given
function save_trip($pdo, $userId, $plan, $tripId = 0) {
    $pdo->beginTransaction();

    if ($tripId > 0) {
        $stmt = $pdo->prepare("UPDATE trip_plans SET title = ?, travel_date = ?, number_of_people = ?, notes = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$plan['title'], $plan['date'], $plan['people'], $plan['notes'], $tripId, $userId]);
        $stmt = $pdo->prepare("DELETE FROM trip_stops WHERE trip_id = ?");
        $stmt->execute([$tripId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO trip_plans (user_id, title, travel_date, number_of_people, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $plan['title'], $plan['date'], $plan['people'], $plan['notes']]);
        $tripId = $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare("INSERT INTO trip_stops (trip_id, destination_id, accommodation_id, nights, sort_order) VALUES (?, ?, ?, ?, ?)");
    foreach ($plan['stops'] as $i => $stop) {
        $stmt->execute([$tripId, $stop['destination_id'], $stop['accommodation_id'], $stop['nights'], $i]);
    }

    $pdo->commit();
    return $tripId;
}

$errors = [];
$form   = $_SESSION['pending_trip'] ?? null;
$userId = $_SESSION['user_id'] ?? 0;

// editing a saved trip: planyourtrip.php?edit=12
$editId = (int) ($_POST['trip_id'] ?? $_GET['edit'] ?? 0);
$editTrip = null;

if ($editId > 0) {
    if (!$userId) {
        header("Location: login.php?next=dashboard.php");
        exit();
    }
    $stmt = $pdo->prepare("SELECT * FROM trip_plans WHERE id = ? AND user_id = ?");
    $stmt->execute([$editId, $userId]);
    $editTrip = $stmt->fetch();

    if (!$editTrip) {
        die("Trip not found.");
    }

    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $stmt = $pdo->prepare("SELECT d.slug, s.nights, s.accommodation_id FROM trip_stops s
                               JOIN destinations d ON d.id = s.destination_id
                               WHERE s.trip_id = ? ORDER BY s.sort_order");
        $stmt->execute([$editId]);
        $stops = [];
        foreach ($stmt->fetchAll() as $row) {
            $stops[] = ['slug' => $row['slug'], 'nights' => (int) $row['nights'], 'hotel' => $row['accommodation_id']];
        }
        $form = [
            'travel_date'      => $editTrip['travel_date'],
            'number_of_people' => $editTrip['number_of_people'],
            'notes'            => $editTrip['notes'],
            'title'            => $editTrip['title'],
            'stops'            => json_encode($stops),
        ];
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $form = [
        'travel_date'      => $_POST['travel_date'] ?? '',
        'number_of_people' => $_POST['number_of_people'] ?? 1,
        'notes'            => $_POST['notes'] ?? '',
        'stops'            => $_POST['stops'] ?? '[]',
        'title'            => $_POST['title'] ?? '',
    ];
    list($plan, $errors) = check_trip($pdo, $form);

    if (count($errors) === 0) {
        if ($editTrip) {
            save_trip($pdo, $userId, $plan, $editTrip['id']);
            $_SESSION['flash'] = "Trip updated.";
            header("Location: dashboard.php");
            exit();
        }
        if (!$userId) {
            // guest: keep the plan, log in, then come back here
            $_SESSION['pending_trip'] = $form;
            header("Location: login.php?next=planyourtrip.php");
            exit();
        }
        $newId = save_trip($pdo, $userId, $plan);
        unset($_SESSION['pending_trip']);
        header("Location: planyourtrip.php?saved=" . $newId);
        exit();
    }
}

// back from login with a kept plan: save it now
if ($_SERVER["REQUEST_METHOD"] === "GET" && !$editTrip && $form && $userId) {
    list($plan, $errors) = check_trip($pdo, $form);
    if (count($errors) === 0) {
        $newId = save_trip($pdo, $userId, $plan);
        unset($_SESSION['pending_trip']);
        header("Location: planyourtrip.php?saved=" . $newId);
        exit();
    }
}

$justSaved = isset($_GET['saved']) && $userId;

// places and their hotels for the planner script
$stmt = $pdo->query("SELECT * FROM destinations WHERE status = 1 ORDER BY sort_order, id");
$places = add_images($pdo, $stmt->fetchAll());

$catalog = [];
foreach ($places as $d) {
    $stmt = $pdo->prepare("SELECT * FROM accommodations WHERE destination_id = ? AND status = 1 ORDER BY sort_order, name");
    $stmt->execute([$d['id']]);
    $hotels = [];
    foreach ($stmt->fetchAll() as $h) {
        $hotels[] = [
            'id'    => (int) $h['id'],
            'name'  => $h['name'],
            'area'  => $h['area'],
            'price' => $h['price_per_night'] !== null ? (float) $h['price_per_night'] : null,
            'img'   => $h['image'],
        ];
    }
    $img = card_image($d);
    $catalog[] = [
        'slug'   => $d['slug'],
        'name'   => $d['name'],
        'place'  => $d['location'],
        'budget' => $d['daily_budget_bdt'] !== null ? (int) $d['daily_budget_bdt'] : null,
        'img'    => $img ? $img['path'] : null,
        'hotels' => $hotels,
    ];
}

$add = $_GET['add'] ?? '';

$pageTitle = "Plan Your Trip — Visit Bangladesh";
$pageCss   = ['destinations.css', 'planyourtrip.css', 'planner.css'];
$pageJs    = ['planner.js'];
$bodyClass = "dest-page plan-page";
$activeNav = "planyourtrip";
include 'includes/header.php';
?>
  <!-- ===== PAGE HERO + STEPS ===== -->
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">Your Journey Starts Here</p>
      <h1 class="dest-hero-title">Plan Your Trip</h1>
      <p class="dest-hero-sub">Pick your places, dates and stays. We keep the rest in one plan.</p>
      <ol class="plan-steps">
        <li><a href="#step-places">1 · Places</a></li>
        <li><a href="#step-dates">2 · Dates</a></li>
        <li><a href="#step-stay">3 · Stay</a></li>
        <li><a href="#step-trip">4 · Your trip</a></li>
      </ol>
    </div>
  </section>

  <section class="planner-section">
    <form class="planner" method="post" action="planyourtrip.php" data-planner
          data-catalog='<?= htmlspecialchars(json_encode($catalog)) ?>'
          data-add="<?= htmlspecialchars($add) ?>"
          data-kept='<?= htmlspecialchars($form['stops'] ?? '') ?>' <?php if ($editTrip) echo 'data-editing'; ?>>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
<?php if ($editTrip): ?>
      <input type="hidden" name="trip_id" value="<?= (int) $editTrip['id'] ?>">
<?php endif; ?>
      <input type="hidden" name="stops" value="[]" data-stops-field>

      <div class="planner-main">
<?php if ($editTrip): ?>
        <div class="planner-alert planner-alert--ok">
          Editing <strong><?= htmlspecialchars($editTrip['title'] ?: 'your trip') ?></strong>.
          <a href="dashboard.php">Cancel</a>
        </div>
<?php endif; ?>
<?php if ($justSaved): ?>
        <div class="planner-alert planner-alert--ok">
          Your trip is saved. <a href="dashboard.php">See it in My trips</a>.
        </div>
<?php endif; ?>
<?php if (count($errors) > 0): ?>
        <div class="planner-alert">
<?php foreach ($errors as $err): ?>
          <p><?= htmlspecialchars($err) ?></p>
<?php endforeach; ?>
        </div>
<?php endif; ?>

        <fieldset class="plan-step" id="step-places">
          <legend class="plan-step-title"><span>1</span> Choose places</legend>
          <ul class="chosen-list" data-chosen aria-live="polite"></ul>
          <p class="plan-empty" data-chosen-empty>No places yet. Add one below.</p>
          <div class="plan-add-row">
            <button type="button" class="btn-ghost btn-ghost--dark btn-small" data-add-saved>+ From my saved places</button>
            <label class="sr-only" for="add-place">Add a place</label>
            <select id="add-place" class="plan-select" data-add-select>
              <option value="">+ Browse all places</option>
            </select>
          </div>
        </fieldset>

        <fieldset class="plan-step" id="step-dates">
          <legend class="plan-step-title"><span>2</span> Dates and travellers</legend>
          <div class="plan-fields">
            <label class="plan-field">
              <span>Travel date</span>
              <input type="date" name="travel_date" min="<?= date('Y-m-d') ?>" required
                     value="<?= htmlspecialchars($form['travel_date'] ?? '') ?>" data-date>
            </label>
            <label class="plan-field">
              <span>Travellers</span>
              <input type="number" name="number_of_people" min="1" max="50" required
                     value="<?= htmlspecialchars($form['number_of_people'] ?? 1) ?>" data-people>
            </label>
          </div>
        </fieldset>

        <fieldset class="plan-step" id="step-stay">
          <legend class="plan-step-title"><span>3</span> Where to stay</legend>
          <div data-stays></div>
          <p class="plan-empty" data-stays-empty>Choose a place first; its hotels appear here.</p>
        </fieldset>

        <fieldset class="plan-step" id="step-trip">
          <legend class="plan-step-title"><span>4</span> Your trip</legend>
          <label class="plan-field plan-field--wide">
            <span>Trip name (optional)</span>
            <input type="text" name="title" maxlength="150" placeholder="e.g. Winter beach week"
                   value="<?= htmlspecialchars($form['title'] ?? '') ?>">
          </label>
          <label class="plan-field plan-field--wide">
            <span>Notes (optional)</span>
            <textarea name="notes" rows="3" maxlength="2000" placeholder="Anything to remember: trains, people, ideas"><?= htmlspecialchars($form['notes'] ?? '') ?></textarea>
          </label>
          <button type="submit" class="btn-primary plan-save"><?php if ($editTrip): ?>Save changes<?php else: ?>Save my trip<?php endif; ?></button>
          <p class="plan-hint">
<?php if (!$userId): ?>
            You will be asked to log in first. Your plan is kept.
<?php else: ?>
            Saved trips appear in your dashboard.
<?php endif; ?>
          </p>
        </fieldset>
      </div>

      <aside class="plan-summary" aria-label="Trip summary">
        <p class="action-label">Your trip</p>
        <ol class="summary-stops" data-summary-stops></ol>
        <dl class="facts">
          <div class="fact-row"><dt>Starts</dt><dd data-sum-date>—</dd></div>
          <div class="fact-row"><dt>Nights</dt><dd data-sum-nights>0</dd></div>
          <div class="fact-row"><dt>Travellers</dt><dd data-sum-people>1</dd></div>
          <div class="fact-row"><dt>Rough budget</dt><dd data-sum-budget>—</dd></div>
        </dl>
        <p class="plan-hint" data-budget-note>Budget appears once prices are added for your places and hotels.</p>
      </aside>
    </form>
  </section>

  <section class="dest-section plan-section" id="best-time">
    <div class="dest-inner dest-inner--normal">
      <div class="dest-big-img-wrap">
        <img src="assets/images/plan your trip page/rainy moonsoon.webp" alt="Best Time to Visit Bangladesh" class="dest-big-img">
        <div class="dest-img-number">01</div>
      </div>
      <div class="plan-right-col">
        <div class="dest-text-block">
          <h2 class="dest-title">Best Time to Visit</h2>
          <p class="dest-subtitle">Choose Your Season Wisely</p>
          <p class="dest-para">Bangladesh experiences three distinct seasons, each offering a completely different face of the country. Whether you prefer golden skies and cool breezes or the dramatic romance of monsoon rain, there is a perfect time for every kind of traveller.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="dest-section dest-section--alt plan-section" id="get-here">
    <div class="dest-inner dest-inner--flipped">
      <div class="plan-right-col">
        <div class="dest-text-block">
          <h2 class="dest-title">How to Get Here</h2>
          <p class="dest-subtitle">Arriving in Bangladesh</p>
          <p class="dest-para">Bangladesh is well connected to the rest of the world through its two major international airports and land border crossings from India. Getting here is straightforward for most nationalities, with visa on arrival available at the airport.</p>
        </div>
      </div>
      <div class="dest-big-img-wrap">
        <img src="assets/images/plan your trip page/how to get in.jpeg" alt="How to Get to Bangladesh" class="dest-big-img">
        <div class="dest-img-number">02</div>
      </div>
    </div>
  </section>

  <section class="dest-section plan-section" id="getting-around">
    <div class="dest-inner dest-inner--normal">
      <div class="dest-big-img-wrap">
        <img src="assets/images/plan your trip page/images.jpeg" alt="Getting Around Bangladesh" class="dest-big-img">
        <div class="dest-img-number">03</div>
      </div>
      <div class="plan-right-col">
        <div class="dest-text-block">
          <h2 class="dest-title">Getting Around</h2>
          <p class="dest-subtitle">Navigate Like a Local</p>
          <p class="dest-para">Bangladesh has one of the most diverse and colourful transport systems in the world. From hand-pulled rickshaws weaving through narrow lanes to slow river launches drifting across the delta — every journey is an experience in itself.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="dest-section dest-section--alt plan-section" id="travel-tips">
    <div class="dest-inner dest-inner--flipped">
      <div class="plan-right-col">
        <div class="dest-text-block">
          <h2 class="dest-title">Travel Tips</h2>
          <p class="dest-subtitle">Travel Smart, Travel Respectfully</p>
          <p class="dest-para">Bangladesh is an incredibly welcoming country with a culture rooted in warmth and hospitality. A little preparation and cultural awareness goes a long way in making your trip smooth, respectful, and deeply rewarding.</p>
        </div>
      </div>
      <div class="dest-big-img-wrap">
        <img src="assets/images/plan your trip page/traveltips.jpeg" alt="Travel Tips Bangladesh" class="dest-big-img">
        <div class="dest-img-number">04</div>
      </div>
    </div>
  </section>

<?php include 'includes/footer.php'; ?>
