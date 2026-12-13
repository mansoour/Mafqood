<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "You need to login to send messages.";
    header("Location: login.php");
    exit;
}

$page_title = "Chat";
$base_path = "";

$me = (int) $_SESSION['user_id'];
$other_id = isset($_GET['user']) ? (int) $_GET['user'] : 0;

// The person I am chatting with
$user_stmt = $pdo->prepare("SELECT user_id, full_name FROM users WHERE user_id = ? LIMIT 1");
$user_stmt->execute([$other_id]);
$other = $user_stmt->fetch();

if (!$other || $other_id === $me) {
    $_SESSION['error'] = "You cannot open this conversation.";
    header("Location: inbox.php");
    exit;
}

/*
 * Optional: the item this conversation is about
 * (set when the user clicks "Contact Poster" on an item).
 * We only accept it if the item really belongs to the other user.
 */
$item = null;
$item_type = ucfirst(strtolower($_GET['item_type'] ?? ''));
$item_id = isset($_GET['item_id']) ? (int) $_GET['item_id'] : 0;

if (in_array($item_type, ['Lost', 'Found']) && $item_id > 0) {
    $table = $item_type === 'Lost' ? 'lost_items' : 'found_items';
    $id_field = $item_type === 'Lost' ? 'lost_id' : 'found_id';

    $item_stmt = $pdo->prepare("SELECT $id_field AS item_id, item_name FROM $table WHERE $id_field = ? AND user_id = ? LIMIT 1");
    $item_stmt->execute([$item_id, $other_id]);
    $item = $item_stmt->fetch();
}

$chat_link = "chat.php?user=" . $other_id;
if ($item) {
    $chat_link .= "&item_type=" . strtolower($item_type) . "&item_id=" . $item_id;
}

// ---------- Send a message ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!check_csrf_token($_POST['token'] ?? '')) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: " . $chat_link);
        exit;
    }

    $message = trim($_POST['message'] ?? '');

    if ($message === '') {
        $_SESSION['error'] = "Please write a message.";
    } elseif (mb_strlen($message) > 2000) {
        $_SESSION['error'] = "Message is too long (2000 characters max).";
    } else {
        $insert = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, item_type, item_id, message)
            VALUES (?, ?, ?, ?, ?)
        ");
        $insert->execute([
            $me,
            $other_id,
            $item ? $item_type : null,
            $item ? $item_id : null,
            $message
        ]);
    }

    header("Location: " . $chat_link);
    exit;
}

// ---------- Messages I received from this person are now read ----------
$read_stmt = $pdo->prepare("
    UPDATE messages
    SET is_read = 1
    WHERE sender_id = ? AND receiver_id = ? AND is_read = 0
");
$read_stmt->execute([$other_id, $me]);

// ---------- Load the conversation ----------
$msg_stmt = $pdo->prepare("
    SELECT
        m.*,
        COALESCE(li.item_name, fi.item_name) AS item_name
    FROM messages m
    LEFT JOIN lost_items li ON m.item_type = 'Lost' AND li.lost_id = m.item_id
    LEFT JOIN found_items fi ON m.item_type = 'Found' AND fi.found_id = m.item_id
    WHERE (m.sender_id = ? AND m.receiver_id = ?)
       OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.message_id ASC
");
$msg_stmt->execute([$me, $other_id, $other_id, $me]);
$messages = $msg_stmt->fetchAll();

/*
 * Draws the list of messages.
 * Used for the full page, and for the small "partial" request that the
 * page sends every few seconds to show new messages without reloading.
 */
function renderMessages($messages, $me)
{
    if (empty($messages)) {
        echo '<p class="text-center text-muted my-5">No messages yet. Say hello!</p>';
        return;
    }

    foreach ($messages as $msg) {
        $mine = $msg['sender_id'] == $me;
        ?>
        <div class="mf-chat-msg <?= $mine ? 'mine' : 'theirs'; ?>">
            <?php if (!empty($msg['item_name'])): ?>
                <a class="mf-chat-item-ref" href="item-details.php?type=<?= strtolower($msg['item_type']); ?>&id=<?= (int) $msg['item_id']; ?>">
                    <i class="bi bi-tag"></i>
                    About: <?= htmlspecialchars($msg['item_type'] . ' - ' . $msg['item_name']); ?>
                </a>
            <?php endif; ?>

            <div><?= nl2br(htmlspecialchars($msg['message'])); ?></div>

            <small class="mf-chat-time">
                <?= date('M d, h:i A', strtotime($msg['created_at'])); ?>
            </small>
        </div>
        <?php
    }
}

// Only the messages (for the auto refresh)
if (($_GET['partial'] ?? '') === '1') {
    renderMessages($messages, $me);
    exit;
}

include "includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="d-flex align-items-center gap-3 mb-4">
                    <a href="inbox.php" class="btn btn-light border">
                        <i class="bi bi-arrow-left"></i> Inbox
                    </a>

                    <div class="mf-chat-avatar">
                        <?= htmlspecialchars(mb_strtoupper(mb_substr($other['full_name'], 0, 1))); ?>
                    </div>

                    <h1 class="mf-section-title fs-3 mb-0">
                        <?= htmlspecialchars($other['full_name']); ?>
                    </h1>
                </div>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="mf-form-card p-0 overflow-hidden">

                    <div id="chatMessages" class="mf-chat-box">
                        <?php renderMessages($messages, $me); ?>
                    </div>

                    <form method="POST" action="<?= htmlspecialchars($chat_link); ?>" class="mf-chat-form">
                        <input type="hidden" name="token" value="<?= csrf_token(); ?>">

                        <?php if ($item): ?>
                            <div class="mf-chat-item-ref mb-2">
                                <i class="bi bi-tag"></i>
                                Your message will be about:
                                <strong><?= htmlspecialchars($item_type . ' - ' . $item['item_name']); ?></strong>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex gap-2">
                            <textarea
                                name="message"
                                id="messageInput"
                                class="form-control"
                                rows="2"
                                maxlength="2000"
                                placeholder="Write a message... (Enter to send, Shift+Enter for a new line)"
                                required
                            ></textarea>

                            <button type="submit" class="mf-btn-primary px-4">
                                <i class="bi bi-send"></i> Send
                            </button>
                        </div>
                    </form>

                </div>

            </main>

        </div>
    </div>
</section>

<script>
const chatBox = document.getElementById('chatMessages');
const messageInput = document.getElementById('messageInput');

// Start at the newest message
chatBox.scrollTop = chatBox.scrollHeight;
messageInput.focus();

// Enter sends, Shift+Enter makes a new line
messageInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        if (this.value.trim() !== '') {
            this.form.submit();
        }
    }
});

// Check for new messages every 5 seconds
let lastHtml = null;

setInterval(function () {
    fetch('chat.php?user=<?= $other_id; ?>&partial=1')
        .then(response => response.text())
        .then(html => {
            if (html === lastHtml) return;
            lastHtml = html;

            const atBottom = chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight < 50;
            chatBox.innerHTML = html;

            if (atBottom) {
                chatBox.scrollTop = chatBox.scrollHeight;
            }
        });
}, 5000);
</script>

<?php include "includes/footer.php"; ?>
