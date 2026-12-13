<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "You need to login to see your messages.";
    header("Location: login.php");
    exit;
}

$page_title = "Inbox";
$base_path = "";

$me = (int) $_SESSION['user_id'];

/*
 * One row per conversation:
 * 1. The inner query finds, for every person I talked with, the id of the
 *    newest message between us (MAX(message_id)).
 * 2. We join that message to show its text and time.
 * 3. We count the messages from that person I have not read yet.
 */
$stmt = $pdo->prepare("
    SELECT
        u.user_id,
        u.full_name,
        m.message AS last_message,
        m.sender_id AS last_sender_id,
        m.created_at AS last_time,
        (
            SELECT COUNT(*)
            FROM messages
            WHERE sender_id = u.user_id
            AND receiver_id = ?
            AND is_read = 0
        ) AS unread
    FROM (
        SELECT
            IF(sender_id = ?, receiver_id, sender_id) AS other_id,
            MAX(message_id) AS last_id
        FROM messages
        WHERE sender_id = ? OR receiver_id = ?
        GROUP BY other_id
    ) t
    JOIN messages m ON m.message_id = t.last_id
    JOIN users u ON u.user_id = t.other_id
    ORDER BY m.message_id DESC
");
$stmt->execute([$me, $me, $me, $me]);
$conversations = $stmt->fetchAll();

include "includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-4">
                    <h1 class="mf-section-title mb-2">Inbox</h1>
                    <p class="mf-page-subtitle">Your conversations with other users.</p>
                </div>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="mf-form-card p-0 overflow-hidden">

                    <?php if (!empty($conversations)): ?>

                        <?php foreach ($conversations as $conv): ?>
                            <a href="chat.php?user=<?= (int) $conv['user_id']; ?>" class="mf-inbox-row <?= $conv['unread'] > 0 ? 'unread' : ''; ?>">

                                <div class="mf-chat-avatar">
                                    <?= htmlspecialchars(mb_strtoupper(mb_substr($conv['full_name'], 0, 1))); ?>
                                </div>

                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between gap-3">
                                        <strong><?= htmlspecialchars($conv['full_name']); ?></strong>
                                        <small class="text-muted text-nowrap">
                                            <?= date('M d, h:i A', strtotime($conv['last_time'])); ?>
                                        </small>
                                    </div>

                                    <div class="d-flex justify-content-between gap-3">
                                        <span class="mf-inbox-preview">
                                            <?= $conv['last_sender_id'] == $me ? 'You: ' : ''; ?>
                                            <?= htmlspecialchars(mb_strimwidth($conv['last_message'], 0, 90, '...')); ?>
                                        </span>

                                        <?php if ($conv['unread'] > 0): ?>
                                            <span class="badge rounded-pill bg-danger align-self-center">
                                                <?= (int) $conv['unread']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                            </a>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="text-center p-5">
                            <i class="bi bi-chat-dots fs-1 text-muted"></i>
                            <p class="text-muted mt-3 mb-0">
                                No messages yet. Use the "Contact Poster" button on any lost or found item to start a conversation.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>

            </main>

        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>
