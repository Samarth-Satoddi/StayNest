<?php
/**
 * Forgot Password / Reset Token Page (Local Demo Flow)
 */
require_once __DIR__ . '/../includes/auth.php';
$token = trim((string)($_GET['token'] ?? ''));
$demoResetLink = $_SESSION['demo_reset_link'] ?? null;
unset($_SESSION['demo_reset_link']);

$pageTitle = $token !== '' ? 'Set New Password' : 'Reset Password';
require __DIR__ . '/../components/head.php';
?>
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4" style="background:var(--sn-bg);">
  <div class="sn-auth-card">
    <div class="text-center mb-4">
      <a href="<?= e(url('index.php')) ?>"><img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="44" height="44" class="mb-2"></a>
      <h1 class="h4 fw-bold mb-1"><?= $token !== '' ? 'Create a new password' : 'Forgot your password?' ?></h1>
      <p class="small text-muted mb-0">
        <?= $token !== '' ? 'Enter and confirm your new StayNest password below.' : 'Enter your registered email to generate a secure reset link.' ?>
      </p>
    </div>

    <?php require __DIR__ . '/../components/flash.php'; ?>

    <?php if ($demoResetLink): ?>
      <div class="alert alert-info rounded-4 small">
        <div class="fw-bold mb-1"><i class="bi bi-envelope-paper me-1"></i>Local Demo Mode</div>
        <div>Because SMTP is disabled on localhost, use this generated reset link:</div>
        <a href="<?= e($demoResetLink) ?>" class="d-block mt-2 fw-bold text-break"><?= e($demoResetLink) ?></a>
      </div>
    <?php endif; ?>

    <?php if ($token !== ''): ?>
      <form method="POST" action="<?= e(url('auth/process.php')) ?>" data-loading>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" name="password" class="form-control" required minlength="8" data-password-strength="#resetPwMeter">
          <div id="resetPwMeter" class="mt-2">
            <div class="sn-pw-meter"><div class="sn-pw-bar"></div></div>
            <span class="sn-pw-label small fw-bold"></span>
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="password_confirm" class="form-control" required minlength="8">
        </div>
        <button type="submit" class="btn btn-sn-primary w-100 py-2 mb-3">Update Password</button>
      </form>
    <?php else: ?>
      <form method="POST" action="<?= e(url('auth/process.php')) ?>" data-loading>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="forgot_password">
        <div class="mb-4">
          <label class="form-label">Registered Email</label>
          <input type="email" name="email" class="form-control" placeholder="you@staynest.edu" required>
        </div>
        <button type="submit" class="btn btn-sn-primary w-100 py-2 mb-3">Generate Reset Link</button>
      </form>
    <?php endif; ?>

    <div class="text-center small">
      <a href="<?= e(url('auth/login.php')) ?>" class="fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to Sign In</a>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/staynest.js')) ?>"></script>
</body>
</html>
