<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

$startDate = clean_input($_GET['start_date'] ?? date('Y-m-d', strtotime('-90 days')));
$endDate   = clean_input($_GET['end_date'] ?? date('Y-m-d'));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-d', strtotime('-90 days'));
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-m-d');
}

$rangeStart = $startDate . ' 00:00:00';
$rangeEnd   = $endDate . ' 23:59:59';

// CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    $csvStmt = $pdo->prepare(
        "SELECT c.tracking_id, c.title, u.full_name AS citizen, u.email, cat.name AS category,
                COALESCE(d.name, 'Unassigned') AS department, COALESCE(s.full_name, 'Unassigned') AS staff,
                c.priority, c.status, c.created_at, c.resolved_at, c.resolution_remarks
         FROM complaints c
         JOIN users u ON u.id = c.user_id
         JOIN complaint_categories cat ON cat.id = c.category_id
         LEFT JOIN departments d ON d.id = c.department_id
         LEFT JOIN staff s ON s.id = c.assigned_staff_id
         WHERE c.created_at BETWEEN :start AND :end
         ORDER BY c.created_at DESC"
    );
    $csvStmt->execute([':start' => $rangeStart, ':end' => $rangeEnd]);
    $rows = $csvStmt->fetchAll();

    log_activity($pdo, 'admin', $user['id'], $user['name'], 'EXPORT_CSV_REPORT', 'complaints', null, "Range {$startDate} to {$endDate}");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="grievance_report_' . $startDate . '_to_' . $endDate . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tracking ID', 'Title', 'Citizen', 'Email', 'Category', 'Department', 'Assigned Staff', 'Priority', 'Status', 'Created At', 'Resolved At', 'Remarks']);

    $safeCell = static function (?string $val): string {
        $v = (string) ($val ?? '');
        if ($v !== '' && in_array($v[0], ['=', '+', '-', '@'], true)) {
            return "'" . $v;
        }
        return $v;
    };

    foreach ($rows as $r) {
        fputcsv($out, [
            $safeCell($r['tracking_id']),
            $safeCell($r['title']),
            $safeCell($r['citizen']),
            $safeCell($r['email']),
            $safeCell($r['category']),
            $safeCell($r['department']),
            $safeCell($r['staff']),
            $safeCell($r['priority']),
            $safeCell($r['status']),
            $safeCell($r['created_at']),
            $safeCell($r['resolved_at']),
            $safeCell($r['resolution_remarks']),
        ]);
    }
    fclose($out);
    exit;
}

$summaryStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Resolved') AS resolved,
        SUM(status = 'Rejected') AS rejected,
        ROUND(AVG(CASE WHEN status = 'Resolved' AND resolved_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) END), 1) AS avg_hours
     FROM complaints
     WHERE created_at BETWEEN :start AND :end"
);
$summaryStmt->execute([':start' => $rangeStart, ':end' => $rangeEnd]);
$summary = $summaryStmt->fetch() ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0, 'avg_hours' => 0];
$resolutionRate = ((int) $summary['total']) > 0 ? round(((int) $summary['resolved'] / (int) $summary['total']) * 100, 1) : 0;

$monthlyStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
            DATE_FORMAT(created_at, '%b %Y') AS label,
            COUNT(*) AS total,
            SUM(status = 'Resolved') AS resolved
     FROM complaints
     WHERE created_at BETWEEN :start AND :end
     GROUP BY ym, label
     ORDER BY ym ASC"
);
$monthlyStmt->execute([':start' => $rangeStart, ':end' => $rangeEnd]);
$monthlyRows = $monthlyStmt->fetchAll();

$deptStmt = $pdo->prepare(
    "SELECT d.name, COUNT(c.id) AS total
     FROM departments d
     LEFT JOIN complaints c ON c.department_id = d.id AND c.created_at BETWEEN :start AND :end
     GROUP BY d.id, d.name
     ORDER BY total DESC"
);
$deptStmt->execute([':start' => $rangeStart, ':end' => $rangeEnd]);
$deptRows = $deptStmt->fetchAll();

$catStmt = $pdo->prepare(
    "SELECT cat.name, COUNT(c.id) AS total
     FROM complaint_categories cat
     LEFT JOIN complaints c ON c.category_id = cat.id AND c.created_at BETWEEN :start AND :end
     GROUP BY cat.id, cat.name
     ORDER BY total DESC"
);
$catStmt->execute([':start' => $rangeStart, ':end' => $rangeEnd]);
$catRows = $catStmt->fetchAll();

