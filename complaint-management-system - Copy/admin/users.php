<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $uid = (int) ($_POST['user_id'] ?? 0);

    if ($action === 'toggle_status' && $uid > 0) {
        $newStatus = ($_POST['status'] ?? 'active') === 'suspended' ? 'suspended' : 'active';
        $pdo->prepare("UPDATE users SET status = :s WHERE id = :id")->execute([':s' => $newStatus, ':id' => $uid]);
        log_activity($pdo, 'admin', $user['id'], $user['name'], 'USER_STATUS_CHANGE', 'users', $uid, 'Set user status to ' . $newStatus);
        set_flash('success', 'User status updated.');
    }
    redirect('admin/users.php');
}

$search = clean_input($_GET['q'] ?? '');
$where = '1=1';
$params = [];
if ($search !== '') {
    $where = '(u.full_name LIKE :q OR u.email LIKE :q2)';
    $params[':q'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}

$stmt = $pdo->prepare(
    "SELECT u.*,
            (SELECT COUNT(*) FROM complaints c WHERE c.user_id = u.id) AS complaint_count
     FROM users u
     WHERE {$where}
     ORDER BY u.created_at DESC"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Registered Users';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h1 class="h6 fw-bold mb-0">Registered Citizens &amp; Users (<?= count($users) ?>)</h1>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name or email..." value="<?= e($search) ?>">
            <button type="submit" class="btn btn-sm btn-primary">Search</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Citizen</th>
                    <th>Phone &amp; Address</th>
                    <th class="text-end">Complaints</th>
                    <th>Joined</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No registered users match your query.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold small"><?= e($u['full_name']) ?></div>
                                <div class="text-muted" style="font-size:12px;"><?= e($u['email']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= e($u['phone'] ?? '—') ?></div>
                                <div class="text-muted" style="font-size:12px;"><?= e($u['address'] ?? '') ?></div>
                            </td>
                            <td class="text-end tabular-nums small fw-semibold"><?= (int) $u['complaint_count'] ?></td>
                            <td class="small text-muted tabular-nums"><?= e(format_date($u['created_at'], 'd M Y')) ?></td>
                            <td>
                                <span class="small fw-semibold <?= $u['status'] === 'active' ? 'text-success' : 'text-danger' ?>">
                                    <?= e(ucfirst($u['status'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                                    <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                        <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
