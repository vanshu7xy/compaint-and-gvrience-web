<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = clean_input($_POST['full_name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $deptId = (int) ($_POST['department_id'] ?? 0);
        $designation = clean_input($_POST['designation'] ?? 'Grievance Officer');
        $password = (string) ($_POST['password'] ?? '');

        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            set_flash('danger', 'Valid name, email, and an 8+ character password are required.');
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO staff (department_id, full_name, email, phone, designation, password_hash, status)
                     VALUES (:did, :name, :email, :phone, :desig, :hash, 'active')"
                );
                $stmt->execute([
                    ':did'   => $deptId > 0 ? $deptId : null,
                    ':name'  => $name,
                    ':email' => $email,
                    ':phone' => $phone ?: null,
                    ':desig' => $designation,
                    ':hash'  => password_hash($password, PASSWORD_DEFAULT),
                ]);
                log_activity($pdo, 'admin', $user['id'], $user['name'], 'CREATE_STAFF', 'staff', (int) $pdo->lastInsertId(), $name);
                set_flash('success', 'Staff member added successfully.');
            } catch (PDOException $e) {
                set_flash('danger', 'A staff account with this email already exists.');
            }
        }
        redirect('admin/staff.php');
    }

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $deptId = (int) ($_POST['department_id'] ?? 0);
        $designation = clean_input($_POST['designation'] ?? 'Grievance Officer');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        $pdo->prepare("UPDATE staff SET department_id = :did, designation = :desig, status = :status WHERE id = :id")
            ->execute([':did' => $deptId > 0 ? $deptId : null, ':desig' => $designation, ':status' => $status, ':id' => $id]);
        log_activity($pdo, 'admin', $user['id'], $user['name'], 'UPDATE_STAFF', 'staff', $id, 'Updated staff department/status');
        set_flash('success', 'Staff details updated.');
        redirect('admin/staff.php');
    }
}

$staffRows = $pdo->query(
    "SELECT s.*, d.name AS department_name,
            (SELECT COUNT(*) FROM complaints c WHERE c.assigned_staff_id = s.id) AS assigned_count,
            (SELECT COUNT(*) FROM complaints c WHERE c.assigned_staff_id = s.id AND c.status = 'Resolved') AS resolved_count
     FROM staff s
     LEFT JOIN departments d ON d.id = s.department_id
     ORDER BY s.full_name ASC"
)->fetchAll();

$departments = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name ASC")->fetchAll();

$pageTitle = 'Staff Management';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Staff Management</h1>
        <p class="text-muted small mb-0">Manage investigation officers, department allocations, and caseload performance.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStaffModal">
        <i class="fa-solid fa-user-plus me-2"></i>Add Staff Officer
    </button>
</div>

<div class="panel-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Officer</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th class="text-end">Assigned</th>
                    <th class="text-end">Resolved</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staffRows as $s): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold small"><?= e($s['full_name']) ?></div>
                            <div class="text-muted" style="font-size:12px;"><?= e($s['email']) ?></div>
                        </td>
                        <td class="small"><?= e($s['department_name'] ?? 'Unassigned') ?></td>
                        <td class="small"><?= e($s['designation']) ?></td>
                        <td class="text-end tabular-nums small"><?= (int) $s['assigned_count'] ?></td>
                        <td class="text-end tabular-nums small text-success fw-semibold"><?= (int) $s['resolved_count'] ?></td>
                        <td><span class="small fw-semibold <?= $s['status'] === 'active' ? 'text-success' : 'text-muted' ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editStaff<?= (int) $s['id'] ?>">Edit</button>
                        </td>
                    </tr>

                    <div class="modal fade" id="editStaff<?= (int) $s['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" class="modal-content">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title h6 fw-bold">Edit <?= e($s['full_name']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Department</label>
                                        <select name="department_id" class="form-select">
                                            <option value="0">Unassigned</option>
                                            <?php foreach ($departments as $d): ?>
                                                <option value="<?= (int) $d['id'] ?>" <?= (int) $s['department_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Designation</label>
                                        <input type="text" name="designation" class="form-control" value="<?= e($s['designation']) ?>" required>
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label small fw-semibold">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="active" <?= $s['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= $s['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Add Staff Officer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="0">Unassigned</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Designation</label>
                        <input type="text" name="designation" class="form-control" value="Grievance Officer" required>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Temporary Password (min 8 chars)</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Create Staff</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