$staffStmt = $pdo->prepare(
    "SELECT s.full_name, d.name AS dept_name,
            COUNT(c.id) AS total_assigned,
            SUM(c.status = 'Resolved') AS resolved_count
     FROM staff s
     LEFT JOIN departments d ON d.id = s.department_id
     LEFT JOIN complaints c ON c.assigned_staff_id = s.id AND c.created_at BETWEEN :start AND :end
     GROUP BY s.id, s.full_name, d.name
     ORDER BY resolved_count DESC, total_assigned DESC"
);
$staffStmt->execute([':start' => $rangeStart, ':end' => $rangeEnd]);
$staffPerf = $staffStmt->fetchAll();

$pageTitle = 'Reports & Analytics';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Reports &amp; Analytics</h1>
        <p class="text-muted small mb-0">Dynamic operational intelligence across departments, categories, and officer resolution velocity.</p>
    </div>
    <a href="?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&export=csv" class="btn btn-success">
        <i class="fa-solid fa-file-csv me-2"></i>Export CSV Report
    </a>
</div>

<div class="panel-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">From Date</label>
            <input type="date" name="start_date" class="form-control" value="<?= e($startDate) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">To Date</label>
            <input type="date" name="end_date" class="form-control" value="<?= e($endDate) ?>">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">Apply Date Range</button>
            <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Complaints in Range</div>
                <div class="kpi-value tabular-nums"><?= (int) $summary['total'] ?></div>
            </div>
            <div class="kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-chart-simple"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Resolution Rate</div>
                <div class="kpi-value tabular-nums"><?= $resolutionRate ?>%</div>
            </div>
            <div class="kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-percent"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Avg Resolution Time</div>
                <div class="kpi-value tabular-nums"><?= $summary['avg_hours'] !== null ? e((string) $summary['avg_hours']) . 'h' : '—' ?></div>
            </div>
            <div class="kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-stopwatch"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Pending vs Resolved</div>
                <div class="kpi-value tabular-nums"><?= (int) $summary['pending'] ?> / <?= (int) $summary['resolved'] ?></div>
            </div>
            <div class="kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-scale-balanced"></i></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="panel-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Monthly Complaint Volume vs Resolved</h2>
            <canvas id="reportMonthlyChart" height="165"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Department-Wise Distribution</h2>
            <canvas id="reportDeptChart" height="165"></canvas>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="panel-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Category Distribution</h2>
            <canvas id="reportCategoryChart" height="195"></canvas>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="panel-card h-100">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Staff Performance Summary</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Staff Officer</th>
                            <th>Department</th>
                            <th class="text-end">Assigned</th>
                            <th class="text-end">Resolved</th>
                            <th class="text-end">Completion %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staffPerf as $sp): ?>
                            <?php $pct = ((int) $sp['total_assigned']) > 0 ? round(((int) $sp['resolved_count'] / (int) $sp['total_assigned']) * 100, 1) : 0; ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($sp['full_name']) ?></td>
                                <td class="small text-muted"><?= e($sp['dept_name'] ?? '—') ?></td>
                                <td class="text-end tabular-nums small"><?= (int) $sp['total_assigned'] ?></td>
                                <td class="text-end tabular-nums small text-success fw-semibold"><?= (int) $sp['resolved_count'] ?></td>
                                <td class="text-end tabular-nums small"><?= $pct ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
window.REPORTS_CHARTS = {
    monthlyLabels: <?= json_encode(array_column($monthlyRows, 'label')) ?>,
    monthlyTotals: <?= json_encode(array_map('intval', array_column($monthlyRows, 'total'))) ?>,
    monthlyResolved: <?= json_encode(array_map('intval', array_column($monthlyRows, 'resolved'))) ?>,
    deptLabels: <?= json_encode(array_column($deptRows, 'name')) ?>,
    deptValues: <?= json_encode(array_map('intval', array_column($deptRows, 'total'))) ?>,
    catLabels: <?= json_encode(array_column($catRows, 'name')) ?>,
    catValues: <?= json_encode(array_map('intval', array_column($catRows, 'total'))) ?>
};
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
