<?php
/**
 * StayNest — Authentication, Session Security, Timeout, CSRF & Rate Limiting
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/validation.php';

// Enforce session inactivity timeout
if (!empty($_SESSION['user_id'])) {
    $lastActivity = (int)($_SESSION['last_activity'] ?? time());
    if ((time() - $lastActivity) > SESSION_TIMEOUT_SECONDS) {
        $_SESSION = [];
        session_destroy();
        session_start();
        setFlash('warning', 'Your session expired due to inactivity. Please sign in again.');
        if (isAjaxRequest()) {
            jsonResponse(false, 'Session expired. Please log in again.', ['redirect' => url('auth/login.php')], 401);
        }
        redirect('auth/login.php');
    }
    $_SESSION['last_activity'] = time();
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        return null;
    }
    return [
        'user_id'     => (int)$_SESSION['user_id'],
        'name'        => (string)($_SESSION['name'] ?? ''),
        'email'       => (string)($_SESSION['email'] ?? ''),
        'role'        => (string)$_SESSION['role'],
        'avatar_path' => $_SESSION['avatar_path'] ?? null,
    ];
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function roleDashboardPath(string $role): string
{
    return match ($role) {
        'admin'  => 'admin/dashboard.php',
        'warden' => 'warden/dashboard.php',
        default  => 'student/dashboard.php',
    };
}

function redirectToRoleDashboard(string $role): never
{
    redirect(roleDashboardPath($role));
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        if (isAjaxRequest()) {
            jsonResponse(false, 'Authentication required.', ['redirect' => url('auth/login.php')], 401);
        }
        setFlash('warning', 'Please sign in to access that page.');
        redirect('auth/login.php');
    }
    return $user;
}

function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $allowedRoles, true)) {
        if (isAjaxRequest()) {
            jsonResponse(false, 'Access denied: insufficient permissions.', [], 403);
        }
        http_response_code(403);
        require dirname(__DIR__) . '/403.php';
        exit;
    }
    return $user;
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(getCsrfToken()) . '">';
}

function verifyCsrfOrFail(): void
{
    $submitted = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($submitted) || $expected === '' || !hash_equals($expected, $submitted)) {
        if (isAjaxRequest()) {
            jsonResponse(false, 'Security token expired. Please refresh and try again.', [], 403);
        }
        setFlash('danger', 'Invalid or expired security token. Please try again.');
        $ref = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        header('Location: ' . $ref);
        exit;
    }
}

function checkLoginRateLimit(PDO $pdo, string $email): bool
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = ? OR ip_address = ?)
               AND succeeded = 0
               AND attempted_at >= (NOW() - INTERVAL ? MINUTE)'
        );
        $stmt->execute([$email, $ip, LOGIN_LOCKOUT_MINUTES]);
        return (int)$stmt->fetchColumn() < LOGIN_MAX_ATTEMPTS;
    } catch (Throwable) {
        return true;
    }
}

function recordLoginAttempt(PDO $pdo, string $email, bool $succeeded): void
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, succeeded) VALUES (?, ?, ?)'
        );
        $stmt->execute([$email, $ip, $succeeded ? 1 : 0]);
    } catch (Throwable) {
        // Non-blocking
    }
}

function completeUserLogin(PDO $pdo, array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int)$user['user_id'];
    $_SESSION['name']          = (string)$user['name'];
    $_SESSION['email']         = (string)$user['email'];
    $_SESSION['role']          = (string)$user['role'];
    $_SESSION['avatar_path']   = $user['avatar_path'] ?? null;
    $_SESSION['last_activity'] = time();

    try {
        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE user_id = ?')->execute([(int)$user['user_id']]);
    } catch (Throwable) {}

    logActivity($pdo, (int)$user['user_id'], 'User Login', "Signed in as {$user['role']}");
}
