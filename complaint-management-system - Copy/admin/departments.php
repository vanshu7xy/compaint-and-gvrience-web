<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = clean_input($_POST['name'] ?? '');
        $code = strtoupper(clean_input($_POST['code'] ?? ''));
        $desc = clean_input($_POST['description'] ?? '');
        $headEmail = clean_input($_POST['head_email'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (mb_strlen($name) < 2 || mb_strlen($code) < 2) {
            set_flash('danger', 'Department name and code are required.');
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $pdo->prepare("INSERT INTO departments (name, code, description, head_email, status) VALUES (:n, :c, :d, :e, :s)");
                    $stmt->execute([':n' => $name, ':c' => $code, ':d' => $desc, ':e' => $headEmail ?: null, ':s' => $status]);
                    log_activity($pdo, 'admin', $user['id'], $user['name'], 'CREATE_DEPARTMENT', 'departments', (int) $pdo->lastInsertId(), $name);
                    set_flash('success', 'Department created.');
                } else {
                    $stmt = $pdo->prepare("UPDATE departments SET name = :n, code = :c, description = :d, head_email = :e, status = :s WHERE id = :id");
                    $stmt->execute([':n' => $name, ':c' => $code, ':d' => $desc, ':e' => $headEmail ?: null, ':s' => $status, ':id' => $id]);
                    log_activity($pdo, 'admin', $user['id'], $user['name'], 'UPDATE_DEPARTMENT', 'departments', $id, $name);
                    set_flash('success', 'Department updated.');
                }
            } catch (PDOException $e) {
                set_flash('danger', 'Department name or code already exists.');
            }
        }
        redirect('admin/departments.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $chk = $pdo->prepare(
            "SELECT (SELECT COUNT(*) FROM complaints WHERE department_id = :d1) +
                    (SELECT COUNT(*) FROM staff WHERE department_id = :d2) AS refs"
        );
        $chk->execute([':d1' => $id, ':d2' => $id]);
        if ((int) $chk->fetchColumn() > 0) {
            set_flash('warning', 'Cannot delete department while staff or complaints are linked to it. Set it to inactive instead.');
        } else {
            $pdo->prepare("DELETE FROM departments WHERE id = :id")->execute([':id' => $id]);
            log_activity($pdo, 'admin', $user['id'], $user['name'], 'DELETE_DEPARTMENT', 'departments', $id, 'Deleted department');
            set_flash('success', 'Department deleted.');
        }
        redirect('admin/departments.php');
    }
}

$departments = $pdo->query(
    "SELECT d.*,
            (SELECT COUNT(*) FROM staff s WHERE s.department_id = d.id) AS staff_count,
            (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id) AS complaint_count,
            (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id AND c.status = 'Resolved') AS resolved_count
     FROM departments d
     ORDER BY d.name ASC"
)->fetchAll();

$pageTitle = 'Departments';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Department Management</h1>
        <p class="text-muted small mb-0">Configure organizational units and monitor department-wise complaint resolution.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDeptModal">
        <i class="fa-solid fa-plus me-2"></i>Add Department
    </button>
</div>

<div class="panel-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Department</th>
                    <th>Head Email</th>
                    <th class="text-end">Staff</th>
                    <th class="text-end">Complaints</th>
                    <th class="text-end">Resolved</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($departments as $d): ?>
                    <tr>
                        <td class="font-mono small fw-semibold"><?= e($d['code']) ?></td>
                        <td>
                            <div class="fw-semibold small"><?= e($d['name']) ?></div>
                            <div class="text-muted" style="font-size:12px;"><?= e($d['description'] ?? '') ?></div>
                        </td>
                        <td class="small"><?= e($d['head_email'] ?? '—') ?></td>
                        <td class="text-end tabular-nums small"><?= (int) $d['staff_count'] ?></td>
                        <td class="text-end tabular-nums small fw-semibold"><?= (int) $d['complaint_count'] ?></td>
                        <td class="text-end tabular-nums small text-success"><?= (int) $d['resolved_count'] ?></td>
                        <td><span class="small fw-semibold <?= $d['status'] === 'active' ? 'text-success' : 'text-muted' ?>"><?= e(ucfirst($d['status'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDept<?= (int) $d['id'] ?>">Edit</button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this department?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editDept<?= (int) $d['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" class="modal-content">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title h6 fw-bold">Edit Department</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Name</label>
                                        <input type="text" name="name" class="form-control" value="<?= e($d['name']) ?>" required>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">Code</label>
                                            <input type="text" name="code" class="form-control" value="<?= e($d['code']) ?>" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="active" <?= $d['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= $d['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Head Email</label>
                                        <input type="email" name="head_email" class="form-control" value="<?= e($d['head_email'] ?? '') ?>">
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label small fw-semibold">Description</label>
                                        <textarea name="description" class="form-control" rows="2"><?= e($d['description'] ?? '') ?></textarea>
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

<div class="modal fade" id="addDeptModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Create New Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Department Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Short Code</label>
                        <input type="text" name="code" class="form-control" placeholder="e.g. LIB" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Head Email</label>
                    <input type="email" name="head_email" class="form-control" placeholder="head@portal.edu">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Create Department</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
