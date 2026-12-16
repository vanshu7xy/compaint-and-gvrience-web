<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('user');
$pdo = getDB();

$trackingId = clean_input($_GET['tracking_id'] ?? '');
$complaint = null;
$history = [];
$feedback = null;

$userComplaintsStmt = $pdo->prepare("SELECT tracking_id, title, status FROM complaints WHERE user_id = :uid ORDER BY created_at DESC");
$userComplaintsStmt->execute([':uid' => $user['id']]);
$myList = $userComplaintsStmt->fetchAll();

if ($trackingId !== '') {
    $stmt = $pdo->prepare(
        "SELECT c.*, cat.name AS category_name, d.name AS department_name, d.head_email,
                s.full_name AS staff_name, s.designation AS staff_designation, s.email AS staff_email
         FROM complaints c
         JOIN complaint_categories cat ON cat.id = c.category_id
         LEFT JOIN departments d ON d.id = c.department_id
         LEFT JOIN staff s ON s.id = c.assigned_staff_id
         WHERE c.tracking_id = :tid AND c.user_id = :uid
         LIMIT 1"
    );
    $stmt->execute([':tid' => $trackingId, ':uid' => $user['id']]);
    $complaint = $stmt->fetch();

    if ($complaint) {
        $hStmt = $pdo->prepare(
            "SELECT * FROM complaint_status_history WHERE complaint_id = :cid ORDER BY created_at ASC"
        );
        $hStmt->execute([':cid' => $complaint['id']]);
        $history = $hStmt->fetchAll();

        $fStmt = $pdo->prepare("SELECT * FROM feedback WHERE complaint_id = :cid LIMIT 1");
        $fStmt->execute([':cid' => $complaint['id']]);
        $feedback = $fStmt->fetch();
    }
}

$pageTitle = 'Track Complaint';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="panel-card p-4 mb-4">
    <h1 class="h5 fw-bold mb-3">Track Complaint Progress</h1>
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="tracking_id" class="form-label small fw-semibold">Enter Tracking ID</label>
            <input type="text" id="tracking_id" name="tracking_id" class="form-control" value="<?= e($trackingId) ?>" placeholder="e.g. CMP-2026-0001">
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Or Select From Your Submissions</label>
            <select class="form-select" onchange="if(this.value) window.location='?tracking_id='+encodeURIComponent(this.value)">
                <option value="">Choose complaint...</option>
                <?php foreach ($myList as $item): ?>
                    <option value="<?= e($item['tracking_id']) ?>" <?= $trackingId === $item['tracking_id'] ? 'selected' : '' ?>>
                        <?= e($item['tracking_id']) ?> — <?= e(mb_strimwidth($item['title'], 0, 48, '...')) ?> (<?= e($item['status']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Track</button>
        </div>
    </form>
</div>

<?php if ($trackingId !== '' && !$complaint): ?>
    <div class="alert alert-warning">No complaint with tracking ID <strong><?= e($trackingId) ?></strong> was found in your account.</div>
<?php elseif ($complaint): ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="panel-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <span class="font-mono text-primary fw-semibold small"><?= e($complaint['tracking_id']) ?></span>
                        <h2 class="h5 fw-bold mt-1 mb-0"><?= e($complaint['title']) ?></h2>
                    </div>
                    <span class="status-text <?= e(status_class($complaint['status'])) ?>"><?= e($complaint['status']) ?></span>
                </div>

                <p class="text-secondary mb-4"><?= nl2br(e($complaint['description'])) ?></p>

                <?php if (!empty($complaint['attachment_path'])): ?>
                    <div class="border rounded p-3 bg-light mb-3 d-flex justify-content-between align-items-center">
                        <div class="small">
                            <i class="fa-solid fa-paperclip me-2 text-primary"></i>
                            <strong>Attachment:</strong> <?= e($complaint['attachment_original_name'] ?? 'Supporting Document') ?>
                        </div>
                        <a href="<?= e(url($complaint['attachment_path'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Open File</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($complaint['resolution_remarks'])): ?>
                    <div class="border rounded p-3 bg-primary-subtle bg-opacity-10">
                        <div class="fw-semibold small text-primary mb-1">Latest Officer / Admin Remarks</div>
                        <div class="small text-dark"><?= nl2br(e($complaint['resolution_remarks'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="panel-card p-4">
                <h3 class="h6 fw-bold mb-3">Status &amp; Investigation Timeline</h3>
                <?php if (empty($history)): ?>
                    <p class="text-muted small mb-0">No timeline entries recorded yet.</p>
                <?php else: ?>
                    <div class="timeline-list">
                        <?php foreach ($history as $h): ?>
                            <div class="timeline-item">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold small">
                                        <?= e($h['previous_status'] ? $h['previous_status'] . ' -> ' . $h['new_status'] : $h['new_status']) ?>
                                    </span>
                                    <span class="text-muted small tabular-nums"><?= e(format_date($h['created_at'])) ?></span>
                                </div>
                                <?php if (!empty($h['remarks'])): ?>
                                    <p class="small text-secondary mb-1"><?= e($h['remarks']) ?></p>
                                <?php endif; ?>
                                <div class="text-muted" style="font-size:12px;">
                                    Updated by <?= e($h['updated_by_name']) ?> (<?= e(ucfirst($h['updated_by_role'])) ?>)
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-3">Assignment Details</h3>
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Category</dt>
                    <dd class="col-7"><?= e($complaint['category_name']) ?></dd>
                    <dt class="col-5 text-muted">Priority</dt>
                    <dd class="col-7"><span class="priority-text <?= e(priority_class($complaint['priority'])) ?>"><?= e($complaint['priority']) ?></span></dd>
                    <dt class="col-5 text-muted">Department</dt>
                    <dd class="col-7"><?= e($complaint['department_name'] ?? 'Pending Assignment') ?></dd>
                    <dt class="col-5 text-muted">Assigned Staff</dt>
                    <dd class="col-7">
                        <?php if (!empty($complaint['staff_name'])): ?>
                            <div class="fw-semibold"><?= e($complaint['staff_name']) ?></div>
                            <div class="text-muted" style="font-size:12px;"><?= e($complaint['staff_designation'] ?? '') ?></div>
                        <?php else: ?>
                            Pending Allocation
                        <?php endif; ?>
                    </dd>
                    <dt class="col-5 text-muted">Submitted</dt>
                    <dd class="col-7 tabular-nums"><?= e(format_date($complaint['created_at'])) ?></dd>
                    <dt class="col-5 text-muted">Last Update</dt>
                    <dd class="col-7 tabular-nums"><?= e(format_date($complaint['updated_at'])) ?></dd>
                </dl>
            </div>

            <?php if ($complaint['status'] === 'Resolved'): ?>
                <div class="panel-card p-4">
                    <h3 class="h6 fw-bold mb-2">Resolution Feedback</h3>
                    <?php if ($feedback): ?>
                        <div class="text-warning mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa-<?= $i <= (int) $feedback['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="small text-secondary mb-1"><?= e($feedback['message']) ?></p>
                        <div class="text-muted" style="font-size:12px;">Submitted <?= e(format_date($feedback['created_at'])) ?></div>
                    <?php else: ?>
                        <p class="small text-muted mb-3">Your complaint has been resolved. Please rate our service.</p>
                        <a href="<?= e(url('user/feedback.php?complaint_id=' . (int) $complaint['id'])) ?>" class="btn btn-primary btn-sm w-100">Submit Feedback</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
