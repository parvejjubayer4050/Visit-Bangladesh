<?php
// Included at the top of every admin page: only logged-in admins may continue
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';

// read the role from the database so a demoted admin loses access straight away
$stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

if (!$admin || $admin['role'] !== 'admin') {
    http_response_code(403);
    $root = "../";
    $pageTitle = "Not allowed — Visit Bangladesh";
    $pageCss = ['destinations.css', 'listing.css'];
    $bodyClass = "dest-page";
    include __DIR__ . '/header.php';
    ?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">403</p>
      <h1 class="dest-hero-title">Not allowed</h1>
      <p class="dest-hero-sub">This area is for admins only.</p>
    </div>
  </section>
  <section class="section list-empty">
    <div class="section-inner"><a class="btn-primary" href="../index.php">Back to the site</a></div>
  </section>
    <?php
    include __DIR__ . '/footer.php';
    exit();
}

$root = "../";
?>
