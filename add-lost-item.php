<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "You need to login to add lost item.";
    header("Location: login.php");
    exit;
}

$page_title = "Add Lost Item";
$base_path = "";

$cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $user_id = (int) $_SESSION['user_id'];

        $post_method = $_POST['post_method'] ?? 'Manual';
        $ai_confidence = ($post_method === 'AI') ? (float)($_POST['ai_confidence'] ?? 0) : 0.00;
        $primary_index = (int)($_POST['primary_image_index'] ?? 0);

        $stmt = $pdo->prepare("
            INSERT INTO lost_items 
            (
                user_id, category_id, item_name, item_description, item_features, item_color,
                lost_date, lost_city, lost_location, latitude, longitude,
                post_method, ai_confidence, status, created_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Open', NOW())
        ");

        $stmt->execute([
            $user_id,
            (int)$_POST['category_id'],
            trim($_POST['item_name']),
            trim($_POST['item_description']),
            trim($_POST['item_features'] ?? ''),
            trim($_POST['item_color'] ?? ''),
            $_POST['lost_date'],
            $_POST['lost_city'],
            trim($_POST['lost_location']),
            !empty($_POST['latitude']) ? $_POST['latitude'] : null,
            !empty($_POST['longitude']) ? $_POST['longitude'] : null,
            $post_method,
            $ai_confidence
        ]);

        $lost_id = $pdo->lastInsertId();

        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = "uploads/items/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['images']['name'] as $index => $name) {
                if (empty($name)) continue;

                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ext, $allowed) || !is_real_image($_FILES['images']['tmp_name'][$index])) continue;

                $new_name = "lost_" . time() . "_" . rand(1000, 9999) . "." . $ext;
                $target = $upload_dir . $new_name;
                $db_path = "uploads/items/" . $new_name;

                if (move_uploaded_file($_FILES['images']['tmp_name'][$index], $target)) {
                    $is_primary = ($index === $primary_index) ? 1 : 0;

                    $img_stmt = $pdo->prepare("
                        INSERT INTO item_images 
                        (item_type, item_id, image_path, is_primary, uploaded_at)
                        VALUES ('Lost', ?, ?, ?, NOW())
                    ");
                    $img_stmt->execute([$lost_id, $db_path, $is_primary]);
                }
            }
        }

        require_once "ai-match-items.php";
aiMatchNewLostItem($pdo, $lost_id);

        $_SESSION['success'] = "Lost item added successfully.";
        header("Location: users/my-lost-items.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: add-lost-item.php");
        exit;
    }
}

include "includes/header.php";
?>

<section class="mf-section p-5">
    <div class="container">

        <div class="mb-4">
            <h1 class="mf-section-title mb-2">Add Lost Item</h1>
            <p class="mf-page-subtitle">
                Add item manually or use AI to extract details from images.
            </p>
        </div>

        <div class="mf-form-card">

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($_SESSION['error']); ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="post_method" id="post_method" value="Manual">
                <input type="hidden" name="ai_confidence" id="ai_confidence" value="0">
                <input type="hidden" name="primary_image_index" id="primaryImageIndex" value="0">

                <h5 class="mf-form-section-title">
                    <span><i class="bi bi-images"></i></span> Item Images
                </h5>

                <div class="mb-4">
                    <label class="mf-upload-box mb-3">
                        <input type="file" name="images[]" id="imagesInput" multiple accept="image/*" hidden required>
                        <i class="bi bi-camera"></i>
                        <span>Upload Images</span>
                    </label>

                    <div id="imagePreview" class="d-flex flex-wrap gap-3"></div>
                </div>

                <div class="mb-4">
                    <button type="button" id="extractAiBtn" class="mf-btn-primary">
                        Analyze Images with AI
                    </button>
                </div>

                <div id="aiLoader" class="mf-ai-loader d-none">
                    <div class="spinner-border spinner-border-sm" role="status"></div>
                    <span>Analyzing images, please wait...</span>
                </div>

                <div class="alert alert-info d-none justify-content-between align-items-center" id="aiResultBox">
                    <div>
                        <strong>AI Analysis Complete</strong><br>
                        <small>Details were extracted. Please review before submitting.</small>
                    </div>
                    <div class="fw-bold">
                        <span id="aiConfidenceText">0%</span>
                    </div>
                </div>

                <h5 class="mf-form-section-title">
                    <span><i class="bi bi-card-list"></i></span> Item Information
                </h5>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Item Name</label>
                        <input type="text" name="item_name" id="item_name" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" id="category_id" class="form-select" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['category_id']; ?>">
                                    <?= htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="item_description" id="item_description" class="form-control" rows="4" required></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Key Features</label>
                        <input type="text" name="item_features" id="item_features" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Color</label>
                        <input type="text" name="item_color" id="item_color" class="form-control">
                    </div>
                </div>

                <h5 class="mf-form-section-title">
                    <span><i class="bi bi-geo-alt"></i></span> When & Where
                </h5>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Lost Date</label>
                        <input type="date" name="lost_date" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Lost City</label>
                        <select name="lost_city" class="form-select" required>
                            <option value="Bisha">Bisha</option>
                            <option value="Riyadh">Riyadh</option>
                            <option value="Jeddah">Jeddah</option>
                            <option value="Abha">Abha</option>
                            <option value="Makkah">Makkah</option>
                            <option value="Madinah">Madinah</option>
                            <option value="Dammam">Dammam</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Pinpoint Location</label>
                        <input type="text" name="lost_location" id="lost_location" class="form-control mb-3" required>
                        <div id="lostMap" class="mf-register-map"></div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Latitude</label>
                        <input type="text" name="latitude" id="latitude" class="form-control" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Longitude</label>
                        <input type="text" name="longitude" id="longitude" class="form-control" readonly>
                    </div>
                </div>

                <hr>

                <div class="text-end">
                    <button type="submit" class="mf-btn-primary">
                        Submit Lost Item
                    </button>
                </div>

            </form>
        </div>
    </div>
