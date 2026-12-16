<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('user');
$pdo = getDB();
$uid = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_role = 'user' AND recipient_id = :uid");
        $stmt->execute([':uid' => $uid]);
        set_flash('success', 'All notifications marked as read.');
    } elseif ($action === 'mark_one') {
        $nid = (int) ($_POST['notification_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND recipient_role = 'user' AND recipient_id = :uid");
        $stmt->execute([':id' => $nid, ':uid' => $uid]);
    }
    redirect('user/notifications.php');
}

$stmt = $pdo->prepare(
    "SELECT n.*, c.tracking_id
     FROM notifications n
     LEFT JOIN complaints c ON c.id = n.complaint_id
     WHERE n.recipient_role = 'user' AND n.recipient_id = :uid
     ORDER BY n.created_at DESC"
);
$stmt->execute([':uid' => $uid]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="panel-card">
    <div class="panel-header">
        <h1 class="h6 fw-bold mb-0">In-System Notifications</h1>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_all">
            <button type="submit" class="btn btn-sm btn-outline-primary">Mark All as Read</button>
        </form>
    </div>
    <div class="list-group list-group-flush">
        <?php if (empty($notifications)): ?>
            <div class="p-4 text-center text-muted small">No notifications yet.</div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="list-group-item d-flex justify-content-between align-items-start gap-3 py-3 <?= (int) $n['is_read'] === 0 ? 'bg-primary-subtle bg-opacity-10' : '' ?>">
                    <div>
                        <div class="fw-semibold small">
                            <?= e($n['title']) ?>
                            <?php if ((int) $n['is_read'] === 0): ?>
                                <span class="text-primary ms-2" style="font-size:11px;">Unread</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-secondary small mt-1"><?= e($n['message']) ?></div>
                        <div class="text-muted mt-1" style="font-size:11px;"><?= e(format_date($n['created_at'])) ?></div>
                    </div>
                    <div class="d-flex gap-2 shrink-0">
                        <?php if (!empty($n['tracking_id'])): ?>
                            <a href="<?= e(url('user/track-complaint.php?tracking_id=' . urlencode($n['tracking_id']))) ?>" class="btn btn-sm btn-outline-secondary">View</a>
                        <?php endif; ?>
                        <?php if ((int) $n['is_read'] === 0): ?>
                            <form method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="mark_one">
                                <input type="hidden" name="notification_id" value="<?= (int) $n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Mark Read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
