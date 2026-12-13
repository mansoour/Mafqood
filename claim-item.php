<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "You need to login to submit a claim.";
    header("Location: login.php");
    exit;
}

$page_title = "Claim Item";
$base_path = "";

$user_id = $_SESSION['user_id'];

$found_id = isset($_GET['found_id']) ? (int) $_GET['found_id'] : 0;
$lost_id = isset($_GET['lost_id']) ? (int) $_GET['lost_id'] : 0;

if ($found_id <= 0 && $lost_id <= 0) {
    $_SESSION['error'] = "Invalid claim request.";
    header("Location: index.php");
    exit;
}

if ($found_id > 0) {
    $item_type = "Found";
    $table = "found_items";
    $id_field = "found_id";
    $date_field = "found_date";
    $city_field = "found_city";
    $location_field = "found_location";
    $item_id = $found_id;
    $claim_title = "Claim Item";
    $claim_subtitle = "Submit your claim request for this found item.";
} else {
    $item_type = "Lost";
    $table = "lost_items";
    $id_field = "lost_id";
    $date_field = "lost_date";
    $city_field = "lost_city";
    $location_field = "lost_location";
    $item_id = $lost_id;
    $claim_title = "I Found This Item";
    $claim_subtitle = "Send a message to the owner that you found this lost item.";
}