</section>

<style>
.mf-image-choice {
    width: 160px;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 10px;
    cursor: pointer;
    background: #fff;
}

.mf-edit-item-image {
    width: 100%;
    height: 120px;
    object-fit: cover;
    border-radius: 12px;
}

.mf-ai-loader {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f0fbfd;
    color: #0b7c8c;
    padding: 12px 16px;
    border-radius: 12px;
    font-weight: 700;
    margin-bottom: 20px;
}

#aiResultBox {
    background: #dff8fb;
    border: 0;
    color: #0b6470;
    border-radius: 14px;
}

.mf-register-map {
    width: 100%;
    height: 260px;
    border-radius: 16px;
    overflow: hidden;
}
</style>

<script>
document.getElementById('imagesInput').addEventListener('change', function () {
    const preview = document.getElementById('imagePreview');
    const primaryInput = document.getElementById('primaryImageIndex');

    preview.innerHTML = '';
    primaryInput.value = 0;

    Array.from(this.files).forEach((file, index) => {
        if (!file.type.startsWith('image/')) return;

        const reader = new FileReader();

        reader.onload = function (e) {
            const label = document.createElement('label');
            label.className = 'mf-image-choice';

            label.innerHTML = `
                <img src="${e.target.result}" class="mf-edit-item-image">
                <div class="mt-2">
                    <input type="radio" name="primary_image_radio" value="${index}" ${index === 0 ? 'checked' : ''}>
                    Main Image
                </div>
            `;

            label.querySelector('input').addEventListener('change', function () {
                primaryInput.value = this.value;
            });

            preview.appendChild(label);
        };

        reader.readAsDataURL(file);
    });
});

document.getElementById('extractAiBtn').addEventListener('click', function () {
    const input = document.getElementById('imagesInput');
    const loader = document.getElementById('aiLoader');

    if (!input.files.length) {
        alert('Please upload at least one image first.');
        return;
    }

    const formData = new FormData();

    Array.from(input.files).forEach(file => {
        formData.append('images[]', file);
    });

    this.disabled = true;
    this.innerText = 'Analyzing...';
    loader.classList.remove('d-none');

    fetch('ai-extract-lost-item.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            alert(data.message || 'AI analysis failed.');
            return;
        }

        document.getElementById('item_name').value = data.item_name || '';
        document.getElementById('item_description').value = data.item_description || '';
        document.getElementById('item_features').value = data.item_features || '';
        document.getElementById('item_color').value = data.item_color || '';
        document.getElementById('ai_confidence').value = data.ai_confidence || 0;
        document.getElementById('post_method').value = 'AI';

        if (data.category_id) {
            document.getElementById('category_id').value = data.category_id;
        }

        document.getElementById('aiConfidenceText').innerText = (data.ai_confidence || 0) + '% AI Confidence';

        const box = document.getElementById('aiResultBox');
        box.classList.remove('d-none');
        box.classList.add('d-flex');
    })
    .catch(() => {
        alert('AI request failed.');
    })
    .finally(() => {
        this.disabled = false;
        this.innerText = 'Analyze Images with AI';
        loader.classList.add('d-none');
    });
});

let lostMap;
let lostMarker;

function initLostItemMap() {
    const defaultLocation = { lat: 19.9843, lng: 42.6025 };

    lostMap = new google.maps.Map(document.getElementById('lostMap'), {
        center: defaultLocation,
        zoom: 13,
        mapTypeControl: false,
        streetViewControl: false
    });

    lostMarker = new google.maps.Marker({
        position: defaultLocation,
        map: lostMap,
        draggable: true
    });

    document.getElementById('latitude').value = defaultLocation.lat.toFixed(7);
    document.getElementById('longitude').value = defaultLocation.lng.toFixed(7);

    lostMap.addListener('click', function (event) {
        updateLostLocation(event.latLng);
    });

    lostMarker.addListener('dragend', function (event) {
        updateLostLocation(event.latLng);
    });
}

function updateLostLocation(latLng) {
    const lat = latLng.lat();
    const lng = latLng.lng();

    lostMarker.setPosition(latLng);

    document.getElementById('latitude').value = lat.toFixed(7);
    document.getElementById('longitude').value = lng.toFixed(7);

    const geocoder = new google.maps.Geocoder();

    geocoder.geocode({ location: { lat: lat, lng: lng } }, function (results, status) {
        if (status === 'OK' && results[0]) {
            document.getElementById('lost_location').value = results[0].formatted_address;
        }
    });
}
</script>



<script async defer
src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY; ?>&callback=initLostItemMap">
</script>

<?php include "includes/footer.php"; ?>