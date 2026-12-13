<?php
$page_title = "Create Account";
$base_path = "";
include "includes/header.php";

if (isset($_SESSION['user_id'])) {
    header("Location: users/dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $gender = $_POST['gender'];
    $city = $_POST['city'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $check->execute([$email]);

    if ($check->rowCount() > 0) {
        $_SESSION['error'] = "Email already exists.";
        header("Location: register.php");
        exit;
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            INSERT INTO users 
            (full_name, email, phone, password, gender, city, latitude, longitude, role)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'User')
        ");

        $stmt->execute([
            $full_name,
            $email,
            $phone,
            $hashed_password,
            $gender,
            $city,
            $latitude,
            $longitude
        ]);

        $_SESSION['success'] = "Account created successfully. You can login now.";
        header("Location: login.php");
        exit;
    }
}
?>

<section class="mf-auth-section">
    <div class="container">

        <div class="text-center mb-4">
            <h1 class="mf-section-title mb-2">Create Account</h1>
            <p class="mf-page-subtitle">
                Register to report and find lost items
            </p>
        </div>

        <div class="mf-auth-card mf-register-card mx-auto">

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

               <form method="POST">

                <div class="row g-4">

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="bi bi-person"></i> Full Name
                        </label>
                        <input 
                            type="text" 
                            name="full_name" 
                            class="form-control" 
                            placeholder="Hanaa Al-Shahrani" 
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="bi bi-envelope"></i> Email
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            class="form-control" 
                            placeholder="hanaa@gmail.com" 
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="bi bi-phone"></i> Phone
                        </label>
                        <input 
                            type="text" 
                            name="phone" 
                            class="form-control" 
                            placeholder="+966 50 000 0000"
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="bi bi-lock"></i> Password
                        </label>
                        <input 
                            type="password" 
                            name="password" 
                            class="form-control" 
                            placeholder="********" 
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="bi bi-gender-ambiguous"></i> Gender
                        </label>
                        <select name="gender" class="form-select" required>
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <i class="bi bi-building"></i> City
                        </label>
                        <select name="city" class="form-select" required>
                            <option value="">Select Saudi City</option>
                            <option value="Bisha">Bisha</option>
                            <option value="Riyadh">Riyadh</option>
                            <option value="Jeddah">Jeddah</option>
                            <option value="Abha">Abha</option>
                            <option value="Makkah">Makkah</option>
                            <option value="Madinah">Madinah</option>
                            <option value="Dammam">Dammam</option>
                            <option value="Najran">Najran</option>
                            <option value="Tabuk">Tabuk</option>
                            <option value="Jazan">Jazan</option>
                            <option value="Al Khobar">Al Khobar</option>
                        </select>
                    </div>

                </div>

                <div class="mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0">
                            <i class="bi bi-geo-alt text-mf-secondary"></i> Select Your Location
                        </label>
                        <span class="mf-required-badge">REQUIRED</span>
                    </div>

                    <div class=" mf-register-map">
                        <i class="bi bi-map"></i>
                        <div id="map" class="mf-register-map"></div>
                    </div>
                </div>

                <div class="row g-4 mt-1">
                    <div class="col-md-6">
                        <label class="form-label">Latitude</label>
                        <input 
                            type="text" 
                             name="latitude" id="latitude" 
                            class="form-control text-center" 
                            placeholder="24.7136° N"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Longitude</label>
                        <input 
                            type="text" 
                            name="longitude" id="longitude"
                            class="form-control text-center" 
                            placeholder="46.6753° E"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="mf-btn-primary w-100 mt-4">
                    Create Account
                </button>

                <p class="text-center mt-4 mb-0 small text-muted">
                    Already have an account?
                    <a href="login.php" class="text-mf-secondary fw-bold">Login</a>
                </p>

            </form>
        </div>

    </div>
</section>


<script>
let map, marker;

function initMap() {
    const defaultLocation = { lat: 19.9843, lng: 42.6025 }; // Bisha

    map = new google.maps.Map(document.getElementById("map"), {
        zoom: 13,
        center: defaultLocation,
    });

    marker = new google.maps.Marker({
        position: defaultLocation,
        map: map,
        draggable: true
    });

    // set default values
    document.getElementById("latitude").value = defaultLocation.lat;
    document.getElementById("longitude").value = defaultLocation.lng;

    // click on map
    map.addListener("click", function (e) {
        setMarker(e.latLng);
    });

    // drag marker
    marker.addListener("dragend", function (e) {
        setInputs(e.latLng);
    });
}

function setMarker(location) {
    marker.setPosition(location);
    setInputs(location);
}

function setInputs(location) {
    document.getElementById("latitude").value = location.lat();
    document.getElementById("longitude").value = location.lng();
}
</script>


<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyD2kEjjEH7VC-SB8sEkCnYZg9wCBkjKQcs&callback=initMap" async defer></script>


<?php include "includes/footer.php"; ?>