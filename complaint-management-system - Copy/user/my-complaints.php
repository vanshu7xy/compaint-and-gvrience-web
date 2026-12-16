<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('user');
$pdo = getDB();

$search = clean_input($_GET['q'] ?? '');
$statusFilter = clean_input($_GET['status'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = ['c.user_id = :uid'];
$params = [':uid' => $user['id']];

if ($search !== '') {
    $where[] = '(c.tracking_id LIKE :q OR c.title LIKE :q2)';
    $params[':q'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if (in_array($statusFilter, ['Pending', 'In Progress', 'Resolved', 'Rejected'], true)) {
    $where[] = 'c.status = :status';
    $params[':status'] = $statusFilter;
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints c WHERE {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "SELECT c.*, cat.name AS category_name, d.name AS department_name, s.full_name AS staff_name,
               f.id AS feedback_id
        FROM complaints c
        JOIN complaint_categories cat ON cat.id = c.category_id
        LEFT JOIN departments d ON d.id = c.department_id
        LEFT JOIN staff s ON s.id = c.assigned_staff_id
        LEFT JOIN feedback f ON f.complaint_id = c.id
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

$pageTitle = 'My Complaints';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">My Submitted Complaints</h1>
        <p class="text-muted small mb-0">Search, filter, and inspect the resolution progress of your cases.</p>
    </div>
    <a href="<?= e(url('user/submit-complaint.php')) ?>" class="btn btn-primary">
        <i class="fa-solid fa-plus me-2"></i>New Complaint
    </a>
</div>

<div class="panel-card">
    <div class="p-3 border-bottom bg-light-subtle">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" placeholder="Search by Tracking ID or title..." value="<?= e($search) ?>">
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
                <a href="<?= e(url('user/my-complaints.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tracking ID</th>
                    <th>Title &amp; Category</th>
                    <th>Department / Staff</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No complaints match your filter criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td class="font-mono small fw-semibold"><?= e($c['tracking_id']) ?></td>
                            <td>
                                <div class="fw-semibold small"><?= e($c['title']) ?></div>
                                <div class="text-muted" style="font-size:12px;"><?= e($c['category_name']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= e($c['department_name'] ?? 'Unassigned') ?></div>
                                <?php if (!empty($c['staff_name'])): ?>
                                    <div class="text-muted" style="font-size:12px;">Officer: <?= e($c['staff_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="priority-text <?= e(priority_class($c['priority'])) ?>"><?= e($c['priority']) ?></span></td>
                            <td><span class="status-text <?= e(status_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                            <td class="small text-muted tabular-nums"><?= e(format_date($c['created_at'], 'd M Y')) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('user/track-complaint.php?tracking_id=' . urlencode($c['tracking_id']))) ?>" class="btn btn-sm btn-outline-primary">Details</a>
                                <?php if ($c['status'] === 'Resolved' && empty($c['feedback_id'])): ?>
                                    <a href="<?= e(url('user/feedback.php?complaint_id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-outline-success">Rate</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="p-3 border-top d-flex justify-content-between align-items-center">
            <span class="small text-muted">Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?> records)</span>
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
