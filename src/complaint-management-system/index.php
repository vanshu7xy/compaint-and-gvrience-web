<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect_by_role((string) $_SESSION['user_role']);
}

$pdo = getDB();
$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Resolved') AS resolved,
        (SELECT COUNT(*) FROM departments WHERE status = 'active') AS departments
     FROM complaints"
)->fetch();

$trackResult = null;
$trackError = '';
if (!empty($_GET['tracking_id'])) {
    $tid = clean_input($_GET['tracking_id']);
    $stmt = $pdo->prepare(
        "SELECT c.tracking_id, c.title, c.status, c.priority, c.created_at, c.updated_at,
                cat.name AS category_name, d.name AS department_name
         FROM complaints c
         JOIN complaint_categories cat ON cat.id = c.category_id
         LEFT JOIN departments d ON d.id = c.department_id
         WHERE c.tracking_id = :tid"
    );
    $stmt->execute([':tid' => $tid]);
    $trackResult = $stmt->fetch();
    if (!$trackResult) {
        $trackError = 'No complaint found with tracking ID "' . $tid . '".';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="landing-body">
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2 text-primary-emphasis" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark-sm"><i class="fa-solid fa-shield-halved"></i></span>
            <span><?= e(APP_NAME) ?></span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-primary px-3">Sign In</a>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-primary px-3">Register</a>
        </div>
    </div>
</nav>

<section class="hero-section py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <p class="text-primary fw-semibold small mb-2">CENTRALIZED GRIEVANCE REDRESSAL PORTAL</p>
                <h1 class="display-5 fw-bold text-slate-900 mb-3">Transparent Complaint Tracking &amp; Rapid Resolution</h1>
                <p class="lead text-secondary mb-4">
                    Submit institutional or civic grievances, attach supporting evidence, track real-time department assignment, and evaluate resolution quality from one unified platform.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-lg px-4">
                        <i class="fa-solid fa-file-circle-plus me-2"></i>Submit a Complaint
                    </a>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-secondary btn-lg px-4">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Staff &amp; Admin Sign In
                    </a>
                </div>
                <div class="row g-3 pt-2">
                    <div class="col-4">
                        <div class="metric-mini">
                            <div class="metric-mini-val"><?= (int) ($stats['total'] ?? 0) ?></div>
                            <div class="metric-mini-lbl">Total Cases</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="metric-mini">
                            <div class="metric-mini-val"><?= (int) ($stats['resolved'] ?? 0) ?></div>
                            <div class="metric-mini-lbl">Resolved Cases</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="metric-mini">
                            <div class="metric-mini-val"><?= (int) ($stats['departments'] ?? 0) ?></div>
                            <div class="metric-mini-lbl">Active Units</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border shadow-sm p-4 bg-white">
                    <h2 class="h5 fw-bold mb-2">Quick Complaint Tracker</h2>
                    <p class="text-muted small mb-3">Enter your unique tracking reference (e.g. <code>CMP-2026-0001</code>) to check live status.</p>
                    <form method="GET" action="<?= e(url('index.php')) ?>" class="d-flex gap-2 mb-3">
                        <input type="text" name="tracking_id" class="form-control" placeholder="CMP-2026-0001" value="<?= e($_GET['tracking_id'] ?? '') ?>" required>
                        <button type="submit" class="btn btn-primary px-3">Track</button>
                    </form>

                    <?php if ($trackError !== ''): ?>
                        <div class="alert alert-warning small mb-0"><?= e($trackError) ?></div>
                    <?php elseif ($trackResult): ?>
                        <div class="border rounded p-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-mono fw-semibold small"><?= e($trackResult['tracking_id']) ?></span>
                                <span class="status-text <?= e(status_class($trackResult['status'])) ?>"><?= e($trackResult['status']) ?></span>
                            </div>
                            <div class="fw-semibold mb-1"><?= e($trackResult['title']) ?></div>
                            <div class="text-muted small">
                                <?= e($trackResult['category_name']) ?>
                                <?php if (!empty($trackResult['department_name'])): ?>
                                    &middot; <?= e($trackResult['department_name']) ?>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted small mt-2">Last updated: <?= e(format_date($trackResult['updated_at'])) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white border-top">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="p-4 border rounded h-100">
                    <div class="feature-icon mb-3"><i class="fa-solid fa-user-check"></i></div>
                    <h3 class="h5 fw-bold">Citizen &amp; Student Portal</h3>
                    <p class="text-muted small mb-0">File structured complaints with document uploads, receive automated tracking IDs, monitor progress, and submit post-resolution ratings.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 border rounded h-100">
                    <div class="feature-icon mb-3"><i class="fa-solid fa-user-tie"></i></div>
                    <h3 class="h5 fw-bold">Department Staff Desk</h3>
                    <p class="text-muted small mb-0">Dedicated queue of assigned cases with attached evidence inspection, investigation notes, status transitions, and resolution logging.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-4 border rounded h-100">
                    <div class="feature-icon mb-3"><i class="fa-solid fa-chart-pie"></i></div>
                    <h3 class="h5 fw-bold">Admin Oversight &amp; Analytics</h3>
                    <p class="text-muted small mb-0">Full department &amp; staff routing, SLA monitoring, Chart.js analytics, CSV exports, user administration, and complete audit logs.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="py-4 border-top text-center text-muted small">
    &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>
</footer>
</body>
</html>
