<?php
$page_title = "Lost Items";
$base_path = "";
include "includes/header.php";

$category_id = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
$city = $_GET['city'] ?? '';

$cities = ['Bisha', 'Riyadh', 'Jeddah', 'Abha', 'Makkah', 'Madinah', 'Dammam', 'Najran', 'Tabuk', 'Jazan', 'Al Khobar'];

$category_name = "Items";

if ($category_id > 0) {
    $cat_stmt = $pdo->prepare("SELECT category_name FROM categories WHERE category_id = ?");
    $cat_stmt->execute([$category_id]);
    $category = $cat_stmt->fetch();

    if ($category) {
        $category_name = $category['category_name'];
    }
}

$sql = "
    SELECT 
        l.*,
        c.category_name,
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
        ) AS item_image
    FROM lost_items l
    LEFT JOIN categories c ON l.category_id = c.category_id
    WHERE l.status IN ('Open', 'Matched', 'Claimed')
";

$params = [];

if ($category_id > 0) {
    $sql .= " AND l.category_id = ?";
    $params[] = $category_id;
}

if (!empty($city)) {
    $sql .= " AND l.lost_city = ?";
    $params[] = $city;
}

$sql .= " ORDER BY l.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>

<section class="mf-section p-5">
    <div class="container">

        <div class="mb-5">
            <h1 class="mf-section-title mb-2">
                Lost <?= htmlspecialchars($category_name); ?>
            </h1>
            <p class="mf-page-subtitle">
                Browse lost items by city and help owners recover their missing belongings.
            </p>
        </div>

        <div class="row g-4">

            <div class="col-lg-3">
                <div class="mf-filter-card">
                    <h5 class="mb-3">
                        <i class="bi bi-geo-alt"></i> Cities
                    </h5>

                    <a 
                        href="lost-items.php<?= $category_id > 0 ? '?category_id=' . $category_id : ''; ?>" 
                        class="mf-city-item <?= empty($city) ? 'active' : ''; ?>"
                    >
                        All Cities
                    </a>

                    <?php foreach ($cities as $c): ?>
                        <?php
                        $city_link = "lost-items.php?city=" . urlencode($c);
                        if ($category_id > 0) {
                            $city_link = "lost-items.php?category_id=" . $category_id . "&city=" . urlencode($c);
                        }
                        ?>

                        <a 
                            href="<?= $city_link; ?>"
                            class="mf-city-item <?= $city === $c ? 'active' : ''; ?>"
                        >
                            <?= htmlspecialchars($c); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="row g-4">

                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $item): ?>
                            <div class="col-md-6">
                                <div class="mf-item-big-card h-100">

                                    <div class="position-relative">
                                        <img 
                                            src="<?= htmlspecialchars($item['item_image']); ?>" 
                                            class="mf-item-big-image"
                                            alt="<?= htmlspecialchars($item['item_name']); ?>"
                                        >

                                        <span class="mf-badge mf-badge-lost mf-card-badge">
                                            <?= htmlspecialchars(strtoupper($item['status'])); ?>
                                        </span>
                                    </div>

                                    <div class="p-4">
                                        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                            <h4 class="mf-item-title mb-0">
                                                <?= htmlspecialchars($item['item_name']); ?>
                                            </h4>

                                            <span class="mf-item-meta text-uppercase">
                                                <i class="bi bi-geo-alt text-mf-secondary"></i>
                                                <?= htmlspecialchars($item['lost_city']); ?>
                                            </span>
                                        </div>

                                        <p class="mf-item-desc">
                                            <?= htmlspecialchars(mb_strimwidth($item['item_description'], 0, 130, '...')); ?>
                                        </p>

                                        <div class="mf-item-meta mb-3">
                                            <i class="bi bi-folder"></i>
                                            <?= htmlspecialchars($item['category_name']); ?>
                                            <span class="mx-2">|</span>
                                            <i class="bi bi-calendar-event"></i>
                                            <?= !empty($item['lost_date']) ? date('F d, Y', strtotime($item['lost_date'])) : 'Not specified'; ?>
                                        </div>

                                        <a 
                                            href="item-details.php?type=lost&id=<?= $item['lost_id']; ?>" 
                                            class="mf-btn-accent w-100 text-center"
                                        >
                                            View Details <i class="bi bi-arrow-right ms-1"></i>
                                        </a>

                                        <?php if (!$is_logged_in || $item['user_id'] != $user_id): ?>
                                            <a
                                                href="chat.php?user=<?= (int) $item['user_id']; ?>&item_type=lost&item_id=<?= (int) $item['lost_id']; ?>"
                                                class="mf-btn-outline w-100 text-center d-block mt-2"
                                            >
                                                <i class="bi bi-chat-dots me-1"></i> Contact Poster
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>

                        <div class="col-12">
                            <div class="mf-card text-center">
                                <p class="mb-0 text-muted">No lost items available.</p>
                            </div>
                        </div>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>