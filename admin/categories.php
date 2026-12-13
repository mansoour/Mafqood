<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Categories Management";
$base_path = "../";

$stmt = $pdo->query("
    SELECT 
        c.*,
        (
            (SELECT COUNT(*) FROM lost_items WHERE category_id = c.category_id)
            +
            (SELECT COUNT(*) FROM found_items WHERE category_id = c.category_id)
        ) AS active_items
    FROM categories c
    ORDER BY c.category_id DESC
");
$categories = $stmt->fetchAll();

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="mf-section-title mb-1">Categories Management</h1>
                        <p class="mf-page-subtitle">
                            View, add, edit, and delete item categories
                        </p>
                    </div>

                    <a href="add-category.php" class="mf-btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Category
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

                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="mf-admin-category-card h-100">

                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <img 
                                            src="../<?= htmlspecialchars($category['category_image']); ?>" 
                                            alt="<?= htmlspecialchars($category['category_name']); ?>" 
                                            class="mf-admin-category-image"
                                            onerror="this.src='../assets/images/missing.png';"
                                        >

                                        <div class="d-flex gap-2">
                                            <a href="edit-category.php?id=<?= $category['category_id']; ?>" class="mf-action-btn edit">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>

                                            <a href="delete-category.php?id=<?= $category['category_id']; ?>&token=<?= csrf_token(); ?>" 
                                               class="mf-action-btn delete"
                                               onclick="return confirm('Are you sure you want to delete this category?');">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                        </div>
                                    </div>

                                    <h3><?= htmlspecialchars($category['category_name']); ?></h3>

                                    <p>
                                        <?= htmlspecialchars($category['category_description']); ?>
                                    </p>

                                    <div class="mf-category-count">
                                        Active Items: <?= number_format($category['active_items']); ?>
                                    </div>

                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>

                        <div class="col-12">
                            <div class="mf-card text-center">
                                <p class="mb-0 text-muted">No categories found.</p>
                            </div>
                        </div>

                    <?php endif; ?>

                </div>

            </main>

        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>