<?php
require '../includes/admin_check.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM trip_stops WHERE accommodation_id = ?");
    $stmt->execute([$id]);

    if ($stmt->fetchColumn() > 0) {
        $_SESSION['admin_message'] = "This hotel is chosen in users' trips, so it cannot be deleted. Set it to Hidden instead.";
        $_SESSION['admin_error'] = true;
    } else {
        $stmt = $pdo->prepare("SELECT image FROM accommodations WHERE id = ?");
        $stmt->execute([$id]);
        $image = $stmt->fetchColumn();

        $stmt = $pdo->prepare("DELETE FROM accommodations WHERE id = ?");
        $stmt->execute([$id]);
        delete_upload($image);
        $_SESSION['admin_message'] = "Hotel deleted.";
    }
}

header("Location: accommodations.php");
exit();
?>
