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
