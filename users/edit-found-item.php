<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    $_SESSION['error'] = "You need to login as user.";
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$found_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$page_title = "Edit Found Item";
$base_path = "../";

$stmt = $pdo->prepare("SELECT * FROM found_items WHERE found_id = ? AND user_id = ? LIMIT 1");
$stmt->execute([$found_id, $user_id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    $_SESSION['error'] = "Found item not found.";
    header("Location: my-found-items.php");
    exit;
}

$cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

$img_stmt = $pdo->prepare("
    SELECT * 
    FROM item_images 
    WHERE item_type = 'Found' AND item_id = ? 
    ORDER BY is_primary DESC, image_id ASC
");
$img_stmt->execute([$found_id]);
$images = $img_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $update_stmt = $pdo->prepare("
            UPDATE found_items SET
                category_id = ?,
                item_name = ?,
                item_description = ?,
                item_features = ?,
                item_color = ?,
                found_date = ?,
                found_city = ?,
                found_location = ?,
                latitude = ?,
                longitude = ?,
                status = ?
            WHERE found_id = ? AND user_id = ?
        ");

        $update_stmt->execute([
            $_POST['category_id'],
            trim($_POST['item_name']),
            trim($_POST['item_description']),
            trim($_POST['item_features']),
            trim($_POST['item_color']),
            $_POST['found_date'],
            $_POST['found_city'],
            trim($_POST['found_location']),
            $_POST['latitude'],
            $_POST['longitude'],
            $_POST['status'],
            $found_id,
            $user_id
        ]);

        $primary_choice = $_POST['primary_image'] ?? '';

        if (str_starts_with($primary_choice, 'existing_')) {
            $primary_image_id = (int) str_replace('existing_', '', $primary_choice);

            $pdo->prepare("UPDATE item_images SET is_primary = 0 WHERE item_type = 'Found' AND item_id = ?")
                ->execute([$found_id]);

            $pdo->prepare("UPDATE item_images SET is_primary = 1 WHERE image_id = ? AND item_type = 'Found' AND item_id = ?")
                ->execute([$primary_image_id, $found_id]);
        }

        $new_image_ids = [];

        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = "../uploads/items/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['images']['name'] as $index => $name) {
                if (empty($name)) {
                    continue;
                }

                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ext, $allowed) || !is_real_image($_FILES['images']['tmp_name'][$index])) {
                    continue;
                }

                $new_name = "found_" . time() . "_" . rand(1000, 9999) . "." . $ext;
                $target = $upload_dir . $new_name;
                $db_path = "uploads/items/" . $new_name;

                if (move_uploaded_file($_FILES['images']['tmp_name'][$index], $target)) {
                    $insert_img = $pdo->prepare("
                        INSERT INTO item_images (item_type, item_id, image_path, is_primary, uploaded_at)
                        VALUES ('Found', ?, ?, 0, NOW())
                    ");
                    $insert_img->execute([$found_id, $db_path]);

                    $new_image_ids[$index] = $pdo->lastInsertId();
                }
            }
        }

        if (str_starts_with($primary_choice, 'new_')) {
            $new_index = (int) str_replace('new_', '', $primary_choice);

            if (isset($new_image_ids[$new_index])) {
                $pdo->prepare("UPDATE item_images SET is_primary = 0 WHERE item_type = 'Found' AND item_id = ?")
                    ->execute([$found_id]);

                $pdo->prepare("UPDATE item_images SET is_primary = 1 WHERE image_id = ?")
                    ->execute([$new_image_ids[$new_index]]);
            }
        }

        $check_primary = $pdo->prepare("
            SELECT COUNT(*) 
            FROM item_images 
            WHERE item_type = 'Found' AND item_id = ? AND is_primary = 1
        ");
        $check_primary->execute([$found_id]);

        if ($check_primary->fetchColumn() == 0) {
            $pdo->prepare("
                UPDATE item_images 
                SET is_primary = 1 
                WHERE item_type = 'Found' AND item_id = ? 
                ORDER BY image_id ASC 
                LIMIT 1
            ")->execute([$found_id]);
        }

        $_SESSION['success'] = "Found item updated successfully.";
        header("Location: my-found-items.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: edit-found-item.php?id=" . $found_id);
        exit;
    }
}

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-4">
                    <h1 class="mf-section-title mb-2">Edit Found Item</h1>
                    <p class="mf-page-subtitle">Update your found item information.</p>
                </div>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="mf-form-card">
                    <form method="POST" enctype="multipart/form-data">

                        <h5 class="mf-form-section-title">
                            <span><i class="bi bi-card-list"></i></span> Item Information
                        </h5>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Item Name</label>
                                <input type="text" name="item_name" class="form-control" value="<?= htmlspecialchars($item['item_name']); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['category_id']; ?>" <?= $item['category_id'] == $cat['category_id'] ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($cat['category_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="item_description" class="form-control" rows="4" required><?= htmlspecialchars($item['item_description']); ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Key Features</label>
                                <input type="text" name="item_features" class="form-control" value="<?= htmlspecialchars($item['item_features']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Color</label>
                                <input type="text" name="item_color" class="form-control" value="<?= htmlspecialchars($item['item_color']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" required>
                                    <?php foreach (['Open', 'Closed'] as $status): ?>
                                        <option value="<?= $status; ?>" <?= $item['status'] === $status ? 'selected' : ''; ?>>
                                            <?= $status; ?>
                                        </option>
                                    <?php endforeach; ?>

                                    <?php if (!in_array($item['status'], ['Open', 'Closed'])): ?>
                                        <option value="<?= htmlspecialchars($item['status']); ?>" selected>
                                            <?= htmlspecialchars($item['status']); ?>
                                        </option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <h5 class="mf-form-section-title">
                            <span><i class="bi bi-geo-alt"></i></span> When & Where
                        </h5>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Found Date</label>
                                <input type="date" name="found_date" class="form-control" value="<?= htmlspecialchars($item['found_date']); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Found City</label>
                                <select name="found_city" class="form-select" required>
                                    <?php foreach (['Bisha', 'Riyadh', 'Jeddah', 'Abha', 'Makkah', 'Madinah', 'Dammam'] as $city): ?>
                                        <option value="<?= $city; ?>" <?= $item['found_city'] === $city ? 'selected' : ''; ?>>
                                            <?= $city; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Found Location</label>
                                <input type="text" name="found_location" class="form-control" value="<?= htmlspecialchars($item['found_location']); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude" class="form-control" value="<?= htmlspecialchars($item['latitude']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude" class="form-control" value="<?= htmlspecialchars($item['longitude']); ?>">
                            </div>
                        </div>

                        <h5 class="mf-form-section-title">
                            <span><i class="bi bi-images"></i></span> Item Images
                        </h5>

                        <div class="mb-4">
                            <label class="form-label">Current Images</label>

                            <div class="d-flex flex-wrap gap-3 mb-4">
                                <?php if (!empty($images)): ?>
                                    <?php foreach ($images as $image): ?>
                                        <label class="mf-image-choice">
                                            <img src="../<?= htmlspecialchars($image['image_path']); ?>" class="mf-edit-item-image">
                                            <div class="mt-2">
                                                <input 
                                                    type="radio" 
                                                    name="primary_image" 
                                                    value="existing_<?= $image['image_id']; ?>"
                                                    <?= $image['is_primary'] ? 'checked' : ''; ?>
                                                >
                                                Primary Image
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No images uploaded yet.</p>
                                <?php endif; ?>
                            </div>

                            <label class="form-label">Upload New Images</label>

                            <label class="mf-upload-box mb-3">
                                <input type="file" name="images[]" id="imagesInput" multiple accept="image/*" hidden>
                                <i class="bi bi-camera"></i>
                                <span>Choose Images</span>
                            </label>

                            <div id="imagePreview" class="d-flex flex-wrap gap-3"></div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="my-found-items.php" class="mf-btn-outline">Cancel</a>
                            <button type="submit" class="mf-btn-primary">
                                Save Changes
                            </button>
                        </div>

                    </form>
                </div>

            </main>

        </div>
    </div>
</section>

<script>
document.getElementById('imagesInput').addEventListener('change', function () {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';

    Array.from(this.files).forEach((file, index) => {
        if (!file.type.startsWith('image/')) {
            return;
        }

        const reader = new FileReader();

        reader.onload = function (e) {
            const label = document.createElement('label');
            label.className = 'mf-image-choice';

            label.innerHTML = `
                <img src="${e.target.result}" class="mf-edit-item-image">
                <div class="mt-2">
                    <input type="radio" name="primary_image" value="new_${index}">
                    Primary Image
                </div>
            `;

            preview.appendChild(label);
        };

        reader.readAsDataURL(file);
    });
});
</script>

<?php include "../includes/footer.php"; ?>