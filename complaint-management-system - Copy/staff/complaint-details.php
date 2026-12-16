<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('staff');
$pdo = getDB();
$cid = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT c.*, u.full_name AS citizen_name, u.email AS citizen_email, u.phone AS citizen_phone,
            cat.name AS category_name, d.name AS department_name
     FROM complaints c
     JOIN users u ON u.id = c.user_id
     JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments d ON d.id = c.department_id
     WHERE c.id = :cid AND c.assigned_staff_id = :sid
     LIMIT 1"
);
$stmt->execute([':cid' => $cid, ':sid' => $user['id']]);
$complaint = $stmt->fetch();

if (!$complaint) {
    set_flash('danger', 'Complaint not found or not assigned to your account.');
    redirect('staff/assigned-complaints.php');
}

$hStmt = $pdo->prepare("SELECT * FROM complaint_status_history WHERE complaint_id = :cid ORDER BY created_at ASC");
$hStmt->execute([':cid' => $cid]);
$history = $hStmt->fetchAll();

$pageTitle = 'Case ' . $complaint['tracking_id'];
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-3">
    <a href="<?= e(url('staff/assigned-complaints.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i>Back to Assigned List
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="font-mono small text-primary fw-semibold"><?= e($complaint['tracking_id']) ?></span>
                    <h1 class="h5 fw-bold mt-1 mb-0"><?= e($complaint['title']) ?></h1>
                </div>
                <span class="status-text <?= e(status_class($complaint['status'])) ?>"><?= e($complaint['status']) ?></span>
            </div>

            <p class="text-secondary mb-4"><?= nl2br(e($complaint['description'])) ?></p>

            <?php if (!empty($complaint['attachment_path'])): ?>
                <div class="border rounded p-3 bg-light mb-3 d-flex justify-content-between align-items-center">
                    <div class="small">
                        <i class="fa-solid fa-paperclip me-2 text-primary"></i>
                        <strong>User Attachment:</strong> <?= e($complaint['attachment_original_name'] ?? 'File') ?>
                    </div>
                    <a href="<?= e(url($complaint['attachment_path'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Inspect Attachment</a>
                </div>
            <?php endif; ?>

            <div class="border-top pt-3 mt-3">
                <h2 class="h6 fw-bold mb-3">Status &amp; Investigation History</h2>
                <div class="timeline-list">
                    <?php foreach ($history as $h): ?>
                        <div class="timeline-item">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold"><?= e($h['previous_status'] ? $h['previous_status'] . ' -> ' . $h['new_status'] : $h['new_status']) ?></span>
                                <span class="text-muted tabular-nums"><?= e(format_date($h['created_at'])) ?></span>
                            </div>
                            <?php if (!empty($h['remarks'])): ?>
                                <p class="small text-secondary mb-1"><?= e($h['remarks']) ?></p>
                            <?php endif; ?>
                            <div class="text-muted" style="font-size:12px;">By <?= e($h['updated_by_name']) ?> (<?= e(ucfirst($h['updated_by_role'])) ?>)</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Complainant Information</h2>
            <dl class="row small mb-0">
                <dt class="col-4 text-muted">Name</dt>
                <dd class="col-8"><?= e($complaint['citizen_name']) ?></dd>
                <dt class="col-4 text-muted">Email</dt>
                <dd class="col-8"><?= e($complaint['citizen_email']) ?></dd>
                <dt class="col-4 text-muted">Phone</dt>
                <dd class="col-8"><?= e($complaint['citizen_phone'] ?? '—') ?></dd>
                <dt class="col-4 text-muted">Category</dt>
                <dd class="col-8"><?= e($complaint['category_name']) ?></dd>
                <dt class="col-4 text-muted">Department</dt>
                <dd class="col-8"><?= e($complaint['department_name'] ?? '—') ?></dd>
                <dt class="col-4 text-muted">Priority</dt>
                <dd class="col-8"><span class="priority-text <?= e(priority_class($complaint['priority'])) ?>"><?= e($complaint['priority']) ?></span></dd>
            </dl>
        </div>

        <div class="panel-card p-4">
            <h2 class="h6 fw-bold mb-3">Update Investigation Status</h2>
            <form method="POST" action="<?= e(url('staff/update-status.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="complaint_id" value="<?= (int) $complaint['id'] ?>">

                <div class="mb-3">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select" required>
                        <?php foreach (['Pending', 'In Progress', 'Resolved', 'Rejected'] as $s): ?>
                            <option value="<?= $s ?>" <?= $complaint['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="remarks" class="form-label small fw-semibold">Investigation / Resolution Remarks <span class="text-danger">*</span></label>
                    <textarea id="remarks" name="remarks" class="form-control" rows="4" placeholder="Record findings, actions taken, or rejection reason..." required><?= e($complaint['resolution_remarks'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100">Save Status Update</button>
            </form>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
