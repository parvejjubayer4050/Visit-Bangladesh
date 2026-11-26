<?php
// Admin layout: site header + sidebar. Needs $adminPage and $pageTitle.
$pageCss = ['destinations.css', 'listing.css', 'planner.css', 'admin.css'];
$bodyClass = "dest-page admin-page";
include __DIR__ . '/header.php';

$menu = [
    'dashboard'      => ['Dashboard', 'index.php'],
    'destinations'   => ['Destinations', 'destinations.php'],
    'accommodations' => ['Accommodations', 'accommodations.php'],
    'images'         => ['Images', 'images.php'],
    'users'          => ['Users', 'users.php'],
];

$message = $_SESSION['admin_message'] ?? '';
$messageError = $_SESSION['admin_error'] ?? false;
unset($_SESSION['admin_message'], $_SESSION['admin_error']);
?>
  <section class="admin-wrap">
    <aside class="admin-side">
      <p class="admin-side-title">Admin</p>
      <nav>
        <?php foreach ($menu as $key => $item): ?>
        <a href="<?= $item[1] ?>" <?php if ($adminPage === $key) echo 'class="is-active"'; ?>><?= $item[0] ?></a>
        <?php endforeach; ?>
      </nav>
      <p class="admin-side-user">Signed in as<br><strong><?= htmlspecialchars($admin['name']) ?></strong></p>
      <a class="admin-side-back" href="../index.php">← View site</a>
    </aside>
    <div class="admin-main">
      <?php if ($message !== ''): ?>
      <p class="planner-alert <?php if (!$messageError) echo 'planner-alert--ok'; ?>"><?= htmlspecialchars($message) ?></p>
      <?php endif; ?>
