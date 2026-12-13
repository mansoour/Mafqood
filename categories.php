<?php
$page_title = "Categories";
$base_path = "";
include "includes/header.php";

$stmt = $pdo->prepare("
    SELECT 
        c.*,
        (SELECT COUNT(*) FROM lost_items WHERE category_id = c.category_id AND status IN ('Open','Matched')) AS lost_count,
        (SELECT COUNT(*) FROM found_items WHERE category_id = c.category_id AND status IN ('Open','Matched')) AS found_count
    FROM categories c
    ORDER BY c.category_id DESC
");
$stmt->execute();
$categories = $stmt->fetchAll();
?>

<section class="mf-section p-5">
    <div class="container">

        <div class="text-center mb-5">
            <h1 class="mf-page-title mb-3">Categories</h1>
            <p class="mf-page-subtitle mx-auto" style="max-width: 620px;">
                Browse lost and found item categories easily through our AI-powered organization system.
                Find what matters most to you.
            </p>
        </div>

        <ul class="nav nav-pills justify-content-center mf-category-tabs mb-5" id="categoryTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#lostCategories" type="button">
                    Lost Categories
                </button>
            </li>

            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#foundCategories" type="button">
                    Found Categories
                </button>
            </li>
        </ul>

        <div class="tab-content">

            <div class="tab-pane fade show active" id="lostCategories">
                <div class="row g-4">
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="mf-category-card h-100">
                                    <img 
                                        src="<?= htmlspecialchars($category['category_image']); ?>" 
                                        class="mf-category-image" 
                                        alt="<?= htmlspecialchars($category['category_name']); ?>"
                                    >

                                    <div class="mf-category-body">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h4><?= htmlspecialchars($category['category_name']); ?></h4>
                                            <span class="mf-category-icon">
                                                <i class="bi bi-search"></i>
                                            </span>
                                        </div>

                                        <p>
                                            <?= htmlspecialchars($category['category_description']); ?>
                                        </p>

                                        <div class="small text-muted mb-3">
                                            <?= $category['lost_count']; ?> lost items
                                        </div>

                                        <a href="lost-items.php?category_id=<?= $category['category_id']; ?>" class="mf-category-btn">
                                            View Items <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="mf-card text-center">
                                <p class="mb-0 text-muted">No categories available yet.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-pane fade" id="foundCategories">
                <div class="row g-4">
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $category): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="mf-category-card h-100">
                                    <img 
                                        src="<?= htmlspecialchars($category['category_image']); ?>" 
                                        class="mf-category-image" 
                                        alt="<?= htmlspecialchars($category['category_name']); ?>"
                                    >

                                    <div class="mf-category-body">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h4><?= htmlspecialchars($category['category_name']); ?></h4>
                                            <span class="mf-category-icon">
                                                <i class="bi bi-box-seam"></i>
                                            </span>
                                        </div>

                                        <p>
                                            <?= htmlspecialchars($category['category_description']); ?>
                                        </p>

                                        <div class="small text-muted mb-3">
                                            <?= $category['found_count']; ?> found items
                                        </div>

                                        <a href="found-items.php?category_id=<?= $category['category_id']; ?>" class="mf-category-btn">
                                            View Items <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="mf-card text-center">
                                <p class="mb-0 text-muted">No categories available yet.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>