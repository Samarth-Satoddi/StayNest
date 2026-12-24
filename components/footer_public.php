<?php
/**
 * Public Landing Footer
 */
?>
<footer class="border-top mt-5 py-5" style="background:var(--sn-card);border-color:var(--sn-border)!important;">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 mb-3">
          <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="34" height="34">
          <span class="fw-bold fs-5">StayNest</span>
        </div>
        <p class="small text-muted mb-3">
          Smart Hostel and Student Management System built for modern campuses — unifying room allocation, digital gate passes, fees, mess dining, and student support.
        </p>
        <div class="small text-muted">
          Core PHP 8+ &bull; MySQL &bull; PDO &bull; Bootstrap 5
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="fw-bold small text-uppercase mb-3" style="color:var(--sn-muted);">Quick Links</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(url('index.php#facilities')) ?>" class="text-muted">Facilities</a></li>
          <li><a href="<?= e(url('index.php#availability')) ?>" class="text-muted">Room Availability</a></li>
          <li><a href="<?= e(url('index.php#rooms')) ?>" class="text-muted">Pricing</a></li>
          <li><a href="<?= e(url('index.php#faq')) ?>" class="text-muted">FAQ</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <h6 class="fw-bold small text-uppercase mb-3" style="color:var(--sn-muted);">Portals</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(url('auth/register.php')) ?>" class="text-muted">Apply for Hostel</a></li>
          <li><a href="<?= e(url('auth/login.php')) ?>" class="text-muted">Student Login</a></li>
          <li><a href="<?= e(url('auth/login.php')) ?>" class="text-muted">Warden &amp; Admin Login</a></li>
          <li><a href="<?= e(url('auth/forgot-password.php')) ?>" class="text-muted">Reset Password</a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6 class="fw-bold small text-uppercase mb-3" style="color:var(--sn-muted);">Hostel Office</h6>
        <ul class="list-unstyled small text-muted d-grid gap-2">
          <li><i class="bi bi-geo-alt me-2 text-success"></i>Campus Residential Complex, Block A</li>
          <li><i class="bi bi-telephone me-2 text-success"></i>+91 80 4100 2200</li>
          <li><i class="bi bi-envelope me-2 text-success"></i>office@staynest.edu</li>
          <li><i class="bi bi-clock me-2 text-success"></i>Mon–Sat, 9:00 AM – 6:00 PM</li>
        </ul>
      </div>
    </div>
    <hr class="my-4" style="border-color:var(--sn-border);">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted">
      <div>&copy; <?= date('Y') ?> StayNest. Smart Hostel and Student Management System.</div>
      <div>Based on HostelHub (MIT-style open academic project). Local demo environment.</div>
    </div>
  </div>
</footer>
<div id="snToastContainer" class="sn-toast-container"></div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/staynest.js')) ?>"></script>
</body>
</html>
