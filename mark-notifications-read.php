<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

header("Content-Type: application/json");

if (!check_csrf_token($_POST['token'] ?? '')) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request"
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

try {

    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1
        WHERE user_id = ?
        AND is_read = 0
    ");

    $stmt->execute([$user_id]);

    echo json_encode([
        "success" => true
    ]);
    exit;

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => "Failed to update notifications"
    ]);
    exit;
}
?>