<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

$counts = $pdo->query(
    "SELECT
        COUNT(*) AS total_complaints,
        SUM(status = 'Pending') AS pending_complaints,
        SUM(status = 'In Progress') AS progress_complaints,
        SUM(status = 'Resolved') AS resolved_complaints,
        SUM(status = 'Rejected') AS rejected_complaints,
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM staff) AS total_staff,
        (SELECT COUNT(*) FROM departments) AS total_departments
     FROM complaints"
)->fetch();

$recentComplaints = $pdo->query(
    "SELECT c.*, u.full_name AS citizen_name, cat.name AS category_name, d.name AS department_name, s.full_name AS staff_name
     FROM complaints c
     JOIN users u ON u.id = c.user_id
     JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN staff s ON s.id = c.assigned_staff_id
     ORDER BY c.created_at DESC
     LIMIT 7"
)->fetchAll();

$deptChartRows = $pdo->query(
    "SELECT d.name, COUNT(c.id) AS total
     FROM departments d
     LEFT JOIN complaints c ON c.department_id = d.id
     GROUP BY d.id, d.name
     ORDER BY total DESC"
)->fetchAll();

$recentLogs = $pdo->query(
    "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 8"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Administrative Overview</h1>
        <p class="text-muted small mb-0">Enterprise grievance metrics, department routing, and recent system activity.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-outline-primary">
            <i class="fa-solid fa-chart-line me-2"></i>Analytics &amp; CSV
        </a>
        <a href="<?= e(url('admin/complaints.php')) ?>" class="btn btn-primary">
            <i class="fa-solid fa-folder-open me-2"></i>Manage Complaints
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Total Complaints</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['total_complaints'] ?></div>
            </div>
            <div class="kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-layer-group"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Pending</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['pending_complaints'] ?></div>
            </div>
            <div class="kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-clock"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">In Progress</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['progress_complaints'] ?></div>
            </div>
            <div class="kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-arrows-rotate"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Resolved</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['resolved_complaints'] ?></div>
            </div>
            <div class="kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Rejected</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['rejected_complaints'] ?></div>
            </div>
            <div class="kpi-icon bg-danger-subtle text-danger"><i class="fa-solid fa-circle-xmark"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Registered Users</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['total_users'] ?></div>
            </div>
            <div class="kpi-icon bg-secondary-subtle text-secondary"><i class="fa-solid fa-users"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Staff Officers</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['total_staff'] ?></div>
            </div>
            <div class="kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-user-tie"></i></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Departments</div>
                <div class="kpi-value tabular-nums"><?= (int) $counts['total_departments'] ?></div>
            </div>
            <div class="kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-building"></i></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="panel-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Complaints by Department</h2>
            <canvas id="adminDeptChart" height="145"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Status Breakdown</h2>
            <canvas id="adminStatusChart" height="190"></canvas>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Recent Complaints</h2>
                <a href="<?= e(url('admin/complaints.php')) ?>" class="small fw-semibold text-decoration-none">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tracking ID</th>
                            <th>Title &amp; Citizen</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentComplaints as $c): ?>
                            <tr>
                                <td class="font-mono small fw-semibold"><?= e($c['tracking_id']) ?></td>
                                <td>
                                    <div class="fw-semibold small"><?= e($c['title']) ?></div>
                                    <div class="text-muted" style="font-size:12px;"><?= e($c['citizen_name']) ?> &middot; <?= e($c['category_name']) ?></div>
                                </td>
                                <td class="small"><?= e($c['department_name'] ?? 'Unassigned') ?></td>
                                <td><span class="status-text <?= e(status_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                                <td class="text-end">
                                    <a href="<?= e(url('admin/complaint-details.php?id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-outline-primary">Review</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel-card h-100">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Recent Activity Logs</h2>
                <a href="<?= e(url('admin/notifications.php#logs')) ?>" class="small fw-semibold text-decoration-none">All logs</a>
            </div>
            <div class="p-3">
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($recentLogs as $log): ?>
                        <div class="pb-2 border-bottom">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold"><?= e($log['actor_name']) ?></span>
                                <span class="text-muted text-uppercase" style="font-size:11px;"><?= e($log['actor_role']) ?></span>
                            </div>
                            <div class="small text-secondary"><?= e($log['action']) ?> — <?= e($log['details'] ?? '') ?></div>
                            <div class="text-muted" style="font-size:11px;"><?= e(format_date($log['created_at'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.DASHBOARD_CHARTS = {
    deptLabels: <?= json_encode(array_column($deptChartRows, 'name')) ?>,
    deptValues: <?= json_encode(array_map('intval', array_column($deptChartRows, 'total'))) ?>,
    statusValues: [
        <?= (int) $counts['pending_complaints'] ?>,
        <?= (int) $counts['progress_complaints'] ?>,
        <?= (int) $counts['resolved_complaints'] ?>,
        <?= (int) $counts['rejected_complaints'] ?>
    ]
};
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
