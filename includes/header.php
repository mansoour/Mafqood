<?php
// بدء الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تحديد المسارات الأساسية
$base_path = $base_path ?? '';
$page_title = $page_title ?? 'Mafqood';
$current_page = basename($_SERVER['PHP_SELF']);

// استدعاء قاعدة البيانات
require_once $base_path . 'config/db.php';

// بيانات المستخدم
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['role'] ?? null;

// رابط لوحة التحكم حسب الدور
$dashboard_link = '#';
if ($is_logged_in) {
    if ($user_role === 'Admin') {
        $dashboard_link = $base_path . 'admin/dashboard.php';
    } else {
        $dashboard_link = $base_path . 'users/dashboard.php';
    }
}

// جلب الإشعارات غير المقروءة
$notifications = [];
$unread_count = 0;
$unread_messages = 0;

if ($is_logged_in) {
    $stmt = $pdo->prepare("
        SELECT 
            n.notification_id,
            n.title,
            n.message,
            n.related_match_id,
            n.created_at,
            mr.lost_id,
            mr.found_id
        FROM notifications n
        LEFT JOIN match_results mr ON n.related_match_id = mr.match_id
        WHERE n.user_id = ? AND n.is_read = 0
        ORDER BY n.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();

    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    $count_stmt->execute([$user_id]);
    $unread_count = $count_stmt->fetchColumn();

    $msg_count_stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM messages
        WHERE receiver_id = ? AND is_read = 0
    ");
    $msg_count_stmt->execute([$user_id]);
    $unread_messages = $msg_count_stmt->fetchColumn();
}

function activePage($page)
{
    global $current_page;
    return $current_page === $page ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title); ?> | Mafqood</title>

 <!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base_path; ?>assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg mf-navbar py-3">
    <div class="container-fluid px-4">

        <a class="navbar-brand" href="<?= $base_path; ?>index.php">
            <img src="<?= $base_path; ?>assets/images/logo.png" alt="Mafqood" height="45">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= activePage('index.php'); ?>" href="<?= $base_path; ?>index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= activePage('about.php'); ?>" href="<?= $base_path; ?>about.php">About</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= activePage('categories.php'); ?>" href="<?= $base_path; ?>categories.php">Categories</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= activePage('add-lost-item.php'); ?>" href="<?= $base_path; ?>add-lost-item.php">Add Lost</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= activePage('add-found-item.php'); ?>" href="<?= $base_path; ?>add-found-item.php">Add Found</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-3">

            <a href="<?= $base_path; ?>search.php" class="mf-header-search-btn">
    <i class="bi bi-search"></i>
</a>

                <?php if ($is_logged_in): ?>

                    <a href="<?= $base_path; ?>inbox.php" class="btn position-relative border-0 bg-transparent" title="Messages">
                        <i class="bi bi-chat-dots fs-5 text-mf-primary"></i>

                        <?php if ($unread_messages > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?= $unread_messages; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <div class="dropdown">
                        <button class="btn position-relative border-0 bg-transparent" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-bell fs-5 text-mf-primary"></i>

                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                                    <?= $unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end shadow mf-notification-menu">
                            <li class="dropdown-header fw-bold">Unread Notifications</li>

                            <?php if (!empty($notifications)): ?>
                                <?php foreach ($notifications as $note): ?>
                                    <?php
                                    // Admins have their own pages; users/ pages only allow normal users
                                    $note_folder = $user_role === 'Admin' ? 'admin/' : 'users/';
                                    $note_link = $base_path . $note_folder . ($user_role === 'Admin' ? 'claim-requests.php' : 'my-claim-requests.php');

                                    if (!empty($note['found_id']) || !empty($note['lost_id'])) {
                                        $note_link = $base_path . $note_folder . ($user_role === 'Admin' ? 'matched-items.php' : 'my-matched-items.php');
                                    }
                                    ?>

                                    <li>
                                        <a class="dropdown-item small" href="<?= $note_link; ?>">
                                            <strong><?= htmlspecialchars($note['title']); ?></strong>
                                            <br>
                                            <span class="text-muted">
                                                <?= htmlspecialchars(mb_strimwidth($note['message'], 0, 60, '...')); ?>
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>

                                <li><hr class="dropdown-divider"></li>

                                <li>
                                    <button type="button" id="markAllNotificationsRead" class="btn btn-sm btn-light w-100">
    Mark all as read
</button>
                                </li>

                            <?php else: ?>
                                <li>
                                    <span class="dropdown-item text-muted small">No unread notifications</span>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <a href="<?= $dashboard_link; ?>" class="mf-category-btn">
                        Dashboard
                    </a>

                    <a href="<?= $base_path; ?>logout.php" class="btn btn-light border px-4">
                        Logout
                    </a>

                <?php else: ?>

                    <a href="<?= $base_path; ?>login.php" class="btn btn-light border px-4">
                        Login
                    </a>

                    <a href="<?= $base_path; ?>register.php" class="mf-btn-primary px-4">
                        Sign Up
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const markBtn = document.getElementById('markAllNotificationsRead');

    if (!markBtn) return;

    markBtn.addEventListener('click', function () {
        fetch('<?= $base_path; ?>mark-notifications-read.php', {
            method: 'POST',
            body: new URLSearchParams({ token: '<?= $is_logged_in ? csrf_token() : ''; ?>' })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const badge = document.querySelector('.notification-badge');
                    if (badge) badge.remove();

                    document.querySelectorAll('.notification-unread').forEach(item => {
                        item.classList.remove('notification-unread');
                    });

                    markBtn.innerText = 'All notifications read';
                    markBtn.disabled = true;
                }
            })
            .catch(() => {
                alert('Failed to update notifications.');
            });
    });
});
</script>