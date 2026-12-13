<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    $_SESSION['error'] = "You need to login as user.";
    header("Location: ../login.php");
    exit;
}

// Refuse the action if the link did not come from our own page
if (!check_csrf_token($_GET['token'] ?? '')) {
    $_SESSION['error'] = "Invalid request. Please try again.";
    header("Location: my-found-items.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$found_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($found_id <= 0) {
    $_SESSION['error'] = "Invalid found item ID.";
    header("Location: my-found-items.php");
    exit;
}

try {
    $check_stmt = $pdo->prepare("SELECT found_id FROM found_items WHERE found_id = ? AND user_id = ? LIMIT 1");
    $check_stmt->execute([$found_id, $user_id]);

    if (!$check_stmt->fetch()) {
        $_SESSION['error'] = "Found item not found or you do not have permission to delete it.";
        header("Location: my-found-items.php");
        exit;
    }

    $related_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM claim_requests 
        WHERE found_id = ?
    ");
    $related_stmt->execute([$found_id]);

    if ($related_stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "Cannot delete this found item because it has claim requests.";
        header("Location: my-found-items.php");
        exit;
    }

    $match_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM match_results 
        WHERE found_id = ?
    ");
    $match_stmt->execute([$found_id]);

    if ($match_stmt->fetchColumn() > 0) {
        $_SESSION['error'] = "Cannot delete this found item because it has match records.";
        header("Location: my-found-items.php");
        exit;
    }

    $img_stmt = $pdo->prepare("
        SELECT image_path 
        FROM item_images 
        WHERE item_type = 'Found' AND item_id = ?
    ");
    $img_stmt->execute([$found_id]);
    $images = $img_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($images as $image) {
        $file_path = "../" . $image['image_path'];

        if (!empty($image['image_path']) && file_exists($file_path)) {
            unlink($file_path);
        }
    }

    $delete_images = $pdo->prepare("
        DELETE FROM item_images 
        WHERE item_type = 'Found' AND item_id = ?
    ");
    $delete_images->execute([$found_id]);

    $delete_item = $pdo->prepare("
        DELETE FROM found_items 
        WHERE found_id = ? AND user_id = ?
    ");
    $delete_item->execute([$found_id, $user_id]);

    $_SESSION['success'] = "Found item deleted successfully.";
    header("Location: my-found-items.php");
    exit;

} catch (Exception $e) {
    $_SESSION['error'] = "Cannot delete found item. It may have related records.";
    header("Location: my-found-items.php");
    exit;
}
?>