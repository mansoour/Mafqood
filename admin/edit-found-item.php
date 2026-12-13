<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Edit Found Item";
$base_path = "../";

$found_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM found_items WHERE found_id = ? LIMIT 1");
$stmt->execute([$found_id]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = "Found item not found.";
    header("Location: found-items.php");
    exit;
}

$cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
$categories = $cat_stmt->fetchAll();

$img_stmt = $pdo->prepare("SELECT * FROM item_images WHERE item_type = 'Found' AND item_id = ? ORDER BY is_primary DESC, image_id ASC");
$img_stmt->execute([$found_id]);
$images = $img_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("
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
            WHERE found_id = ?
        ");

        $stmt->execute([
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
            $found_id
        ]);

        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = "../uploads/items/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['images']['name'] as $index => $name) {
                if (!empty($name)) {
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

                    if (!in_array($ext, $allowed) || !is_real_image($_FILES['images']['tmp_name'][$index])) {
                        continue;
                    }

                    $new_name = "found_" . time() . "_" . rand(1000, 9999) . "." . $ext;
                    $target = $upload_dir . $new_name;
                    $db_path = "uploads/items/" . $new_name;

                    if (move_uploaded_file($_FILES['images']['tmp_name'][$index], $target)) {
                        $is_primary = empty($images) && $index == 0 ? 1 : 0;

                        $img_insert = $pdo->prepare("
                            INSERT INTO item_images (item_type, item_id, image_path, is_primary)
                            VALUES ('Found', ?, ?, ?)
                        ");
                        $img_insert->execute([$found_id, $db_path, $is_primary]);
                    }
                }
            }
        }

        $_SESSION['success'] = "Found item updated successfully.";
        header("Location: found-items.php");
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
                    <p class="mf-page-subtitle">Update found item information manually.</p>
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
                                    <?php foreach (['Open', 'Matched', 'Returned', 'Closed'] as $status): ?>
                                        <option value="<?= $status; ?>" <?= $item['status'] === $status ? 'selected' : ''; ?>>
                                            <?= $status; ?>
                                        </option>
                                    <?php endforeach; ?>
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
                                    <?php foreach (['Bisha','Riyadh','Jeddah','Abha','Makkah','Madinah','Dammam'] as $city): ?>
                                        <option value="<?= $city; ?>" <?= $item['found_city'] === $city ? 'selected' : ''; ?>>
                                            <?= $city; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Pinpoint Location</label>
                                <input type="text" name="found_location" class="form-control mb-3" value="<?= htmlspecialchars($item['found_location']); ?>" required>

                                <div id="map" class="mf-profile-map"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude" id="latitude" class="form-control" value="<?= htmlspecialchars($item['latitude']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude" id="longitude" class="form-control" value="<?= htmlspecialchars($item['longitude']); ?>">
                            </div>
                        </div>

                        <h5 class="mf-form-section-title">
                            <span><i class="bi bi-images"></i></span> Item Images
                        </h5>

                        <div class="d-flex flex-wrap gap-3 mb-4">
                            <label class="mf-upload-box">
                                <input type="file" name="images[]" multiple accept="image/*" hidden>
                                <i class="bi bi-camera"></i>
                                <span>Upload Images</span>
                            </label>

                            <?php foreach ($images as $image): ?>
                                <img src="../<?= htmlspecialchars($image['image_path']); ?>" class="mf-edit-item-image">
                            <?php endforeach; ?>
                        </div>

                        <hr>

                        <div class="text-end">
                            <a href="found-items.php" class="mf-btn-outline me-2">Cancel</a>
                            <button type="submit" class="mf-btn-primary">Save Changes</button>
                        </div>

                    </form>
                </div>

            </main>
        </div>
    </div>
</section>

<script>
let map;
let marker;

function initMap() {
    const lat = <?= !empty($item['latitude']) ? $item['latitude'] : 19.9843; ?>;
    const lng = <?= !empty($item['longitude']) ? $item['longitude'] : 42.6025; ?>;

    const location = { lat: parseFloat(lat), lng: parseFloat(lng) };

    map = new google.maps.Map(document.getElementById("map"), {
        zoom: 13,
        center: location
    });

    marker = new google.maps.Marker({
        position: location,
        map: map,
        draggable: true
    });

    map.addListener("click", function(event) {
        marker.setPosition(event.latLng);
        setLatLng(event.latLng);
    });

    marker.addListener("dragend", function(event) {
        setLatLng(event.latLng);
    });
}

function setLatLng(location) {
    document.getElementById("latitude").value = location.lat().toFixed(7);
    document.getElementById("longitude").value = location.lng().toFixed(7);
}
</script>

<script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY; ?>&callback=initMap" async defer></script>


<?php include "../includes/footer.php"; ?>