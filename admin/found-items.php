<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Found Items";
$base_path = "../";

$stmt = $pdo->query("
    SELECT 
        f.*,
        c.category_name,
        u.full_name,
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
    LEFT JOIN users u ON f.user_id = u.user_id
    ORDER BY f.created_at DESC
");
$items = $stmt->fetchAll();

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="mf-section-title mb-1">Found Items</h1>
                        <p class="mf-page-subtitle">View and manage all found item reports in the system</p>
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

                <div class="mf-table-card">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Location</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Posted By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($items)): ?>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td>
                                                <img 
                                                    src="../<?= htmlspecialchars($item['item_image']); ?>" 
                                                    class="mf-table-image"
                                                    onerror="this.src='../assets/images/missing.png';"
                                                >
                                            </td>

                                            <td>
                                                <strong><?= htmlspecialchars($item['item_name']); ?></strong>
                                                <small class="d-block text-muted">
                                                    <?= htmlspecialchars(mb_strimwidth($item['item_description'], 0, 45, '...')); ?>
                                                </small>
                                            </td>

                                            <td><?= htmlspecialchars($item['category_name']); ?></td>

                                            <td>
                                                <?= htmlspecialchars($item['found_city']); ?>,<br>
                                                <small class="text-muted"><?= htmlspecialchars($item['found_location']); ?></small>
                                            </td>

                                            <td>
                                                <?= !empty($item['found_date']) ? date('M d, Y', strtotime($item['found_date'])) : 'N/A'; ?>
                                            </td>

                                            <td>
                                                <span class="mf-badge mf-badge-found">
                                                    <?= htmlspecialchars($item['status']); ?>
                                                </span>
                                            </td>

                                            <td><?= htmlspecialchars($item['full_name']); ?></td>

                                            <td>
                                                <a href="../item-details.php?type=found&id=<?= $item['found_id']; ?>" class="mf-action-btn view">
                                                    <i class="bi bi-eye"></i>
                                                </a>

                                                <a href="edit-found-item.php?id=<?= $item['found_id']; ?>" class="mf-action-btn edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <a href="delete-found-item.php?id=<?= $item['found_id']; ?>&token=<?= csrf_token(); ?>" 
                                                   class="mf-action-btn delete"
                                                   onclick="return confirm('Are you sure you want to delete this found item?');">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            No found items available.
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