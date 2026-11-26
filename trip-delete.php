<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require 'includes/db.php';
require 'includes/functions.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    // the trip's stops are deleted with it (ON DELETE CASCADE)
    $stmt = $pdo->prepare("DELETE FROM trip_plans WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash'] = "Trip deleted.";
    }
}

header("Location: dashboard.php");
exit();
?>
