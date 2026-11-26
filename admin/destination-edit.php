<?php
require '../includes/admin_check.php';

$id = (int) ($_GET['id'] ?? 0);
$place = null;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM destinations WHERE id = ?");
    $stmt->execute([$id]);
    $place = $stmt->fetch();

    if (!$place) {
        die("Destination not found.");
    }
}

// current images for the three upload slots
$cover = null;
$gallery = [];
if ($place) {
    $stmt = $pdo->prepare("SELECT * FROM destination_images WHERE destination_id = ? ORDER BY sort_order, id");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $img) {
        if ($img['role'] === 'cover' && $cover === null) {
            $cover = $img;
        } elseif ($img['role'] === 'gallery') {
            $gallery[] = $img;
        }
    }
}
$slots = [
    'cover'    => ['label' => 'Cover image (big photo)', 'image' => $cover],
    'gallery1' => ['label' => 'Image 2', 'image' => $gallery[0] ?? null],
    'gallery2' => ['label' => 'Image 3', 'image' => $gallery[1] ?? null],
];

$allInterests = $pdo->query("SELECT id, name FROM interests ORDER BY sort_order, id")->fetchAll();

$chosenInterests = [];
$chosenMonths = [];
if ($place) {
    $stmt = $pdo->prepare("SELECT interest_id FROM destination_interests WHERE destination_id = ?");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $row) {
        $chosenInterests[] = (int) $row['interest_id'];
    }
    $stmt = $pdo->prepare("SELECT month FROM destination_months WHERE destination_id = ?");
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $row) {
        $chosenMonths[] = (int) $row['month'];
    }
}

$fields = ['name', 'slug', 'region', 'location', 'subtitle', 'description', 'from_dhaka',
           'daily_budget_bdt', 'permit_note', 'latitude', 'longitude', 'sort_order'];
