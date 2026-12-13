<?php
session_start();
require_once "config/db.php";

$page_title = "Item Details";
$base_path = "";

$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!in_array($type, ['lost', 'found']) || $id <= 0) {
    $_SESSION['error'] = "Invalid item request.";
    header("Location: index.php");
    exit;
}

if ($type === 'lost') {
    $table = "lost_items";
    $id_field = "lost_id";
    $date_field = "lost_date";
    $city_field = "lost_city";
    $location_field = "lost_location";
    $item_type = "Lost";
    $title = "Lost Item Details";
} else {
    $table = "found_items";
    $id_field = "found_id";
    $date_field = "found_date";
    $city_field = "found_city";
    $location_field = "found_location";
    $item_type = "Found";
    $title = "Found Item Details";
}

$stmt = $pdo->prepare("
    SELECT 
        i.*,
        u.full_name,
        u.email,
        c.category_name
    FROM $table i
    LEFT JOIN users u ON i.user_id = u.user_id
    LEFT JOIN categories c ON i.category_id = c.category_id
    WHERE i.$id_field = ?
    LIMIT 1
");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = "Item not found.";
    header("Location: index.php");
    exit;
}

$img_stmt = $pdo->prepare("
    SELECT * FROM item_images
    WHERE item_type = ? AND item_id = ?
    ORDER BY is_primary DESC, image_id ASC
");
$img_stmt->execute([$item_type, $id]);
$images = $img_stmt->fetchAll();

$main_image = !empty($images) ? $images[0]['image_path'] : "assets/images/missing.png";

if ($type === 'lost') {
    $match_stmt = $pdo->prepare("
        SELECT 
            mr.*,
            f.found_id,
            f.item_name,
            f.found_city,
            f.found_location,
            f.item_color,
            COALESCE(
                (SELECT image_path FROM item_images 
                 WHERE item_type = 'Found' AND item_id = f.found_id 
                 ORDER BY is_primary DESC, image_id ASC LIMIT 1),
                'assets/images/missing.png'
            ) AS item_image
        FROM match_results mr
        INNER JOIN found_items f ON mr.found_id = f.found_id
        WHERE mr.lost_id = ?
        ORDER BY mr.similarity_score DESC
        LIMIT 3
    ");
} else {
    $match_stmt = $pdo->prepare("
        SELECT 
            mr.*,
            l.lost_id,
            l.item_name,
            l.lost_city,
            l.lost_location,
            l.item_color,
            COALESCE(
                (SELECT image_path FROM item_images 
                 WHERE item_type = 'Lost' AND item_id = l.lost_id 
                 ORDER BY is_primary DESC, image_id ASC LIMIT 1),
                'assets/images/missing.png'
            ) AS item_image
        FROM match_results mr
        INNER JOIN lost_items l ON mr.lost_id = l.lost_id
        WHERE mr.found_id = ?
        ORDER BY mr.similarity_score DESC
        LIMIT 3
    ");
}

$match_stmt->execute([$id]);
$matches = $match_stmt->fetchAll();

include "includes/header.php";
?>

<section class="mf-section p-5">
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

        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h1 class="mf-section-title mb-2"><?= $title; ?></h1>
                <p class="mf-page-subtitle">
                    Detailed report of the item. AI is scanning for potential matches.
                </p>
            </div>

            <div class="d-flex gap-2">
                
                
                <span class="mf-badge mf-badge-ai <?= $item['post_method'] === 'AI' ? 'bi-cpu' : 'bi-magic'; ?>">
                    <?= htmlspecialchars($item['post_method']); ?>
                </span>


                <span class="mf-badge <?= $type === 'lost' ? 'mf-badge-lost' : 'mf-badge-found'; ?>">
                    <?= htmlspecialchars($item['status']); ?>
                </span>
            </div>
        </div>

        <div class="row g-5">

            <div class="col-lg-5">
                <div class="mf-detail-image-card">
                    <img 
                        src="<?= htmlspecialchars($main_image); ?>" 
                        id="mainItemImage"
                        class="mf-detail-main-image"
                        alt="<?= htmlspecialchars($item['item_name']); ?>"
                    >
                </div>

                <?php if (!empty($images)): ?>
                    <div class="mf-thumbnail-list mt-3">
                        <?php foreach ($images as $image): ?>
                            <img 
                                src="<?= htmlspecialchars($image['image_path']); ?>" 
                                class="mf-thumbnail-image"
                                onclick="changeMainImage(this.src)"
                                alt="Item Image"
                            >
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-7">
                <div class="mf-detail-card">

                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h2 class="mf-detail-title">
                                <?= htmlspecialchars($item['item_name']); ?>
                            </h2>

                            <div class="d-flex align-items-center gap-2 mt-2">
                                <span class="mf-user-avatar">
                                    <?= strtoupper(substr($item['full_name'], 0, 1)); ?>
                                </span>
                                <div>
                                    <small class="text-muted d-block">Posted By</small>
                                    <strong><?= htmlspecialchars($item['full_name']); ?></strong>
                                </div>
                            </div>
                        </div>

                        <div class="mf-date-box">
                            <small><?= $type === 'lost' ? 'Date Lost' : 'Date Found'; ?></small>
                            <strong>
                                <?= !empty($item[$date_field]) ? date('M d, Y', strtotime($item[$date_field])) : 'N/A'; ?>
                            </strong>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <div class="mf-detail-info">
                                <small>Category</small>
                                <strong><i class="bi bi-folder text-mf-secondary"></i> <?= htmlspecialchars($item['category_name']); ?></strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mf-detail-info">
                                <small>Color</small>
                                <strong><i class="bi bi-circle-fill text-mf-secondary"></i> <?= htmlspecialchars($item['item_color']); ?></strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mf-detail-info">
                                <small>City</small>
                                <strong><i class="bi bi-geo-alt text-mf-secondary"></i> <?= htmlspecialchars($item[$city_field]); ?></strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mf-detail-info">
                                <small>Post Method</small>
                                <strong><i class="bi bi-magic text-mf-secondary"></i> <?= htmlspecialchars($item['post_method']); ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="mf-detail-block mb-4">
                        <h6><i class="bi bi-geo-alt-fill"></i> Location Details</h6>
                        <p><?= htmlspecialchars($item[$location_field]); ?></p>

                        <div class="mf-map-placeholder">
                                                      <iframe
    width="100%"
    height="250"
    style="border:0; border-radius:12px;"
    loading="lazy"
    src="https://maps.google.com/maps?q=<?= $item['latitude']; ?>,<?= $item['longitude']; ?>&z=15&output=embed">
</iframe>
                            
                        </div>
                    </div>

                    

                    <div class="mf-detail-block mb-4">
                        <h6><i class="bi bi-card-text"></i> Description</h6>
                        <p><?= nl2br(htmlspecialchars($item['item_description'])); ?></p>
                    </div>

                    <div class="mf-detail-block mb-4">
                        <h6><i class="bi bi-stars"></i> Key Features</h6>
                        <p><?= nl2br(htmlspecialchars($item['item_features'])); ?></p>
                    </div>

                    <?php if ($type === 'lost'): ?>
                        <a href="claim-item.php?lost_id=<?= $item[$id_field]; ?>" class="mf-btn-primary w-100 text-center d-block">
                            I Found This Item <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    <?php else: ?>
                        <a href="claim-item.php?found_id=<?= $item[$id_field]; ?>" class="mf-btn-primary w-100 text-center d-block">
                            Claim This Item <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    <?php endif; ?>

                    <?php if (($_SESSION['user_id'] ?? 0) != $item['user_id']): ?>
                        <a href="chat.php?user=<?= (int) $item['user_id']; ?>&item_type=<?= $type; ?>&item_id=<?= (int) $item[$id_field]; ?>" class="mf-btn-outline w-100 text-center d-block mt-3">
                            <i class="bi bi-chat-dots me-1"></i> Contact Poster
                        </a>
                    <?php endif; ?>

                </div>
            </div>

        </div>

        <div class="mt-5 pt-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="mf-section-title fs-3 mb-1">Possible Matches</h3>
                    <span class="mf-badge mf-badge-ai"><?= count($matches); ?> Found</span>
                </div>

            
            </div>

            <div class="row g-4">
                <?php if (!empty($matches)): ?>
                    <?php foreach ($matches as $match): ?>
                        <?php
                        $match_id = $type === 'lost' ? $match['found_id'] : $match['lost_id'];
                        $match_type = $type === 'lost' ? 'found' : 'lost';
                        $match_city = $type === 'lost' ? $match['found_city'] : $match['lost_city'];
                        ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="mf-match-card h-100">
                                <div class="position-relative">
                                    <img 
                                        src="<?= htmlspecialchars($match['item_image']); ?>" 
                                        class="mf-match-image"
                                        alt="<?= htmlspecialchars($match['item_name']); ?>"
                                    >

                                    <span class="mf-badge mf-badge-ai mf-card-badge">
                                        <?= number_format($match['similarity_score'], 0); ?>% Match
                                    </span>
                                </div>

                                <div class="p-3">
                                    <h5><?= htmlspecialchars($match['item_name']); ?></h5>

                                    <small class="text-muted d-block mb-3">
                                        <i class="bi bi-geo-alt"></i>
                                        <?= htmlspecialchars($match_city); ?>
                                    </small>

                                    <a href="item-details.php?type=<?= $match_type; ?>&id=<?= $match_id; ?>" class="mf-card-btn">
                                        View Match Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="mf-card text-center">
                            <p class="mb-0 text-muted">No possible matches found yet.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>




<script>
function changeMainImage(src) {
    document.getElementById('mainItemImage').src = src;
}


</script>

<?php include "includes/footer.php"; ?>