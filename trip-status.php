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
    $id     = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (in_array($status, ['draft', 'confirmed', 'cancelled'], true)) {
        $stmt = $pdo->prepare("UPDATE trip_plans SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$status, $id, $_SESSION['user_id']]);
        $_SESSION['flash'] = "Trip updated.";
    }
}

header("Location: dashboard.php");
exit();
?>
