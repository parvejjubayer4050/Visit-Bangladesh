<?php
// Pages set $pageTitle, $pageCss, $bodyClass (and $root = "../" inside admin/) before including this
if (!isset($root)) {
    $root = "";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Visit Bangladesh') ?></title>
  <link rel="stylesheet" href="<?= $root ?>assets/css/style.css">
  <link rel="stylesheet" href="<?= $root ?>assets/css/components.css">
  <?php foreach ($pageCss ?? [] as $css): ?>
  <link rel="stylesheet" href="<?= $root ?>assets/css/<?= $css ?>">
  <?php endforeach; ?>
  <?php if (!empty($useMap)): ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" defer></script>
  <?php endif; ?>
  <link href="https://fonts.googleapis.com/css2?family=Russo+One&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="<?= htmlspecialchars($bodyClass ?? '') ?>">

  <nav class="navbar">
    <div class="nav-logo">
      <span class="nav-logo-icon"><a href="<?= $root ?>index.php"><img src="<?= $root ?>assets/images/SVG/Logo Footer.svg" alt="logo"></a></span>
    </div>
    <ul class="nav-links">
      <li><a href="<?= $root ?>culture.php" <?php if (($activeNav ?? '') === 'culture') echo 'class="nav-active"'; ?>>Culture &amp; Cuisine</a></li>
      <li><a href="<?= $root ?>planyourtrip.php" <?php if (($activeNav ?? '') === 'planyourtrip') echo 'class="nav-active"'; ?>>Plan Your Trip</a></li>
      <li><a href="<?= $root ?>destinations.php" <?php if (($activeNav ?? '') === 'destinations') echo 'class="nav-active"'; ?>>Destinations</a></li>
    </ul>
    <div class="nav-icons">
      <span class="nav-icon-item"><a href="<?= $root ?>saved.php" class="nav-saved">Saved (<span data-saved-count>0</span>)</a></span>
      <?php if (isset($_SESSION['user_id'])): ?>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
      <span class="nav-icon-item"><a href="<?= $root ?>admin/index.php" class="nav-saved">Admin</a></span>
        <?php endif; ?>
      <span class="nav-icon-item"><a href="<?= $root ?>dashboard.php" class="nav-login">My trips</a></span>
      <?php else: ?>
      <span class="nav-icon-item"><a href="<?= $root ?>login.php" class="nav-login">Log in</a></span>
      <?php endif; ?>
    </div>
  </nav>
