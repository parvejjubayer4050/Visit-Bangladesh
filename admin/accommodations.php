<?php
require '../includes/admin_check.php';

$places = $pdo->query("SELECT id, name FROM destinations ORDER BY sort_order, id")->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$errors = [];
$hotel = ['destination_id' => 0, 'name' => '', 'area' => '', 'price_per_night' => '', 'status' => 1, 'image' => null];

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM accommodations WHERE id = ?");
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if ($row) {
        $hotel = $row;
    } else {
        $editId = 0;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $editId = (int) ($_POST['id'] ?? 0);
    $hotel['destination_id']  = (int) ($_POST['destination_id'] ?? 0);
    $hotel['name']            = trim($_POST['name'] ?? '');
    $hotel['area']            = trim($_POST['area'] ?? '');
    $hotel['price_per_night'] = trim($_POST['price_per_night'] ?? '');
    $hotel['status']          = isset($_POST['status']) ? 1 : 0;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM destinations WHERE id = ?");
    $stmt->execute([$hotel['destination_id']]);
    if ($stmt->fetchColumn() == 0) {
        $errors[] = "Choose the destination this hotel belongs to.";
    }
    if ($hotel['name'] === '' || strlen($hotel['name']) > 150) {
        $errors[] = "Hotel name is required (up to 150 characters).";
    }
    if ($hotel['price_per_night'] !== '' && (!is_numeric($hotel['price_per_night']) || $hotel['price_per_night'] < 0)) {
        $errors[] = "Price per night must be a number of taka.";
    }

    // a hotel chosen in trips cannot move to another place
    if ($editId > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM trip_stops WHERE accommodation_id = ? AND destination_id <> ?");
        $stmt->execute([$editId, $hotel['destination_id']]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = "This hotel is used in trips for its current place, so it cannot be moved to another destination.";
        }
    }

    // the same place cannot have two hotels with the same name
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM accommodations WHERE destination_id = ? AND name = ? AND id <> ?");
    $stmt->execute([$hotel['destination_id'], $hotel['name'], $editId]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "That destination already has a hotel with this name.";
    }

    $newImage = null;
    if (count($errors) === 0 && !empty($_FILES['image']['name'])) {
        $result = upload_image($_FILES['image'], 'hotels');
        if (isset($result['error'])) {
            $errors[] = "Image: " . $result['error'];
        } else {
            $newImage = $result['path'];
        }
    }

    if (count($errors) === 0) {
        $price = $hotel['price_per_night'] !== '' ? $hotel['price_per_night'] : null;

        if ($editId > 0) {
            $stmt = $pdo->prepare("UPDATE accommodations SET destination_id = ?, name = ?, area = ?, price_per_night = ?, status = ? WHERE id = ?");
            $stmt->execute([$hotel['destination_id'], $hotel['name'], $hotel['area'] ?: null, $price, $hotel['status'], $editId]);

            if ($newImage) {
                $stmt = $pdo->prepare("SELECT image FROM accommodations WHERE id = ?");
                $stmt->execute([$editId]);
                $oldImage = $stmt->fetchColumn();

                $stmt = $pdo->prepare("UPDATE accommodations SET image = ? WHERE id = ?");
                $stmt->execute([$newImage, $editId]);
                delete_upload($oldImage);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO accommodations (destination_id, name, area, price_per_night, status, image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$hotel['destination_id'], $hotel['name'], $hotel['area'] ?: null, $price, $hotel['status'], $newImage]);
        }

        $_SESSION['admin_message'] = "Saved " . $hotel['name'] . ".";
        header("Location: accommodations.php");
        exit();
    }
}

$sql = "SELECT a.*, d.name AS place,
               (SELECT COUNT(*) FROM trip_stops s WHERE s.accommodation_id = a.id) AS in_trips
          FROM accommodations a
          JOIN destinations d ON d.id = a.destination_id
         ORDER BY d.sort_order, a.sort_order, a.name";
$hotels = $pdo->query($sql)->fetchAll();