$form = [];
foreach ($fields as $f) {
    $form[$f] = $place[$f] ?? '';
}
$form['status']   = $place['status'] ?? 0;
$form['featured'] = $place['featured'] ?? 0;

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();

    foreach ($fields as $f) {
        $form[$f] = trim($_POST[$f] ?? '');
    }
    $form['status']   = isset($_POST['status']) ? 1 : 0;
    $form['featured'] = isset($_POST['featured']) ? 1 : 0;

    // slug: lowercase letters, numbers and dashes, made from the name if empty
    $slug = $form['slug'] !== '' ? $form['slug'] : $form['name'];
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $slug), '-'));
    $form['slug'] = $slug;

    $chosenInterests = [];
    foreach ($_POST['interests'] ?? [] as $value) {
        $chosenInterests[] = (int) $value;
    }
    $chosenMonths = [];
    foreach ($_POST['months'] ?? [] as $value) {
        if ((int) $value >= 1 && (int) $value <= 12) {
            $chosenMonths[] = (int) $value;
        }
    }

    if ($form['name'] === '' || strlen($form['name']) > 150) {
        $errors[] = "Name is required (up to 150 characters).";
    }
    if ($slug === '') {
        $errors[] = "Slug could not be made from the name. Use letters and numbers.";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM destinations WHERE slug = ? AND id <> ?");
        $stmt->execute([$slug, $id]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = "Another destination already uses the slug \"$slug\".";
        }
    }
    if ($form['daily_budget_bdt'] !== '' && !ctype_digit($form['daily_budget_bdt'])) {
        $errors[] = "Budget per day must be a whole number of taka.";
    }
    if ($form['latitude'] !== '' && (!is_numeric($form['latitude']) || abs($form['latitude']) > 90)) {
        $errors[] = "Latitude must be a number between -90 and 90.";
    }
    if ($form['longitude'] !== '' && (!is_numeric($form['longitude']) || abs($form['longitude']) > 180)) {
        $errors[] = "Longitude must be a number between -180 and 180.";
    }

    // save new uploads only when the rest of the form is valid
    $uploaded = [];
    if (count($errors) === 0) {
        foreach ($slots as $key => $slot) {
            if (!empty($_FILES[$key]['name'])) {
                $result = upload_image($_FILES[$key], 'destinations');
                if (isset($result['error'])) {
                    $errors[] = $slot['label'] . ": " . $result['error'];
                } else {
                    $uploaded[$key] = $result['path'];
                }
            }
        }
    }
    if (count($errors) === 0 && $form['status'] == 1 && !$cover && !isset($uploaded['cover'])) {
        $errors[] = "Add a cover image before publishing (or untick Published to save it hidden).";
    }
    if (count($errors) > 0) {
        foreach ($uploaded as $path) {
            delete_upload($path);
        }
    }

    if (count($errors) === 0) {
        $values = [
            $slug,
            $form['name'],
            $form['region'] ?: null,
            $form['location'] ?: null,
            $form['subtitle'] ?: null,
            $form['description'] ?: null,
            $form['from_dhaka'] ?: null,
            $form['daily_budget_bdt'] !== '' ? (int) $form['daily_budget_bdt'] : null,
            $form['permit_note'] ?: null,
            $form['latitude'] !== '' ? $form['latitude'] : null,
            $form['longitude'] !== '' ? $form['longitude'] : null,
            $form['featured'],
            (int) $form['sort_order'],
            $form['status'],
        ];

        if ($id > 0) {
            $values[] = $id;
            $sql = "UPDATE destinations SET slug = ?, name = ?, region = ?, location = ?, subtitle = ?, description = ?,
                           from_dhaka = ?, daily_budget_bdt = ?, permit_note = ?, latitude = ?, longitude = ?,
                           featured = ?, sort_order = ?, status = ?
                     WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
        } else {
            $sql = "INSERT INTO destinations (slug, name, region, location, subtitle, description, from_dhaka,
                           daily_budget_bdt, permit_note, latitude, longitude, featured, sort_order, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            $id = $pdo->lastInsertId();
        }

        // a new upload replaces the photo already in that slot
        foreach ($uploaded as $key => $path) {
            $old = $slots[$key]['image'];
            if ($old) {
                $stmt = $pdo->prepare("UPDATE destination_images SET path = ?, alt_text = ? WHERE id = ?");
                $stmt->execute([$path, $form['name'], $old['id']]);
                delete_upload($old['path']);
            } else {
                $role  = ($key === 'cover') ? 'cover' : 'gallery';
                $order = ($key === 'gallery2') ? 2 : 1;
                $stmt = $pdo->prepare("INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$id, $path, $form['name'], $role, $order]);
            }
        }

        $stmt = $pdo->prepare("DELETE FROM destination_interests WHERE destination_id = ?");
        $stmt->execute([$id]);
        foreach ($chosenInterests as $interestId) {
            $stmt = $pdo->prepare("INSERT IGNORE INTO destination_interests (destination_id, interest_id) VALUES (?, ?)");
            $stmt->execute([$id, $interestId]);
        }

        $stmt = $pdo->prepare("DELETE FROM destination_months WHERE destination_id = ?");
        $stmt->execute([$id]);
        foreach (array_unique($chosenMonths) as $month) {
            $stmt = $pdo->prepare("INSERT INTO destination_months (destination_id, month) VALUES (?, ?)");
            $stmt->execute([$id, $month]);
        }

        $_SESSION['admin_message'] = "Saved " . $form['name'] . ".";
        header("Location: destinations.php");
        exit();
    }
}

