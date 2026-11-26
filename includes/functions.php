<?php
// Small helpers used on several pages

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf() {
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        die("Invalid request.");
    }
}

function month_names() {
    return [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
            7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];
}

// Adds 'cover', 'card' and 'gallery' images to each destination row
function add_images($pdo, $places) {
    foreach ($places as $i => $place) {
        $stmt = $pdo->prepare("SELECT * FROM destination_images WHERE destination_id = ? ORDER BY sort_order, id");
        $stmt->execute([$place['id']]);
        $images = $stmt->fetchAll();

        $places[$i]['cover']   = null;
        $places[$i]['card']    = null;
        $places[$i]['gallery'] = [];

        foreach ($images as $img) {
            if ($img['role'] === 'gallery') {
                $places[$i]['gallery'][] = $img;
            } elseif ($places[$i][$img['role']] === null) {
                $places[$i][$img['role']] = $img;
            }
        }
    }
    return $places;
}

// The picture used on a card: card image, then cover, then first gallery image
function card_image($place) {
    if ($place['card']) {
        return $place['card'];
    }
    if ($place['cover']) {
        return $place['cover'];
    }
    if (count($place['gallery']) > 0) {
        return $place['gallery'][0];
    }
    return null;
}

// Saves an uploaded image into uploads/<folder>/ and returns the new path, or an error message
function upload_image($file, $folder) {
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
    $filename = basename($file['name']);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed, true)) {
        return ['error' => "Only JPG, PNG, WebP and AVIF images are allowed."];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['error' => "Images must be 5 MB or smaller."];
    }
    if (getimagesize($file['tmp_name']) === false) {
        return ['error' => "That file is not a real image."];
    }

    $final_name = uniqid() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $filename);
    $target = "uploads/" . $folder . "/" . $final_name;

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/../" . $target)) {
        return ['error' => "File upload failed. Check that the uploads/ folder exists."];
    }
    return ['path' => $target];
}

// Deletes a file we uploaded (never the original design images)
function delete_upload($path) {
    if ($path && strpos($path, 'uploads/') === 0 && file_exists(__DIR__ . "/../" . $path)) {
        unlink(__DIR__ . "/../" . $path);
    }
}
?>
