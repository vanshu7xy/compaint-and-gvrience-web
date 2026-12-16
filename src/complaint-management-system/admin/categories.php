<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $name = clean_input($_POST['name'] ?? '');
    $desc = clean_input($_POST['description'] ?? '');
    $sla = max(1, (int) ($_POST['default_sla_hours'] ?? 72));
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($action === 'create' && mb_strlen($name) >= 2) {
        try {
            $pdo->prepare("INSERT INTO complaint_categories (name, description, default_sla_hours, status) VALUES (:n, :d, :s, :st)")
                ->execute([':n' => $name, ':d' => $desc, ':s' => $sla, ':st' => $status]);
            log_activity($pdo, 'admin', $user['id'], $user['name'], 'CREATE_CATEGORY', 'complaint_categories', (int) $pdo->lastInsertId(), $name);
            set_flash('success', 'Category created.');
        } catch (PDOException $e) {
            set_flash('danger', 'Category name already exists.');
        }
    } elseif ($action === 'update' && mb_strlen($name) >= 2) {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $pdo->prepare("UPDATE complaint_categories SET name = :n, description = :d, default_sla_hours = :s, status = :st WHERE id = :id")
                ->execute([':n' => $name, ':d' => $desc, ':s' => $sla, ':st' => $status, ':id' => $id]);
            log_activity($pdo, 'admin', $user['id'], $user['name'], 'UPDATE_CATEGORY', 'complaint_categories', $id, $name);
            set_flash('success', 'Category updated.');
        } catch (PDOException $e) {
            set_flash('danger', 'Could not update category (duplicate name).');
        }
    }
    redirect('admin/categories.php');
}

$categories = $pdo->query(
    "SELECT cat.*, (SELECT COUNT(*) FROM complaints c WHERE c.category_id = cat.id) AS total_cases
     FROM complaint_categories cat
     ORDER BY cat.name ASC"
)->fetchAll();

$pageTitle = 'Complaint Categories';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Complaint Categories</h1>
        <p class="text-muted small mb-0">Manage grievance classifications and target SLA hours.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCatModal">
        <i class="fa-solid fa-plus me-2"></i>Add Category
    </button>
</div>

<div class="panel-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th class="text-end">Target SLA</th>
                    <th class="text-end">Cases</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td class="fw-semibold small"><?= e($cat['name']) ?></td>
                        <td class="small text-muted"><?= e($cat['description'] ?? '') ?></td>
                        <td class="text-end tabular-nums small"><?= (int) $cat['default_sla_hours'] ?> hrs</td>
                        <td class="text-end tabular-nums small fw-semibold"><?= (int) $cat['total_cases'] ?></td>
                        <td><span class="small fw-semibold <?= $cat['status'] === 'active' ? 'text-success' : 'text-muted' ?>"><?= e(ucfirst($cat['status'])) ?></span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCat<?= (int) $cat['id'] ?>">Edit</button>
                        </td>
                    </tr>

                    <div class="modal fade" id="editCat<?= (int) $cat['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" class="modal-content">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title h6 fw-bold">Edit Category</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Name</label>
                                        <input type="text" name="name" class="form-control" value="<?= e($cat['name']) ?>" required>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">Default SLA (Hours)</label>
                                            <input type="number" name="default_sla_hours" class="form-control" value="<?= (int) $cat['default_sla_hours'] ?>" min="1" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="active" <?= $cat['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="inactive" <?= $cat['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label small fw-semibold">Description</label>
                                        <input type="text" name="description" class="form-control" value="<?= e($cat['description'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addCatModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Add Complaint Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Category Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Target SLA (Hours)</label>
                        <input type="number" name="default_sla_hours" class="form-control" value="48" min="1" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Description</label>
                    <input type="text" name="description" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Create Category</button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