$adminPage = "destinations";
$pageTitle = ($place ? "Edit " . $place['name'] : "New destination") . " — Admin";
include '../includes/admin_top.php';
?>
      <div class="admin-head">
        <h1 class="admin-title"><?php if ($place): ?>Edit <?= htmlspecialchars($place['name']) ?><?php else: ?>New destination<?php endif; ?></h1>
        <a href="destinations.php" class="btn-ghost btn-ghost--dark btn-small">← All destinations</a>
      </div>

      <?php if (count($errors) > 0): ?>
      <div class="planner-alert">
        <?php foreach ($errors as $err): ?>
        <p><?= htmlspecialchars($err) ?></p>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="destination-edit.php<?php if ($id) echo '?id=' . $id; ?>" enctype="multipart/form-data" class="admin-form">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

        <fieldset class="admin-card">
          <legend class="admin-h2">Basics</legend>
          <div class="admin-grid">
            <label class="plan-field"><span>Name *</span>
              <input type="text" name="name" required maxlength="150" value="<?= htmlspecialchars($form['name']) ?>"></label>
            <label class="plan-field"><span>Slug (web address)</span>
              <input type="text" name="slug" maxlength="100" value="<?= htmlspecialchars($form['slug']) ?>" placeholder="made from the name if empty"></label>
            <label class="plan-field"><span>Subtitle</span>
              <input type="text" name="subtitle" maxlength="200" value="<?= htmlspecialchars($form['subtitle']) ?>"></label>
            <label class="plan-field"><span>Location</span>
              <input type="text" name="location" maxlength="150" value="<?= htmlspecialchars($form['location']) ?>"></label>
            <label class="plan-field"><span>Region</span>
              <input type="text" name="region" maxlength="100" value="<?= htmlspecialchars($form['region']) ?>"></label>
            <label class="plan-field"><span>Order on the site</span>
              <input type="number" name="sort_order" value="<?= htmlspecialchars($form['sort_order']) ?>"></label>
          </div>
          <label class="plan-field"><span>Description</span>
            <textarea name="description" rows="6"><?= htmlspecialchars($form['description']) ?></textarea></label>
          <div class="admin-checks">
            <label><input type="checkbox" name="status" value="1" <?php if ($form['status']) echo 'checked'; ?>> Published</label>
            <label><input type="checkbox" name="featured" value="1" <?php if ($form['featured']) echo 'checked'; ?>> Featured on the homepage</label>
          </div>
        </fieldset>

        <fieldset class="admin-card">
          <legend class="admin-h2">Images</legend>
          <p class="admin-muted">JPG, PNG, WebP or AVIF, up to 5 MB. A new file replaces the one shown.</p>
          <div class="admin-uploads">
            <?php foreach ($slots as $key => $slot): ?>
            <label class="admin-upload">
              <span class="admin-upload-label"><?= $slot['label'] ?></span>
              <?php if ($slot['image']): ?>
              <img src="../<?= htmlspecialchars($slot['image']['path']) ?>" alt="" class="admin-upload-preview">
              <?php else: ?>
              <span class="admin-upload-preview admin-upload-empty">No image</span>
              <?php endif; ?>
              <input type="file" name="<?= $key ?>" accept="image/*">
            </label>
            <?php endforeach; ?>
          </div>
          <?php if ($place): ?>
          <p class="admin-muted">Need more photos or alt text? <a href="images.php?destination=<?= $id ?>">Manage all images →</a></p>
          <?php endif; ?>
        </fieldset>

        <fieldset class="admin-card">
          <legend class="admin-h2">Trip facts</legend>
          <div class="admin-grid">
            <label class="plan-field"><span>From Dhaka</span>
              <input type="text" name="from_dhaka" maxlength="255" value="<?= htmlspecialchars($form['from_dhaka']) ?>"></label>
            <label class="plan-field"><span>Budget per day (৳)</span>
              <input type="number" name="daily_budget_bdt" min="0" value="<?= htmlspecialchars($form['daily_budget_bdt']) ?>"></label>
            <label class="plan-field"><span>Permits</span>
              <input type="text" name="permit_note" maxlength="255" value="<?= htmlspecialchars($form['permit_note']) ?>"></label>
            <label class="plan-field"><span>Latitude</span>
              <input type="text" name="latitude" value="<?= htmlspecialchars($form['latitude']) ?>"></label>
            <label class="plan-field"><span>Longitude</span>
              <input type="text" name="longitude" value="<?= htmlspecialchars($form['longitude']) ?>"></label>
          </div>
          <p class="plan-field"><span>Good for</span></p>
          <div class="admin-checks">
            <?php foreach ($allInterests as $in): ?>
            <label><input type="checkbox" name="interests[]" value="<?= $in['id'] ?>" <?php if (in_array((int) $in['id'], $chosenInterests)) echo 'checked'; ?>> <?= htmlspecialchars($in['name']) ?></label>
            <?php endforeach; ?>
          </div>
          <p class="plan-field"><span>Best months</span></p>
          <div class="admin-checks admin-months">
            <?php foreach (month_names() as $n => $m): ?>
            <label><input type="checkbox" name="months[]" value="<?= $n ?>" <?php if (in_array($n, $chosenMonths)) echo 'checked'; ?>> <?= $m ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="admin-form-actions">
          <button type="submit" class="btn-primary">Save</button>
          <a href="destinations.php" class="btn-ghost btn-ghost--dark">Cancel</a>
        </div>
      </form>
<?php include '../includes/admin_bottom.php'; ?>
