<?php
require '../includes/admin_check.php';

$publishedCount = $pdo->query("SELECT COUNT(*) FROM destinations WHERE status = 1")->fetchColumn();
$hiddenCount    = $pdo->query("SELECT COUNT(*) FROM destinations WHERE status = 0")->fetchColumn();
$hotelCount     = $pdo->query("SELECT COUNT(*) FROM accommodations")->fetchColumn();
$userCount      = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$tripCount      = $pdo->query("SELECT COUNT(*) FROM trip_plans")->fetchColumn();
$newsCount      = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers")->fetchColumn();

$stats = [
    ['Published places', $publishedCount, 'destinations.php'],
    ['Hidden places', $hiddenCount, 'destinations.php'],
    ['Hotels', $hotelCount, 'accommodations.php'],
    ['Users', $userCount, 'users.php'],
    ['Trips planned', $tripCount, 'users.php'],
    ['Newsletter', $newsCount, '#newsletter'],
];

$sql = "SELECT t.title, t.travel_date, t.status, u.name AS user_name,
               GROUP_CONCAT(d.name ORDER BY s.sort_order SEPARATOR ' → ') AS places
          FROM trip_plans t
          JOIN users u ON u.id = t.user_id
          LEFT JOIN trip_stops s ON s.trip_id = t.id
          LEFT JOIN destinations d ON d.id = s.destination_id
         GROUP BY t.id
         ORDER BY t.created_at DESC
         LIMIT 6";
$recentTrips = $pdo->query($sql)->fetchAll();

$sql = "SELECT d.name, COUNT(s.id) AS trips
          FROM destinations d
          LEFT JOIN trip_stops s ON s.destination_id = d.id
         WHERE d.status = 1
         GROUP BY d.id
         ORDER BY trips DESC, d.sort_order
         LIMIT 5";
$popular = $pdo->query($sql)->fetchAll();

$subscribers = $pdo->query("SELECT email, created_at FROM newsletter_subscribers ORDER BY created_at DESC LIMIT 20")->fetchAll();

// places that still need text, a cover photo or best months
$sql = "SELECT d.id, d.name,
               (d.description IS NULL OR d.description = '') AS no_text,
               (SELECT COUNT(*) FROM destination_images i WHERE i.destination_id = d.id AND i.role = 'cover') AS covers,
               (SELECT COUNT(*) FROM destination_months m WHERE m.destination_id = d.id) AS months
          FROM destinations d
         ORDER BY d.sort_order";
$todo = [];
foreach ($pdo->query($sql)->fetchAll() as $row) {
    $missing = [];
    if ($row['no_text']) {
        $missing[] = "no description";
    }
    if ($row['covers'] == 0) {
        $missing[] = "no cover photo";
    }
    if ($row['months'] == 0) {
        $missing[] = "no best months";
    }
    if (count($missing) > 0) {
        $todo[] = ['id' => $row['id'], 'name' => $row['name'], 'missing' => implode(', ', $missing)];
    }
}

$adminPage = "dashboard";
$pageTitle = "Admin — Visit Bangladesh";
include '../includes/admin_top.php';
?>
      <div class="admin-head">
        <h1 class="admin-title">Dashboard</h1>
        <a href="destination-edit.php" class="btn-primary btn-small">+ New destination</a>
      </div>

      <div class="admin-stats">
        <?php foreach ($stats as $stat): ?>
        <a class="admin-stat" href="<?= $stat[2] ?>"><span class="admin-stat-n"><?= $stat[1] ?></span><span><?= $stat[0] ?></span></a>
        <?php endforeach; ?>
      </div>

      <?php if (count($todo) > 0): ?>
      <div class="admin-card">
        <h2 class="admin-h2">Needs attention</h2>
        <ul class="admin-todo">
          <?php foreach ($todo as $t): ?>
          <li><a href="destination-edit.php?id=<?= $t['id'] ?>"><strong><?= htmlspecialchars($t['name']) ?></strong></a> <?= $t['missing'] ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <div class="admin-cols">
        <div class="admin-card">
          <h2 class="admin-h2">Latest trips</h2>
          <?php if (count($recentTrips) > 0): ?>
          <table class="admin-table">
            <tr><th>Trip</th><th>By</th><th>Date</th><th>Status</th></tr>
            <?php foreach ($recentTrips as $t): ?>
            <tr>
              <td><strong><?= htmlspecialchars($t['title'] ?: 'Trip') ?></strong><br><small><?= htmlspecialchars($t['places'] ?? '') ?></small></td>
              <td><?= htmlspecialchars($t['user_name']) ?></td>
              <td><?= date('j M Y', strtotime($t['travel_date'])) ?></td>
              <td><span class="admin-pill admin-pill--<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </table>
          <?php else: ?>
          <p class="admin-muted">No trips yet.</p>
          <?php endif; ?>
        </div>

        <div class="admin-card">
          <h2 class="admin-h2">Most planned places</h2>
          <ol class="admin-rank">
            <?php foreach ($popular as $p): ?>
            <li><span><?= htmlspecialchars($p['name']) ?></span><strong><?= $p['trips'] ?></strong></li>
            <?php endforeach; ?>
          </ol>
        </div>
      </div>

      <div class="admin-card" id="newsletter">
        <h2 class="admin-h2">Newsletter sign-ups</h2>
        <?php if (count($subscribers) > 0): ?>
        <table class="admin-table">
          <tr><th>Email</th><th>Signed up</th></tr>
          <?php foreach ($subscribers as $s): ?>
          <tr><td><?= htmlspecialchars($s['email']) ?></td><td><?= date('j M Y, H:i', strtotime($s['created_at'])) ?></td></tr>
          <?php endforeach; ?>
        </table>
        <?php else: ?>
        <p class="admin-muted">No sign-ups yet.</p>
        <?php endif; ?>
      </div>
<?php include '../includes/admin_bottom.php'; ?>
