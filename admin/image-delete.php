<?php
require '../includes/admin_check.php';

$destId = 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT destination_id, path FROM destination_images WHERE id = ?");
    $stmt->execute([$id]);
    $image = $stmt->fetch();

    if ($image) {
        $destId = $image['destination_id'];
        $stmt = $pdo->prepare("DELETE FROM destination_images WHERE id = ?");
        $stmt->execute([$id]);
        delete_upload($image['path']);
        $_SESSION['admin_message'] = "Image removed.";
    }
}

header("Location: images.php?destination=" . $destId);
exit();
?>
