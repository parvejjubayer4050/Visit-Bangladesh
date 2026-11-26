<?php
require '../includes/admin_check.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $id   = (int) ($_POST['id'] ?? 0);
    $role = $_POST['role'] ?? '';

    if ($id === (int) $admin['id']) {
        $_SESSION['admin_message'] = "You cannot change your own role.";
        $_SESSION['admin_error'] = true;
    } elseif ($role === 'user' || $role === 'admin') {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$role, $id]);
        $_SESSION['admin_message'] = "Role updated.";
    }

    header("Location: users.php");
    exit();
}

$sql = "SELECT u.id, u.name, u.email, u.role, u.created_at,
               (SELECT COUNT(*) FROM trip_plans t WHERE t.user_id = u.id) AS trips
          FROM users u
         ORDER BY u.created_at DESC";
$users = $pdo->query($sql)->fetchAll();

$adminPage = "users";
$pageTitle = "Users — Admin";
include '../includes/admin_top.php';
?>
      <div class="admin-head">
        <h1 class="admin-title">Users</h1>
        <span class="admin-muted"><?= count($users) ?> registered</span>
      </div>

      <div class="admin-card admin-card--flush">
        <table class="admin-table">
          <tr><th>Name</th><th>Joined</th><th>Trips</th><th>Role</th><th class="admin-actions-col">Actions</th></tr>
          <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($u['name']) ?></strong>
              <?php if ($u['id'] == $admin['id']): ?><span class="admin-pill">You</span><?php endif; ?>
              <br><small><?= htmlspecialchars($u['email']) ?></small>
            </td>
            <td><?= date('j M Y', strtotime($u['created_at'])) ?></td>
            <td><?= $u['trips'] ?></td>
            <td>
              <?php if ($u['id'] == $admin['id']): ?>
              <span class="admin-pill admin-pill--confirmed">Admin</span>
              <?php else: ?>
              <form method="POST" action="users.php">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <select name="role" class="plan-select" onchange="this.form.submit()">
                  <option value="user" <?php if ($u['role'] === 'user') echo 'selected'; ?>>User</option>
                  <option value="admin" <?php if ($u['role'] === 'admin') echo 'selected'; ?>>Admin</option>
                </select>
              </form>
              <?php endif; ?>
            </td>
            <td class="admin-actions">
              <?php if ($u['id'] != $admin['id']): ?>
              <form method="POST" action="user-delete.php" onsubmit="return confirm('Delete <?= htmlspecialchars($u['name'], ENT_QUOTES) ?> and their trips?');">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                <button type="submit" class="btn-ghost btn-ghost--dark btn-small">Delete</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>
<?php include '../includes/admin_bottom.php'; ?>
