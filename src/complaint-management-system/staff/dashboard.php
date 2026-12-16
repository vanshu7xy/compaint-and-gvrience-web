<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('staff');
$pdo = getDB();
$sid = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_notifs_read') {
    verify_csrf();
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_role = 'staff' AND recipient_id = :sid")->execute([':sid' => $sid]);
    set_flash('success', 'Notifications marked as read.');
    redirect('staff/dashboard.php');
}

$stmtStats = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Resolved') AS resolved,
        SUM(status = 'Rejected') AS rejected
     FROM complaints
     WHERE assigned_staff_id = :sid"
);
$stmtStats->execute([':sid' => $sid]);
$stats = $stmtStats->fetch() ?: ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'resolved' => 0, 'rejected' => 0];

$stmtAssigned = $pdo->prepare(
    "SELECT c.*, u.full_name AS citizen_name, cat.name AS category_name, d.name AS department_name
     FROM complaints c
     JOIN users u ON u.id = c.user_id
     JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments d ON d.id = c.department_id
     WHERE c.assigned_staff_id = :sid
     ORDER BY FIELD(c.status, 'Pending', 'In Progress', 'Resolved', 'Rejected'), c.created_at DESC
     LIMIT 8"
);
$stmtAssigned->execute([':sid' => $sid]);
$assigned = $stmtAssigned->fetchAll();

$notifs = get_recent_notifications($pdo, 'staff', $sid, 8);

$pageTitle = 'Staff Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Staff Investigation Desk</h1>
        <p class="text-muted small mb-0">Review assigned grievances, inspect attachments, and record investigation findings.</p>
    </div>
    <a href="<?= e(url('staff/assigned-complaints.php')) ?>" class="btn btn-primary">
        <i class="fa-solid fa-clipboard-list me-2"></i>All Assigned Cases
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Assigned Total</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['total'] ?></div>
            </div>
            <div class="kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-briefcase"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Pending Action</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['pending'] ?></div>
            </div>
            <div class="kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">In Progress</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['in_progress'] ?></div>
            </div>
            <div class="kpi-icon bg-info-subtle text-info"><i class="fa-solid fa-magnifying-glass"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Resolved</div>
                <div class="kpi-value tabular-nums"><?= (int) $stats['resolved'] ?></div>
            </div>
            <div class="kpi-icon bg-success-subtle text-success"><i class="fa-solid fa-check-double"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Active &amp; Recent Assignments</h2>
                <a href="<?= e(url('staff/assigned-complaints.php')) ?>" class="small fw-semibold text-decoration-none">View queue</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tracking ID</th>
                            <th>Complaint &amp; Citizen</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assigned)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No complaints are currently assigned to you.</td></tr>
                        <?php else: ?>
                            <?php foreach ($assigned as $c): ?>
                                <tr>
                                    <td class="font-mono small fw-semibold"><?= e($c['tracking_id']) ?></td>
                                    <td>
                                        <div class="fw-semibold small"><?= e($c['title']) ?></div>
                                        <div class="text-muted" style="font-size:12px;">By <?= e($c['citizen_name']) ?> &middot; <?= e($c['category_name']) ?></div>
                                    </td>
                                    <td><span class="priority-text <?= e(priority_class($c['priority'])) ?>"><?= e($c['priority']) ?></span></td>
                                    <td><span class="status-text <?= e(status_class($c['status'])) ?>"><?= e($c['status']) ?></span></td>
                                    <td class="text-end">
                                        <a href="<?= e(url('staff/complaint-details.php?id=' . (int) $c['id'])) ?>" class="btn btn-sm btn-outline-primary">Investigate</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4" id="notifications">
        <div class="panel-card">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Notifications</h2>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_notifs_read">
                    <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none">Mark all read</button>
                </form>
            </div>
            <div class="p-3">
                <?php if (empty($notifs)): ?>
                    <p class="text-muted small text-center my-3">No notifications yet.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($notifs as $n): ?>
                            <div class="pb-2 border-bottom">
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-semibold small"><?= e($n['title']) ?></span>
                                    <?php if ((int) $n['is_read'] === 0): ?>
                                        <span class="text-primary" style="font-size:11px;">Unread</span>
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