$adminPage = "accommodations";
$pageTitle = "Accommodations — Admin";
include '../includes/admin_top.php';
?>
      <div class="admin-head">
        <h1 class="admin-title">Accommodations</h1>
      </div>

      <div class="admin-cols admin-cols--form">
        <div class="admin-card admin-card--flush">
          <table class="admin-table">
            <tr><th>Hotel</th><th>Destination</th><th>Price / night</th><th>Status</th><th class="admin-actions-col">Actions</th></tr>
            <?php foreach ($hotels as $h): ?>
            <tr <?php if ($h['id'] == $editId) echo 'class="is-editing"'; ?>>
              <td><strong><?= htmlspecialchars($h['name']) ?></strong><?php if ($h['area']): ?><br><small><?= htmlspecialchars($h['area']) ?></small><?php endif; ?></td>
              <td><?= htmlspecialchars($h['place']) ?></td>
              <td><?php if ($h['price_per_night'] !== null): ?>৳<?= number_format($h['price_per_night']) ?><?php else: ?><small class="admin-warn">not set</small><?php endif; ?></td>
              <td><?php if ($h['status']): ?><span class="admin-pill admin-pill--confirmed">Shown</span><?php else: ?><span class="admin-pill">Hidden</span><?php endif; ?></td>
              <td class="admin-actions">
                <a href="accommodations.php?edit=<?= $h['id'] ?>#hotel-form" class="btn-ghost btn-ghost--dark btn-small">Edit</a>
                <?php if ($h['in_trips'] > 0): ?>
                <span class="admin-muted" title="Chosen in <?= $h['in_trips'] ?> trip(s). Hide it instead.">In trips</span>
                <?php else: ?>
                <form method="POST" action="accommodation-delete.php" onsubmit="return confirm('Delete this hotel?');">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                  <input type="hidden" name="id" value="<?= $h['id'] ?>">
                  <button type="submit" class="btn-ghost btn-ghost--dark btn-small">Delete</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>

        <form method="POST" action="accommodations.php" enctype="multipart/form-data" class="admin-card admin-form" id="hotel-form">
          <h2 class="admin-h2"><?php if ($editId): ?>Edit hotel<?php else: ?>Add a hotel<?php endif; ?></h2>
          <?php if (count($errors) > 0): ?>
          <div class="planner-alert">
            <?php foreach ($errors as $err): ?><p><?= htmlspecialchars($err) ?></p><?php endforeach; ?>
          </div>
          <?php endif; ?>
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="id" value="<?= $editId ?>">
          <label class="plan-field"><span>Destination *</span>
            <select name="destination_id" class="plan-select" required>
              <option value="">Choose…</option>
              <?php foreach ($places as $p): ?>
              <option value="<?= $p['id'] ?>" <?php if ($hotel['destination_id'] == $p['id']) echo 'selected'; ?>><?= htmlspecialchars($p['name']) ?></option>
              <?php endforeach; ?>
            </select></label>
          <label class="plan-field"><span>Hotel name *</span>
            <input type="text" name="name" required maxlength="150" value="<?= htmlspecialchars($hotel['name']) ?>"></label>
          <label class="plan-field"><span>Area</span>
            <input type="text" name="area" maxlength="100" value="<?= htmlspecialchars($hotel['area'] ?? '') ?>"></label>
          <label class="plan-field"><span>Price per night (৳)</span>
            <input type="number" name="price_per_night" min="0" step="1" value="<?= htmlspecialchars($hotel['price_per_night'] ?? '') ?>"></label>
          <label class="plan-field"><span>Photo</span>
            <?php if ($hotel['image']): ?>
            <img src="../<?= htmlspecialchars($hotel['image']) ?>" alt="" class="admin-upload-preview">
            <?php endif; ?>
            <input type="file" name="image" accept="image/*"></label>
          <div class="admin-checks"><label><input type="checkbox" name="status" value="1" <?php if ($hotel['status']) echo 'checked'; ?>> Shown in the planner</label></div>
          <div class="admin-form-actions">
            <button type="submit" class="btn-primary btn-small">Save</button>
            <?php if ($editId): ?><a href="accommodations.php" class="btn-ghost btn-ghost--dark btn-small">Cancel</a><?php endif; ?>
          </div>
        </form>
      </div>
<?php include '../includes/admin_bottom.php'; ?>
