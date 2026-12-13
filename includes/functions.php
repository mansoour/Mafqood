<?php
// Shared helper functions (loaded by config/db.php)

/**
 * CSRF protection.
 * Every link or form that changes data (delete, approve, reject...) carries
 * a secret token that only this user's session knows. A link made by another
 * website cannot know the token, so the action is refused.
 */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function check_csrf_token($token)
{
    return !empty($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Upload safety.
 * Checking the file extension is not enough: anyone can rename shell.php to
 * shell.jpg. getimagesize() opens the file and reads it as an image, so it
 * only succeeds for real JPG / PNG / WebP pictures.
 */
function is_real_image($tmp_path)
{
    if (empty($tmp_path) || !is_uploaded_file($tmp_path)) {
        return false;
    }

    $info = @getimagesize($tmp_path);

    if ($info === false) {
        return false;
    }

    return in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp']);
}

/**
 * Settings (stored in the `settings` table as key / value pairs).
 * Used for things the admin can change from the dashboard,
 * like the Gemini API key.
 */
function get_setting($pdo, $key)
{
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();

    return $value === false ? null : $value;
}

function save_setting($pdo, $key, $value)
{
    $stmt = $pdo->prepare("
        INSERT INTO settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
    $stmt->execute([$key, $value]);
}

function delete_setting($pdo, $key)
{
    $stmt = $pdo->prepare("DELETE FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
}

/**
 * Show only the end of a secret, e.g. "************************hC4"
 */
function mask_secret($value)
{
    $value = (string) $value;

    if (strlen($value) <= 6) {
        return str_repeat('*', strlen($value));
    }

    return str_repeat('*', strlen($value) - 4) . substr($value, -4);
}
