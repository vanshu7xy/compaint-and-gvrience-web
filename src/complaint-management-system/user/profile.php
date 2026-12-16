<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('user');
$pdo = getDB();
$uid = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = clean_input($_POST['full_name'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $address = clean_input($_POST['address'] ?? '');

        if (mb_strlen($fullName) < 2) {
            set_flash('danger', 'Full name must be at least 2 characters.');
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = :name, phone = :phone, address = :addr WHERE id = :id");
            $stmt->execute([':name' => $fullName, ':phone' => $phone ?: null, ':addr' => $address ?: null, ':id' => $uid]);
            $_SESSION['user_name'] = $fullName;
            log_activity($pdo, 'user', $uid, $fullName, 'UPDATE_PROFILE', 'users', $uid, 'Updated profile information');
            set_flash('success', 'Profile details updated.');
        }
        redirect('user/profile.php');
    }

    if ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id");
        $stmt->execute([':id' => $uid]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            set_flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            set_flash('danger', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            set_flash('danger', 'New password and confirmation do not match.');
        } else {
            $upd = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            $upd->execute([':hash' => password_hash($new, PASSWORD_DEFAULT), ':id' => $uid]);
            log_activity($pdo, 'user', $uid, $user['name'], 'CHANGE_PASSWORD', 'users', $uid, 'Password updated');
            set_flash('success', 'Password changed successfully.');
        }
        redirect('user/profile.php');
    }
}

$stmt = $pdo->prepare("SELECT id, full_name, email, phone, address, created_at FROM users WHERE id = :id");
$stmt->execute([':id' => $uid]);
$profile = $stmt->fetch();

$pageTitle = 'My Profile';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="panel-card p-4">
            <h1 class="h5 fw-bold mb-3">Profile Details</h1>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($profile['full_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email Address</label>
                    <input type="email" class="form-control" value="<?= e($profile['email']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($profile['phone'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Address / Residence</label>
                    <input type="text" name="address" class="form-control" value="<?= e($profile['address'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-card p-4">
            <h2 class="h5 fw-bold mb-3">Change Password</h2>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">New Password</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-outline-primary">Update Password</button>
            </form>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
