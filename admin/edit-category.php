<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Edit Category";
$base_path = "../";

$category_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ? LIMIT 1");
$stmt->execute([$category_id]);
$category = $stmt->fetch();

if (!$category) {
    $_SESSION['error'] = "Category not found.";
    header("Location: categories.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $category_name = trim($_POST['category_name']);
        $category_description = trim($_POST['category_description']);
        $category_image = $category['category_image'];

        if (!empty($_FILES['category_image']['name'])) {
            $upload_dir = "../uploads/categories/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $ext = strtolower(pathinfo($_FILES['category_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed) || !is_real_image($_FILES['category_image']['tmp_name'])) {
                $_SESSION['error'] = "Invalid image. Please upload a JPG, PNG or WebP picture.";
                header("Location: edit-category.php?id=" . $category_id);
                exit;
            }

            $new_name = "category_" . time() . "_" . rand(1000, 9999) . "." . $ext;
            $target = $upload_dir . $new_name;

            if (move_uploaded_file($_FILES['category_image']['tmp_name'], $target)) {
                if (!empty($category['category_image']) && file_exists("../" . $category['category_image'])) {
                    unlink("../" . $category['category_image']);
                }

                $category_image = "uploads/categories/" . $new_name;
            }
        }

        $update = $pdo->prepare("
            UPDATE categories 
            SET category_name = ?, category_description = ?, category_image = ?
            WHERE category_id = ?
        ");

        $update->execute([
            $category_name,
            $category_description,
            $category_image,
            $category_id
        ]);

        $_SESSION['success'] = "Category updated successfully.";
        header("Location: categories.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: edit-category.php?id=" . $category_id);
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
                    <h1 class="mf-section-title mb-2">Edit Category</h1>
                    <p class="mf-page-subtitle">Update category information for the Mafqood ecosystem.</p>
                </div>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-4">

                        <div class="col-lg-8">
                            <div class="mf-form-card h-100">

                                <div class="mb-4">
                                    <label class="form-label fw-bold text-uppercase small">Category Name</label>
                                    <input 
                                        type="text" 
                                        name="category_name" 
                                        class="form-control"
                                        value="<?= htmlspecialchars($category['category_name']); ?>"
                                        required
                                    >
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold text-uppercase small">Category Description</label>
                                    <textarea 
                                        name="category_description" 
                                        class="form-control" 
                                        rows="6"
                                        required
                                    ><?= htmlspecialchars($category['category_description']); ?></textarea>
                                </div>

                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="mf-form-card h-100">
                                <label class="form-label fw-bold text-uppercase small mb-4">Category Visuals</label>

                                <div class="mb-4">
                                    <img 
                                        src="../<?= htmlspecialchars($category['category_image']); ?>" 
                                        id="currentCategoryImage"
                                        class="mf-edit-category-image"
                                        alt="<?= htmlspecialchars($category['category_name']); ?>"
                                        onerror="this.src='../assets/images/missing.png';"
                                    >
                                </div>

                                <label class="mf-edit-upload-box">
                                    <input type="file" name="category_image" accept="image/*" hidden onchange="previewEditCategory(event)">
                                    <div id="editUploadContent">
                                        <div class="mf-upload-cloud small-cloud">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                        </div>
                                        <strong>Click to upload</strong>
                                        <small>PNG, JPG or SVG (Max. 800x400px)</small>
                                    </div>
                                </label>
                            </div>
                        </div>

                    </div>

                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" class="mf-btn-primary">
                            <i class="bi bi-save"></i> Save Changes
                        </button>

                        <a href="categories.php" class="mf-btn-outline">
                            Cancel
                        </a>
                    </div>
                </form>

            </main>

        </div>
    </div>
</section>

<script>
function previewEditCategory(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('currentCategoryImage');

    if (file) {
        preview.src = URL.createObjectURL(file);
    }
}
</script>

<?php include "../includes/footer.php"; ?>