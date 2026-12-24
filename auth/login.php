<?php
/**
 * Split-Screen Login Page
 */
require_once __DIR__ . '/../includes/auth.php';
if (isLoggedIn()) {
    redirectToRoleDashboard(currentUser()['role']);
}
$pageTitle = 'Sign In';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-auth-wrap">
  <div class="sn-auth-left">
    <div>
      <a href="<?= e(url('index.php')) ?>" class="d-inline-flex align-items-center gap-2 text-white mb-5">
        <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="40" height="40" style="border-radius:12px;border:2px solid rgba(255,255,255,0.25);">
        <span class="fw-bold fs-4">StayNest</span>
      </a>
      <h2 class="display-6 fw-bold mb-3">Welcome back to your campus home.</h2>
      <p class="mb-4" style="color:rgba(255,255,255,0.82);max-width:460px;">
        Manage your hostel room, fees, digital gate passes, mess menu ratings, attendance, and maintenance requests from one secure dashboard.
      </p>
      <div class="d-grid gap-3 small" style="max-width:400px;">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-3 p-2" style="background:rgba(255,255,255,0.14);"><i class="bi bi-map fs-5"></i></div>
          <span>Real-time room &amp; bed availability map</span>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-3 p-2" style="background:rgba(255,255,255,0.14);"><i class="bi bi-qr-code fs-5"></i></div>
          <span>Printable digital leave &amp; gate passes</span>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-3 p-2" style="background:rgba(255,255,255,0.14);"><i class="bi bi-shield-check fs-5"></i></div>
          <span>Role-based access for students, wardens &amp; admins</span>
        </div>
      </div>
    </div>
    <div class="small" style="color:rgba(255,255,255,0.65);">
      &copy; <?= date('Y') ?> StayNest &bull; Smart Hostel and Student Management System
    </div>
  </div>

  <div class="sn-auth-right">
    <div class="sn-auth-card">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h1 class="h4 fw-bold mb-1">Sign in to StayNest</h1>
          <p class="small text-muted mb-0">Enter your registered email and password</p>
        </div>
        <button type="button" class="btn-sn-icon" data-theme-toggle title="Toggle Theme">
          <i class="bi bi-moon-stars-fill"></i>
        </button>
      </div>

      <?php require __DIR__ . '/../components/flash.php'; ?>

      <form method="POST" action="<?= e(url('auth/process.php')) ?>" data-loading novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="login">

        <div class="mb-3">
          <label for="loginEmail" class="form-label">Email Address</label>
          <input type="email" id="loginEmail" name="email" class="form-control" placeholder="you@staynest.edu" required autocomplete="email">
        </div>

        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="loginPassword" class="form-label mb-0">Password</label>
            <a href="<?= e(url('auth/forgot-password.php')) ?>" class="small fw-semibold">Forgot password?</a>
          </div>
          <div class="input-group">
            <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
            <button type="button" class="btn btn-sn-outline px-3" data-toggle-password="#loginPassword" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-sn-primary w-100 py-2 mb-3">
          <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
      </form>

      <div class="text-center small text-muted mb-3">
        New student? <a href="<?= e(url('auth/register.php')) ?>" class="fw-semibold">Create an account</a>
      </div>

      <!-- Local demo helper box -->
      <div class="p-3 rounded-4 border small" style="background:var(--sn-surface-alt);border-color:var(--sn-border)!important;">
        <div class="fw-bold mb-2 d-flex align-items-center gap-1"><i class="bi bi-info-circle text-success"></i> Local Demo Accounts</div>
        <div class="d-grid gap-1 text-muted" style="font-size:0.78rem;">
          <div class="d-flex justify-content-between"><span><strong>Student:</strong> student@staynest.edu</span><code>Student@123</code></div>
          <div class="d-flex justify-content-between"><span><strong>Warden:</strong> warden@staynest.edu</span><code>Warden@123</code></div>
          <div class="d-flex justify-content-between"><span><strong>Admin:</strong> admin@staynest.edu</span><code>Admin@123</code></div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/staynest.js')) ?>"></script>
</body>
</html>
