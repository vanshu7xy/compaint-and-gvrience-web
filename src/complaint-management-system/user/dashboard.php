<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('user');
$pdo = getDB();
$uid = $user['id'];

$stmtStats = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Resolved') AS resolved,
        SUM(status = 'Rejected') AS rejected
     FROM complaints
     WHERE user_id = :uid"
);
$stmtStats->execute([':uid' => $uid]);
$stats = $stmtStats->fetch() ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];

$stmtRecent = $pdo->prepare(
    "SELECT c.*, cat.name AS category_name, d.name AS department_name, s.full_name AS staff_name
     FROM complaints c
     JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN staff s ON s.id = c.assigned_staff_id
     WHERE c.user_id = :uid
     ORDER BY c.created_at DESC
     LIMIT 6"
);
$stmtRecent->execute([':uid' => $uid]);
$recentComplaints = $stmtRecent->fetchAll();

$recentNotifs = get_recent_notifications($pdo, 'user', $uid, 5);

$pageTitle = 'Citizen Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Welcome, <?= e($user['name']) ?></h1>
        <p class="text-muted small mb-0">Monitor your submitted grievances, status updates, and resolution history.</p>
    </div>
    <a href="<?= e(url('user/submit-complaint.php')) ?>" class="btn btn-primary">
        <i class="fa-solid fa-plus me-2"></i>Submit New Complaint
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Total Submitted</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['total'] ?></div>
            </div>
            <div class="kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-file-lines"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Pending Review</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['pending'] ?></div>
            </div>
            <div class="kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-clock"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">In Progress</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['in_progress'] ?></div>
            </div>
            <div class="kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-spinner"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Resolved</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['resolved'] ?></div>
            </div>
            <div class="kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Recent Complaints</h2>
                <a href="<?= e(url('user/my-complaints.php')) ?>" class="small fw-semibold text-decoration-none">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tracking ID</th>
                            <th>Subject</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentComplaints)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No complaints submitted yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentComplaints as $c): ?>
                                <tr>
                                    <td class="font-mono small fw-semibold"><?= e($c['tracking_id']) ?></td>
                                    <td>
                                        <div class="fw-semibold small"><?= e($c['title']) ?></div>
                                        <div class="text-muted" style="font-size:12px;"><?= e($c['category_name']) ?> &middot; <?= e(format_date($c['created_at'], 'd M Y')) ?></div>
                                    </td>
                                    <td class="small"><?= e($c['department_name'] ?? 'Awaiting Assignment') ?></td>
                                    <td><span class="status-text <?= e(status_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= e(url('user/track-complaint.php?tracking_id=' . urlencode($c['tracking_id']))) ?>" class="btn btn-sm btn-outline-primary">Track</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel-card h-100">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Recent Notifications</h2>
                <a href="<?= e(url('user/notifications.php')) ?>" class="small fw-semibold text-decoration-none">Manage</a>
            </div>
            <div class="p-3">
                <?php if (empty($recentNotifs)): ?>
                    <p class="text-muted small text-center my-4">No notifications received yet.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($recentNotifs as $n): ?>
                            <div class="pb-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="fw-semibold small"><?= e($n['title']) ?></span>
                                    <?php if ((int) $n['is_read'] === 0): ?>
                                        <span class="text-primary fw-semibold" style="font-size:11px;">Unread</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small mt-1"><?= e($n['message']) ?></div>
                                <div class="text-muted mt-1" style="font-size:11px;"><?= e(format_date($n['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
