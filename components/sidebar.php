<?php
/**
 * Collapsible Role-Based Sidebar Component
 */
$u = currentUser();
$role = $u['role'] ?? 'student';

$navGroups = match ($role) {
    'admin' => [
        'Overview' => [
            ['admin/dashboard.php', 'bi-grid-1x2', 'Dashboard'],
            ['admin/reports.php', 'bi-bar-chart-line', 'Reports & Exports'],
        ],
        'Admissions & Rooms' => [
            ['admin/students.php', 'bi-people', 'Students'],
            ['admin/admissions.php', 'bi-file-earmark-text', 'Admissions'],
            ['admin/rooms.php', 'bi-buildings', 'Rooms & Map'],
            ['admin/allocations.php', 'bi-key', 'Allocations'],
        ],
        'Operations' => [
            ['admin/fees.php', 'bi-credit-card', 'Fees & Payments'],
            ['admin/complaints.php', 'bi-tools', 'Complaints'],
            ['admin/leave-requests.php', 'bi-calendar2-check', 'Leave & Gate Pass'],
            ['admin/attendance.php', 'bi-clipboard2-check', 'Attendance'],
            ['admin/mess.php', 'bi-cup-hot', 'Mess Menu'],
            ['admin/visitors.php', 'bi-person-badge', 'Visitors'],
            ['admin/lost-found.php', 'bi-box-seam', 'Lost & Found'],
            ['admin/announcements.php', 'bi-megaphone', 'Announcements'],
        ],
        'System' => [
            ['admin/users.php', 'bi-shield-lock', 'Staff Accounts'],
        ],
    ],
    'warden' => [
        'Overview' => [
            ['warden/dashboard.php', 'bi-grid-1x2', 'Dashboard'],
        ],
        'Student Housing' => [
            ['warden/students.php', 'bi-people', 'Students & Check-In'],
            ['warden/hostel-applications.php', 'bi-file-earmark-plus', 'Hostel Applications'],
            ['warden/room-allocation.php', 'bi-key', 'Room Allocation'],
            ['warden/rooms.php', 'bi-map', 'Availability Map'],
            ['warden/room-requests.php', 'bi-arrow-left-right', 'Room Changes'],
        ],
        'Daily Operations' => [
            ['warden/leave-requests.php', 'bi-calendar2-check', 'Leave & Gate Pass'],
            ['warden/complaints.php', 'bi-tools', 'Complaints'],
            ['warden/attendance.php', 'bi-clipboard2-check', 'Attendance'],
            ['warden/visitors.php', 'bi-person-badge', 'Visitors'],
            ['warden/lost-found.php', 'bi-box-seam', 'Lost & Found'],
            ['warden/announcements.php', 'bi-megaphone', 'Announcements'],
        ],
    ],
    default => [
        'Overview' => [
            ['student/dashboard.php', 'bi-grid-1x2', 'Dashboard'],
            ['student/notifications.php', 'bi-bell', 'Notifications'],
        ],
        'Accommodation' => [
            ['student/admission.php', 'bi-mortarboard', 'Admission Form'],
            ['student/hostel-application.php', 'bi-file-earmark-plus', 'Hostel Application'],
            ['student/rooms.php', 'bi-map', 'Room Map'],
            ['student/room-request.php', 'bi-arrow-left-right', 'Room Change'],
        ],
        'Campus Services' => [
            ['student/fees.php', 'bi-wallet2', 'Fees & Receipts'],
            ['student/leave.php', 'bi-qr-code', 'Leave & Gate Pass'],
            ['student/complaints.php', 'bi-tools', 'Complaints'],
            ['student/mess.php', 'bi-cup-hot', 'Mess Menu'],
            ['student/attendance.php', 'bi-clipboard2-check', 'Attendance'],
            ['student/lost-found.php', 'bi-box-seam', 'Lost & Found'],
        ],
        'Account' => [
            ['student/profile.php', 'bi-person-circle', 'My Profile'],
        ],
    ],
};
?>
<div class="sn-sidebar-backdrop"></div>
<aside class="sn-sidebar no-print" aria-label="Primary Navigation">
  <a href="<?= e(url(roleDashboardPath($role))) ?>" class="sn-sidebar-brand">
    <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest">
    <div class="sn-brand-wrap">
      <span class="sn-brand-text">StayNest</span>
      <span class="sn-brand-sub"><?= e(ucfirst($role)) ?> Portal</span>
    </div>
  </a>

  <nav class="sn-sidebar-nav">
    <?php foreach ($navGroups as $groupLabel => $items): ?>
      <div class="sn-nav-section"><?= e($groupLabel) ?></div>
      <?php foreach ($items as [$path, $icon, $label]): ?>
        <a href="<?= e(url($path)) ?>" class="sn-nav-link <?= activeNav($path) ?>" title="<?= e($label) ?>">
          <i class="bi <?= e($icon) ?>"></i>
          <span class="sn-nav-label"><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>

  <div class="sn-sidebar-footer">
    <div class="d-flex align-items-center gap-2 mb-2">
      <?php if (!empty($u['avatar_path'])): ?>
        <img src="<?= e(url($u['avatar_path'])) ?>" alt="" class="sn-avatar">
      <?php else: ?>
        <div class="sn-avatar"><?= e(getUserInitials($u['name'] ?? 'SN')) ?></div>
      <?php endif; ?>
      <div class="sn-sidebar-user-meta overflow-hidden">
        <div class="fw-bold small text-truncate"><?= e($u['name'] ?? '') ?></div>
        <div class="text-muted text-truncate" style="font-size:0.74rem;"><?= e($u['email'] ?? '') ?></div>
      </div>
    </div>
    <a href="<?= e(url('auth/logout.php')) ?>" class="sn-nav-link text-danger mb-0 py-2" style="background:var(--sn-danger-soft);">
      <i class="bi bi-box-arrow-right"></i>
      <span class="sn-nav-label">Sign Out</span>
    </a>
  </div>
</aside>
