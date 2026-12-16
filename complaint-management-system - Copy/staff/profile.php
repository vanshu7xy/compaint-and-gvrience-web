<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('staff');
$pdo = getDB();
$sid = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = clean_input($_POST['full_name'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        if (mb_strlen($fullName) < 2) {
            set_flash('danger', 'Name must be at least 2 characters.');
        } else {
            $pdo->prepare("UPDATE staff SET full_name = :name, phone = :phone WHERE id = :id")
                ->execute([':name' => $fullName, ':phone' => $phone ?: null, ':id' => $sid]);
            $_SESSION['user_name'] = $fullName;
            log_activity($pdo, 'staff', $sid, $fullName, 'UPDATE_PROFILE', 'staff', $sid, 'Updated staff profile');
            set_flash('success', 'Profile updated.');
        }
        redirect('staff/profile.php');
    }

    if ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare("SELECT password_hash FROM staff WHERE id = :id");
        $stmt->execute([':id' => $sid]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            set_flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            set_flash('danger', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            set_flash('danger', 'Passwords do not match.');
        } else {
            $pdo->prepare("UPDATE staff SET password_hash = :hash WHERE id = :id")
                ->execute([':hash' => password_hash($new, PASSWORD_DEFAULT), ':id' => $sid]);
            log_activity($pdo, 'staff', $sid, $user['name'], 'CHANGE_PASSWORD', 'staff', $sid, 'Changed password');
            set_flash('success', 'Password updated successfully.');
        }
        redirect('staff/profile.php');
    }
}

$stmt = $pdo->prepare(
    "SELECT s.*, d.name AS department_name FROM staff s LEFT JOIN departments d ON d.id = s.department_id WHERE s.id = :id"
);
$stmt->execute([':id' => $sid]);
$staff = $stmt->fetch();

$pageTitle = 'Staff Profile';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="panel-card p-4">
            <h1 class="h5 fw-bold mb-3">Staff Profile</h1>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($staff['full_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" class="form-control" value="<?= e($staff['email']) ?>" disabled>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Department</label>
                        <input type="text" class="form-control" value="<?= e($staff['department_name'] ?? 'Unassigned') ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Designation</label>
                        <input type="text" class="form-control" value="<?= e($staff['designation']) ?>" disabled>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($staff['phone'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-card p-4">
            <h2 class="h5 fw-bold mb-3">Security &amp; Password</h2>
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
                <button type="submit" class="btn btn-outline-primary">Change Password</button>
            </form>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
