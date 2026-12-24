<?php
/**
 * Secure Logout Handler
 */
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    logActivity($pdo, (int)$_SESSION['user_id'], 'User Logout', 'Signed out cleanly');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
}
session_destroy();

session_start();
setFlash('success', 'You have been signed out safely.');
redirect('auth/login.php');
