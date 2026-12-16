<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect_by_role((string) $_SESSION['user_role']);
}

$errors = [];
$form = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['full_name'] = clean_input($_POST['full_name'] ?? '');
    $form['email']     = clean_input($_POST['email'] ?? '');
    $form['phone']     = clean_input($_POST['phone'] ?? '');
    $form['address']   = clean_input($_POST['address'] ?? '');
    $password          = (string) ($_POST['password'] ?? '');
    $confirmPassword   = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($form['full_name']) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $check->execute([':email' => $form['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, phone, address, password_hash, status)
                 VALUES (:name, :email, :phone, :address, :hash, 'active')"
            );
            $stmt->execute([
                ':name'    => $form['full_name'],
                ':email'   => $form['email'],
                ':phone'   => $form['phone'] !== '' ? $form['phone'] : null,
                ':address' => $form['address'] !== '' ? $form['address'] : null,
                ':hash'    => $hash,
            ]);

            $userId = (int) $pdo->lastInsertId();
            log_activity($pdo, 'user', $userId, $form['full_name'], 'REGISTER', 'users', $userId, 'Citizen registered');
            set_flash('success', 'Registration successful! Please sign in with your credentials.');
            redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-card shadow-sm border bg-white" style="max-width: 500px;">
    <div class="text-center mb-4">
        <a href="<?= e(url('index.php')) ?>" class="d-inline-flex align-items-center gap-2 text-decoration-none text-dark mb-2">
            <span class="brand-mark-sm"><i class="fa-solid fa-shield-halved"></i></span>
            <span class="fw-bold fs-5">GrievanceDesk</span>
        </a>
        <h1 class="h4 fw-bold mb-1">Citizen / User Registration</h1>
        <p class="text-muted small mb-0">Create your account to file and track grievances</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger small">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('register.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label for="full_name" class="form-label fw-semibold small">Full Name</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($form['full_name']) ?>" required>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="email" class="form-label fw-semibold small">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
            </div>
            <div class="col-md-6">
                <label for="phone" class="form-label fw-semibold small">Phone Number</label>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e($form['phone']) ?>">
            </div>
        </div>

        <div class="mb-3">
            <label for="address" class="form-label fw-semibold small">Address / Hostel Block</label>
            <input type="text" id="address" name="address" class="form-control" value="<?= e($form['address']) ?>">
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="password" class="form-label fw-semibold small">Password</label>
                <input type="password" id="password" name="password" class="form-control" minlength="8" required>
            </div>
            <div class="col-md-6">
                <label for="confirm_password" class="form-label fw-semibold small">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="8" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Create Account</button>
    </form>

    <div class="border-top mt-4 pt-3 text-center small text-muted">
        Already registered? <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-decoration-none">Sign in here</a>
    </div>
</div>
</body>
</html>
