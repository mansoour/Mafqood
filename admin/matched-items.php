<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Matched Items";
$base_path = "../";

$stmt = $pdo->query("
    SELECT 
        mr.*,

        l.lost_id,
        l.item_name AS lost_name,
        l.created_at AS lost_created_at,

        f.found_id,
        f.item_name AS found_name,
        f.created_at AS found_created_at,

        COALESCE(
            (
                SELECT image_path 
                FROM item_images 
                WHERE item_type = 'Lost'
                AND item_id = l.lost_id
                ORDER BY is_primary DESC, image_id ASC
                LIMIT 1
            ),
            'assets/images/missing.png'
        ) AS lost_image,

        COALESCE(
            (
                SELECT image_path 
                FROM item_images 
                WHERE item_type = 'Found'
                AND item_id = f.found_id
                ORDER BY is_primary DESC, image_id ASC
                LIMIT 1
            ),
            'assets/images/missing.png'
        ) AS found_image

    FROM match_results mr
    LEFT JOIN lost_items l ON mr.lost_id = l.lost_id
    LEFT JOIN found_items f ON mr.found_id = f.found_id
    ORDER BY mr.matched_at DESC
");

$matches = $stmt->fetchAll();

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-4">
                    <h1 class="mf-section-title mb-1">Matched Items</h1>
                    <p class="mf-page-subtitle">
                        View AI and system-generated matches for lost and found items
                    </p>
                </div>

                <div class="mf-table-card">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Lost Item</th>
                                    <th>Found Item</th>
                                    <th>Similarity</th>
                                    <th>Matched Features</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($matches)): ?>
                                    <?php foreach ($matches as $match): ?>
                                        <?php
                                        if (strtotime($match['found_created_at']) >= strtotime($match['lost_created_at'])) {
                                            $view_link = "../item-details.php?type=found&id=" . $match['found_id'];
                                        } else {
                                            $view_link = "../item-details.php?type=lost&id=" . $match['lost_id'];
                                        }
                                        ?>

                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img 
                                                        src="../<?= htmlspecialchars($match['lost_image']); ?>" 
                                                        class="mf-table-image"
                                                        onerror="this.src='../assets/images/missing.png';"
                                                    >
                                                    <strong><?= htmlspecialchars($match['lost_name']); ?></strong>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img 
                                                        src="../<?= htmlspecialchars($match['found_image']); ?>" 
                                                        class="mf-table-image"
                                                        onerror="this.src='../assets/images/missing.png';"
                                                    >
                                                    <strong><?= htmlspecialchars($match['found_name']); ?></strong>
                                                </div>
                                            </td>

                                            <td>
                                                <strong class="text-mf-secondary">
                                                    <?= number_format($match['similarity_score'], 0); ?>%
                                                </strong>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(mb_strimwidth($match['matched_features'], 0, 70, '...')); ?>
                                            </td>

                                            <td>
                                                <span class="mf-badge mf-badge-ai">
                                                    <?= htmlspecialchars($match['match_status']); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= date('Y-m-d', strtotime($match['matched_at'])); ?>
                                            </td>

                                            <td>
                                                <a href="<?= $view_link; ?>" class="mf-view-link fw-bold">
                                                    View Details
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            No matched items found.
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