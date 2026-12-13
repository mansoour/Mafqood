<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Add Category";
$base_path = "../";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $category_name = trim($_POST['category_name']);
        $category_description = trim($_POST['category_description']);
        $category_image = null;

        if (!empty($_FILES['category_image']['name'])) {
            $upload_dir = "../uploads/categories/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $ext = strtolower(pathinfo($_FILES['category_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed) || !is_real_image($_FILES['category_image']['tmp_name'])) {
                $_SESSION['error'] = "Invalid image. Please upload a JPG, PNG or WebP picture.";
                header("Location: add-category.php");
                exit;
            }

            $new_name = "category_" . time() . "_" . rand(1000, 9999) . "." . $ext;
            $target = $upload_dir . $new_name;

            if (move_uploaded_file($_FILES['category_image']['tmp_name'], $target)) {
                $category_image = "uploads/categories/" . $new_name;
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO categories (category_name, category_description, category_image)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([
            $category_name,
            $category_description,
            $category_image
        ]);

        $_SESSION['success'] = "Category added successfully.";
        header("Location: categories.php");
        exit;

    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: add-category.php");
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
                    <h1 class="mf-section-title mb-2">Add Category</h1>
                    <p class="mf-page-subtitle">Create a new item category for the lost and found ecosystem.</p>
                </div>

                <?php if (!empty($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="mf-form-card">
                    <form method="POST" enctype="multipart/form-data">

                        <div class="mb-4">
                            <label class="form-label fw-bold">Category Name</label>
                            <input 
                                type="text" 
                                name="category_name" 
                                class="form-control" 
                                placeholder="e.g. Electronics, Pets, Documents"
                                required
                            >
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Category Description</label>
                            <textarea 
                                name="category_description" 
                                class="form-control" 
                                rows="5"
                                placeholder="Briefly describe what kind of items belong in this category..."
                                required
                            ></textarea>
                        </div>

                        <div class="mb-5">
                            <label class="form-label fw-bold">Category Image</label>

                            <label class="mf-category-upload w-100">
                                <input type="file" name="category_image" accept="image/*" hidden onchange="previewCategoryImage(event)">
                                <div id="uploadPreviewBox">
                                    <div class="mf-upload-cloud">
                                        <i class="bi bi-cloud-arrow-up"></i>
                                    </div>
                                    <strong>Drag and drop category icon</strong>
                                    <small>PNG, JPG or SVG up to 5MB</small>
                                </div>
                                <img id="categoryPreview" class="mf-category-preview d-none" alt="Preview">
                            </label>
                        </div>

                        <div class="d-flex gap-3">
                            <button type="submit" class="mf-btn-primary">
                                Save Category
                            </button>

                            <a href="categories.php" class="mf-btn-outline">
                                Cancel
                            </a>
                        </div>

                    </form>
                </div>

            </main>

        </div>
    </div>
</section>

<script>
function previewCategoryImage(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('categoryPreview');
    const box = document.getElementById('uploadPreviewBox');

    if (file) {
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
        box.classList.add('d-none');
    }
}
</script>

<?php include "../includes/footer.php"; ?>