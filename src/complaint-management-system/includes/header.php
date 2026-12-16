<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$pdo = getDB();

$unreadCount = 0;
$recentNotifications = [];
if ($user) {
    $unreadCount = count_unread_notifications($pdo, $user['role'], $user['id']);
    $recentNotifications = get_recent_notifications($pdo, $user['role'], $user['id'], 5);
}

$notifPage = match ($user['role'] ?? 'user') {
    'admin' => 'admin/notifications.php',
    'staff' => 'staff/dashboard.php#notifications',
    default => 'user/notifications.php',
};

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="app-body">
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="btn btn-icon d-lg-none" id="sidebarToggle" aria-label="Toggle navigation">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <div class="topbar-breadcrumb">
                        <span><?= e(ucfirst($user['role'] ?? 'Portal')) ?> Workspace</span>
                        <span aria-hidden="true">/</span>
                        <span class="text-dark fw-semibold"><?= e($pageTitle) ?></span>
                    </div>
                </div>
            </div>

            <div class="topbar-right">
                <div class="dropdown">
                    <button class="btn btn-light position-relative topbar-icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="notif-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notif-dropdown shadow-sm">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <span class="fw-semibold small">Notifications</span>
                            <span class="text-muted small"><?= $unreadCount ?> unread</span>
                        </div>
                        <div class="notif-list">
                            <?php if (empty($recentNotifications)): ?>
                                <div class="p-3 text-center text-muted small">No notifications yet.</div>
                            <?php else: ?>
                                <?php foreach ($recentNotifications as $n): ?>
                                    <a href="<?= e(url($notifPage)) ?>" class="dropdown-item notif-item <?= (int)$n['is_read'] === 0 ? 'notif-unread' : '' ?>">
                                        <div class="fw-semibold small text-truncate"><?= e($n['title']) ?></div>
                                        <div class="text-muted small text-truncate"><?= e($n['message']) ?></div>
                                        <div class="text-muted mt-1" style="font-size: 11px;"><?= e(format_date($n['created_at'])) ?></div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="border-top text-center py-2">
                            <a href="<?= e(url($notifPage)) ?>" class="small fw-semibold text-decoration-none">View all notifications</a>
                        </div>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2 user-chip" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar-circle"><?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?></span>
                        <span class="d-none sm-inline text-start">
                            <span class="d-block fw-semibold small lh-sm"><?= e($user['name'] ?? '') ?></span>
                            <span class="d-block text-muted text-capitalize" style="font-size: 11px;"><?= e($user['role'] ?? '') ?></span>
                        </span>
                        <i class="fa-solid fa-chevron-down small text-muted ms-1"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <?php if (($user['role'] ?? '') === 'user'): ?>
                            <li><a class="dropdown-item" href="<?= e(url('user/profile.php')) ?>"><i class="fa-regular fa-user me-2"></i>My Profile</a></li>
                        <?php elseif (($user['role'] ?? '') === 'staff'): ?>
                            <li><a class="dropdown-item" href="<?= e(url('staff/profile.php')) ?>"><i class="fa-regular fa-user me-2"></i>My Profile</a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign Out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="app-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-xs" role="alert" data-auto-dismiss="true">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
