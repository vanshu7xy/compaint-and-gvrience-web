<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $pdo = getDB();
    $u = current_user();
    if ($u) {
        log_activity($pdo, $u['role'], $u['id'], $u['name'], 'LOGOUT', $u['role'], $u['id'], 'Signed out');
    }
}

logout_user_session();
session_start();
set_flash('info', 'You have been signed out securely.');
redirect('login.php');
