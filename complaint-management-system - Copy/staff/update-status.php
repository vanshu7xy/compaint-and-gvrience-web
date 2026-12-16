<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('staff');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('staff/assigned-complaints.php');
}

verify_csrf();

$cid = (int) ($_POST['complaint_id'] ?? 0);
$newStatus = clean_input($_POST['status'] ?? '');
$remarks = clean_input($_POST['remarks'] ?? '');

if ($cid <= 0 || !in_array($newStatus, ['Pending', 'In Progress', 'Resolved', 'Rejected'], true) || mb_strlen($remarks) < 5) {
    set_flash('danger', 'Please select a valid status and provide investigation remarks (at least 5 characters).');
    redirect('staff/complaint-details.php?id=' . $cid);
}

$stmt = $pdo->prepare(
    "SELECT id, tracking_id, user_id, title, status FROM complaints WHERE id = :cid AND assigned_staff_id = :sid LIMIT 1"
);
$stmt->execute([':cid' => $cid, ':sid' => $user['id']]);
$complaint = $stmt->fetch();

if (!$complaint) {
    set_flash('danger', 'Unauthorized action: this complaint is not assigned to you.');
    redirect('staff/assigned-complaints.php');
}

try {
    $pdo->beginTransaction();

    $resolvedSql = $newStatus === 'Resolved' ? ', resolved_at = COALESCE(resolved_at, NOW())' : '';
    $upd = $pdo->prepare(
        "UPDATE complaints SET status = :status, resolution_remarks = :remarks {$resolvedSql} WHERE id = :cid"
    );
    $upd->execute([
        ':status'  => $newStatus,
        ':remarks' => $remarks,
        ':cid'     => $cid,
    ]);

    $hist = $pdo->prepare(
        "INSERT INTO complaint_status_history
         (complaint_id, previous_status, new_status, remarks, updated_by_role, updated_by_id, updated_by_name)
         VALUES (:cid, :prev, :next, :remarks, 'staff', :uid, :uname)"
    );
    $hist->execute([
        ':cid'     => $cid,
        ':prev'    => $complaint['status'],
        ':next'    => $newStatus,
        ':remarks' => $remarks,
        ':uid'     => $user['id'],
        ':uname'   => $user['name'],
    ]);

    create_notification(
        $pdo,
        'user',
        (int) $complaint['user_id'],
        $cid,
        'Complaint ' . $newStatus . ': ' . $complaint['tracking_id'],
        $user['name'] . ' updated your complaint status to ' . $newStatus . '. Remarks: ' . mb_strimwidth($remarks, 0, 110, '...')
    );

    notify_all_admins(
        $pdo,
        $cid,
        'Staff Updated ' . $complaint['tracking_id'],
        $user['name'] . ' changed status from ' . $complaint['status'] . ' to ' . $newStatus . '.'
    );

    log_activity($pdo, 'staff', $user['id'], $user['name'], 'UPDATE_COMPLAINT_STATUS', 'complaints', $cid, $complaint['tracking_id'] . ' -> ' . $newStatus);

    $pdo->commit();
    set_flash('success', 'Complaint ' . $complaint['tracking_id'] . ' updated to ' . $newStatus . '.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    set_flash('danger', 'Failed to update complaint status.');
}

redirect('staff/complaint-details.php?id=' . $cid);
