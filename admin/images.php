<?php
require '../includes/admin_check.php';

$places = $pdo->query("SELECT id, name FROM destinations ORDER BY sort_order, id")->fetchAll();

$destId = (int) ($_GET['destination'] ?? $_POST['destination'] ?? 0);
if ($destId === 0 && count($places) > 0) {
    $destId = $places[0]['id'];
}

$stmt = $pdo->prepare("SELECT name FROM destinations WHERE id = ?");
$stmt->execute([$destId]);
$placeName = $stmt->fetchColumn();

if ($_SERVER["REQUEST_METHOD"] === "POST" && $placeName) {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $imageId = (int) ($_POST['id'] ?? 0);
    $role = $_POST['role'] ?? 'gallery';
    if (!in_array($role, ['cover', 'gallery', 'card'], true)) {
        $role = 'gallery';
    }
    $alt = trim($_POST['alt_text'] ?? '');

    if ($action === 'upload') {
        if (empty($_FILES['image']['name'])) {
            $_SESSION['admin_message'] = "Choose an image to upload.";
            $_SESSION['admin_error'] = true;
        } else {
            $result = upload_image($_FILES['image'], 'destinations');
            if (isset($result['error'])) {
                $_SESSION['admin_message'] = $result['error'];
                $_SESSION['admin_error'] = true;
            } else {
                // there is only one cover and one card, so a new one replaces the old
                if ($role !== 'gallery') {
                    $stmt = $pdo->prepare("SELECT id, path FROM destination_images WHERE destination_id = ? AND role = ?");
                    $stmt->execute([$destId, $role]);
                    foreach ($stmt->fetchAll() as $old) {
                        $del = $pdo->prepare("DELETE FROM destination_images WHERE id = ?");
                        $del->execute([$old['id']]);
                        delete_upload($old['path']);
                    }
                }
                $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM destination_images WHERE destination_id = ?");
                $stmt->execute([$destId]);
                $order = min(255, $stmt->fetchColumn());

                $stmt = $pdo->prepare("INSERT INTO destination_images (destination_id, path, alt_text, role, sort_order) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$destId, $result['path'], $alt ?: $placeName, $role, $order]);
                $_SESSION['admin_message'] = "Image added.";
            }
        }
    }

    if ($action === 'update') {
        if ($role !== 'gallery') {
            $stmt = $pdo->prepare("UPDATE destination_images SET role = 'gallery' WHERE destination_id = ? AND role = ? AND id <> ?");
            $stmt->execute([$destId, $role, $imageId]);
        }
        $order = max(0, min(255, (int) ($_POST['sort_order'] ?? 0)));
        $stmt = $pdo->prepare("UPDATE destination_images SET alt_text = ?, role = ?, sort_order = ? WHERE id = ? AND destination_id = ?");
        $stmt->execute([$alt, $role, $order, $imageId, $destId]);
        $_SESSION['admin_message'] = "Image updated.";
    }

    header("Location: images.php?destination=" . $destId);
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM destination_images WHERE destination_id = ? ORDER BY FIELD(role, 'cover', 'gallery', 'card'), sort_order, id");
$stmt->execute([$destId]);
$images = $stmt->fetchAll();

$adminPage = "images";
$pageTitle = "Images — Admin";
include '../includes/admin_top.php';
?>
      <div class="admin-head">
        <h1 class="admin-title">Images</h1>
        <form method="GET" action="images.php" class="admin-inline">
          <select name="destination" class="plan-select" onchange="this.form.submit()">
            <?php foreach ($places as $p): ?>
            <option value="<?= $p['id'] ?>" <?php if ($p['id'] == $destId) echo 'selected'; ?>><?= htmlspecialchars($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button class="btn-ghost btn-ghost--dark btn-small">Show</button></noscript>
        </form>
      </div>
      <p class="admin-muted"><strong>Cover</strong> is the big photo, <strong>Gallery</strong> photos fill the two small spots (lowest order first), <strong>Card</strong> is used on homepage cards. Original design photos stay on disk when removed; only uploaded files are deleted.</p>

      <div class="admin-images">
        <?php foreach ($images as $img): ?>
        <div class="admin-card admin-image">
          <img src="../<?= htmlspecialchars($img['path']) ?>" alt="<?= htmlspecialchars($img['alt_text'] ?? '') ?>">
          <form method="POST" action="images.php">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="destination" value="<?= $destId ?>">
            <input type="hidden" name="id" value="<?= $img['id'] ?>">
            <input type="hidden" name="action" value="update">
            <label class="plan-field"><span>Alt text</span>
              <input type="text" name="alt_text" maxlength="200" value="<?= htmlspecialchars($img['alt_text'] ?? '') ?>"></label>
            <div class="admin-image-row">
              <label class="plan-field"><span>Role</span>
                <select name="role" class="plan-select">
                  <option value="cover" <?php if ($img['role'] === 'cover') echo 'selected'; ?>>Cover</option>
                  <option value="gallery" <?php if ($img['role'] === 'gallery') echo 'selected'; ?>>Gallery</option>
                  <option value="card" <?php if ($img['role'] === 'card') echo 'selected'; ?>>Card</option>
                </select></label>
              <label class="plan-field"><span>Order</span>
                <input type="number" name="sort_order" min="0" max="255" value="<?= $img['sort_order'] ?>"></label>
            </div>
            <div class="admin-form-actions">
              <button type="submit" class="btn-learn btn-small">Save</button>
            </div>
          </form>
          <form method="POST" action="image-delete.php" onsubmit="return confirm('Remove this image?');">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="id" value="<?= $img['id'] ?>">
            <button type="submit" class="btn-ghost btn-ghost--dark btn-small">Remove</button>
          </form>
        </div>
        <?php endforeach; ?>

        <form method="POST" action="images.php" enctype="multipart/form-data" class="admin-card admin-image admin-image--new">
          <h2 class="admin-h2">Add an image</h2>
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="destination" value="<?= $destId ?>">
          <input type="hidden" name="action" value="upload">
          <input type="file" name="image" required accept="image/*">
          <label class="plan-field"><span>Alt text</span><input type="text" name="alt_text" maxlength="200" placeholder="What is in the photo"></label>
          <label class="plan-field"><span>Role</span>
            <select name="role" class="plan-select">
              <option value="gallery">Gallery</option>
              <option value="cover">Cover (replaces current)</option>
              <option value="card">Card (replaces current)</option>
            </select></label>
          <button type="submit" class="btn-primary btn-small">Upload</button>
        </form>
      </div>
<?php include '../includes/admin_bottom.php'; ?>
