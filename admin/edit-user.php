<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Edit User";
$base_path = "../";

$user_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found.";
    header("Location: users.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $gender = $_POST['gender'];
        $city = $_POST['city'];
        $role = $_POST['role'];
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        $password = trim($_POST['password']);

        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $check->execute([$email, $user_id]);

        if ($check->fetch()) {
            $_SESSION['error'] = "Email already exists.";
            header("Location: edit-user.php?id=" . $user_id);
            exit;
        }

        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $update = $pdo->prepare("
                UPDATE users 
                SET full_name=?, email=?, phone=?, password=?, gender=?, city=?, latitude=?, longitude=?, role=?
                WHERE user_id=?
            ");

            $update->execute([
                $full_name, $email, $phone, $hashed_password, $gender, $city,
                $latitude, $longitude, $role, $user_id
            ]);
        } else {
            $update = $pdo->prepare("
                UPDATE users 
                SET full_name=?, email=?, phone=?, gender=?, city=?, latitude=?, longitude=?, role=?
                WHERE user_id=?
            ");

            $update->execute([
                $full_name, $email, $phone, $gender, $city,
                $latitude, $longitude, $role, $user_id
            ]);
        }

        $_SESSION['success'] = "User updated successfully.";
        header("Location: users.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: edit-user.php?id=" . $user_id);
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
                    <h1 class="mf-section-title mb-2">Edit User</h1>
                    <p class="mf-page-subtitle">Update user account information</p>
                </div>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="mf-form-card">
                    <form method="POST">

                        <h5 class="mf-form-section-title">
                            <span><i class="bi bi-person"></i></span> Basic Information
                        </h5>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Leave empty to keep current password">
                            </div>
                        </div>

                        <hr>

                        <h5 class="mf-form-section-title">
                            <span><i class="bi bi-people"></i></span> User Role & Demographics
                        </h5>

                        <div class="row g-4 mb-4">
                            <div class="col-md-4">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">City</label>
                                <select name="city" class="form-select" required>
                                    <?php
                                    $cities = ['Bisha','Riyadh','Jeddah','Abha','Makkah','Madinah','Dammam','Najran','Tabuk','Jazan','Al Khobar'];
                                    foreach ($cities as $city):
                                    ?>
                                        <option value="<?= $city; ?>" <?= $user['city'] === $city ? 'selected' : ''; ?>>
                                            <?= $city; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">User Role</label>
                                <select name="role" class="form-select" required>
                                    <option value="User" <?= $user['role'] === 'User' ? 'selected' : ''; ?>>User</option>
                                    <option value="Admin" <?= $user['role'] === 'Admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Select Your Location</label>
                            <div id="map" class="mf-profile-map"></div>
                            <small class="text-muted">Drag marker or click on map to set user location.</small>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude" id="latitude" class="form-control" value="<?= htmlspecialchars($user['latitude']); ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude" id="longitude" class="form-control" value="<?= htmlspecialchars($user['longitude']); ?>">
                            </div>
                        </div>

                        <hr class="my-5">

                        <div class="d-flex justify-content-end gap-3">
                            <a href="users.php" class="mf-btn-outline">Cancel</a>
                            <button type="submit" class="mf-btn-primary">
                                <i class="bi bi-save"></i> Save Changes
                            </button>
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
    const lat = <?= !empty($user['latitude']) ? $user['latitude'] : 19.9843; ?>;
    const lng = <?= !empty($user['longitude']) ? $user['longitude'] : 42.6025; ?>;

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

<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD2kEjjEH7VC-SB8sEkCnYZg9wCBkjKQcs&callback=initMap" async defer></script>


<?php include "../includes/footer.php"; ?>