$stmt = $pdo->prepare("
    SELECT 
        i.*,
        u.full_name,
        u.user_id AS owner_id,
        c.category_name,
        COALESCE(
            (
                SELECT image_path 
                FROM item_images 
                WHERE item_type = ? 
                AND item_id = i.$id_field
                ORDER BY is_primary DESC, image_id ASC 
                LIMIT 1
            ),
            'assets/images/missing.png'
        ) AS item_image
    FROM $table i
    LEFT JOIN users u ON i.user_id = u.user_id
    LEFT JOIN categories c ON i.category_id = c.category_id
    WHERE i.$id_field = ?
    LIMIT 1
");
$stmt->execute([$item_type, $item_id]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = "Item not found.";
    header("Location: index.php");
    exit;
}

if ($item['owner_id'] == $user_id) {
    $_SESSION['error'] = "You cannot claim your own item.";
    header("Location: item-details.php?type=" . strtolower($item_type) . "&id=" . $item_id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $claim_message = trim($_POST['claim_message']);

        if (empty($claim_message)) {
            $_SESSION['error'] = "Please write a claim message.";
            header("Location: claim-item.php?" . strtolower($item_type) . "_id=" . $item_id);
            exit;
        }

        $check_stmt = $pdo->prepare("
            SELECT claim_id 
            FROM claim_requests 
            WHERE claimant_user_id = ?
            AND item_type = ?
            AND (
                (found_id = ? AND ? = 'Found') 
                OR 
                (lost_id = ? AND ? = 'Lost')
            )
            AND claim_status = 'Pending'
            LIMIT 1
        ");
        $check_stmt->execute([
            $user_id,
            $item_type,
            $found_id,
            $item_type,
            $lost_id,
            $item_type
        ]);

        if ($check_stmt->fetch()) {
            $_SESSION['error'] = "You already submitted a pending claim for this item.";
            header("Location: claim-item.php?" . strtolower($item_type) . "_id=" . $item_id);
            exit;
        }

        $insert_stmt = $pdo->prepare("
            INSERT INTO claim_requests
            (match_id, item_type, lost_id, found_id, claimant_user_id, claim_message, claim_status, reviewed_by, created_at, reviewed_at)
            VALUES
            (NULL, ?, ?, ?, ?, ?, 'Pending', NULL, NOW(), NULL)
        ");

        $insert_stmt->execute([
            $item_type,
            $item_type === 'Lost' ? $item_id : null,
            $item_type === 'Found' ? $item_id : null,
            $user_id,
            $claim_message
        ]);

        $claim_id = $pdo->lastInsertId();

        $notification_title = $item_type === 'Found'
            ? "New Claim Request"
            : "Someone Found Your Lost Item";

        $notification_message = $item_type === 'Found'
            ? "A user submitted a claim request for your found item: " . $item['item_name']
            : "A user says they found your lost item: " . $item['item_name'];

        $not_stmt = $pdo->prepare("
            INSERT INTO notifications
            (user_id, related_match_id, title, message, is_read, created_at)
            VALUES
            (?, NULL, ?, ?, 0, NOW())
        ");
        $not_stmt->execute([
            $item['owner_id'],
            $notification_title,
            $notification_message
        ]);

        $_SESSION['success'] = "Claim request submitted successfully.";
        header("Location: item-details.php?type=" . strtolower($item_type) . "&id=" . $item_id);
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: claim-item.php?" . strtolower($item_type) . "_id=" . $item_id);
        exit;
    }
}

include "includes/header.php";
?>

<section class="mf-section p-5">
    <div class="container">

        <div class="mb-5">
            <h1 class="mf-section-title mb-2"><?= htmlspecialchars($claim_title); ?></h1>
            <p class="mf-page-subtitle"><?= htmlspecialchars($claim_subtitle); ?></p>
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

        <div class="mf-claim-summary mb-4">
            <div class="row g-0 align-items-stretch">

                <div class="col-lg-4">
                    <div class="mf-claim-image-box">
                        <img 
                            src="<?= htmlspecialchars($item['item_image']); ?>" 
                            alt="<?= htmlspecialchars($item['item_name']); ?>"
                            class="mf-claim-image"
                        >

                        <div class="mf-claim-badges">
                            <span class="mf-badge mf-badge-ai">
                                <i class="bi bi-stars"></i> AI Method
                            </span>

                            <?php if (!empty($item['ai_confidence'])): ?>
                                <span class="mf-badge mf-badge-found mt-2">
                                    <?= htmlspecialchars($item['ai_confidence']); ?>% AI Confidence
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="mf-claim-info">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div>
                                <span class="mf-claim-category">
                                    <?= htmlspecialchars($item['category_name']); ?>
                                </span>

                                <h2 class="mf-detail-title mb-3">
                                    <?= htmlspecialchars($item['item_name']); ?>
                                </h2>

                                <p class="mf-page-subtitle mb-0">
                                    <?= htmlspecialchars($item['item_description']); ?>
                                </p>
                            </div>

                            <div class="mf-date-box">
                                <small>Posted by</small>
                                <strong><?= htmlspecialchars($item['full_name']); ?></strong>
                            </div>
                        </div>

                        <hr>

                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="mf-detail-info">
                                    <small>Location</small>
                                    <strong>
                                        <i class="bi bi-geo-alt text-mf-secondary"></i>
                                        <?= htmlspecialchars($item[$city_field]); ?>
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mf-detail-info">
                                    <small><?= $item_type === 'Lost' ? 'Date Lost' : 'Date Found'; ?></small>
                                    <strong>
                                        <i class="bi bi-calendar-event text-mf-secondary"></i>
                                        <?= !empty($item[$date_field]) ? date('M d, Y', strtotime($item[$date_field])) : 'N/A'; ?>
                                    </strong>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mf-detail-info">
                                    <small>Color</small>
                                    <strong>
                                        <i class="bi bi-palette text-mf-secondary"></i>
                                        <?= htmlspecialchars($item['item_color']); ?>
                                    </strong>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

        <div class="mf-form-card">
            <form method="POST">

                <div class="mb-4">
                    <label class="form-label fw-bold"> Message</label>
                    <p class="mf-page-subtitle small mb-3">
                        Please provide specific details that confirm your request.
                    </p>

                    <textarea 
                        name="claim_message" 
                        class="form-control mf-claim-textarea" 
                        placeholder="Write why you think this item belongs to you or how you found it..."
                        required
                    ></textarea>
                </div>

                <div class="d-flex gap-3">
                    <button type="submit" class="mf-btn-primary">
                        <i class="bi bi-send-fill me-2"></i> Submit Message
                    </button>

                    <a href="item-details.php?type=<?= strtolower($item_type); ?>&id=<?= $item_id; ?>" class="mf-btn-outline">
                        Cancel
                    </a>
                </div>

            </form>
        </div>

    </div>
</section>

<?php include "includes/footer.php"; ?>