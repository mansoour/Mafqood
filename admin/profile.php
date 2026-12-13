<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "My Profile";
$base_path = "../";

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "User not found.";
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $gender = $_POST['gender'];
        $city = $_POST['city'];
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        $password = trim($_POST['password']);

        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $check->execute([$email, $user_id]);

        if ($check->fetch()) {
            $_SESSION['error'] = "Email already used by another account.";
            header("Location: profile.php");
            exit;
        }

        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $update = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, email = ?, phone = ?, password = ?, gender = ?, city = ?, latitude = ?, longitude = ?
                WHERE user_id = ?
            ");

            $update->execute([
                $full_name,
                $email,
                $phone,
                $hashed_password,
                $gender,
                $city,
                $latitude,
                $longitude,
                $user_id
            ]);
        } else {
            $update = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, email = ?, phone = ?, gender = ?, city = ?, latitude = ?, longitude = ?
                WHERE user_id = ?
            ");

            $update->execute([
                $full_name,
                $email,
                $phone,
                $gender,
                $city,
                $latitude,
                $longitude,
                $user_id
            ]);
        }

        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        $_SESSION['success'] = "Profile updated successfully.";

        header("Location: profile.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: profile.php");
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
                    <h1 class="mf-section-title mb-2">My Profile</h1>
                    <p class="mf-page-subtitle">Update your personal information</p>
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

                <div class="mf-form-card">
                    <form method="POST">

                        <div class="row g-4">

                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">Full Name</label>
                                <input 
                                    type="text" 
                                    name="full_name" 
                                    class="form-control" 
                                    value="<?= htmlspecialchars($user['full_name']); ?>" 
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">Email Address</label>
                                <input 
                                    type="email" 
                                    name="email" 
                                    class="form-control" 
                                    value="<?= htmlspecialchars($user['email']); ?>" 
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">Phone Number</label>
                                <input 
                                    type="text" 
                                    name="phone" 
                                    class="form-control" 
                                    value="<?= htmlspecialchars($user['phone']); ?>"
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">Password</label>
                                <div class="position-relative">
                                    <input 
                                        type="password" 
                                        name="password" 
                                        id="passwordInput"
                                        class="form-control" 
                                        placeholder="Leave empty to keep current password"
                                    >
                                    <button type="button" class="mf-password-toggle" onclick="togglePassword()">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">City</label>
                                <select name="city" id="citySelect" class="form-select" required>
                                    <?php
                                    $cities = ['Bisha', 'Riyadh', 'Jeddah', 'Abha', 'Makkah', 'Madinah', 'Dammam', 'Najran', 'Tabuk', 'Jazan', 'Al Khobar'];
                                    foreach ($cities as $city):
                                    ?>
                                        <option value="<?= $city; ?>" <?= $user['city'] === $city ? 'selected' : ''; ?>>
                                            <?= $city; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        </div>

                        <div class="mt-5">
                            <label class="form-label text-uppercase fw-bold small">
                                Select Your Location
                            </label>

                            <div id="map" class="mf-profile-map"></div>

                            <small class="text-muted d-block mt-2">
                                Drag marker or click on map to set your default search area.
                            </small>
                        </div>

                        <div class="row g-4 mt-2">
                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">Latitude</label>
                                <input 
                                    type="text" 
                                    name="latitude" 
                                    id="latitude" 
                                    class="form-control" 
                                    value="<?= htmlspecialchars($user['latitude']); ?>" 
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-uppercase fw-bold small">Longitude</label>
                                <input 
                                    type="text" 
                                    name="longitude" 
                                    id="longitude" 
                                    class="form-control" 
                                    value="<?= htmlspecialchars($user['longitude']); ?>" 
                                    required
                                >
                            </div>
                        </div>

                        <hr class="my-5">

                        <div class="d-flex justify-content-end gap-3">
                            <a href="dashboard.php" class="mf-btn-outline">
                                Cancel
                            </a>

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
let map;
let marker;

function initMap() {
    const defaultLat = <?= !empty($user['latitude']) ? $user['latitude'] : 19.9843; ?>;
    const defaultLng = <?= !empty($user['longitude']) ? $user['longitude'] : 42.6025; ?>;

    const defaultLocation = {
        lat: parseFloat(defaultLat),
        lng: parseFloat(defaultLng)
    };

    map = new google.maps.Map(document.getElementById("map"), {
        zoom: 13,
        center: defaultLocation
    });

    marker = new google.maps.Marker({
        position: defaultLocation,
        map: map,
        draggable: true
    });

    marker.addListener("dragend", function (event) {
        setLatLng(event.latLng);
    });

    map.addListener("click", function (event) {
        marker.setPosition(event.latLng);
        setLatLng(event.latLng);
    });
}

function setLatLng(location) {
    document.getElementById("latitude").value = location.lat().toFixed(7);
    document.getElementById("longitude").value = location.lng().toFixed(7);
}

function togglePassword() {
    const input = document.getElementById("passwordInput");
    input.type = input.type === "password" ? "text" : "password";
}
</script>

<script src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY; ?>&callback=initMap" async defer></script>


<?php include "../includes/footer.php"; ?>