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
    header("Location: categories.php");
    exit;
}

$category_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($category_id <= 0) {
    $_SESSION['error'] = "Invalid category ID.";
    header("Location: categories.php");
    exit;
}

try {
    $check_lost = $pdo->prepare("SELECT COUNT(*) FROM lost_items WHERE category_id = ?");
    $check_lost->execute([$category_id]);

    $check_found = $pdo->prepare("SELECT COUNT(*) FROM found_items WHERE category_id = ?");
    $check_found->execute([$category_id]);

    if (($check_lost->fetchColumn() + $check_found->fetchColumn()) > 0) {
        $_SESSION['error'] = "Cannot delete category because it has related items.";
        header("Location: categories.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT category_image FROM categories WHERE category_id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();

    if (!$category) {
        $_SESSION['error'] = "Category not found.";
        header("Location: categories.php");
        exit;
    }

    if (!empty($category['category_image']) && file_exists("../" . $category['category_image'])) {
        unlink("../" . $category['category_image']);
    }

    $delete = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
    $delete->execute([$category_id]);

    $_SESSION['success'] = "Category deleted successfully.";
    header("Location: categories.php");
    exit;

} catch (Exception $e) {
    $_SESSION['error'] = "Something went wrong. Please try again.";
    header("Location: categories.php");
    exit;
}
?>