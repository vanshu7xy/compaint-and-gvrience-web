<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('user');
$pdo = getDB();

$categories = $pdo->query("SELECT id, name, default_sla_hours FROM complaint_categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();

$errors = [];
$form = ['title' => '', 'category_id' => '', 'priority' => 'Medium', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['title']       = clean_input($_POST['title'] ?? '');
    $form['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $form['priority']    = in_array($_POST['priority'] ?? '', ['Low', 'Medium', 'High', 'Urgent'], true) ? $_POST['priority'] : 'Medium';
    $form['description'] = clean_input($_POST['description'] ?? '');

    if (mb_strlen($form['title']) < 5) {
        $errors[] = 'Please provide a descriptive complaint title (at least 5 characters).';
    }
    if ($form['category_id'] <= 0) {
        $errors[] = 'Please select a valid complaint category.';
    }
    if (mb_strlen($form['description']) < 20) {
        $errors[] = 'Please describe your issue in detail (at least 20 characters).';
    }

    $upload = ['ok' => true, 'path' => null, 'original' => null, 'error' => null];
    if (empty($errors) && isset($_FILES['attachment'])) {
        $upload = handle_secure_upload($_FILES['attachment']);
        if (!$upload['ok']) {
            $errors[] = (string) $upload['error'];
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $trackingId = generate_tracking_id($pdo);

            $stmt = $pdo->prepare(
                "INSERT INTO complaints
                 (tracking_id, user_id, category_id, title, description, priority, attachment_path, attachment_original_name, status)
                 VALUES (:tid, :uid, :cid, :title, :desc, :priority, :apath, :aorig, 'Pending')"
            );
            $stmt->execute([
                ':tid'      => $trackingId,
                ':uid'      => $user['id'],
                ':cid'      => $form['category_id'],
                ':title'    => $form['title'],
                ':desc'     => $form['description'],
                ':priority' => $form['priority'],
                ':apath'    => $upload['path'],
                ':aorig'    => $upload['original'],
            ]);

            $complaintId = (int) $pdo->lastInsertId();

            $hist = $pdo->prepare(
                "INSERT INTO complaint_status_history
                 (complaint_id, previous_status, new_status, remarks, updated_by_role, updated_by_id, updated_by_name)
                 VALUES (:cid, NULL, 'Pending', 'Complaint submitted by citizen.', 'user', :uid, :uname)"
            );
            $hist->execute([
                ':cid'   => $complaintId,
                ':uid'   => $user['id'],
                ':uname' => $user['name'],
            ]);

            create_notification(
                $pdo,
                'user',
                $user['id'],
                $complaintId,
                'Complaint Submitted: ' . $trackingId,
                'Your grievance "' . $form['title'] . '" has been registered and queued for review.'
            );

            notify_all_admins(
                $pdo,
                $complaintId,
                'New Complaint Filed: ' . $trackingId,
                $user['name'] . ' submitted "' . $form['title'] . '" (' . $form['priority'] . ' priority).'
            );

            log_activity($pdo, 'user', $user['id'], $user['name'], 'SUBMIT_COMPLAINT', 'complaints', $complaintId, 'Submitted ' . $trackingId);

            $pdo->commit();
            set_flash('success', 'Complaint submitted successfully! Your tracking ID is ' . $trackingId . '.');
            redirect('user/track-complaint.php?tracking_id=' . urlencode($trackingId));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $errors[] = 'Could not save your complaint. Please try again.';
        }
    }
}

$pageTitle = 'Submit Complaint';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="panel-card p-4">
            <div class="mb-4">
                <h1 class="h4 fw-bold mb-1">Submit a New Complaint</h1>
                <p class="text-muted small mb-0">Fill out all details accurately. A unique tracking ID will be generated automatically.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(url('user/submit-complaint.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="title" class="form-label fw-semibold small">Complaint Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" maxlength="180" value="<?= e($form['title']) ?>" placeholder="Short, clear summary of the issue" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label for="category_id" class="form-label fw-semibold small">Category <span class="text-danger">*</span></label>
                        <select id="category_id" name="category_id" class="form-select" required>
                            <option value="">Select a category...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (int) $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?> (SLA: <?= (int) $cat['default_sla_hours'] ?>h)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="priority" class="form-label fw-semibold small">Priority Level</label>
                        <select id="priority" name="priority" class="form-select">
                            <?php foreach (['Low', 'Medium', 'High', 'Urgent'] as $p): ?>
                                <option value="<?= $p ?>" <?= $form['priority'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold small">Detailed Description <span class="text-danger">*</span></label>
                    <textarea id="description" name="description" class="form-control" rows="5" placeholder="Describe the incident, location, dates, and expected resolution..." required><?= e($form['description']) ?></textarea>
                </div>

                <div class="mb-4">
                    <label for="attachment" class="form-label fw-semibold small">Supporting Document or Image (Optional)</label>
                    <input type="file" id="attachment" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                    <div class="form-text">Allowed formats: JPG, PNG, PDF, DOC, DOCX. Maximum size: 5 MB.</div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= e(url('user/dashboard.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa-solid fa-paper-plane me-2"></i>Submit Complaint
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
