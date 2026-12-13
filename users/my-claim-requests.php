<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    $_SESSION['error'] = "You need to login as user.";
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$page_title = "Claim Requests";
$base_path = "../";

function e($value)
{
    return htmlspecialchars($value ?? 'N/A', ENT_QUOTES, 'UTF-8');
}

function claimStatusClass($status)
{
    return match ($status) {
        'Approved' => 'mf-badge-found',
        'Rejected' => 'mf-badge-lost',
        default => 'mf-badge-warning'
    };
}

function getClaimItemData($claim)
{
    $is_lost = strtolower($claim['item_type']) === 'lost';

    return [
        'is_lost' => $is_lost,
        'type_label' => ucfirst($claim['item_type']),
        'item_name' => $is_lost ? $claim['lost_item_name'] : $claim['found_item_name'],
        'city' => $is_lost ? $claim['lost_city'] : $claim['found_city'],
        'item_id' => $is_lost ? $claim['lost_id'] : $claim['found_id'],
        'details_link' => $is_lost
            ? "item-details.php?type=lost&id=" . (int)$claim['lost_id']
            : "item-details.php?type=found&id=" . (int)$claim['found_id']
    ];
}

$base_select = "
    SELECT 
        cr.*,

        li.item_name AS lost_item_name,
        li.item_description AS lost_description,
        li.user_id AS lost_owner_id,
        li.lost_city,
        li.lost_date,

        fi.item_name AS found_item_name,
        fi.item_description AS found_description,
        fi.user_id AS found_owner_id,
        fi.found_city,
        fi.found_date,

        claimant.full_name AS claimant_name,
        claimant.email AS claimant_email,
        claimant.phone AS claimant_phone,

        receiver.user_id AS receiver_user_id,
        receiver.full_name AS receiver_name,
        receiver.email AS receiver_email,
        receiver.phone AS receiver_phone,

        COALESCE(
            CASE 
                WHEN cr.item_type = 'lost' THEN (
                    SELECT image_path 
                    FROM item_images 
                    WHERE item_type = 'Lost' 
                    AND item_id = cr.lost_id
                    ORDER BY is_primary DESC, image_id ASC
                    LIMIT 1
                )
                WHEN cr.item_type = 'found' THEN (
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
    LEFT JOIN lost_items li ON cr.lost_id = li.lost_id
    LEFT JOIN found_items fi ON cr.found_id = fi.found_id
    LEFT JOIN users claimant ON cr.claimant_user_id = claimant.user_id
    LEFT JOIN users receiver ON receiver.user_id = 
        CASE 
            WHEN cr.item_type = 'lost' THEN li.user_id
            WHEN cr.item_type = 'found' THEN fi.user_id
        END
";

$my_stmt = $pdo->prepare("
    $base_select
    WHERE cr.claimant_user_id = ?
    ORDER BY cr.created_at DESC
");
$my_stmt->execute([$user_id]);
$my_claims = $my_stmt->fetchAll(PDO::FETCH_ASSOC);

$received_stmt = $pdo->prepare("
    $base_select
    WHERE 
        (
            CASE 
                WHEN cr.item_type = 'lost' THEN li.user_id
                WHEN cr.item_type = 'found' THEN fi.user_id
            END
        ) = ?
        AND cr.claimant_user_id != ?
    ORDER BY cr.created_at DESC
");
$received_stmt->execute([$user_id, $user_id]);
$received_claims = $received_stmt->fetchAll(PDO::FETCH_ASSOC);

$new_received = 0;
foreach ($received_claims as $claim) {
    if ($claim['claim_status'] === 'Pending') {
        $new_received++;
    }
}

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-5">
                    <h1 class="mf-section-title mb-1">Claim Requests</h1>
                    <p class="mf-page-subtitle">Manage your submitted and received claim requests</p>
                </div>

                <?php if (!empty($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= e($_SESSION['success']); ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= e($_SESSION['error']); ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <ul class="nav mf-tabs mb-4" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#myClaims" type="button">
                            My Claim Requests
                        </button>
                    </li>

                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#receivedClaims" type="button">
                            Received Claim Requests
                            <?php if ($new_received > 0): ?>
                                <span class="mf-badge mf-badge-found ms-2"><?= (int)$new_received; ?></span>
                            <?php endif; ?>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">

                    <div class="tab-pane fade show active" id="myClaims">
                        <div class="row g-4 mb-5">

                            <?php if (!empty($my_claims)): ?>
                                <?php foreach ($my_claims as $claim): ?>
                                    <?php $item = getClaimItemData($claim); ?>

                                    <div class="col-lg-4 col-md-6">
                                        <div class="mf-item-card h-100 p-4">

                                            <img 
                                                src="../<?= e($claim['item_image']); ?>" 
                                                class="mf-item-image mb-3"
                                                onerror="this.src='../assets/images/missing.png';"
                                            >

                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <span class="mf-badge <?= $item['is_lost'] ? 'mf-badge-lost' : 'mf-badge-found'; ?>">
                                                    <?= e($item['type_label']); ?> Claim
                                                </span>

                                                <span class="mf-badge <?= claimStatusClass($claim['claim_status']); ?>">
                                                    <?= e($claim['claim_status']); ?>
                                                </span>
                                            </div>

                                            <h4><?= e($item['item_name']); ?></h4>

                                            <div class="bg-light rounded-4 p-3 mb-3">
                                                <small>"<?= e($claim['claim_message']); ?>"</small>
                                            </div>

                                            <?php if ($claim['claim_status'] === 'Approved'): ?>
                                                <div class="row g-3 mb-3">
                                                    <div class="col-12">
                                                        <div class="bg-light rounded-4 p-3">
                                                            <span class="mf-badge mf-badge-found mb-2">Your Information</span>
                                                            <small class="d-block"><strong>Name:</strong> <?= e($claim['claimant_name']); ?></small>
                                                            <small class="d-block"><strong>Email:</strong> <?= e($claim['claimant_email']); ?></small>
                                                            <small class="d-block"><strong>Phone:</strong> <?= e($claim['claimant_phone']); ?></small>
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <div class="bg-light rounded-4 p-3">
                                                            <span class="mf-badge mf-badge-found mb-2">Item Owner Information</span>
                                                            <small class="d-block"><strong>Name:</strong> <?= e($claim['receiver_name']); ?></small>
                                                            <small class="d-block"><strong>Email:</strong> <?= e($claim['receiver_email']); ?></small>
                                                            <small class="d-block"><strong>Phone:</strong> <?= e($claim['receiver_phone']); ?></small>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <div class="mf-item-meta mb-2">
                                                <i class="bi bi-geo-alt"></i>
                                                <?= e($item['city']); ?>, Saudi Arabia
                                            </div>

                                            <div class="mf-item-meta mb-4">
                                                <i class="bi bi-calendar-event"></i>
                                                Claimed on <?= date('M d, Y', strtotime($claim['created_at'])); ?>
                                            </div>

                                            <a href="../<?= e($item['details_link']); ?>" class="mf-btn-outline w-100 text-center">
                                                View Details <i class="bi bi-arrow-right"></i>
                                            </a>

                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12">
                                    <div class="mf-table-card p-5 text-center text-muted">
                                        No submitted claim requests yet.
                                    </div>
                                </div>
                            <?php endif; ?>

                        </div>
                    </div>

                    <div class="tab-pane fade" id="receivedClaims">

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h3 class="mf-dashboard-heading mb-1">Incoming Claims</h3>
                                <p class="mf-page-subtitle mb-0">Verify ownership requests for items you posted</p>
                            </div>

                            <?php if ($new_received > 0): ?>
                                <span class="mf-badge mf-badge-found"><?= (int)$new_received; ?> New</span>
                            <?php endif; ?>
                        </div>

                        <div class="row g-4">

                            <?php if (!empty($received_claims)): ?>
                                <?php foreach ($received_claims as $claim): ?>
                                    <?php $item = getClaimItemData($claim); ?>

                                    <div class="col-lg-6">
                                        <div class="mf-table-card p-4 h-100 d-flex flex-column">

                                            <div class="row g-4 align-items-start flex-grow-1">

                                                <div class="col-md-4">
                                                    <img 
                                                        src="../<?= e($claim['item_image']); ?>" 
                                                        class="mf-item-image"
                                                        onerror="this.src='../assets/images/missing.png';"
                                                    >
                                                </div>

                                                <div class="col-md-8">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <h4 class="mb-0"><?= e($item['item_name']); ?></h4>

                                                        <span class="mf-badge <?= claimStatusClass($claim['claim_status']); ?>">
                                                            <?= e($claim['claim_status']); ?>
                                                        </span>
                                                    </div>

                                                    <span class="mf-badge <?= $item['is_lost'] ? 'mf-badge-lost' : 'mf-badge-found'; ?> mb-2">
                                                        <?= e($item['type_label']); ?> Claim
                                                    </span>

                                                    <p class="text-mf-secondary fw-bold mb-1">
                                                        Claimed by <?= e($claim['claimant_name']); ?>
                                                    </p>

                                                    <small class="text-muted d-block mb-3">
                                                        <?= e($item['city']); ?>, Saudi Arabia
                                                    </small>

                                                    <div class="bg-light rounded-4 p-3 mb-3">
                                                        <small>"<?= e($claim['claim_message']); ?>"</small>
                                                    </div>

                                                    <?php if ($claim['claim_status'] === 'Approved'): ?>
                                                        <div class="row g-3">
                                                            <div class="col-md-6">
                                                                <div class="bg-light rounded-4 p-3">
                                                                    <span class="mf-badge mf-badge-found mb-2">Claimant Information</span>
                                                                    <small class="d-block"><strong>Name:</strong> <?= e($claim['claimant_name']); ?></small>
                                                                    <small class="d-block"><strong>Email:</strong> <?= e($claim['claimant_email']); ?></small>
                                                                    <small class="d-block"><strong>Phone:</strong> <?= e($claim['claimant_phone']); ?></small>
                                                                </div>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <div class="bg-light rounded-4 p-3">
                                                                    <span class="mf-badge mf-badge-found mb-2">Your Information</span>
                                                                    <small class="d-block"><strong>Name:</strong> <?= e($claim['receiver_name']); ?></small>
                                                                    <small class="d-block"><strong>Email:</strong> <?= e($claim['receiver_email']); ?></small>
                                                                    <small class="d-block"><strong>Phone:</strong> <?= e($claim['receiver_phone']); ?></small>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>

                                            </div>

                                            <div class="mf-card-footer-actions mt-4 pt-3">
                                                <?php if ($claim['claim_status'] === 'Pending'): ?>
                                                    <div class="d-flex justify-content-end gap-2">
                                                        <a href="update-claim-request.php?id=<?= (int)$claim['claim_id']; ?>&status=Approved&token=<?= csrf_token(); ?>"
                                                           class="mf-btn-primary btn-sm"
                                                           onclick="return confirm('Approve this claim request?');">
                                                            Approve
                                                        </a>

                                                        <a href="update-claim-request.php?id=<?= (int)$claim['claim_id']; ?>&status=Rejected&token=<?= csrf_token(); ?>"
                                                           class="mf-btn-danger-soft btn-sm"
                                                           onclick="return confirm('Reject this claim request?');">
                                                            Reject
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="d-flex justify-content-end">
                                                        <a href="../<?= e($item['details_link']); ?>" class="mf-btn-outline btn-sm me-2">
                                                            View Item
                                                        </a>

                                                        <span class="mf-badge <?= claimStatusClass($claim['claim_status']); ?>">
                                                            <?= e($claim['claim_status']); ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12">
                                    <div class="mf-table-card p-5 text-center text-muted">
                                        No received claim requests yet.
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