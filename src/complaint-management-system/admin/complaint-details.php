<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();
$cid = (int) ($_GET['id'] ?? $_POST['complaint_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $departmentId = (int) ($_POST['department_id'] ?? 0);
    $staffId = (int) ($_POST['assigned_staff_id'] ?? 0);
    $newStatus = clean_input($_POST['status'] ?? 'Pending');
    $remarks = clean_input($_POST['resolution_remarks'] ?? '');

    $currStmt = $pdo->prepare("SELECT * FROM complaints WHERE id = :id LIMIT 1");
    $currStmt->execute([':id' => $cid]);
    $existing = $currStmt->fetch();

    if (!$existing || !in_array($newStatus, ['Pending', 'In Progress', 'Resolved', 'Rejected'], true)) {
        set_flash('danger', 'Invalid complaint update request.');
        redirect('admin/complaints.php');
    }

    try {
        $pdo->beginTransaction();

        $resolvedSql = $newStatus === 'Resolved' ? ', resolved_at = COALESCE(resolved_at, NOW())' : '';
        $upd = $pdo->prepare(
            "UPDATE complaints
             SET department_id = :did,
                 assigned_staff_id = :sid,
                 status = :status,
                 resolution_remarks = :remarks
                 {$resolvedSql}
             WHERE id = :cid"
        );
        $upd->execute([
            ':did'     => $departmentId > 0 ? $departmentId : null,
            ':sid'     => $staffId > 0 ? $staffId : null,
            ':status'  => $newStatus,
            ':remarks' => $remarks !== '' ? $remarks : $existing['resolution_remarks'],
            ':cid'     => $cid,
        ]);

        $historyNote = $remarks !== '' ? $remarks : 'Updated assignment or workflow status.';
        $hist = $pdo->prepare(
            "INSERT INTO complaint_status_history
             (complaint_id, previous_status, new_status, remarks, updated_by_role, updated_by_id, updated_by_name)
             VALUES (:cid, :prev, :next, :remarks, 'admin', :aid, :aname)"
        );
        $hist->execute([
            ':cid'     => $cid,
            ':prev'    => $existing['status'],
            ':next'    => $newStatus,
            ':remarks' => $historyNote,
            ':aid'     => $user['id'],
            ':aname'   => $user['name'],
        ]);

        create_notification(
            $pdo,
            'user',
            (int) $existing['user_id'],
            $cid,
            'Update on ' . $existing['tracking_id'] . ': ' . $newStatus,
            $historyNote
        );

        if ($staffId > 0 && $staffId !== (int) ($existing['assigned_staff_id'] ?? 0)) {
            create_notification(
                $pdo,
                'staff',
                $staffId,
                $cid,
                'New Case Assigned: ' . $existing['tracking_id'],
                'Admin assigned "' . $existing['title'] . '" to you for investigation.'
            );
        }

        log_activity($pdo, 'admin', $user['id'], $user['name'], 'ASSIGN_OR_UPDATE_COMPLAINT', 'complaints', $cid, $existing['tracking_id'] . ' -> ' . $newStatus);

        $pdo->commit();
        set_flash('success', 'Complaint ' . $existing['tracking_id'] . ' updated successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        set_flash('danger', 'Failed to update complaint.');
    }

    redirect('admin/complaint-details.php?id=' . $cid);
}

$stmt = $pdo->prepare(
    "SELECT c.*, u.full_name AS citizen_name, u.email AS citizen_email, u.phone AS citizen_phone,
            cat.name AS category_name, d.name AS department_name, s.full_name AS staff_name
     FROM complaints c
     JOIN users u ON u.id = c.user_id
     JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN staff s ON s.id = c.assigned_staff_id
     WHERE c.id = :cid
     LIMIT 1"
);
$stmt->execute([':cid' => $cid]);
$complaint = $stmt->fetch();

if (!$complaint) {
    set_flash('danger', 'Complaint not found.');
    redirect('admin/complaints.php');
}

$departments = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name ASC")->fetchAll();
$staffList = $pdo->query(
    "SELECT s.id, s.full_name, d.name AS dept_name
     FROM staff s
     LEFT JOIN departments d ON d.id = s.department_id
     WHERE s.status = 'active'
     ORDER BY s.full_name ASC"
)->fetchAll();

$hStmt = $pdo->prepare("SELECT * FROM complaint_status_history WHERE complaint_id = :cid ORDER BY created_at ASC");
$hStmt->execute([':cid' => $cid]);
$history = $hStmt->fetchAll();

$pageTitle = 'Manage ' . $complaint['tracking_id'];
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="mb-3">
    <a href="<?= e(url('admin/complaints.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i>Back to Complaints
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
                        <strong>Supporting File:</strong> <?= e($complaint['attachment_original_name'] ?? 'Attachment') ?>
                    </div>
                    <a href="<?= e(url($complaint['attachment_path'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Open Attachment</a>
                </div>
            <?php endif; ?>

            <div class="border-top pt-3">
                <h2 class="h6 fw-bold mb-3">Audit &amp; Status History</h2>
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
            <h2 class="h6 fw-bold mb-3">Citizen Details</h2>
            <dl class="row small mb-0">
                <dt class="col-4 text-muted">Name</dt>
                <dd class="col-8"><?= e($complaint['citizen_name']) ?></dd>
                <dt class="col-4 text-muted">Email</dt>
                <dd class="col-8"><?= e($complaint['citizen_email']) ?></dd>
                <dt class="col-4 text-muted">Phone</dt>
                <dd class="col-8"><?= e($complaint['citizen_phone'] ?? '—') ?></dd>
                <dt class="col-4 text-muted">Category</dt>
                <dd class="col-8"><?= e($complaint['category_name']) ?></dd>
                <dt class="col-4 text-muted">Priority</dt>
                <dd class="col-8"><span class="priority-text <?= e(priority_class($complaint['priority'])) ?>"><?= e($complaint['priority']) ?></span></dd>
            </dl>
        </div>

        <div class="panel-card p-4">
            <h2 class="h6 fw-bold mb-3">Assign &amp; Update Status</h2>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="complaint_id" value="<?= (int) $complaint['id'] ?>">

                <div class="mb-3">
                    <label for="department_id" class="form-label small fw-semibold">Department</label>
                    <select id="department_id" name="department_id" class="form-select">
                        <option value="0">Unassigned</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int) $d['id'] ?>" <?= (int) $complaint['department_id'] === (int) $d['id'] ? 'selected' : '' ?>>
                                <?= e($d['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="assigned_staff_id" class="form-label small fw-semibold">Assign Staff Member</label>
                    <select id="assigned_staff_id" name="assigned_staff_id" class="form-select">
                        <option value="0">Unassigned</option>
                        <?php foreach ($staffList as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= (int) $complaint['assigned_staff_id'] === (int) $s['id'] ? 'selected' : '' ?>>
                                <?= e($s['full_name']) ?> (<?= e($s['dept_name'] ?? 'General') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label small fw-semibold">Complaint Status</label>
                    <select id="status" name="status" class="form-select" required>
                        <?php foreach (['Pending', 'In Progress', 'Resolved', 'Rejected'] as $s): ?>
                            <option value="<?= $s ?>" <?= $complaint['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="resolution_remarks" class="form-label small fw-semibold">Admin Remarks / Resolution Notes</label>
                    <textarea id="resolution_remarks" name="resolution_remarks" class="form-control" rows="4" placeholder="Enter routing notes or official resolution..."><?= e($complaint['resolution_remarks'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100">Save Assignment &amp; Status</button>
            </form>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
