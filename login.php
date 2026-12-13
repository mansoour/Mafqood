<?php
session_start();
require_once "config/db.php";

$page_title = "Login";
$base_path = "";

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: users/dashboard.php");
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        $_SESSION['success'] = "Login successful. Welcome back.";

        if ($user['role'] === 'Admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: users/dashboard.php");
        }
        exit;
    } else {
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: login.php");
        exit;
    }
}

include "includes/header.php";
?>

<section class="mf-auth-section">
    <div class="container">

        <div class="text-center mb-4">
            <h1 class="mf-section-title mb-2">Login</h1>
            <p class="mf-page-subtitle">
                Access your account to manage lost and found items
            </p>
        </div>

        <div class="mf-auth-card mx-auto">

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

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input 
                        type="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="your@email.com" 
                        required
                    >
                </div>

                <div class="mb-2">
                    <label class="form-label">Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="********" 
                        required
                    >
                </div>

                <button type="submit" class="mf-btn-primary w-100 mt-4">
                    Login
                </button>

                <p class="text-center mt-4 mb-0 small text-muted">
                    Don’t have an account?
                    <a href="register.php" class="text-mf-secondary fw-bold">Sign Up</a>
                </p>

            </form>
        </div>

    </div>
</section>

<?php include "includes/footer.php"; ?>