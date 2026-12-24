<?php
/**
 * Authentication Action Handler (Login, Register, Forgot/Reset Password)
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/login.php');
}

verifyCsrfOrFail();
$action = trim((string)($_POST['action'] ?? ''));

switch ($action) {
    case 'login':
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (!isValidEmail($email) || $password === '') {
            setFlash('danger', 'Please enter a valid email address and password.');
            redirect('auth/login.php');
        }

        if (!checkLoginRateLimit($pdo, $email)) {
            setFlash('danger', 'Too many failed login attempts. Please wait ' . LOGIN_LOCKOUT_MINUTES . ' minutes and try again.');
            redirect('auth/login.php');
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string)$user['password'])) {
            recordLoginAttempt($pdo, $email, false);
            setFlash('danger', 'Invalid email address or password.');
            redirect('auth/login.php');
        }

        if ((int)$user['is_active'] !== 1) {
            setFlash('danger', 'Your account has been deactivated. Please contact the administrator.');
            redirect('auth/login.php');
        }

        recordLoginAttempt($pdo, $email, true);
        completeUserLogin($pdo, $user);
        setFlash('success', 'Welcome back, ' . $user['name'] . '!');
        redirectToRoleDashboard((string)$user['role']);

    case 'register':
        $name     = cleanText($_POST['name'] ?? '', 100);
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        if (mb_strlen($name) < 2) {
            setFlash('danger', 'Please enter your full name.');
            redirect('auth/register.php');
        }
        if (!isValidEmail($email)) {
            setFlash('danger', 'Please enter a valid email address.');
            redirect('auth/register.php');
        }
        if (!isValidMobile($phone)) {
            setFlash('danger', 'Please enter a valid 10-digit mobile number starting with 6-9.');
            redirect('auth/register.php');
        }
        if (!isStrongPassword($password)) {
            setFlash('danger', 'Password must be at least 8 characters and include uppercase, lowercase, and a number.');
            redirect('auth/register.php');
        }
        if ($password !== $confirm) {
            setFlash('danger', 'Passwords do not match.');
            redirect('auth/register.php');
        }

        $exists = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            setFlash('warning', 'An account with that email already exists. Please sign in.');
            redirect('auth/login.php');
        }

        try {
            $pdo->beginTransaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insUser = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, is_active) VALUES (?, ?, ?, ?, ?, 1)');
            $insUser->execute([$name, $email, $hash, 'student', $phone]);
            $userId = (int)$pdo->lastInsertId();

            $regNo = generateRegisterNo($pdo);
            $insProf = $pdo->prepare(
                'INSERT INTO student_profiles (user_id, register_no, full_name, email, mobile) VALUES (?, ?, ?, ?, ?)'
            );
            $insProf->execute([$userId, $regNo, $name, $email, $phone]);

            createNotification($pdo, $userId, 'Welcome to StayNest!', "Your student account ({$regNo}) is ready. Complete your Admission Form to get started.", 'success', 'student/admission.php');
            notifyRole($pdo, 'admin', 'New Student Registered', "{$name} ({$regNo}) created a student account.", 'info', 'admin/students.php');
            logActivity($pdo, $userId, 'Student Registered', "Registered with ID {$regNo}");

            $pdo->commit();

            $newUser = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
            $newUser->execute([$userId]);
            completeUserLogin($pdo, $newUser->fetch());
            setFlash('success', "Account created successfully! Your Register No is {$regNo}.");
            redirect('student/dashboard.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', 'Registration failed. Please try again.');
            redirect('auth/register.php');
        }

    case 'forgot_password':
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!isValidEmail($email)) {
            setFlash('danger', 'Please enter a valid email address.');
            redirect('auth/forgot-password.php');
        }
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $uid = $stmt->fetchColumn();

        if ($uid) {
            $rawToken = bin2hex(random_bytes(24));
            $tokenHash = hash('sha256', $rawToken);
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                ->execute([(int)$uid, $tokenHash, $expires]);
            $_SESSION['demo_reset_link'] = url('auth/forgot-password.php?token=' . urlencode($rawToken));
        }

        setFlash('success', 'If an account matches that email, a password reset link has been generated (valid for 1 hour).');
        redirect('auth/forgot-password.php');

    case 'reset_password':
        $rawToken = trim((string)($_POST['token'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        if (!isStrongPassword($password) || $password !== $confirm) {
            setFlash('danger', 'Passwords must match and be at least 8 characters with uppercase, lowercase, and a number.');
            redirect('auth/forgot-password.php?token=' . urlencode($rawToken));
        }

        $tokenHash = hash('sha256', $rawToken);
        $stmt = $pdo->prepare(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at >= NOW() LIMIT 1'
        );
        $stmt->execute([$tokenHash]);
        $reset = $stmt->fetch();

        if (!$reset) {
            setFlash('danger', 'This password reset link is invalid or has expired.');
            redirect('auth/forgot-password.php');
        }

        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), (int)$reset['user_id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE reset_id = ?')
            ->execute([(int)$reset['reset_id']]);
        $pdo->commit();

        setFlash('success', 'Your password has been updated. You may now sign in.');
        redirect('auth/login.php');

    default:
        redirect('auth/login.php');
}
