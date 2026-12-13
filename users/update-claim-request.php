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
    header("Location: my-claim-requests.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$claim_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$status = $_GET['status'] ?? '';

if ($claim_id <= 0 || !in_array($status, ['Approved', 'Rejected'])) {
    $_SESSION['error'] = "Invalid claim request.";
    header("Location: my-claim-requests.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        cr.*,
        li.user_id AS lost_owner_id,
        fi.user_id AS found_owner_id
    FROM claim_requests cr
    LEFT JOIN lost_items li ON cr.lost_id = li.lost_id
    LEFT JOIN found_items fi ON cr.found_id = fi.found_id
    WHERE cr.claim_id = ?
    LIMIT 1
");
$stmt->execute([$claim_id]);
$claim = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$claim) {
    $_SESSION['error'] = "Claim request not found.";
    header("Location: my-claim-requests.php");
    exit;
}

$is_lost_owner = !empty($claim['lost_owner_id']) && (int)$claim['lost_owner_id'] === $user_id;
$is_found_owner = !empty($claim['found_owner_id']) && (int)$claim['found_owner_id'] === $user_id;
$is_claimant = (int)$claim['claimant_user_id'] === $user_id;

if ((!$is_lost_owner && !$is_found_owner) || $is_claimant) {
    $_SESSION['error'] = "You do not have permission to update this claim.";
    header("Location: my-claim-requests.php");
    exit;
}

try {
    $pdo->beginTransaction();

    $update = $pdo->prepare("
        UPDATE claim_requests 
        SET claim_status = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE claim_id = ?
    ");
    $update->execute([$status, $user_id, $claim_id]);

    if ($status === 'Approved') {
        if (!empty($claim['lost_id'])) {
            $pdo->prepare("UPDATE lost_items SET status = 'Claimed' WHERE lost_id = ?")
                ->execute([$claim['lost_id']]);
        }

        if (!empty($claim['found_id'])) {
            $pdo->prepare("UPDATE found_items SET status = 'Returned' WHERE found_id = ?")
                ->execute([$claim['found_id']]);
        }

        if (!empty($claim['match_id'])) {
            $pdo->prepare("UPDATE match_results SET match_status = 'Confirmed' WHERE match_id = ?")
                ->execute([$claim['match_id']]);
        }
    }

    if ($status === 'Rejected' && !empty($claim['match_id'])) {
        $pdo->prepare("UPDATE match_results SET match_status = 'Rejected' WHERE match_id = ?")
            ->execute([$claim['match_id']]);
    }

    $title = "Claim Request " . $status;
    $message = "Your claim request has been " . strtolower($status) . ".";

    $notify = $pdo->prepare("
        INSERT INTO notifications 
        (user_id, related_match_id, title, message, is_read, created_at)
        VALUES (?, ?, ?, ?, 0, NOW())
    ");
    $notify->execute([
        $claim['claimant_user_id'],
        $claim['match_id'],
        $title,
        $message
    ]);

    $pdo->commit();

    $_SESSION['success'] = "Claim request updated successfully.";
    header("Location: my-claim-requests.php");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();

    $_SESSION['error'] = "Something went wrong. Please try again.";
    header("Location: my-claim-requests.php");
    exit;
}
?>