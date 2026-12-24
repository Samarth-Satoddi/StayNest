<?php
/**
 * Reusable Error Page View (403 / 404 / 500)
 */
$pageTitle = ($errorCode ?? 404) . ' — ' . ($errorTitle ?? 'Error');
require __DIR__ . '/head.php';
$homeUrl = (function_exists('isLoggedIn') && isLoggedIn())
    ? url(roleDashboardPath(currentUser()['role']))
    : url('index.php');
?>
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4" style="background:var(--sn-bg);">
  <div class="sn-card p-5 text-center" style="max-width:520px;width:100%;">
    <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="48" height="48" class="mb-3">
    <div class="display-2 fw-bold" style="color:var(--sn-primary);line-height:1;"><?= (int)($errorCode ?? 404) ?></div>
    <h2 class="h4 fw-bold mt-3 mb-2"><?= e($errorTitle ?? 'Something went wrong') ?></h2>
    <p class="text-muted small mb-4"><?= e($errorMessage ?? 'Please return to the dashboard and try again.') ?></p>
    <div class="d-flex justify-content-center gap-2 flex-wrap">
      <a href="<?= e($homeUrl) ?>" class="btn btn-sn-primary"><i class="bi bi-house-door me-1"></i>Back to Home</a>
      <button type="button" onclick="history.back()" class="btn btn-sn-outline"><i class="bi bi-arrow-left me-1"></i>Go Back</button>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
