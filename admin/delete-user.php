<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

// Refuse the action if the link did not come from our own page
if (!check_csrf_token($_GET['token'] ?? '')) {
    $_SESSION['error'] = "Invalid request. Please try again.";
    header("Location: users.php");
    exit;
}

$user_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($user_id <= 0) {
    $_SESSION['error'] = "Invalid user ID.";
    header("Location: users.php");
    exit;
}

if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot delete your own account.";
    header("Location: users.php");
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);

    $_SESSION['success'] = "User deleted successfully.";
    header("Location: users.php");
    exit;

} catch (Exception $e) {
    $_SESSION['error'] = "Cannot delete this user because related records exist.";
    header("Location: users.php");
    exit;
}
?>