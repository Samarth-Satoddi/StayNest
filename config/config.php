<?php
/**
 * StayNest — Application Configuration
 */

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'StayNest');
}
if (!defined('APP_TITLE')) {
    define('APP_TITLE', 'Smart Hostel and Student Management System');
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', '2.0.0');
}

// Dynamic BASE_URL so app works seamlessly under /StayNest/ or web root /
if (!defined('BASE_URL')) {
    $projectRoot = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $basePath = '';
    if ($docRoot !== '' && $projectRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
        $basePath = substr($projectRoot, strlen($docRoot));
    }
    $basePath = '/' . trim($basePath, '/');
    if ($basePath === '/') {
        $basePath = '';
    }
    define('BASE_URL', $basePath);
}

// Load optional .env file placed outside public root or in config/
function staynest_load_env(string $envFile): void
{
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }
        $key = trim($parts[0]);
        $val = trim($parts[1], " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
}

staynest_load_env(dirname(__DIR__, 2) . '/staynest.env');
staynest_load_env(__DIR__ . '/.env');

if (!defined('SESSION_TIMEOUT_SECONDS')) {
    $timeout = (int)(getenv('STAYNEST_SESSION_TIMEOUT') ?: 1800);
    define('SESSION_TIMEOUT_SECONDS', max(300, $timeout));
}

if (!defined('LOGIN_MAX_ATTEMPTS')) {
    define('LOGIN_MAX_ATTEMPTS', 5);
}
if (!defined('LOGIN_LOCKOUT_MINUTES')) {
    define('LOGIN_LOCKOUT_MINUTES', 10);
}

if (!defined('UPLOAD_BASE_DIR')) {
    define('UPLOAD_BASE_DIR', dirname(__DIR__) . '/uploads');
}
if (!defined('UPLOAD_MAX_BYTES')) {
    define('UPLOAD_MAX_BYTES', 3 * 1024 * 1024); // 3 MB
}

// Basic security headers for web responses
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
