<?php
$page_title = "Home";
$base_path = "";
include "includes/header.php";




$hero_stmt = $pdo->query("
    (
        SELECT 
            lost_id AS item_id,
            'lost' AS item_type,
            item_name,
            item_description,
            lost_city AS city,
            created_at,
            (
                SELECT image_path 
                FROM item_images 
                WHERE item_type = 'Lost' 
                AND item_id = lost_items.lost_id
                ORDER BY is_primary DESC, image_id ASC
                LIMIT 1
            ) AS image_path
        FROM lost_items
    )
    UNION ALL
    (
        SELECT 
            found_id AS item_id,
            'found' AS item_type,
            item_name,
            item_description,
            found_city AS city,
            created_at,
            (
                SELECT image_path 
                FROM item_images 
                WHERE item_type = 'Found' 
                AND item_id = found_items.found_id
                ORDER BY is_primary DESC, image_id ASC
                LIMIT 1
            ) AS image_path
        FROM found_items
    )
    ORDER BY created_at DESC
    LIMIT 1
");

$hero_item = $hero_stmt->fetch(PDO::FETCH_ASSOC);

$hero_image = !empty($hero_item['image_path'])
    ? $hero_item['image_path']
    : "assets/images/missing.png";

$hero_type = $hero_item['item_type'] ?? 'lost';
$hero_name = $hero_item['item_name'] ?? 'Lost Item';
$hero_city = $hero_item['city'] ?? 'Saudi Arabia';

$hero_badge = $hero_type === 'lost'
    ? 'LATEST LOST ITEM'
    : 'LATEST FOUND ITEM';

$hero_title = $hero_type === 'lost'
    ? "Someone is looking for<br>" . htmlspecialchars($hero_name)
    : "Someone found<br>" . htmlspecialchars($hero_name);

$hero_text = !empty($hero_item['item_description'])
    ? mb_strimwidth($hero_item['item_description'], 0, 170, '...')
    : "The most advanced platform in Saudi Arabia to reunite people with their lost belongings using AI matching.";

$hero_overlay_text = $hero_type === 'lost'
    ? "Searching in " . htmlspecialchars($hero_city) . "..."
    : "Found in " . htmlspecialchars($hero_city) . "...";
?>

<section class="mf-section mf-hero-section">
    <div class="container">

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

        <div class="row align-items-center g-5">

            <div class="col-lg-6">
                <span class="mf-badge mf-badge-ai mb-4">
                    <i class="bi bi-stars me-1"></i> AI-POWERED PRECISION
                </span>

                <h1 class="mf-hero-title mb-4">
                    AI-Powered Lost <br>
                    and Found <br>
                    System
                </h1>

                <p class="mf-page-subtitle mf-hero-text mb-4">
                    The most advanced platform in Saudi Arabia to reunite
                    people with their lost belongings using sophisticated
                    image recognition and smart matching.
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <a href="add-lost-item.php" class="mf-btn-primary">
                        <i class="bi bi-search me-2"></i> Report Lost Item
                    </a>

                    <a href="add-found-item.php" class="mf-btn-outline">
                        <i class="bi bi-plus-circle me-2"></i> Report Found Item
                    </a>
                </div>
            </div>

           <div class="col-lg-6">
    <div class="mf-hero-image-box">
        <img src="<?= htmlspecialchars($hero_image); ?>" alt="<?= htmlspecialchars($hero_name); ?>" class="mf-hero-image">

        <div class="mf-hero-overlay">
            <div class="small fw-bold mb-2">
                <span class="mf-dot"></span> AI MATCHING ACTIVE
            </div>
            <h5 class="mb-0"><?= $hero_overlay_text; ?></h5>
        </div>
    </div>
</div>

        </div>
    </div>
</section>



<section class="mf-section mf-section-light p-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="mf-section-title">Why Choose Mafqood?</h2>
            <p class="mf-page-subtitle">
                Leveraging next-generation technology to bring safety and reliability back to the community.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="mf-feature-card h-100">
                    <div class="mf-feature-icon mf-icon-blue">
                        <i class="bi bi-lightbulb"></i>
                    </div>
                    <h4>AI Smart Matching</h4>
                    <p>
                        Our neural network analyzes images to find visual similarities between lost and found items automatically, even with poor lighting or different angles.
                    </p>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="mf-feature-card h-100">
                    <div class="mf-feature-icon mf-icon-orange">
                        <i class="bi bi-lightning-charge"></i>
                    </div>
                    <h4>Fast Reporting</h4>
                    <p>
                        Report an item in under 60 seconds with our optimized mobile workflow.
                    </p>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="mf-feature-card h-100">
                    <div class="mf-feature-icon mf-icon-light">
                        <i class="bi bi-hand-index-thumb"></i>
                    </div>
                    <h4>Easy to Use</h4>
                    <p>
                        Designed with Arabic-first accessibility for users of all ages.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$found_stmt = $pdo->prepare("
    SELECT 
        f.found_id,
        f.item_name,
        f.found_city,
        f.found_location,
        f.found_date,
        COALESCE(
            (SELECT image_path 
             FROM item_images 
             WHERE item_type = 'Found' 
             AND item_id = f.found_id 
             ORDER BY is_primary DESC, image_id ASC 
             LIMIT 1),
            'assets/images/missing.png'
        ) AS item_image
    FROM found_items f
    WHERE f.status IN ('Open', 'Matched')
    ORDER BY f.created_at DESC
    LIMIT 3
");
$found_stmt->execute();
$latest_found_items = $found_stmt->fetchAll();
?>

<section class="mf-section p-5">
    <div class="container">

        <div class="d-flex justify-content-between align-items-end mb-5">
            <div>
                <h2 class="mf-section-title mb-2">Latest Found Items</h2>
                <p class="mf-page-subtitle mb-0">
                    Recently recovered items waiting to be claimed.
                </p>
            </div>

            <a href="found-items.php" class="mf-view-link">
                View All Found <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">

            <?php if (!empty($latest_found_items)): ?>
                <?php foreach ($latest_found_items as $item): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="mf-item-card h-100">
                            <div class="position-relative">
                                <img 
                                    src="<?= htmlspecialchars($item['item_image']); ?>" 
                                    class="mf-item-image" 
                                    alt="<?= htmlspecialchars($item['item_name']); ?>"
                                >
                                <span class="mf-badge mf-badge-found mf-card-badge">FOUND</span>
                            </div>

                            <div class="p-2 pt-4">
                                <h4 class="mf-item-title">
                                    <?= htmlspecialchars($item['item_name']); ?>
                                </h4>

                                <div class="mf-item-meta mb-1">
                                    <i class="bi bi-geo-alt"></i>
                                    <?= htmlspecialchars($item['found_city']); ?>,
                                    <?= htmlspecialchars($item['found_location']); ?>
                                </div>

                                <div class="mf-item-meta mb-4">
                                    <i class="bi bi-calendar-event"></i>
                                    <?= date('F d, Y', strtotime($item['found_date'])); ?>
                                </div>

                                <a href="item-details.php?type=found&id=<?= $item['found_id']; ?>" class="mf-card-btn">
                                    Claim Item
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>

                <div class="col-12">
                    <div class="mf-card text-center">
                        <p class="mb-0 text-muted">No found items available yet.</p>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>



<?php
$lost_stmt = $pdo->prepare("
    SELECT 
        l.lost_id,
        l.item_name,
        l.lost_city,
        l.lost_location,
        l.lost_date,
        COALESCE(
            (SELECT image_path 
             FROM item_images 
             WHERE item_type = 'Lost' 
             AND item_id = l.lost_id 
             ORDER BY is_primary DESC, image_id ASC 
             LIMIT 1),
            'assets/images/missing.png'
        ) AS item_image
    FROM lost_items l
    WHERE l.status IN ('Open', 'Matched')
    ORDER BY l.created_at DESC
    LIMIT 3
");
$lost_stmt->execute();
$latest_lost_items = $lost_stmt->fetchAll();
?>

<section class="mf-section mf-section-light p-5">
    <div class="container">

        <div class="d-flex justify-content-between align-items-end mb-5">
            <div>
                <h2 class="mf-section-title mb-2">Latest Lost Items</h2>
                <p class="mf-page-subtitle mb-0">
                    Can you help find these missing belongings?
                </p>
            </div>

            <a href="lost-items.php" class="mf-view-link mf-view-link-warning">
                View All Lost <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4">

            <?php if (!empty($latest_lost_items)): ?>
                <?php foreach ($latest_lost_items as $item): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="mf-item-card mf-lost-card h-100">
                            <div class="position-relative">
                                <img 
                                    src="<?= htmlspecialchars($item['item_image']); ?>" 
                                    class="mf-item-image" 
                                    alt="<?= htmlspecialchars($item['item_name']); ?>"
                                >
                                <span class="mf-badge mf-badge-lost mf-card-badge">LOST</span>
                            </div>

                            <div class="p-2 pt-4">
                                <h4 class="mf-item-title">
                                    <?= htmlspecialchars($item['item_name']); ?>
                                </h4>

                                <div class="mf-item-meta mb-1">
                                    <i class="bi bi-geo-alt"></i>
                                    <?= htmlspecialchars($item['lost_city']); ?>,
                                    <?= htmlspecialchars($item['lost_location']); ?>
                                </div>

                                <div class="mf-item-meta mb-4">
                                    <i class="bi bi-calendar-event"></i>
                                    <?= date('F d, Y', strtotime($item['lost_date'])); ?>
                                </div>

                                <a href="item-details.php?type=lost&id=<?= $item['lost_id']; ?>" class="mf-card-btn">
                                    I Found This
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>

                <div class="col-12">
                    <div class="mf-card text-center">
                        <p class="mb-0 text-muted">No lost items available yet.</p>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>