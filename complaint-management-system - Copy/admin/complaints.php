<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

$search = clean_input($_GET['q'] ?? '');
$statusFilter = clean_input($_GET['status'] ?? '');
$deptFilter = (int) ($_GET['department_id'] ?? 0);
$catFilter = (int) ($_GET['category_id'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = '(c.tracking_id LIKE :q OR c.title LIKE :q2 OR u.full_name LIKE :q3)';
    $params[':q'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
if (in_array($statusFilter, ['Pending', 'In Progress', 'Resolved', 'Rejected'], true)) {
    $where[] = 'c.status = :status';
    $params[':status'] = $statusFilter;
}
if ($deptFilter > 0) {
    $where[] = 'c.department_id = :did';
    $params[':did'] = $deptFilter;
}
if ($catFilter > 0) {
    $where[] = 'c.category_id = :catid';
    $params[':catid'] = $catFilter;
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c JOIN users u ON u.id = c.user_id WHERE {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "SELECT c.*, u.full_name AS citizen_name, cat.name AS category_name, d.name AS department_name, s.full_name AS staff_name
        FROM complaints c
        JOIN users u ON u.id = c.user_id
        JOIN complaint_categories cat ON cat.id = c.category_id
        LEFT JOIN departments d ON d.id = c.department_id
        LEFT JOIN staff s ON s.id = c.assigned_staff_id
        WHERE {$whereSql}
        ORDER BY c.created_at DESC
        LIMIT :lim OFFSET :off";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$complaints = $stmt->fetchAll();

$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC")->fetchAll();
$categories = $pdo->query("SELECT id, name FROM complaint_categories ORDER BY name ASC")->fetchAll();

$pageTitle = 'Manage Complaints';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h1 class="h6 fw-bold mb-0">All Grievances &amp; Complaints (<?= $totalRows ?>)</h1>
    </div>

    <div class="p-3 border-bottom bg-light-subtle">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control" placeholder="Search ID, title, or citizen..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'In Progress', 'Resolved', 'Rejected'] as $s): ?>
                        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="department_id" class="form-select">
                    <option value="0">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= $deptFilter === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="category_id" class="form-select">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="<?= e(url('admin/complaints.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tracking ID</th>
                    <th>Subject &amp; Citizen</th>
                    <th>Department / Staff</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No complaints found matching your filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td class="font-mono small fw-semibold"><?= e($c['tracking_id']) ?></td>
                            <td>
                                <div class="fw-semibold small"><?= e($c['title']) ?></div>
                                <div class="text-muted" style="font-size:12px;"><?= e($c['citizen_name']) ?> &middot; <?= e($c['category_name']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= e($c['department_name'] ?? 'Unassigned') ?></div>
                                <div class="text-muted" style="font-size:12px;"><?= e($c['staff_name'] ?? 'No staff assigned') ?></div>
                            </td>
                            <td><span class="priority-text <?= e(priority_class($c['priority'])) ?>"><?= e($c['priority']) ?></span></td>
                            <td><span class="status-text <?= e(status_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                            <td class="small text-muted tabular-nums"><?= e(format_date($c['created_at'], 'd M Y')) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/complaint-details.php?id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top d-flex justify-content-between align-items-center">
            <span class="small text-muted">Page <?= $page ?> of <?= $totalPages ?></span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&department_id=<?= $deptFilter ?>&category_id=<?= $catFilter ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
