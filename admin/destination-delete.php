<?php
require '../includes/admin_check.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM trip_stops WHERE destination_id = ?");
    $stmt->execute([$id]);

    if ($stmt->fetchColumn() > 0) {
        $_SESSION['admin_message'] = "This place is in users' trips, so it cannot be deleted. Hide it instead.";
        $_SESSION['admin_error'] = true;
    } else {
        // remember the uploaded photos so the files can be removed too
        $stmt = $pdo->prepare("SELECT path FROM destination_images WHERE destination_id = ?");
        $stmt->execute([$id]);
        $images = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT image FROM accommodations WHERE destination_id = ?");
        $stmt->execute([$id]);
        $hotelImages = $stmt->fetchAll();

        // images, interests and months are removed automatically (ON DELETE CASCADE)
        $stmt = $pdo->prepare("DELETE FROM accommodations WHERE destination_id = ?");
        $stmt->execute([$id]);
        $stmt = $pdo->prepare("DELETE FROM destinations WHERE id = ?");
        $stmt->execute([$id]);

        foreach ($images as $img) {
            delete_upload($img['path']);
        }
        foreach ($hotelImages as $img) {
            delete_upload($img['image']);
        }
        $_SESSION['admin_message'] = "Destination deleted.";
    }
}

header("Location: destinations.php");
exit();
?>
