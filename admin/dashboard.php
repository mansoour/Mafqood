<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Admin Dashboard";
$base_path = "../";
include "../includes/header.php";

$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'User'")->fetchColumn();
$total_categories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$total_lost = $pdo->query("SELECT COUNT(*) FROM lost_items")->fetchColumn();
$total_found = $pdo->query("SELECT COUNT(*) FROM found_items")->fetchColumn();
$total_matches = $pdo->query("SELECT COUNT(*) FROM match_results")->fetchColumn();
$total_claims = $pdo->query("SELECT COUNT(*) FROM claim_requests")->fetchColumn();

$recent_users = $pdo->query("
    SELECT full_name AS entity, 'User' AS type, 'Verified' AS status, created_at AS date_value
    FROM users
    ORDER BY created_at DESC
    LIMIT 2
")->fetchAll();

$recent_lost = $pdo->query("
    SELECT item_name AS entity, 'Lost Item' AS type, status, created_at AS date_value
    FROM lost_items
    ORDER BY created_at DESC
    LIMIT 2
")->fetchAll();

$recent_found = $pdo->query("
    SELECT item_name AS entity, 'Found Item' AS type, status, created_at AS date_value
    FROM found_items
    ORDER BY created_at DESC
    LIMIT 2
")->fetchAll();

$recent_claims = $pdo->query("
    SELECT 
        CONCAT('Claim #', claim_id) AS entity,
        'Claim' AS type,
        claim_status AS status,
        created_at AS date_value
    FROM claim_requests
    ORDER BY created_at DESC
    LIMIT 2
")->fetchAll();

$activities = array_merge($recent_users, $recent_lost, $recent_found, $recent_claims);

usort($activities, function ($a, $b) {
    return strtotime($b['date_value']) - strtotime($a['date_value']);
});

$activities = array_slice($activities, 0, 6);

function timeAgo($datetime)
{
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) {
        return "Just now";
    } elseif ($diff < 3600) {
        return floor($diff / 60) . " mins ago";
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . " hours ago";
    } else {
        return date("M d, Y", $time);
    }
}

function statusBadgeClass($type)
{
    if ($type === 'User') return 'mf-badge-ai';
    if ($type === 'Lost Item') return 'mf-badge-lost';
    if ($type === 'Found Item') return 'mf-badge-found';
    return 'mf-badge-ai';
}
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-5">
                    <h1 class="mf-section-title mb-2">Admin Dashboard</h1>
                    <p class="mf-page-subtitle">
                        System overview and management summary. Monitor the pulse of the lost and found ecosystem.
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

                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-blue">
                                <i class="bi bi-people"></i>
                            </div>
                            <h3><?= number_format($total_users); ?></h3>
                            <p>Total Users</p>
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-orange">
                                <i class="bi bi-diagram-3"></i>
                            </div>
                            <h3><?= number_format($total_categories); ?></h3>
                            <p>Categories</p>
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-light">
                                <i class="bi bi-search"></i>
                            </div>
                            <h3><?= number_format($total_lost); ?></h3>
                            <p>Lost Items</p>
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-green">
                                <i class="bi bi-archive"></i>
                            </div>
                            <h3><?= number_format($total_found); ?></h3>
                            <p>Found Items</p>
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="mf-admin-stat-card mf-stat-highlight">
                            <div class="mf-stat-icon mf-icon-blue">
                                <i class="bi bi-stars"></i>
                            </div>
                            <h3><?= number_format($total_matches); ?></h3>
                            <p>Matches</p>
                        </div>
                    </div>

                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="mf-admin-stat-card">
                            <div class="mf-stat-icon mf-icon-orange">
                                <i class="bi bi-clipboard-check"></i>
                            </div>
                            <h3><?= number_format($total_claims); ?></h3>
                            <p>Claims</p>
                        </div>
                    </div>

                </div>

                <div class="row g-4">

                    <div class="col-lg-8">
                        <h3 class="mf-dashboard-heading mb-4">Recent Activity</h3>

                        <div class="mf-table-card">
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Entity</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($activities)): ?>
                                            <?php foreach ($activities as $activity): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= htmlspecialchars($activity['entity']); ?></strong>
                                                        <small class="d-block text-muted">New system activity</small>
                                                    </td>

                                                    <td>
                                                        <span class="mf-badge <?= statusBadgeClass($activity['type']); ?>">
                                                            <?= htmlspecialchars($activity['type']); ?>
                                                        </span>
                                                    </td>

                                                    <td>
                                                        <span class="fw-bold text-mf-secondary">
                                                            <?= htmlspecialchars($activity['status']); ?>
                                                        </span>
                                                    </td>

                                                    <td class="text-muted">
                                                        <?= timeAgo($activity['date_value']); ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">
                                                    No recent activity available.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <h3 class="mf-dashboard-heading mb-4">Quick Actions</h3>

                        <div class="mf-quick-actions-card">
                            <a href="add-category.php" class="mf-quick-action">
                                <span><i class="bi bi-plus-circle"></i> Add Category</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>

                            <a href="add-user.php" class="mf-quick-action">
                                <span><i class="bi bi-person-plus"></i> Add User</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>

                            <a href="lost-items.php" class="mf-quick-action">
                                <span><i class="bi bi-card-list"></i> View Lost Items</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>

                            <a href="found-items.php" class="mf-quick-action">
                                <span><i class="bi bi-card-list"></i> View Found Items</span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                </div>

            </main>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>