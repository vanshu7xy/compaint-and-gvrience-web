<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$user = require_role('user');
$pdo = getDB();
$uid = $user['id'];

$selectedId = (int) ($_GET['complaint_id'] ?? $_POST['complaint_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $cid = (int) ($_POST['complaint_id'] ?? 0);
    $rating = (int) ($_POST['rating'] ?? 0);
    $message = clean_input($_POST['message'] ?? '');

    if ($cid <= 0 || $rating < 1 || $rating > 5 || mb_strlen($message) < 5) {
        set_flash('danger', 'Please select a resolved complaint, choose a 1-5 star rating, and write a brief review.');
        redirect('user/feedback.php?complaint_id=' . $cid);
    }

    $chk = $pdo->prepare(
        "SELECT c.id, c.tracking_id, f.id AS existing_feedback
         FROM complaints c
         LEFT JOIN feedback f ON f.complaint_id = c.id
         WHERE c.id = :cid AND c.user_id = :uid AND c.status = 'Resolved'
         LIMIT 1"
    );
    $chk->execute([':cid' => $cid, ':uid' => $uid]);
    $target = $chk->fetch();

    if (!$target) {
        set_flash('danger', 'Feedback is only allowed for your resolved complaints.');
        redirect('user/feedback.php');
    }
    if (!empty($target['existing_feedback'])) {
        set_flash('warning', 'You have already submitted feedback for ' . $target['tracking_id'] . '.');
        redirect('user/feedback.php');
    }

    $ins = $pdo->prepare(
        "INSERT INTO feedback (complaint_id, user_id, rating, message) VALUES (:cid, :uid, :rating, :msg)"
    );
    $ins->execute([
        ':cid'    => $cid,
        ':uid'    => $uid,
        ':rating' => $rating,
        ':msg'    => $message,
    ]);

    log_activity($pdo, 'user', $uid, $user['name'], 'SUBMIT_FEEDBACK', 'feedback', (int) $pdo->lastInsertId(), 'Rated ' . $target['tracking_id'] . ' with ' . $rating . ' stars');
    set_flash('success', 'Thank you! Your feedback has been recorded.');
    redirect('user/feedback.php');
}

$eligibleStmt = $pdo->prepare(
    "SELECT c.id, c.tracking_id, c.title, c.resolved_at
     FROM complaints c
     LEFT JOIN feedback f ON f.complaint_id = c.id
     WHERE c.user_id = :uid AND c.status = 'Resolved' AND f.id IS NULL
     ORDER BY c.resolved_at DESC"
);
$eligibleStmt->execute([':uid' => $uid]);
$eligible = $eligibleStmt->fetchAll();

$submittedStmt = $pdo->prepare(
    "SELECT f.*, c.tracking_id, c.title
     FROM feedback f
     JOIN complaints c ON c.id = f.complaint_id
     WHERE f.user_id = :uid
     ORDER BY f.created_at DESC"
);
$submittedStmt->execute([':uid' => $uid]);
$submitted = $submittedStmt->fetchAll();

$pageTitle = 'Complaint Feedback';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="panel-card p-4">
            <h1 class="h5 fw-bold mb-1">Submit Resolution Feedback</h1>
            <p class="text-muted small mb-3">Feedback can be submitted once per resolved complaint.</p>

            <?php if (empty($eligible)): ?>
                <div class="alert alert-info small mb-0">
                    You have no resolved complaints awaiting feedback right now.
                </div>
            <?php else: ?>
                <form method="POST" action="<?= e(url('user/feedback.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="complaint_id" class="form-label small fw-semibold">Resolved Complaint</label>
                        <select id="complaint_id" name="complaint_id" class="form-select" required>
                            <option value="">Select complaint...</option>
                            <?php foreach ($eligible as $item): ?>
                                <option value="<?= (int) $item['id'] ?>" <?= $selectedId === (int) $item['id'] ? 'selected' : '' ?>>
                                    <?= e($item['tracking_id']) ?> — <?= e(mb_strimwidth($item['title'], 0, 42, '...')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Rating (1 to 5 Stars)</label>
                        <div class="d-flex gap-3">
                            <?php for ($r = 1; $r <= 5; $r++): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="rating" id="rate<?= $r ?>" value="<?= $r ?>" <?= $r === 5 ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="rate<?= $r ?>"><?= $r ?> <i class="fa-solid fa-star text-warning"></i></label>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="message" class="form-label small fw-semibold">Your Experience</label>
                        <textarea id="message" name="message" class="form-control" rows="4" placeholder="Share how well your grievance was handled..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Submit Rating</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="panel-card">
            <div class="panel-header">
                <h2 class="h6 fw-bold mb-0">Your Submitted Reviews</h2>
            </div>
            <div class="p-3">
                <?php if (empty($submitted)): ?>
                    <p class="text-muted small text-center my-4">No feedback submitted yet.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($submitted as $fb): ?>
                            <div class="border rounded p-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="font-mono small fw-semibold text-primary"><?= e($fb['tracking_id']) ?></span>
                                    <span class="text-warning small">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa-<?= $i <= (int) $fb['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                        <?php endfor; ?>
                                    </span>
                                </div>
                                <div class="fw-semibold small mb-1"><?= e($fb['title']) ?></div>
                                <p class="small text-secondary mb-1"><?= e($fb['message']) ?></p>
                                <div class="text-muted" style="font-size:11px;">Submitted <?= e(format_date($fb['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
