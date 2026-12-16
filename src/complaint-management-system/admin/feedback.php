<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

$summary = $pdo->query("SELECT COUNT(*) AS total, ROUND(AVG(rating), 2) AS avg_rating FROM feedback")->fetch();
$rows = $pdo->query(
    "SELECT f.*, c.tracking_id, c.title, u.full_name AS citizen_name, d.name AS department_name
     FROM feedback f
     JOIN complaints c ON c.id = f.complaint_id
     JOIN users u ON u.id = f.user_id
     LEFT JOIN departments d ON d.id = c.department_id
     ORDER BY f.created_at DESC"
)->fetchAll();

$pageTitle = 'Citizen Feedback';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Average Service Rating</div>
                <div class="kpi-value tabular-nums"><?= $summary['avg_rating'] !== null ? e((string) $summary['avg_rating']) . ' / 5' : '—' ?></div>
            </div>
            <div class="kpi-icon bg-warning-subtle text-warning"><i class="fa-solid fa-star"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Total Reviews Received</div>
                <div class="kpi-value tabular-nums"><?= (int) $summary['total'] ?></div>
            </div>
            <div class="kpi-icon bg-primary-subtle text-primary"><i class="fa-solid fa-comments"></i></div>
        </div>
    </div>
</div>

<div class="panel-card">
    <div class="panel-header">
        <h1 class="h6 fw-bold mb-0">Citizen Feedback &amp; Ratings</h1>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tracking ID</th>
                    <th>Complaint &amp; Department</th>
                    <th>Citizen</th>
                    <th>Rating</th>
                    <th>Feedback Message</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No feedback records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $fb): ?>
                        <tr>
                            <td class="font-mono small fw-semibold"><?= e($fb['tracking_id']) ?></td>
                            <td>
                                <div class="fw-semibold small"><?= e($fb['title']) ?></div>
                                <div class="text-muted" style="font-size:12px;"><?= e($fb['department_name'] ?? '—') ?></div>
                            </td>
                            <td class="small"><?= e($fb['citizen_name']) ?></td>
                            <td class="text-warning text-nowrap small">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fa-<?= $i <= (int) $fb['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                <?php endfor; ?>
                            </td>
                            <td class="small text-secondary"><?= e($fb['message']) ?></td>
                            <td class="small text-muted tabular-nums"><?= e(format_date($fb['created_at'], 'd M Y')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
