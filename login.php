<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect_by_role((string) $_SESSION['user_role']);
}

$error = '';
$emailValue = '';
$selectedRole = $_POST['role'] ?? 'user';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailValue = clean_input($_POST['email'] ?? '');
    $password   = (string) ($_POST['password'] ?? '');
    $role       = in_array($selectedRole, ['user', 'staff', 'admin'], true) ? $selectedRole : 'user';

    if (!filter_var($emailValue, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $pdo = getDB();
        $table = match ($role) {
            'admin' => 'admin',
            'staff' => 'staff',
            default => 'users',
        };

        $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $emailValue]);
        $account = $stmt->fetch();

        if (!$account || !password_verify($password, (string) $account['password_hash'])) {
            $error = 'Invalid credentials for the selected portal role.';
        } elseif (isset($account['status']) && $account['status'] !== 'active') {
            $error = 'Your account is currently inactive or suspended. Please contact the administrator.';
        } else {
            if ($role === 'admin') {
                $pdo->prepare("UPDATE admin SET last_login_at = NOW() WHERE id = :id")->execute([':id' => $account['id']]);
            }
            login_user_session($account, $role);
            log_activity($pdo, $role, (int) $account['id'], (string) $account['full_name'], 'LOGIN', $table, (int) $account['id'], 'Signed in to portal');
            set_flash('success', 'Welcome back, ' . $account['full_name'] . '.');
            redirect_by_role($role);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-card shadow-sm border bg-white">
    <div class="text-center mb-4">
        <a href="<?= e(url('index.php')) ?>" class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark mb-2">
            <span class="brand-mark-sm"><i class="fa-solid fa-shield-halved"></i></span>
            <span class="fw-bold fs-5">GrievanceDesk</span>
        </a>
        <h1 class="h4 fw-bold mb-1">Portal Sign In</h1>
        <p class="text-muted small mb-0">Select your role and authenticate securely</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger small"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('login.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label fw-semibold small">Account Role</label>
            <div class="btn-group w-100" role="group">
                <input type="radio" class="btn-check" name="role" id="roleUser" value="user" <?= $selectedRole === 'user' ? 'checked' : '' ?>>
                <label class="btn btn-outline-primary" for="roleUser">Citizen / User</label>

                <input type="radio" class="btn-check" name="role" id="roleStaff" value="staff" <?= $selectedRole === 'staff' ? 'checked' : '' ?>>
                <label class="btn btn-outline-primary" for="roleStaff">Staff</label>

                <input type="radio" class="btn-check" name="role" id="roleAdmin" value="admin" <?= $selectedRole === 'admin' ? 'checked' : '' ?>>
                <label class="btn btn-outline-primary" for="roleAdmin">Admin</label>
            </div>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold small">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= e($emailValue) ?>" placeholder="name@portal.edu" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold small">Password</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Sign In</button>
    </form>

    <div class="border-top mt-4 pt-3 text-center small text-muted">
        New citizen or student? <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none">Create an account</a>
    </div>

    <div class="mt-3 p-3 bg-light rounded border small">
        <div class="fw-semibold mb-1">Demo Credentials (Password: <code>password</code>)</div>
        <div class="text-muted">User: <code>aarav.student@portal.edu</code></div>
        <div class="text-muted">Staff: <code>ananya.staff@portal.edu</code></div>
        <div class="text-muted">Admin: <code>admin@portal.edu</code></div>
    </div>
</div>
</body>
</html>
