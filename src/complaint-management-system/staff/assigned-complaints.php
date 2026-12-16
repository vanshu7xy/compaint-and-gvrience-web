<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('staff');
$pdo = getDB();
$sid = $user['id'];

$search = clean_input($_GET['q'] ?? '');
$statusFilter = clean_input($_GET['status'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = ['c.assigned_staff_id = :sid'];
$params = [':sid' => $sid];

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

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c JOIN users u ON u.id = c.user_id WHERE {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "SELECT c.*, u.full_name AS citizen_name, cat.name AS category_name, d.name AS department_name
        FROM complaints c
        JOIN users u ON u.id = c.user_id
        JOIN complaint_categories cat ON cat.id = c.category_id
        LEFT JOIN departments d ON d.id = c.department_id
        WHERE {$whereSql}
        ORDER BY c.updated_at DESC
        LIMIT :lim OFFSET :off";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$complaints = $stmt->fetchAll();

$pageTitle = 'Assigned Complaints';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h1 class="h6 fw-bold mb-0">Assigned Complaints &amp; Case History</h1>
    </div>

    <div class="p-3 border-bottom bg-light-subtle">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" placeholder="Search tracking ID, title, or citizen..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'In Progress', 'Resolved', 'Rejected'] as $s): ?>
                        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="<?= e(url('staff/assigned-complaints.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tracking ID</th>
                    <th>Subject</th>
                    <th>Citizen</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No assigned complaints found.</td></tr>
                <?php else: ?>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td class="font-mono small fw-semibold"><?= e($c['tracking_id']) ?></td>
                            <td>
                                <div class="fw-semibold small"><?= e($c['title']) ?></div>
                                <div class="text-muted" style="font-size:12px;"><?= e($c['category_name']) ?></div>
                            </td>
                            <td class="small"><?= e($c['citizen_name']) ?></td>
                            <td><span class="priority-text <?= e(priority_class($c['priority'])) ?>"><?= e($c['priority']) ?></span></td>
                            <td><span class="status-text <?= e(status_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                            <td class="small text-muted tabular-nums"><?= e(format_date($c['updated_at'], 'd M Y')) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('staff/complaint-details.php?id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-outline-primary">Open Case</a>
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
                            <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
