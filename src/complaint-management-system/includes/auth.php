<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Returns the root URL path of the application dynamically for XAMPP subfolders.
 */
function app_base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
    $appRoot = rtrim(str_replace('\\', '/', realpath(dirname(__DIR__)) ?: ''), '/');

    if ($docRoot !== '' && $appRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $rel = substr($appRoot, strlen($docRoot));
        $base = $rel === '' ? '' : '/' . ltrim($rel, '/');
    } else {
        $base = '/complaint-management-system';
    }

    return $base;
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return app_base_url() . ($clean !== '' ? '/' . $clean : '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id'         => (int) $_SESSION['user_id'],
        'role'       => (string) $_SESSION['user_role'],
        'name'       => (string) ($_SESSION['user_name'] ?? 'User'),
        'email'      => (string) ($_SESSION['user_email'] ?? ''),
        'department' => $_SESSION['user_department_id'] ?? null,
    ];
}

function redirect_by_role(string $role): never
{
    switch ($role) {
        case 'admin':
            redirect('admin/dashboard.php');
        case 'staff':
            redirect('staff/dashboard.php');
        default:
            redirect('user/dashboard.php');
    }
}

/**
 * Enforces authentication and role-based access control on every protected page.
 *
 * @param string|array<int, string> $allowedRoles
 */
function require_role(string|array $allowedRoles): array
{
    if (!is_logged_in()) {
        $_SESSION['flash'] = [
            'type'    => 'warning',
            'message' => 'Please sign in to access this portal.',
        ];
        redirect('login.php');
    }

    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $currentRole = (string) $_SESSION['user_role'];

    if (!in_array($currentRole, $roles, true)) {
        http_response_code(403);
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Access denied. You do not have permission to view that section.',
        ];
        redirect_by_role($currentRole);
    }

    return current_user();
}

function login_user_session(array $account, string $role): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']            = (int) $account['id'];
    $_SESSION['user_role']          = $role;
    $_SESSION['user_name']          = (string) $account['full_name'];
    $_SESSION['user_email']         = (string) $account['email'];
    $_SESSION['user_department_id'] = isset($account['department_id']) ? (int) $account['department_id'] : null;
    $_SESSION['login_at']           = time();
}

function logout_user_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}
