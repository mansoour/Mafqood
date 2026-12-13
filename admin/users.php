<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Users Management";
$base_path = "../";

$stmt = $pdo->query("
    SELECT 
        user_id,
        full_name,
        email,
        phone,
        gender,
        city,
        latitude,
        longitude,
        role,
        created_at
    FROM users
    ORDER BY created_at DESC
");
$users = $stmt->fetchAll();

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="mf-section-title mb-1">Users Management</h1>
                        <p class="mf-page-subtitle">
                            View, add, edit, and delete system users
                        </p>
                    </div>

                    <a href="add-user.php" class="mf-btn-primary">
                        <i class="bi bi-person-plus"></i> Add User
                    </a>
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

                <div class="mf-table-card">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Gender</th>
                                    <th>City</th>
                                    <th>Location</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($users)): ?>
                                    <?php foreach ($users as $user): ?>

                                        <tr>

                                            <td>
                                                <strong><?= htmlspecialchars($user['full_name']); ?></strong>
                                            </td>

                                            <td><?= htmlspecialchars($user['email']); ?></td>

                                            <td><?= htmlspecialchars($user['phone']); ?></td>

                                            <td><?= htmlspecialchars($user['gender']); ?></td>

                                            <td><?= htmlspecialchars($user['city']); ?></td>

                                            <td>
                                                <small class="text-muted">
                                                    <?= $user['latitude']; ?>,<br>
                                                    <?= $user['longitude']; ?>
                                                </small>
                                            </td>

                                            <td>
                                                <span class="mf-badge <?= $user['role'] === 'Admin' ? 'mf-badge-ai' : 'mf-badge-found'; ?>">
                                                    <?= strtoupper($user['role']); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <small class="text-muted">
                                                    <?= date('M d, Y', strtotime($user['created_at'])); ?>
                                                </small>
                                            </td>

                                            <td>
                                                <a href="edit-user.php?id=<?= $user['user_id']; ?>" class="mf-action-btn edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <a href="delete-user.php?id=<?= $user['user_id']; ?>&token=<?= csrf_token(); ?>" 
                                                   class="mf-action-btn delete"
                                                   onclick="return confirm('Are you sure you want to delete this user?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">
                                            No users found.
                                        </td>
                                    </tr>
                                <?php endif; ?>

                            </tbody>

                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>