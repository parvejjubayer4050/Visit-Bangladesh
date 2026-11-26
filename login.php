<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

$error = "";

// after login, go back to the page that sent the visitor here (only our own pages)
$next = $_GET['next'] ?? '';
if (!preg_match('/^[a-z0-9_-]+\.php$/i', $next)) {
    $next = "dashboard.php";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role']      = $user['role'];
        setcookie('last_email', $email, time() + (86400 * 7), '/');
        header("Location: " . $next);
        exit();
    } else {
        $error = "Invalid email or password.";
    }
}

$pageTitle = "Log in — Visit Bangladesh";
$pageCss   = ['destinations.css', 'auth.css'];
$bodyClass = "dest-page auth-page";
include 'includes/header.php';
?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">Welcome back</p>
      <h1 class="dest-hero-title">Log in</h1>
      <?php if (isset($_GET['next'])): ?>
      <p class="dest-hero-sub">Log in to save your trip. Your plan is kept.</p>
      <?php else: ?>
      <p class="dest-hero-sub">Sign in to view and manage your trip plans.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="auth-section">
    <div class="auth-card">
      <?php if (isset($_GET['registered'])): ?>
        <p class="form-success">Account created. Please log in.</p>
      <?php endif; ?>
      <?php if ($error !== ""): ?>
        <p class="form-error"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <form method="POST" action="login.php?next=<?= urlencode($next) ?>">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="auth-field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= htmlspecialchars($_COOKIE['last_email'] ?? '') ?>" required>
        </div>
        <div class="auth-field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn-primary">Log in</button>
      </form>

      <p class="auth-alt">New here? <a href="register.php">Create an account</a></p>
    </div>
  </section>
<?php include 'includes/footer.php'; ?>
