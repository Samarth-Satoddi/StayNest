<?php
/**
 * Public Navigation Bar
 */
$loggedUser = function_exists('currentUser') ? currentUser() : null;
?>
<nav class="navbar navbar-expand-lg sn-pub-nav py-2">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(url('index.php')) ?>">
      <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="36" height="36">
      <span style="color:var(--sn-text);letter-spacing:-0.02em;font-size:1.2rem;">StayNest</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#pubNav" aria-label="Toggle navigation">
      <i class="bi bi-list fs-2" style="color:var(--sn-text);"></i>
    </button>
    <div class="collapse navbar-collapse" id="pubNav">
      <ul class="navbar-nav mx-auto gap-lg-2 fw-semibold small">
        <li class="nav-item"><a class="nav-link px-3" style="color:var(--sn-muted);" href="<?= e(url('index.php#facilities')) ?>">Facilities</a></li>
        <li class="nav-item"><a class="nav-link px-3" style="color:var(--sn-muted);" href="<?= e(url('index.php#availability')) ?>">Availability</a></li>
        <li class="nav-item"><a class="nav-link px-3" style="color:var(--sn-muted);" href="<?= e(url('index.php#rooms')) ?>">Rooms &amp; Pricing</a></li>
        <li class="nav-item"><a class="nav-link px-3" style="color:var(--sn-muted);" href="<?= e(url('index.php#process')) ?>">How to Apply</a></li>
        <li class="nav-item"><a class="nav-link px-3" style="color:var(--sn-muted);" href="<?= e(url('index.php#faq')) ?>">FAQ</a></li>
        <li class="nav-item"><a class="nav-link px-3" style="color:var(--sn-muted);" href="<?= e(url('index.php#contact')) ?>">Contact</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
        <button type="button" class="btn-sn-icon" data-theme-toggle aria-label="Toggle dark mode" title="Switch Theme">
          <i class="bi bi-moon-stars-fill"></i>
        </button>
        <?php if ($loggedUser): ?>
          <a href="<?= e(url(roleDashboardPath($loggedUser['role']))) ?>" class="btn btn-sn-primary">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        <?php else: ?>
          <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-sn-outline">Student Login</a>
          <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-sn-primary">Apply for Hostel</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
