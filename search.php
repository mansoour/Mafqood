<?php
session_start();
require_once "config/db.php";

$page_title = "Search Items";
$base_path = "";

$keyword = trim($_GET['keyword'] ?? '');
$type = $_GET['type'] ?? 'all';
$city = $_GET['city'] ?? '';

$items = [];

if ($keyword !== '' || $type !== 'all' || $city !== '') {
    $params = [];

    $lost_where = "WHERE 1=1";
    $found_where = "WHERE 1=1";

    if ($keyword !== '') {
        $lost_where .= " AND (
            l.item_name LIKE ? 
            OR l.item_description LIKE ? 
            OR l.item_features LIKE ? 
            OR l.item_color LIKE ?
            OR c.category_name LIKE ?
        )";

        $found_where .= " AND (
            f.item_name LIKE ? 
            OR f.item_description LIKE ? 
            OR f.item_features LIKE ? 
            OR f.item_color LIKE ?
            OR c.category_name LIKE ?
        )";
    }

    if ($city !== '') {
        $lost_where .= " AND l.lost_city = ?";
        $found_where .= " AND f.found_city = ?";
    }

    $sql_parts = [];

    if ($type === 'all' || $type === 'lost') {
        $sql_parts[] = "
            SELECT 
                l.lost_id AS item_id,
                'lost' AS item_type,
                l.item_name,
                l.item_description,
                l.item_features,
                l.item_color,
                l.lost_city AS city,
                l.lost_location AS location_name,
                l.lost_date AS item_date,
                l.status,
                l.created_at,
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
            $lost_where
        ";
    }

    if ($type === 'all' || $type === 'found') {
        $sql_parts[] = "
            SELECT 
                f.found_id AS item_id,
                'found' AS item_type,
                f.item_name,
                f.item_description,
                f.item_features,
                f.item_color,
                f.found_city AS city,
                f.found_location AS location_name,
                f.found_date AS item_date,
                f.status,
                f.created_at,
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
            $found_where
        ";
    }

    $final_sql = implode(" UNION ALL ", $sql_parts) . " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($final_sql);

    if ($type === 'all') {
        if ($keyword !== '') {
            for ($i = 0; $i < 10; $i++) {
                $params[] = "%$keyword%";
            }
        }

        if ($city !== '') {
            $params[] = $city;
            $params[] = $city;
        }
    } else {
        if ($keyword !== '') {
            for ($i = 0; $i < 5; $i++) {
                $params[] = "%$keyword%";
            }
        }

        if ($city !== '') {
            $params[] = $city;
        }
    }

    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include "includes/header.php";
?>

<section class="mf-section mf-section-light p-5">
    <div class="container">

        <div class="text-center mb-5">
            <h1 class="mf-page-title">Search Lost & Found Items</h1>
            <p class="mf-page-subtitle">
                Search by item name, color, description, features, category, or city.
            </p>
        </div>

        <div class="mf-form-card mb-5">
            <form method="GET" action="search.php">
                <div class="row g-3 align-items-end">

                    <div class="col-lg-5">
                        <label class="form-label">Search Keyword</label>
                        <input 
                            type="text" 
                            name="keyword" 
                            class="form-control"
                            placeholder="Search for wallet, phone, keys..."
                            value="<?= htmlspecialchars($keyword); ?>"
                        >
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label">Item Type</label>
                        <select name="type" class="form-select">
                            <option value="all" <?= $type === 'all' ? 'selected' : ''; ?>>All Items</option>
                            <option value="lost" <?= $type === 'lost' ? 'selected' : ''; ?>>Lost Items</option>
                            <option value="found" <?= $type === 'found' ? 'selected' : ''; ?>>Found Items</option>
                        </select>
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label">City</label>
                        <select name="city" class="form-select">
                            <option value="">All Cities</option>
                            <?php foreach (['Bisha', 'Riyadh', 'Jeddah', 'Abha', 'Makkah', 'Madinah', 'Dammam'] as $city_name): ?>
                                <option value="<?= $city_name; ?>" <?= $city === $city_name ? 'selected' : ''; ?>>
                                    <?= $city_name; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-lg-1">
                        <button type="submit" class="mf-btn-primary w-100">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>

                </div>
            </form>
        </div>

        <?php if ($keyword === '' && $type === 'all' && $city === ''): ?>

            <div class="mf-table-card p-5 text-center">
                <h5 class="mb-2">Start Searching</h5>
                <p class="text-muted mb-0">
                    Enter a keyword or choose filters to find lost and found items.
                </p>
            </div>

        <?php else: ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="mf-dashboard-heading mb-1">Search Results</h3>
                    <p class="mf-page-subtitle mb-0">
                        <?= count($items); ?> item(s) found
                    </p>
                </div>

                <a href="search.php" class="mf-btn-outline">
                    Clear Search
                </a>
            </div>

            <div class="row g-4">
                <?php if (!empty($items)): ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $is_lost = $item['item_type'] === 'lost';
                        $details_link = "item-details.php?type=" . $item['item_type'] . "&id=" . $item['item_id'];
                        ?>

                        <div class="col-lg-4 col-md-6">
                            <div class="mf-item-card h-100">

                                <div class="position-relative">
                                    <img 
                                        src="<?= htmlspecialchars($item['item_image']); ?>" 
                                        class="mf-item-image"
                                        onerror="this.src='assets/images/missing.png';"
                                        alt="<?= htmlspecialchars($item['item_name']); ?>"
                                    >

                                    <span class="mf-badge <?= $is_lost ? 'mf-badge-lost' : 'mf-badge-found'; ?> position-absolute top-0 start-0 m-3">
                                        <?= strtoupper($item['item_type']); ?>
                                    </span>

                                    <span class="mf-badge mf-badge-ai position-absolute top-0 end-0 m-3">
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

                                    <?php if (!empty($item['item_color'])): ?>
                                        <div class="mf-item-meta mb-2">
                                            <i class="bi bi-palette"></i>
                                            <?= htmlspecialchars($item['item_color']); ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mf-item-meta mb-2">
                                        <i class="bi bi-geo-alt"></i>
                                        <?= htmlspecialchars($item['city'] ?? 'N/A'); ?>, Saudi Arabia
                                    </div>

                                    <div class="mf-item-meta mb-4">
                                        <i class="bi bi-calendar-event"></i>
                                        <?= $is_lost ? 'Lost on' : 'Found on'; ?>
                                        <?= !empty($item['item_date']) ? date('M d, Y', strtotime($item['item_date'])) : 'N/A'; ?>
                                    </div>

                                    <a href="<?= htmlspecialchars($details_link); ?>" class="mf-btn-primary w-100 text-center">
                                        View Details
                                    </a>
                                </div>

                            </div>
                        </div>
                    <?php endforeach; ?>

                <?php else: ?>
                    <div class="col-12">
                        <div class="mf-table-card p-5 text-center">
                            <h5 class="mb-2">No Results Found</h5>
                            <p class="text-muted mb-0">
                                Try using another keyword, city, or item type.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </div>
</section>

<?php include "includes/footer.php"; ?>