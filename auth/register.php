<?php
/**
 * Split-Screen Student Registration Page
 */
require_once __DIR__ . '/../includes/auth.php';
if (isLoggedIn()) {
    redirectToRoleDashboard(currentUser()['role']);
}
$pageTitle = 'Student Registration';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-auth-wrap">
  <div class="sn-auth-left">
    <div>
      <a href="<?= e(url('index.php')) ?>" class="d-inline-flex align-items-center gap-2 text-white mb-5">
        <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="40" height="40" style="border-radius:12px;border:2px solid rgba(255,255,255,0.25);">
        <span class="fw-bold fs-4">StayNest</span>
      </a>
      <h2 class="display-6 fw-bold mb-3">Start your hostel application in minutes.</h2>
      <p class="mb-4" style="color:rgba(255,255,255,0.82);max-width:460px;">
        Create your student account to access live room availability, submit admission forms, track leave passes, and stay updated with hostel announcements.
      </p>
      <img src="<?= e(asset('images/hero-hostel.svg')) ?>" alt="" class="img-fluid rounded-4 shadow-sm" style="max-width:440px;">
    </div>
    <div class="small" style="color:rgba(255,255,255,0.65);">
      &copy; <?= date('Y') ?> StayNest &bull; Smart Hostel and Student Management System
    </div>
  </div>

  <div class="sn-auth-right">
    <div class="sn-auth-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h1 class="h4 fw-bold mb-1">Create Student Account</h1>
          <p class="small text-muted mb-0">Join StayNest residential portal</p>
        </div>
        <button type="button" class="btn-sn-icon" data-theme-toggle title="Toggle Theme">
          <i class="bi bi-moon-stars-fill"></i>
        </button>
      </div>

      <?php require __DIR__ . '/../components/flash.php'; ?>

      <form method="POST" action="<?= e(url('auth/process.php')) ?>" data-loading>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="register">

        <div class="mb-3">
          <label for="regName" class="form-label">Full Name</label>
          <input type="text" id="regName" name="name" class="form-control" placeholder="e.g. Aarav Patel" required minlength="2" maxlength="100">
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-7">
            <label for="regEmail" class="form-label">Email Address</label>
            <input type="email" id="regEmail" name="email" class="form-control" placeholder="name@example.edu" required>
          </div>
          <div class="col-md-5">
            <label for="regPhone" class="form-label">Mobile Number</label>
            <input type="tel" id="regPhone" name="phone" class="form-control" placeholder="9876543210" pattern="[6-9][0-9]{9}" required>
          </div>
        </div>

        <div class="mb-2">
          <label for="regPassword" class="form-label">Password</label>
          <div class="input-group">
            <input type="password" id="regPassword" name="password" class="form-control" placeholder="Min 8 chars, upper, lower & number" required minlength="8" data-password-strength="#regPwMeter">
            <button type="button" class="btn btn-sn-outline px-3" data-toggle-password="#regPassword" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <div id="regPwMeter" class="mb-3">
          <div class="sn-pw-meter"><div class="sn-pw-bar"></div></div>
          <div class="d-flex justify-content-between mt-1" style="font-size:0.75rem;">
            <span class="text-muted">Use uppercase, lowercase &amp; a number</span>
            <span class="sn-pw-label fw-bold"></span>
          </div>
        </div>

        <div class="mb-4">
          <label for="regConfirm" class="form-label">Confirm Password</label>
          <input type="password" id="regConfirm" name="password_confirm" class="form-control" placeholder="Re-enter your password" required minlength="8">
        </div>

        <button type="submit" class="btn btn-sn-primary w-100 py-2 mb-3">
          <i class="bi bi-person-plus me-1"></i> Create Account
        </button>
      </form>

      <div class="text-center small text-muted">
        Already have an account? <a href="<?= e(url('auth/login.php')) ?>" class="fw-semibold">Sign in</a>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/staynest.js')) ?>"></script>
</body>
</html>
