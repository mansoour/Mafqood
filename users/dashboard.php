<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    $_SESSION['error'] = "You need to login as user.";
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$page_title = "User Dashboard";
$base_path = "../";
include "../includes/header.php";

function timeAgo($datetime)
{
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) return "Just now";
    if ($diff < 3600) return floor($diff / 60) . " mins ago";
    if ($diff < 86400) return floor($diff / 3600) . " hours ago";
    if ($diff < 172800) return "Yesterday";

    return date("M d, Y", $time);
}

$user_stmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

$total_lost_stmt = $pdo->prepare("SELECT COUNT(*) FROM lost_items WHERE user_id = ?");
$total_lost_stmt->execute([$user_id]);
$total_lost = $total_lost_stmt->fetchColumn();

$total_found_stmt = $pdo->prepare("SELECT COUNT(*) FROM found_items WHERE user_id = ?");
$total_found_stmt->execute([$user_id]);
$total_found = $total_found_stmt->fetchColumn();

$total_claims_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM claim_requests 
    WHERE claimant_user_id = ?
");
$total_claims_stmt->execute([$user_id]);
$total_claims = $total_claims_stmt->fetchColumn();

$total_updates_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM notifications 
    WHERE user_id = ? AND is_read = 0
");
$total_updates_stmt->execute([$user_id]);
$total_updates = $total_updates_stmt->fetchColumn();

$notifications_stmt = $pdo->prepare("
    SELECT title, message, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$notifications_stmt->execute([$user_id]);
$notifications = $notifications_stmt->fetchAll(PDO::FETCH_ASSOC);

$latest_stmt = $pdo->prepare("
    (
        SELECT 
            l.lost_id AS item_id,
            'lost' AS item_type,
            l.item_name,
            l.item_description,
            l.lost_city AS city,
            l.lost_location AS location_name,
            l.status,
            l.ai_confidence,
            l.created_at,
            (
                SELECT image_path 
                FROM item_images 
                WHERE item_type = 'Lost' 
                AND item_id = l.lost_id 
                ORDER BY is_primary DESC, image_id ASC 
                LIMIT 1
            ) AS image_path
        FROM lost_items l
        WHERE l.user_id = ?
    )
    UNION ALL
    (
        SELECT 
            f.found_id AS item_id,
            'found' AS item_type,
            f.item_name,
            f.item_description,
            f.found_city AS city,
            f.found_location AS location_name,
            f.status,
            f.ai_confidence,
            f.created_at,
            (
                SELECT image_path 
                FROM item_images 
                WHERE item_type = 'Found' 
                AND item_id = f.found_id 
                ORDER BY is_primary DESC, image_id ASC 
                LIMIT 1
            ) AS image_path
        FROM found_items f
        WHERE f.user_id = ?
    )
    ORDER BY created_at DESC
    LIMIT 2
");
$latest_stmt->execute([$user_id, $user_id]);
$latest_items = $latest_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-5">
                    <h1 class="mf-section-title mb-2">
                        Welcome back, <?= htmlspecialchars($user['full_name'] ?? 'User'); ?>!
                    </h1>
                    <p class="mf-page-subtitle">
                        Here is a summary of your account activity.
                    </p>
                </div>


                
                <?php if (!empty($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($_SESSION['success']); ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="row g-4 mb-5">

                    <div class="col-lg-3 col-md-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-light">
                                <i class="bi bi-search"></i>
                            </div>
                            <h3><?= number_format($total_lost); ?></h3>
                            <p>Total Lost</p>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-green">
                                <i class="bi bi-archive"></i>
                            </div>
                            <h3><?= number_format($total_found); ?></h3>
                            <p>Total Found</p>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-orange">
                                <i class="bi bi-patch-check"></i>
                            </div>
                            <h3><?= number_format($total_claims); ?></h3>
                            <p>Claims</p>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-red">
                                <i class="bi bi-bell"></i>
                            </div>
                            <h3><?= number_format($total_updates); ?></h3>
                            <p>Updates</p>
                        </div>
                    </div>

                </div>

                <div class="row g-4">

                    <div class="col-lg-4">
                        <div class="mf-table-card p-4">
                            <h3 class="mf-dashboard-heading mb-4">Recent Activity</h3>

                            <?php if (!empty($notifications)): ?>
                                <div class="mf-activity-list">
                                    <?php foreach ($notifications as $index => $note): ?>
                                        <div class="mf-activity-item mb-4">
                                            <div class="d-flex gap-3">
                                                <span class="mf-activity-dot <?= $index % 2 == 0 ? 'bg-warning' : 'bg-info'; ?>"></span>
                                                <div>
                                                    <strong class="d-block">
                                                        <?= htmlspecialchars($note['title']); ?>
                                                    </strong>
                                                    <small class="text-muted">
                                                        <?= htmlspecialchars($note['message']); ?>
                                                    </small>
                                                    <small class="d-block text-muted">
                                                        <?= timeAgo($note['created_at']); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">No recent notifications.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h3 class="mf-dashboard-heading mb-0">Your Latest Items</h3>
                        </div>

                        <div class="row g-4">
                            <?php if (!empty($latest_items)): ?>
                                <?php foreach ($latest_items as $item): ?>
                                    <?php
                                    $image = !empty($item['image_path']) ? "../" . $item['image_path'] : "../assets/images/missing.png";
                                    $badge_class = $item['item_type'] === 'lost' ? 'mf-badge-lost' : 'mf-badge-found';
                                    $details_link = "item-details.php?type=" . $item['item_type'] . "&id=" . $item['item_id'];
                                    ?>
                                    <div class="col-md-6">
                                        <div class="mf-item-card h-100">
                                            <div class="position-relative">
                                                <img src="<?= htmlspecialchars($image); ?>" class="mf-item-image" alt="Item Image">

                                                <span class="mf-badge <?= $badge_class; ?> position-absolute top-0 start-0 m-3">
                                                    <?= strtoupper($item['item_type']); ?>
                                                </span>

                                                <?php if (!empty($item['ai_confidence'])): ?>
                                                    <span class="mf-badge mf-badge-ai position-absolute top-0 end-0 m-3">
                                                        AI Matched
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="p-4">
                                                <h4 class="mb-2">
                                                    <?= htmlspecialchars($item['item_name']); ?>
                                                </h4>

                                                <p class="text-muted mb-3">
                                                    <?= htmlspecialchars(substr($item['item_description'], 0, 90)); ?>...
                                                </p>

                                                <?php if (!empty($item['ai_confidence'])): ?>
                                                    <p class="text-muted small mb-3">
                                                        AI Confidence: <?= htmlspecialchars($item['ai_confidence']); ?>%
                                                    </p>
                                                <?php endif; ?>

                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-mf-secondary fw-bold">
                                                        <i class="bi bi-geo-alt"></i>
                                                        <?= htmlspecialchars($item['city']); ?>
                                                    </span>

                                                    <a href="../<?= htmlspecialchars($details_link); ?>" class="mf-btn-primary btn-sm">
                                                        View Details
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12">
                                    <div class="mf-table-card p-4 text-center text-muted">
                                        No items posted yet.
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

            </main>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>