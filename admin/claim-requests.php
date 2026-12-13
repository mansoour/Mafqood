<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Claim Requests";
$base_path = "../";

$stmt = $pdo->query("
    SELECT 
        cr.*,
        claimant.full_name AS claimant_name,
        claimant.email AS claimant_email,
        reviewer.full_name AS reviewer_name,

        li.item_name AS lost_item_name,
        li.user_id AS lost_owner_id,
        lost_owner.full_name AS lost_owner_name,

        fi.item_name AS found_item_name,
        fi.user_id AS found_owner_id,
        found_owner.full_name AS found_owner_name,

        COALESCE(
            CASE 
                WHEN cr.item_type = 'Lost' THEN (
                    SELECT image_path 
                    FROM item_images 
                    WHERE item_type = 'Lost' 
                    AND item_id = cr.lost_id 
                    ORDER BY is_primary DESC, image_id ASC 
                    LIMIT 1
                )
                WHEN cr.item_type = 'Found' THEN (
                    SELECT image_path 
                    FROM item_images 
                    WHERE item_type = 'Found' 
                    AND item_id = cr.found_id 
                    ORDER BY is_primary DESC, image_id ASC 
                    LIMIT 1
                )
            END,
            'assets/images/missing.png'
        ) AS item_image

    FROM claim_requests cr
    LEFT JOIN users claimant ON cr.claimant_user_id = claimant.user_id
    LEFT JOIN users reviewer ON cr.reviewed_by = reviewer.user_id

    LEFT JOIN lost_items li ON cr.lost_id = li.lost_id
    LEFT JOIN users lost_owner ON li.user_id = lost_owner.user_id

    LEFT JOIN found_items fi ON cr.found_id = fi.found_id
    LEFT JOIN users found_owner ON fi.user_id = found_owner.user_id

    ORDER BY cr.created_at DESC
");

$claims = $stmt->fetchAll();

include "../includes/header.php";

function claimStatusClass($status)
{
    if ($status === 'Approved') {
        return 'mf-badge-found';
    }

    if ($status === 'Rejected') {
        return 'mf-badge-lost';
    }

    return 'mf-badge-warning';
}
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-4">
                    <h1 class="mf-section-title mb-1">Claim Requests</h1>
                    <p class="mf-page-subtitle">
                        View all claim requests submitted in the system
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

                <div class="mf-table-card">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Claimant User</th>
                                    <th>Image</th>
                                    <th>Claim Type</th>
                                    <th>Item Name</th>
                                    <th>Item Owner</th>
                                    <th>Claim Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($claims)): ?>
                                    <?php foreach ($claims as $claim): ?>

                                        <?php
                                        $is_lost = $claim['item_type'] === 'Lost';

                                        $item_name = $is_lost ? $claim['lost_item_name'] : $claim['found_item_name'];
                                        $owner_name = $is_lost ? $claim['lost_owner_name'] : $claim['found_owner_name'];

                                        $details_link = $is_lost
                                            ? "../item-details.php?type=lost&id=" . $claim['lost_id']
                                            : "../item-details.php?type=found&id=" . $claim['found_id'];
                                        ?>

                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="mf-user-avatar-sm">
                                                        <?= strtoupper(substr($claim['claimant_name'], 0, 1)); ?>
                                                    </span>

                                                    <div>
                                                        <strong><?= htmlspecialchars($claim['claimant_name']); ?></strong>
                                                        <small class="d-block text-muted">
                                                            <?= htmlspecialchars($claim['claimant_email']); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>

                                            <td>
                                                <img 
                                                    src="../<?= htmlspecialchars($claim['item_image']); ?>" 
                                                    class="mf-table-image"
                                                    alt="Claim Item"
                                                    onerror="this.src='../assets/images/missing.png';"
                                                >
                                            </td>

                                            <td>
                                                <span class="mf-badge <?= $is_lost ? 'mf-badge-lost' : 'mf-badge-found'; ?>">
                                                    <?= htmlspecialchars($claim['item_type']); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <strong><?= htmlspecialchars($item_name); ?></strong>
                                                <small class="d-block text-muted">
                                                    <?= htmlspecialchars(mb_strimwidth($claim['claim_message'], 0, 45, '...')); ?>
                                                </small>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($owner_name); ?>
                                            </td>

                                            <td>
                                                <?= date('M d, Y', strtotime($claim['created_at'])); ?>
                                            </td>

                                            <td>
                                                <span class="mf-badge <?= claimStatusClass($claim['claim_status']); ?>">
                                                    <?= htmlspecialchars($claim['claim_status']); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <a href="<?= $details_link; ?>" class="mf-view-link">
                                                    View Item <i class="bi bi-arrow-right"></i>
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            No claim requests found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>

                        </table>
                    </div>
                </div>

            </main>

        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>