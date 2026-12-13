<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "You need to login as admin.";
    header("Location: ../login.php");
    exit;
}

$page_title = "Settings";
$base_path = "../";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Refuse the form if it did not come from our own page
    if (!check_csrf_token($_POST['token'] ?? '')) {
        $_SESSION['error'] = "Invalid request. Please try again.";
        header("Location: settings.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $gemini_key = trim($_POST['gemini_api_key'] ?? '');

            if ($gemini_key === '') {
                $_SESSION['error'] = "Please enter the Gemini API key.";
            } elseif (strlen($gemini_key) > 255 || preg_match('/\s/', $gemini_key)) {
                $_SESSION['error'] = "The key looks invalid. Copy it again from Google AI Studio.";
            } else {
                save_setting($pdo, 'gemini_api_key', $gemini_key);
                $_SESSION['success'] = "Gemini API key saved successfully.";
            }
        } elseif ($action === 'delete') {
            delete_setting($pdo, 'gemini_api_key');
            $_SESSION['success'] = "Gemini API key deleted. AI features are now turned off.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Something went wrong. Please try again.";
    }

    header("Location: settings.php");
    exit;
}

$gemini_key = get_setting($pdo, 'gemini_api_key');
$has_key = !empty($gemini_key);

// Edit mode: show the form even when a key exists
$editing = !$has_key || (($_GET['edit'] ?? '') === '1');

include "../includes/header.php";
?>

<section class="mf-section">
    <div class="container-fluid">
        <div class="mf-dashboard-layout">

            <?php include "../includes/sidebar.php"; ?>

            <main class="mf-dashboard-content p-5">

                <div class="mb-4">
                    <h1 class="mf-section-title mb-2">Settings</h1>
                    <p class="mf-page-subtitle">Manage system settings such as the AI (Gemini) API key.</p>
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

                    <h5 class="mf-form-section-title">
                        <span><i class="bi bi-cpu"></i></span> Gemini API Key
                    </h5>

                    <p class="text-muted small mb-4">
                        This key is used to analyze item images and to find matches between lost and found items.
                        Without a key, users can still add items manually, but AI features are turned off.
                        You can get a key from
                        <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener" class="text-mf-secondary fw-bold">Google AI Studio</a>.
                    </p>

                    <div class="mb-4">
                        <strong>Status:</strong>
                        <?php if ($has_key): ?>
                            <span class="badge bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Not set</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($has_key && !$editing): ?>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Current Key</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars(mask_secret($gemini_key)); ?>" readonly>
                        </div>

                        <div class="d-flex gap-3">
                            <a href="settings.php?edit=1" class="mf-btn-primary">
                                Edit Key
                            </a>

                            <form method="POST" onsubmit="return confirm('Delete the Gemini API key? AI features will stop working.');">
                                <input type="hidden" name="token" value="<?= csrf_token(); ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-outline-danger px-4">
                                    Delete Key
                                </button>
                            </form>
                        </div>

                    <?php else: ?>

                        <form method="POST" autocomplete="off">
                            <input type="hidden" name="token" value="<?= csrf_token(); ?>">
                            <input type="hidden" name="action" value="save">

                            <div class="mb-4">
                                <label class="form-label fw-bold">
                                    <?= $has_key ? 'New Gemini API Key' : 'Gemini API Key'; ?>
                                </label>
                                <input
                                    type="password"
                                    name="gemini_api_key"
                                    class="form-control"
                                    placeholder="Paste your Gemini API key here"
                                    required
                                >
                            </div>

                            <div class="d-flex gap-3">
                                <button type="submit" class="mf-btn-primary">
                                    <?= $has_key ? 'Update Key' : 'Add Key'; ?>
                                </button>

                                <?php if ($has_key): ?>
                                    <a href="settings.php" class="mf-btn-outline">
                                        Cancel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>

                    <?php endif; ?>

                </div>

            </main>

        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>
