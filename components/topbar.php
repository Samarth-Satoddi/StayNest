<?php
/**
 * Authenticated Dashboard Topbar
 */
$u = currentUser();
$unread = $u ? getUnreadNotificationCount($pdo, $u['user_id']) : 0;
$heading = $pageHeading ?? ($pageTitle ?? 'Dashboard');
?>
<header class="sn-topbar no-print">
  <div class="d-flex align-items-center gap-3 min-w-0">
    <button type="button" class="btn-sn-icon" data-sidebar-toggle aria-label="Toggle sidebar">
      <i class="bi bi-layout-sidebar-inset"></i>
    </button>
    <div class="min-w-0">
      <h1 class="h5 fw-bold mb-0 text-truncate"><?= e($heading) ?></h1>
      <?php if (!empty($pageSubtitle)): ?>
        <div class="small text-muted text-truncate d-none d-sm-block"><?= e($pageSubtitle) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="d-flex align-items-center gap-2">
    <a href="<?= e(url('index.php')) ?>" class="btn-sn-icon d-none d-md-inline-flex" title="View Public Site" aria-label="Public Site">
      <i class="bi bi-globe2"></i>
    </a>

    <button type="button" class="btn-sn-icon" data-theme-toggle aria-label="Toggle dark mode" title="Toggle Theme">
      <i class="bi bi-moon-stars-fill"></i>
    </button>

    <!-- Notifications Dropdown -->
    <div class="dropdown">
      <button type="button" id="snNotifBell" class="btn-sn-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
        <i class="bi bi-bell"></i>
        <span id="snNotifBadge" class="sn-notif-badge <?= $unread > 0 ? '' : 'd-none' ?>"><?= $unread ?></span>
      </button>
      <div class="dropdown-menu dropdown-menu-end sn-notif-dropdown">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom" style="border-color:var(--sn-border)!important;">
          <span class="fw-bold small">Notifications</span>
          <button type="button" id="snMarkAllRead" class="btn btn-link btn-sm p-0 small fw-semibold text-decoration-none">Mark all read</button>
        </div>
        <div id="snNotifList" style="max-height:320px;overflow-y:auto;">
          <div class="p-3">
            <div class="sn-skeleton mb-2" style="height:14px;width:70%;"></div>
            <div class="sn-skeleton" style="height:12px;width:95%;"></div>
          </div>
        </div>
        <?php if ($u && $u['role'] === 'student'): ?>
          <a href="<?= e(url('student/notifications.php')) ?>" class="d-block text-center py-2 small fw-semibold border-top" style="border-color:var(--sn-border)!important;">
            View all notifications
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- User Menu -->
    <div class="dropdown">
      <button type="button" class="btn d-flex align-items-center gap-2 p-1 pe-2 rounded-3 border" style="border-color:var(--sn-border)!important;background:var(--sn-card);color:var(--sn-text);" data-bs-toggle="dropdown">
        <?php if (!empty($u['avatar_path'])): ?>
          <img src="<?= e(url($u['avatar_path'])) ?>" alt="" class="sn-avatar" style="width:32px;height:32px;border-radius:10px;">
        <?php else: ?>
          <div class="sn-avatar" style="width:32px;height:32px;border-radius:10px;font-size:0.78rem;"><?= e(getUserInitials($u['name'] ?? 'SN')) ?></div>
        <?php endif; ?>
        <span class="d-none d-md-inline small fw-semibold"><?= e($u['name'] ?? 'User') ?></span>
        <i class="bi bi-chevron-down small text-muted"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="border-radius:14px;min-width:200px;">
        <li class="px-3 py-2 border-bottom" style="border-color:var(--sn-border)!important;">
          <div class="fw-bold small"><?= e($u['name'] ?? '') ?></div>
          <div class="text-muted" style="font-size:0.75rem;"><?= e(ucfirst($u['role'] ?? 'student')) ?></div>
        </li>
        <?php if (($u['role'] ?? '') === 'student'): ?>
          <li><a class="dropdown-item py-2 small" href="<?= e(url('student/profile.php')) ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
          <li><a class="dropdown-item py-2 small" href="<?= e(url('student/fees.php')) ?>"><i class="bi bi-wallet2 me-2"></i>Fees &amp; Receipts</a></li>
        <?php endif; ?>
        <li><a class="dropdown-item py-2 small" href="<?= e(url(roleDashboardPath($u['role'] ?? 'student'))) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
        <li><hr class="dropdown-divider my-1"></li>
        <li><a class="dropdown-item py-2 small text-danger" href="<?= e(url('auth/logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
      </ul>
    </div>
  </div>
</header>
