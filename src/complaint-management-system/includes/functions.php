<?php
declare(strict_types=1);

/**
 * Shared Security, Validation, Upload, Notification, and Formatting Helpers
 */

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        die('Invalid or expired security token. Please refresh the page and try again.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function clean_input(?string $value): string
{
    return trim((string) ($value ?? ''));
}

function format_date(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    if (empty($datetime)) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '—';
}

function status_class(string $status): string
{
    return match ($status) {
        'Pending'     => 'status-pending',
        'In Progress' => 'status-progress',
        'Resolved'    => 'status-resolved',
        'Rejected'    => 'status-rejected',
        default       => 'status-pending',
    };
}

function priority_class(string $priority): string
{
    return match ($priority) {
        'Urgent' => 'priority-urgent',
        'High'   => 'priority-high',
        'Medium' => 'priority-medium',
        default  => 'priority-low',
    };
}

/**
 * Generates a unique tracking ID formatted as CMP-YYYY-0001.
 */
function generate_tracking_id(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "CMP-{$year}-";
    $stmt = $pdo->prepare(
        "SELECT tracking_id FROM complaints WHERE tracking_id LIKE :prefix ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($last) && preg_match('/-(\d+)$/', $last, $matches)) {
        $nextSeq = ((int) $matches[1]) + 1;
    }

    return sprintf('%s%04d', $prefix, $nextSeq);
}

/**
 * Validates and moves an uploaded supporting document/image into /uploads safely.
 *
 * @return array{ok:bool, path:?string, original:?string, error:?string}
 */
function handle_secure_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'original' => null, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'original' => null, 'error' => 'File upload failed. Please try again.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'path' => null, 'original' => null, 'error' => 'Attachment must be smaller than 5 MB.'];
    }

    $originalName = basename((string) ($file['name'] ?? 'attachment'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowedMimeMap = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];

    if (!array_key_exists($ext, $allowedMimeMap)) {
        return ['ok' => false, 'path' => null, 'original' => null, 'error' => 'Only JPG, PNG, PDF, DOC, and DOCX files are permitted.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    if ($mime === false || !in_array($mime, $allowedMimeMap[$ext], true)) {
        return ['ok' => false, 'path' => null, 'original' => null, 'error' => 'Uploaded file content does not match its extension.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
    $baseReal = realpath(UPLOAD_DIR);
    if ($baseReal === false) {
        return ['ok' => false, 'path' => null, 'original' => null, 'error' => 'Upload directory is not accessible.'];
    }

    $targetPath = $baseReal . DIRECTORY_SEPARATOR . $randomName;
    if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
        return ['ok' => false, 'path' => null, 'original' => null, 'error' => 'Could not save uploaded file.'];
    }

    return [
        'ok'       => true,
        'path'     => 'uploads/' . $randomName,
        'original' => mb_substr($originalName, 0, 240),
        'error'    => null,
    ];
}

function create_notification(
    PDO $pdo,
    string $recipientRole,
    int $recipientId,
    ?int $complaintId,
    string $title,
    string $message
): void {
    $stmt = $pdo->prepare(
        "INSERT INTO notifications (recipient_role, recipient_id, complaint_id, title, message, is_read)
         VALUES (:role, :rid, :cid, :title, :msg, 0)"
    );
    $stmt->execute([
        ':role'  => $recipientRole,
        ':rid'   => $recipientId,
        ':cid'   => $complaintId,
        ':title' => mb_substr($title, 0, 155),
        ':msg'   => $message,
    ]);
}

function notify_all_admins(PDO $pdo, ?int $complaintId, string $title, string $message): void
{
    $admins = $pdo->query("SELECT id FROM admin")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $adminId) {
        create_notification($pdo, 'admin', (int) $adminId, $complaintId, $title, $message);
    }
}

function count_unread_notifications(PDO $pdo, string $role, int $userId): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM notifications WHERE recipient_role = :role AND recipient_id = :rid AND is_read = 0"
    );
    $stmt->execute([':role' => $role, ':rid' => $userId]);
    return (int) $stmt->fetchColumn();
}

function get_recent_notifications(PDO $pdo, string $role, int $userId, int $limit = 6): array
{
    $stmt = $pdo->prepare(
        "SELECT n.*, c.tracking_id
         FROM notifications n
         LEFT JOIN complaints c ON c.id = n.complaint_id
         WHERE n.recipient_role = :role AND n.recipient_id = :rid
         ORDER BY n.created_at DESC
         LIMIT :lim"
    );
    $stmt->bindValue(':role', $role, PDO::PARAM_STR);
    $stmt->bindValue(':rid', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function log_activity(
    PDO $pdo,
    string $actorRole,
    ?int $actorId,
    string $actorName,
    string $action,
    ?string $entityType = null,
    ?int $entityId = null,
    string $details = ''
): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $pdo->prepare(
        "INSERT INTO activity_logs (actor_role, actor_id, actor_name, action, entity_type, entity_id, details, ip_address)
         VALUES (:role, :aid, :aname, :action, :etype, :eid, :details, :ip)"
    );
    $stmt->execute([
        ':role'    => $actorRole,
        ':aid'     => $actorId,
        ':aname'   => mb_substr($actorName, 0, 120),
        ':action'  => mb_substr($action, 0, 120),
        ':etype'   => $entityType,
        ':eid'     => $entityId,
        ':details' => $details,
        ':ip'      => mb_substr((string) $ip, 0, 45),
    ]);
}
