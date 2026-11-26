<?php
require '../includes/admin_check.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("UPDATE destinations SET status = 1 - status WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['admin_message'] = "Status changed.";
}

header("Location: destinations.php");
exit();
?>
