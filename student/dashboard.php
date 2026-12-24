<?php
/**
 * Student Dashboard — Personalized Overview
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

// Profile
$pStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$pStmt->execute([$userId]);
$profile = $pStmt->fetch() ?: [];

// Allocated room
$room = getStudentAllocatedRoom($pdo, $userId);

// Latest admission
$admStmt = $pdo->prepare('SELECT * FROM admissions WHERE user_id = ? ORDER BY admission_id DESC LIMIT 1');
$admStmt->execute([$userId]);
$admission = $admStmt->fetch() ?: null;

// Latest hostel application
$haStmt = $pdo->prepare('SELECT * FROM hostel_applications WHERE user_id = ? ORDER BY hostel_app_id DESC LIMIT 1');
$haStmt->execute([$userId]);
$hostelApp = $haStmt->fetch() ?: null;

// Fees & Attendance
$fees = getStudentFeeSummary($pdo, $userId);
$attStats = getStudentAttendanceStats($pdo, $userId);

// Latest Leave Request
$lvStmt = $pdo->prepare('SELECT * FROM leave_applications WHERE user_id = ? ORDER BY leave_id DESC LIMIT 1');
$lvStmt->execute([$userId]);
$latestLeave = $lvStmt->fetch() ?: null;

// Active Complaints
$cmpStmt = $pdo->prepare('SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC LIMIT 3');
$cmpStmt->execute([$userId]);
$complaints = $cmpStmt->fetchAll();

// Announcements
$annStmt = $pdo->query("SELECT * FROM announcements WHERE audience IN ('All','Students') ORDER BY is_pinned DESC, created_at DESC LIMIT 3");
$announcements = $annStmt->fetchAll();

// Activity Timeline
$actStmt = $pdo->prepare('SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$actStmt->execute([$userId]);
$activities = $actStmt->fetchAll();

// Today's Mess Menu
$today = date('l');
$messStmt = $pdo->prepare("SELECT * FROM mess_menu WHERE day_of_week = ? ORDER BY FIELD(meal_type,'Breakfast','Lunch','Snacks','Dinner')");
$messStmt->execute([$today]);
$todaysMenu = $messStmt->fetchAll();

$pageTitle = 'Student Dashboard';
$pageHeading = 'Welcome back, ' . explode(' ', $user['name'])[0] . '!';
$pageSubtitle = ($profile['register_no'] ?? 'Student') . ' • ' . ($profile['course'] ?: 'Complete your admission profile');
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <!-- Student Banner -->
      <div class="sn-card p-4 mb-4" style="background:linear-gradient(120deg, #065F46 0%, #047857 100%);color:#FFFFFF;border:none;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div class="d-flex align-items-center gap-3">
            <?php if (!empty($user['avatar_path'])): ?>
              <img src="<?= e(url($user['avatar_path'])) ?>" alt="" class="sn-avatar sn-avatar-lg border border-2 border-white">
            <?php else: ?>
              <div class="sn-avatar sn-avatar-lg" style="background:rgba(255,255,255,0.18);border:2px solid rgba(255,255,255,0.35);">
                <?= e(getUserInitials($user['name'])) ?>
              </div>
            <?php endif; ?>
            <div>
              <div class="small" style="color:rgba(255,255,255,0.78);"><?= e($profile['register_no'] ?? '') ?> &bull; <?= e($profile['checkin_status'] ?? 'Not Checked In') ?></div>
              <h2 class="h4 fw-bold mb-1 text-white"><?= e($user['name']) ?></h2>
              <div class="small" style="color:rgba(255,255,255,0.88);">
                <?php if ($room): ?>
                  <i class="bi bi-door-open me-1"></i>Room <strong><?= e($room['room_number']) ?></strong>
                  <?= $room['bed_number'] ? '(Bed ' . (int)$room['bed_number'] . ')' : '' ?> &bull; <?= e($room['block_name']) ?>
                <?php else: ?>
                  <i class="bi bi-info-circle me-1"></i>No room allocated yet
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('student/leave.php')) ?>" class="btn btn-sn-accent btn-sm"><i class="bi bi-qr-code me-1"></i>Apply Leave</a>
            <a href="<?= e(url('student/complaints.php')) ?>" class="btn btn-sm btn-light fw-semibold rounded-3"><i class="bi bi-tools me-1"></i>New Complaint</a>
            <a href="<?= e(url('student/fees.php')) ?>" class="btn btn-sm btn-outline-light fw-semibold rounded-3"><i class="bi bi-wallet2 me-1"></i>Pay Fees</a>
          </div>
        </div>
      </div>

      <!-- KPI Row -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
          <div class="sn-stat-card">
            <div>
              <div class="sn-stat-label">Room &amp; Bed</div>
              <div class="sn-stat-value"><?= $room ? e($room['room_number']) : '—' ?></div>
              <div class="sn-stat-sub"><?= $room ? e($room['room_type']) . ($room['bed_number'] ? ' • Bed ' . (int)$room['bed_number'] : '') : ($hostelApp ? 'App: ' . e($hostelApp['status']) : 'Not Applied') ?></div>
            </div>
            <div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-building"></i></div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="sn-stat-card">
            <div>
              <div class="sn-stat-label">Pending Fees</div>
              <div class="sn-stat-value" style="color:<?= $fees['pending_fee'] > 0 ? 'var(--sn-danger)' : 'var(--sn-primary)' ?>;">
                <?= formatMoney($fees['pending_fee']) ?>
              </div>
              <div class="sn-stat-sub">
                <?= $fees['next_due'] ? 'Due: ' . date('d M Y', strtotime($fees['next_due'])) : 'All dues cleared' ?>
              </div>
            </div>
            <div class="sn-stat-icon <?= $fees['pending_fee'] > 0 ? 'sn-icon-danger' : 'sn-icon-emerald' ?>"><i class="bi bi-wallet2"></i></div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="sn-stat-card">
            <div>
              <div class="sn-stat-label">Attendance (<?= date('M') ?>)</div>
              <div class="sn-stat-value"><?= $attStats['percentage'] ?>%</div>
              <div class="sn-stat-sub"><?= $attStats['present_days'] ?> present / <?= $attStats['total_days'] ?> days</div>
            </div>
            <div class="sn-stat-icon sn-icon-info"><i class="bi bi-clipboard2-check"></i></div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="sn-stat-card">
            <div>
              <div class="sn-stat-label">Latest Leave</div>
              <div class="sn-stat-value" style="font-size:1.25rem;">
                <?= $latestLeave ? '<span class="' . statusBadgeClass($latestLeave['status']) . '">' . e($latestLeave['status']) . '</span>' : 'None' ?>
              </div>
              <div class="sn-stat-sub">
                <?= $latestLeave ? date('d M', strtotime($latestLeave['start_date'])) . ' – ' . date('d M', strtotime($latestLeave['end_date'])) : 'No leave requests' ?>
              </div>
            </div>
            <div class="sn-stat-icon sn-icon-amber"><i class="bi bi-calendar2-check"></i></div>
          </div>
        </div>
      </div>

      <!-- Status Strip -->
      <div class="row g-3 mb-4">
        <div class="col-lg-8">
          <!-- Today's Mess Menu -->
          <div class="sn-card mb-4">
            <div class="sn-card-header">
              <div>
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-cup-hot text-warning me-2"></i>Today's Mess Menu (<?= e($today) ?>)</h3>
              </div>
              <a href="<?= e(url('student/mess.php')) ?>" class="small fw-semibold">Full Week &amp; Rate <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="sn-card-body">
              <div class="row g-3">
                <?php if (!$todaysMenu): ?>
                  <div class="col-12 text-muted small">Menu not published yet.</div>
                <?php else: foreach ($todaysMenu as $m): ?>
                  <div class="col-sm-6">
                    <div class="p-3 rounded-4 border h-100" style="background:var(--sn-bg);border-color:var(--sn-border)!important;">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold small" style="color:var(--sn-primary);"><?= e($m['meal_type']) ?></span>
                        <span class="text-muted" style="font-size:0.72rem;"><?= e($m['serving_time']) ?></span>
                      </div>
                      <div class="small"><?= e($m['menu_items']) ?></div>
                    </div>
                  </div>
                <?php endforeach; endif; ?>
              </div>
            </div>
          </div>

          <!-- Complaints Tracking -->
          <div class="sn-card">
            <div class="sn-card-header">
              <h3 class="h6 fw-bold mb-0"><i class="bi bi-tools text-success me-2"></i>My Recent Complaints</h3>
              <a href="<?= e(url('student/complaints.php')) ?>" class="small fw-semibold">Manage All <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead>
                  <tr><th>Tracking ID</th><th>Category</th><th>Subject</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php if (!$complaints): ?>
                    <tr><td colspan="4" class="text-center text-muted small py-4">No complaints submitted yet.</td></tr>
                  <?php else: foreach ($complaints as $c): ?>
                    <tr>
                      <td class="fw-semibold small"><?= e($c['tracking_no']) ?></td>
                      <td class="small"><?= e($c['category']) ?></td>
                      <td class="small"><?= e($c['subject']) ?></td>
                      <td><span class="<?= statusBadgeClass($c['status']) ?>"><?= e($c['status']) ?></span></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <!-- Application Status Summary -->
          <div class="sn-card mb-4">
            <div class="sn-card-header">
              <h3 class="h6 fw-bold mb-0">Application Status</h3>
            </div>
            <div class="sn-card-body d-grid gap-3">
              <div class="d-flex justify-content-between align-items-center">
                <div class="small">
                  <div class="fw-bold">Academic Admission</div>
                  <div class="text-muted"><?= $admission ? e($admission['application_no']) : 'Not submitted' ?></div>
                </div>
                <span class="<?= $admission ? statusBadgeClass($admission['status']) : 'sn-badge sn-badge-neutral' ?>">
                  <?= $admission ? e($admission['status']) : 'Pending' ?>
                </span>
              </div>
              <div class="d-flex justify-content-between align-items-center">
                <div class="small">
                  <div class="fw-bold">Hostel Application</div>
                  <div class="text-muted"><?= $hostelApp ? e($hostelApp['application_no']) : 'Not submitted' ?></div>
                </div>
                <span class="<?= $hostelApp ? statusBadgeClass($hostelApp['status']) : 'sn-badge sn-badge-neutral' ?>">
                  <?= $hostelApp ? e($hostelApp['status']) : 'Not Applied' ?>
                </span>
              </div>
              <?php if ($latestLeave && $latestLeave['status'] === 'Approved' && $latestLeave['gate_pass_code']): ?>
                <a href="<?= e(url('student/gate-pass.php?id=' . (int)$latestLeave['leave_id'])) ?>" class="btn btn-sn-outline btn-sm w-100">
                  <i class="bi bi-qr-code me-1"></i>View Digital Gate Pass
                </a>
              <?php endif; ?>
            </div>
          </div>

          <!-- Announcements -->
          <div class="sn-card mb-4">
            <div class="sn-card-header">
              <h3 class="h6 fw-bold mb-0"><i class="bi bi-megaphone text-warning me-2"></i>Announcements</h3>
            </div>
            <div class="sn-card-body d-grid gap-3">
              <?php if (!$announcements): ?>
                <div class="small text-muted">No announcements right now.</div>
              <?php else: foreach ($announcements as $an): ?>
                <div class="p-3 rounded-4 border" style="background:var(--sn-bg);border-color:var(--sn-border)!important;">
                  <div class="d-flex justify-content-between gap-2 mb-1">
                    <span class="fw-bold small"><?= e($an['title']) ?></span>
                    <span class="sn-badge sn-badge-neutral" style="font-size:0.66rem;"><?= e($an['category']) ?></span>
                  </div>
                  <div class="text-muted small"><?= e($an['content']) ?></div>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>

          <!-- Recent Activity Timeline -->
          <div class="sn-card">
            <div class="sn-card-header">
              <h3 class="h6 fw-bold mb-0">Recent Activity</h3>
            </div>
            <div class="sn-card-body">
              <?php if (!$activities): ?>
                <div class="small text-muted">No recent activity recorded.</div>
              <?php else: foreach ($activities as $act): ?>
                <div class="sn-timeline-item">
                  <span class="sn-timeline-dot"></span>
                  <div class="small fw-bold"><?= e($act['action']) ?></div>
                  <div class="text-muted" style="font-size:0.78rem;"><?= e($act['details']) ?></div>
                  <div class="text-muted" style="font-size:0.7rem;"><?= e(timeAgo($act['created_at'])) ?></div>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
