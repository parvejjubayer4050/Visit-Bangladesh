<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

$errors = [];
$name  = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === "" || strlen($name) > 100) {
        $errors[] = "Enter your name (max 100 characters).";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    if (count($errors) === 0) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = "That email is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$name, $email, $hash]);

            header("Location: login.php?registered=1");
            exit();
        }
    }
}

$pageTitle = "Register — Visit Bangladesh";
$pageCss   = ['destinations.css', 'auth.css'];
$bodyClass = "dest-page auth-page";
include 'includes/header.php';
?>
  <section class="dest-hero">
    <div class="dest-hero-inner">
      <p class="dest-hero-label">Join Visit Bangladesh</p>
      <h1 class="dest-hero-title">Register</h1>
      <p class="dest-hero-sub">Create an account to plan and save your trips.</p>
    </div>
  </section>

  <section class="auth-section">
    <div class="auth-card">
      <?php foreach ($errors as $err): ?>
        <p class="form-error"><?= htmlspecialchars($err) ?></p>
      <?php endforeach; ?>

      <form method="POST" action="register.php">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="auth-field">
          <label for="name">Name</label>
          <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>" required>
        </div>
        <div class="auth-field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        </div>
        <div class="auth-field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" minlength="8" required>
        </div>
        <div class="auth-field">
          <label for="confirm">Confirm password</label>
          <input type="password" id="confirm" name="confirm" required>
        </div>
        <button type="submit" class="btn-primary">Create account</button>
      </form>

      <p class="auth-alt">Already have an account? <a href="login.php">Log in</a></p>
    </div>
  </section>
<?php include 'includes/footer.php'; ?>
