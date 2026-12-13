<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    $_SESSION['error'] = "You need to login as user.";
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$page_title = "My Matched Items";
$base_path = "../";

$stmt = $pdo->prepare("
    SELECT 
        mr.match_id,
        mr.lost_id,
        mr.found_id,
        mr.similarity_score,
        mr.matched_features,
        mr.match_status,
        mr.matched_by,
        mr.matched_at,

        l.user_id AS lost_owner_id,
        l.item_name AS lost_name,
        l.item_color AS lost_color,
        l.item_features AS lost_features,
        l.lost_city,
        l.lost_location,

        f.user_id AS found_owner_id,
        f.item_name AS found_name,
        f.item_color AS found_color,
        f.item_features AS found_features,
        f.found_city,
        f.found_location,

        (
            SELECT image_path 
            FROM item_images 
            WHERE item_type = 'Lost' AND item_id = mr.lost_id
            ORDER BY is_primary DESC, image_id ASC 
            LIMIT 1
        ) AS lost_image,

        (
            SELECT image_path 
            FROM item_images 
            WHERE item_type = 'Found' AND item_id = mr.found_id
            ORDER BY is_primary DESC, image_id ASC 
            LIMIT 1
        ) AS found_image,

        (
            SELECT COUNT(*) 
            FROM claim_requests cr
            WHERE cr.match_id = mr.match_id
            AND cr.claimant_user_id = ?
        ) AS user_claimed

    FROM match_results mr
    LEFT JOIN lost_items l ON mr.lost_id = l.lost_id
    LEFT JOIN found_items f ON mr.found_id = f.found_id
   WHERE 
(
    l.user_id = ? 
    OR f.user_id = ?
)
AND NOT (
    l.user_id = ? 
    AND f.user_id = ?
)
    ORDER BY mr.matched_at DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-5">
                    <h1 class="mf-section-title mb-1">Matched Items</h1>
                    <p class="mf-page-subtitle">Manage your AI-detected matches and potential findings.</p>
                </div>

                <?php if (!empty($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']); ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="d-flex flex-column gap-4">

                    <?php if (!empty($matches)): ?>
                        <?php foreach ($matches as $match): ?>
<?php
$lost_img = !empty($match['lost_image']) ? "../" . $match['lost_image'] : "../assets/images/missing.png";
$found_img = !empty($match['found_image']) ? "../" . $match['found_image'] : "../assets/images/missing.png";

$user_owns_lost = ((int)$match['lost_owner_id'] === (int)$user_id);
$user_owns_found = ((int)$match['found_owner_id'] === (int)$user_id);

if (!$user_owns_lost && !$user_owns_found) {
    continue;
}

if ($user_owns_lost) {
    $target_type = "found";
    $target_id = (int)$match['found_id'];
    $title = $match['found_name'];
    $city = $match['found_city'];
    $claim_link = "claim-item.php?found_id=" . $target_id;
} else {
    $target_type = "lost";
    $target_id = (int)$match['lost_id'];
    $title = $match['lost_name'];
    $city = $match['lost_city'];
    $claim_link = "claim-item.php?lost_id=" . $target_id;
}

$details_link = "item-details.php?type=" . $target_type . "&id=" . $target_id;
?>

                            <div class="mf-table-card p-4">
                                <div class="row g-4 align-items-center">

                                    <div class="col-lg-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="position-relative">
                                                <img src="<?= htmlspecialchars($lost_img); ?>" class="mf-match-img">
                                                <span class="mf-mini-badge mf-badge-lost">Lost</span>
                                            </div>

                                            <i class="bi bi-arrow-right text-muted fs-4"></i>

                                            <div class="position-relative">
                                                <img src="<?= htmlspecialchars($found_img); ?>" class="mf-match-img">
                                                <span class="mf-mini-badge mf-badge-found">Found</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-lg-4">
                                        <h4 class="mb-1"><?= htmlspecialchars($title); ?></h4>

                                        <div class="mf-item-meta mb-3">
                                            <i class="bi bi-geo-alt"></i>
                                            <?= htmlspecialchars($city ?? 'N/A'); ?>, Saudi Arabia
                                        </div>

                                        <div class="d-flex flex-wrap gap-2">
                                            <?php if (!empty($match['lost_color'])): ?>
                                                <span class="mf-category-pill">
                                                    Color: <?= htmlspecialchars($match['lost_color']); ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if (!empty($match['found_features'])): ?>
                                                <span class="mf-category-pill">
                                                    Feature Match
                                                </span>
                                            <?php endif; ?>

                                            <span class="mf-badge <?= $match['matched_by'] === 'AI' ? 'mf-badge-found' : 'mf-badge-warning'; ?>">
                                                <?= $match['matched_by'] === 'AI' ? 'AI Verified Match' : 'Manual Review Pending'; ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="col-lg-2 text-center">
                                        <small class="text-muted fw-bold d-block">Similarity</small>
                                        <h3 class="text-mf-secondary mb-0">
                                            <?= htmlspecialchars($match['similarity_score']); ?>%
                                        </h3>
                                    </div>

                                    <div class="col-lg-3">
                                        <div class="d-flex flex-column gap-3">
<?php if ((int)$match['user_claimed'] > 0): ?>
    <button type="button" class="mf-btn-disabled" disabled>
        Claimed
    </button>
<?php else: ?>
    <a href="../<?= htmlspecialchars($claim_link); ?>" class="mf-btn-primary text-center">
        Claim Item 
    </a>
<?php endif; ?>

<a href="../<?= htmlspecialchars($details_link); ?>" class="mf-btn-outline text-center">
    Details
</a>
                                        </div>
                                    </div>

                                </div>
                            </div>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="mf-table-card p-5 text-center text-muted">
                            No matched items found yet.
                        </div>
                    <?php endif; ?>

                </div>

            </main>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>