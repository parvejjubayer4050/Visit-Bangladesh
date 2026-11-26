<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));

    // the hidden "website" field is only filled in by spam bots
    if (!empty($_POST['website'])) {
        $_SESSION['newsletter_msg'] = "Thanks! You are subscribed.";
        $_SESSION['newsletter_ok']  = true;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['newsletter_msg'] = "Please enter a valid email address.";
        $_SESSION['newsletter_ok']  = false;
    } else {
        $stmt = $pdo->prepare("INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)");
        $stmt->execute([$email]);
        $_SESSION['newsletter_msg'] = "Thanks! You are subscribed.";
        $_SESSION['newsletter_ok']  = true;
    }
}

header("Location: index.php#newsletter");
exit();
?>
