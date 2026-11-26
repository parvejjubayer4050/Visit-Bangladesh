<?php
require '../includes/admin_check.php';

$sql = "SELECT d.id, d.slug, d.name, d.region, d.status, d.featured,
               (SELECT COUNT(*) FROM destination_images i WHERE i.destination_id = d.id) AS images,
               (SELECT COUNT(*) FROM destination_images i WHERE i.destination_id = d.id AND i.role = 'cover') AS covers,
               (SELECT COUNT(*) FROM accommodations a WHERE a.destination_id = d.id) AS hotels,
               (SELECT COUNT(*) FROM trip_stops s WHERE s.destination_id = d.id) AS in_trips
          FROM destinations d
         ORDER BY d.sort_order, d.id";
$places = $pdo->query($sql)->fetchAll();

$adminPage = "destinations";
$pageTitle = "Destinations — Admin";
include '../includes/admin_top.php';
?>
      <div class="admin-head">
        <h1 class="admin-title">Destinations</h1>
        <a href="destination-edit.php" class="btn-primary btn-small">+ New destination</a>
      </div>
      <p class="admin-muted">Publish or hide a place with its status button. Hidden places stay in the database but do not appear on the site.</p>

      <div class="admin-card admin-card--flush">
        <table class="admin-table">
          <tr><th>Name</th><th>Images</th><th>Hotels</th><th>Status</th><th class="admin-actions-col">Actions</th></tr>
          <?php foreach ($places as $d): ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($d['name']) ?></strong>
              <?php if ($d['featured']): ?><span class="admin-pill">Featured</span><?php endif; ?>
              <br><small><?= htmlspecialchars($d['slug']) ?><?php if ($d['region']): ?> · <?= htmlspecialchars($d['region']) ?><?php endif; ?></small>
            </td>
            <td><?= $d['images'] ?><?php if ($d['covers'] == 0): ?> <small class="admin-warn">no cover</small><?php endif; ?></td>
            <td><?= $d['hotels'] ?></td>
            <td>
              <form method="POST" action="destination-toggle.php">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= $d['id'] ?>">
                <?php if ($d['status']): ?>
                <button type="submit" class="admin-toggle is-on" title="Click to hide">Published</button>
                <?php else: ?>
                <button type="submit" class="admin-toggle" title="Click to publish">Hidden</button>
                <?php endif; ?>
              </form>
            </td>
            <td class="admin-actions">
              <a href="destination-edit.php?id=<?= $d['id'] ?>" class="btn-ghost btn-ghost--dark btn-small">Edit</a>
              <?php if ($d['status']): ?>
              <a href="../destination.php?slug=<?= urlencode($d['slug']) ?>" class="btn-ghost btn-ghost--dark btn-small" target="_blank">View</a>
              <?php endif; ?>
              <?php if ($d['in_trips'] > 0): ?>
              <span class="admin-muted" title="Used in <?= $d['in_trips'] ?> trip(s). Hide it instead.">In trips</span>
              <?php else: ?>
              <form method="POST" action="destination-delete.php" onsubmit="return confirm('Delete <?= htmlspecialchars($d['name'], ENT_QUOTES) ?>, its photos and hotels for good?');">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= $d['id'] ?>">
                <button type="submit" class="btn-ghost btn-ghost--dark btn-small">Delete</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>
<?php include '../includes/admin_bottom.php'; ?>
