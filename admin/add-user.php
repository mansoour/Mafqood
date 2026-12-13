<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Add User";
$base_path = "../";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = $_POST['password'];
        $gender = $_POST['gender'];
        $city = $_POST['city'];
        $role = $_POST['role'];
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];

        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $_SESSION['error'] = "Email already exists.";
            header("Location: add-user.php");
            exit;
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO users 
            (full_name, email, phone, password, gender, city, latitude, longitude, role)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $full_name, $email, $phone, $hashed_password, $gender,
            $city, $latitude, $longitude, $role
        ]);

        $_SESSION['success'] = "User added successfully.";
        header("Location: users.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: add-user.php");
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
                    <h1 class="mf-section-title mb-2">Add User</h1>
                    <p class="mf-page-subtitle">Create a new user account</p>
                </div>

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
                                <label class="form-label">Full Name</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="text" name="phone" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">City</label>
                                <select name="city" class="form-select" required>
                                    <option value="Bisha">Bisha</option>
                                    <option value="Riyadh">Riyadh</option>
                                    <option value="Jeddah">Jeddah</option>
                                    <option value="Abha">Abha</option>
                                    <option value="Makkah">Makkah</option>
                                    <option value="Madinah">Madinah</option>
                                    <option value="Dammam">Dammam</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">User Role</label>
                                <select name="role" class="form-select" required>
                                    <option value="User">User</option>
                                    <option value="Admin">Admin</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="form-label">Select User Location</label>
                            <div id="map" class="mf-profile-map"></div>
                        </div>

                        <div class="row g-4 mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude" id="latitude" class="form-control" value="19.9843000">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude" id="longitude" class="form-control" value="42.6025000">
                            </div>
                        </div>

                        <hr class="my-5">

                        <div class="d-flex justify-content-end gap-3">
                            <a href="users.php" class="mf-btn-outline">Cancel</a>
                            <button type="submit" class="mf-btn-primary">Add User</button>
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
    const location = { lat: 19.9843, lng: 42.6025 };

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