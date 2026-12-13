<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? 'User';

function sidebarActive($page)
{
    global $current_page;
    return $current_page === $page ? 'active' : '';
}
?>

<aside class="mf-sidebar" style="margin-left: -10px;">

    <?php if ($user_role === 'Admin'): ?>

        <a href="<?= $base_path; ?>admin/dashboard.php" class="mf-sidebar-link <?= sidebarActive('dashboard.php'); ?>">
            <i class="bi bi-grid-fill"></i> Dashboard
        </a>

        <a href="<?= $base_path; ?>admin/profile.php" class="mf-sidebar-link <?= sidebarActive('profile.php'); ?>">
            <i class="bi bi-person"></i> Profile
        </a>

        <a href="<?= $base_path; ?>admin/users.php" class="mf-sidebar-link <?= sidebarActive('users.php'); ?>">
            <i class="bi bi-people"></i> Users
        </a>

        <a href="<?= $base_path; ?>admin/categories.php" class="mf-sidebar-link <?= sidebarActive('categories.php'); ?>">
            <i class="bi bi-diagram-3"></i> Categories
        </a>

        <a href="<?= $base_path; ?>admin/lost-items.php" class="mf-sidebar-link <?= sidebarActive('lost-items.php'); ?>">
            <i class="bi bi-search"></i> Lost Items
        </a>

        <a href="<?= $base_path; ?>admin/found-items.php" class="mf-sidebar-link <?= sidebarActive('found-items.php'); ?>">
            <i class="bi bi-archive"></i> Found Items
        </a>

        <a href="<?= $base_path; ?>admin/claim-requests.php" class="mf-sidebar-link <?= sidebarActive('claim-requests.php'); ?>">
            <i class="bi bi-card-checklist"></i> Claim Requests
        </a>

        <a href="<?= $base_path; ?>admin/matched-items.php" class="mf-sidebar-link <?= sidebarActive('matched-items.php'); ?>">
            <i class="bi bi-card-checklist"></i> Matched Item
        </a>

        <a href="<?= $base_path; ?>admin/settings.php" class="mf-sidebar-link <?= sidebarActive('settings.php'); ?>">
            <i class="bi bi-gear"></i> Settings
        </a>

        <a href="<?= $base_path; ?>inbox.php" class="mf-sidebar-link <?= in_array($current_page, ['inbox.php', 'chat.php']) ? 'active' : ''; ?>">
            <i class="bi bi-chat-dots"></i> Messages
        </a>

    <?php else: ?>

        <a href="<?= $base_path; ?>users/dashboard.php" class="mf-sidebar-link <?= sidebarActive('dashboard.php'); ?>">
            <i class="bi bi-house-door-fill"></i> HomePage
        </a>

        <a href="<?= $base_path; ?>users/profile.php" class="mf-sidebar-link <?= sidebarActive('profile.php'); ?>">
            <i class="bi bi-person"></i> Profile
        </a>

        <a href="<?= $base_path; ?>users/my-lost-items.php" class="mf-sidebar-link <?= sidebarActive('my-lost-items.php'); ?>">
            <i class="bi bi-search"></i> My Lost Items
        </a>

        <a href="<?= $base_path; ?>users/my-found-items.php" class="mf-sidebar-link <?= sidebarActive('my-found-items.php'); ?>">
            <i class="bi bi-archive"></i> My Found Items
        </a>

        <a href="<?= $base_path; ?>users/my-claim-requests.php" class="mf-sidebar-link <?= sidebarActive('my-claim-requests.php'); ?>">
            <i class="bi bi-diagram-3"></i> Claim Requests
        </a>

        <a href="<?= $base_path; ?>users/my-matched-items.php" class="mf-sidebar-link <?= sidebarActive('my-matched-items.php'); ?>">
            <i class="bi bi-diagram-3"></i> Matched Item
        </a>

        <a href="<?= $base_path; ?>inbox.php" class="mf-sidebar-link <?= in_array($current_page, ['inbox.php', 'chat.php']) ? 'active' : ''; ?>">
            <i class="bi bi-chat-dots"></i> Messages
        </a>

    <?php endif; ?>

</aside>