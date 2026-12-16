<?php
declare(strict_types=1);

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$role = $user['role'] ?? 'user';

$navItems = match ($role) {
    'admin' => [
        ['label' => 'Dashboard',     'href' => 'admin/dashboard.php',     'icon' => 'fa-gauge-high'],
        ['label' => 'Complaints',    'href' => 'admin/complaints.php',    'icon' => 'fa-folder-open'],
        ['label' => 'Departments',   'href' => 'admin/departments.php',   'icon' => 'fa-building'],
        ['label' => 'Staff',         'href' => 'admin/staff.php',         'icon' => 'fa-user-tie'],
        ['label' => 'Users',         'href' => 'admin/users.php',         'icon' => 'fa-users'],
        ['label' => 'Categories',    'href' => 'admin/categories.php',    'icon' => 'fa-tags'],
        ['label' => 'Reports',       'href' => 'admin/reports.php',       'icon' => 'fa-chart-column'],
        ['label' => 'Feedback',      'href' => 'admin/feedback.php',      'icon' => 'fa-star'],
        ['label' => 'Notifications', 'href' => 'admin/notifications.php', 'icon' => 'fa-bell'],
    ],
    'staff' => [
        ['label' => 'Dashboard',           'href' => 'staff/dashboard.php',           'icon' => 'fa-gauge-high'],
        ['label' => 'Assigned Complaints', 'href' => 'staff/assigned-complaints.php', 'icon' => 'fa-clipboard-list'],
        ['label' => 'Profile',             'href' => 'staff/profile.php',             'icon' => 'fa-user-gear'],
    ],
    default => [
        ['label' => 'Dashboard',        'href' => 'user/dashboard.php',        'icon' => 'fa-gauge-high'],
        ['label' => 'Submit Complaint', 'href' => 'user/submit-complaint.php', 'icon' => 'fa-circle-plus'],
        ['label' => 'My Complaints',    'href' => 'user/my-complaints.php',    'icon' => 'fa-list-check'],
        ['label' => 'Track Complaint',  'href' => 'user/track-complaint.php',  'icon' => 'fa-magnifying-glass-location'],
        ['label' => 'Feedback',         'href' => 'user/feedback.php',         'icon' => 'fa-star'],
        ['label' => 'Notifications',    'href' => 'user/notifications.php',    'icon' => 'fa-bell'],
        ['label' => 'Profile',          'href' => 'user/profile.php',          'icon' => 'fa-user-gear'],
    ],
};
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <div class="brand-mark">
            <i class="fa-solid fa-shield-halved"></i>
        </div>
        <div>
            <div class="brand-title">GrievanceDesk</div>
            <div class="brand-subtitle">Enterprise Portal</div>
        </div>
        <button type="button" class="btn btn-sm btn-link text-white d-lg-none ms-auto" id="sidebarClose" aria-label="Close navigation">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="sidebar-section-label"><?= e(strtoupper($role)) ?> MENU</div>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <?php $isActive = basename($item['href']) === $currentScript; ?>
            <a href="<?= e(url($item['href'])) ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?>">
                <i class="fa-solid <?= e($item['icon']) ?>"></i>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= e(url('logout.php')) ?>" class="sidebar-link text-danger-subtle">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Sign Out</span>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop"></div>
