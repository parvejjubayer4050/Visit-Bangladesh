<?php
require '../includes/admin_check.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    if ($id === (int) $admin['id']) {
        $_SESSION['admin_message'] = "You cannot delete your own account.";
        $_SESSION['admin_error'] = true;
    } else {
        // their trips and saved places are deleted with them (ON DELETE CASCADE)
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['admin_message'] = "User deleted.";
    }
}

header("Location: users.php");
exit();
?>
