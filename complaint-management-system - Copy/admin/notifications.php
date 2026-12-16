<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all') {
    verify_csrf();
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_role = 'admin' AND recipient_id = :aid")
        ->execute([':aid' => $user['id']]);
    set_flash('success', 'All admin notifications marked as read.');
    redirect('admin/notifications.php');
}

$notifStmt = $pdo->prepare(
    "SELECT n.*, c.tracking_id
     FROM notifications n
     LEFT JOIN complaints c ON c.id = n.complaint_id
     WHERE n.recipient_role = 'admin' AND n.recipient_id = :aid
     ORDER BY n.created_at DESC
     LIMIT 40"
);
$notifStmt->execute([':aid' => $user['id']]);
$notifications = $notifStmt->fetchAll();

$logs = $pdo->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 50")->fetchAll();

$pageTitle = 'Notifications & System Logs';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="panel-card">
            <div class="panel-header">
                <h1 class="h6 fw-bold mb-0">Admin Notifications</h1>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_all">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Mark All Read</button>
                </form>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($notifications)): ?>
                    <div class="p-4 text-center text-muted small">No notifications yet.</div>
                <?php else: ?>
                    <?php foreach ($notifications as $n): ?>
                        <div class="list-group-item py-3 <?= (int) $n['is_read'] === 0 ? 'bg-primary-subtle bg-opacity-10' : '' ?>">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold"><?= e($n['title']) ?></span>
                                <span class="text-muted tabular-nums" style="font-size:11px;"><?= e(format_date($n['created_at'])) ?></span>
                            </div>
                            <div class="small text-secondary mt-1"><?= e($n['message']) ?></div>
                            <?php if (!empty($n['complaint_id'])): ?>
                                <a href="<?= e(url('admin/complaint-details.php?id=' . (int) $n['complaint_id'])) ?>" class="small text-decoration-none d-inline-block mt-1">Inspect complaint</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6" id="logs">
        <div class="panel-card">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">System Activity Logs</h2>
                <span class="small text-muted">Last 50 events</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Actor</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="small">
                                    <div class="fw-semibold"><?= e($l['actor_name']) ?></div>
                                    <div class="text-muted text-uppercase" style="font-size:10px;"><?= e($l['actor_role']) ?></div>
                                </td>
                                <td class="font-mono" style="font-size:12px;"><?= e($l['action']) ?></td>
                                <td class="small text-muted"><?= e($l['details'] ?? '') ?></td>
                                <td class="small text-muted tabular-nums text-nowrap"><?= e(format_date($l['created_at'], 'd M, H:i')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
