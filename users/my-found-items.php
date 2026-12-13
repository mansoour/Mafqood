<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    $_SESSION['error'] = "You need to login as user.";
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$page_title = "My Found Items";
$base_path = "../";

$stmt = $pdo->prepare("
    SELECT 
        f.*,
        c.category_name,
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
        ) AS item_image
    FROM found_items f
    LEFT JOIN categories c ON f.category_id = c.category_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="mf-section-title mb-1">My Found Items</h1>
                        <p class="mf-page-subtitle">View and manage your found item reports</p>
                    </div>

                    <a href="../add-found-item.php" class="mf-btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Found Item
                    </a>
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

                <div class="row g-4">
    <?php if (!empty($items)): ?>
        <?php foreach ($items as $item): ?>
            <div class="col-lg-4 col-md-6">
                <div class="mf-item-card h-100">

                    <div class="position-relative">
                        <img 
                            src="../<?= htmlspecialchars($item['item_image']); ?>" 
                            class="mf-item-image"
                            onerror="this.src='../assets/images/missing.png';"
                        >

                        <span class="mf-badge mf-badge-found position-absolute top-0 end-0 m-3">
                            <?= htmlspecialchars($item['status']); ?>
                        </span>
                    </div>

                    <div class="p-4">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h4 class="mb-0">
                                <?= htmlspecialchars($item['item_name']); ?>
                            </h4>

                            <span class="mf-category-pill">
                                <?= htmlspecialchars($item['category_name'] ?? 'N/A'); ?>
                            </span>
                        </div>

                        <p class="text-muted mb-3">
                            <?= htmlspecialchars(mb_strimwidth($item['item_description'], 0, 85, '...')); ?>
                        </p>

                        <div class="mf-item-meta mb-2">
                            <i class="bi bi-geo-alt"></i>
                            <?= htmlspecialchars($item['found_city']); ?>, Saudi Arabia
                        </div>

                        <div class="mf-item-meta mb-4">
                            <i class="bi bi-calendar-event"></i>
                            Found on <?= !empty($item['found_date']) ? date('M d, Y', strtotime($item['found_date'])) : 'N/A'; ?>
                        </div>

                        <div class="d-flex gap-3 mt-auto">
                            <a href="edit-found-item.php?id=<?= $item['found_id']; ?>" class="mf-btn-outline w-50 text-center">
                                Edit
                            </a>

                            <a href="delete-found-item.php?id=<?= $item['found_id']; ?>&token=<?= csrf_token(); ?>" 
                               class="mf-btn-danger-soft w-50 text-center"
                               onclick="return confirm('Are you sure you want to delete this found item?');">
                                Delete
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="mf-table-card p-5 text-center">
                <h5 class="mb-2">No Found Items Yet</h5>
                <p class="text-muted mb-4">You have not reported any found items yet.</p>
                <a href="add-found-item.php" class="mf-btn-primary">Add Found Item</a>
            </div>
        </div>
    <?php endif; ?>
</div>

            </main>

        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>