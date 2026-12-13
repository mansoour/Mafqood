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
    header("Location: lost-items.php");
    exit;
}

$lost_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($lost_id <= 0) {
    $_SESSION['error'] = "Invalid lost item ID.";
    header("Location: lost-items.php");
    exit;
}

try {
    $img_stmt = $pdo->prepare("SELECT image_path FROM item_images WHERE item_type = 'Lost' AND item_id = ?");
    $img_stmt->execute([$lost_id]);
    $images = $img_stmt->fetchAll();

    foreach ($images as $image) {
        if (!empty($image['image_path']) && file_exists("../" . $image['image_path'])) {
            unlink("../" . $image['image_path']);
        }
    }

    $delete_images = $pdo->prepare("DELETE FROM item_images WHERE item_type = 'Lost' AND item_id = ?");
    $delete_images->execute([$lost_id]);

    $delete_item = $pdo->prepare("DELETE FROM lost_items WHERE lost_id = ?");
    $delete_item->execute([$lost_id]);

    $_SESSION['success'] = "Lost item deleted successfully.";
    header("Location: lost-items.php");
    exit;

} catch (Exception $e) {
    $_SESSION['error'] = "Cannot delete lost item. It may have related records.";
    header("Location: lost-items.php");
    exit;
}
?>