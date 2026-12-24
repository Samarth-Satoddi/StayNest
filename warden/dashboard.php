<?php
/**
 * Warden Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

$stats = [
    'students'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(),
    'pending_ha'  => (int)$pdo->query("SELECT COUNT(*) FROM hostel_applications WHERE status='Pending'")->fetchColumn(),
    'pending_lv'  => (int)$pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status='Pending'")->fetchColumn(),
    'open_cmp'    => (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status != 'Resolved'")->fetchColumn(),
    'pending_rcr' => (int)$pdo->query("SELECT COUNT(*) FROM room_requests WHERE status='Pending'")->fetchColumn(),
    'free_beds'   => (int)$pdo->query("SELECT COALESCE(SUM(GREATEST(capacity - occupied_beds, 0)),0) FROM hostel_rooms WHERE status!='Maintenance'")->fetchColumn(),
    'visitors_in' => (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE approval_status IN ('Pending','Approved') AND exit_time IS NULL")->fetchColumn(),
];

$pendingLeaves = $pdo->query(
    "SELECT la.*, u.name FROM leave_applications la INNER JOIN users u ON la.user_id = u.user_id WHERE la.status='Pending' ORDER BY la.leave_id DESC LIMIT 5"
)->fetchAll();

$emergencyContacts = $pdo->query(
    "SELECT sp.full_name, sp.register_no, sp.emergency_contact_name, sp.emergency_contact_phone, sp.blood_group, hr.room_number
     FROM student_profiles sp
     LEFT JOIN hostel_applications ha ON sp.user_id = ha.user_id AND ha.status='Approved'
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     WHERE sp.emergency_contact_phone != ''
     ORDER BY sp.full_name ASC LIMIT 6"
)->fetchAll();

$pageTitle = 'Warden Dashboard';
$pageSubtitle = 'Daily hostel operations, student care & approvals';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Total Students</div><div class="sn-stat-value"><?= $stats['students'] ?></div><div class="sn-stat-sub"><?= $stats['free_beds'] ?> beds free</div></div><div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-people"></i></div></div></div>
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Pending Leaves</div><div class="sn-stat-value"><?= $stats['pending_lv'] ?></div><div class="sn-stat-sub"><a href="<?= e(url('warden/leave-requests.php')) ?>">Review queue</a></div></div><div class="sn-stat-icon sn-icon-amber"><i class="bi bi-calendar2-check"></i></div></div></div>
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Open Complaints</div><div class="sn-stat-value"><?= $stats['open_cmp'] ?></div><div class="sn-stat-sub"><a href="<?= e(url('warden/complaints.php')) ?>">Handle issues</a></div></div><div class="sn-stat-icon sn-icon-danger"><i class="bi bi-tools"></i></div></div></div>
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Pending Apps</div><div class="sn-stat-value"><?= $stats['pending_ha'] ?></div><div class="sn-stat-sub"><?= $stats['pending_rcr'] ?> room changes</div></div><div class="sn-stat-icon sn-icon-info"><i class="bi bi-key"></i></div></div></div>
      </div>

      <div class="sn-card p-3 mb-4 d-flex flex-wrap gap-2">
        <a href="<?= e(url('warden/room-allocation.php')) ?>" class="btn btn-sn-primary btn-sm"><i class="bi bi-key me-1"></i>Allocate Room</a>
        <a href="<?= e(url('warden/attendance.php')) ?>" class="btn btn-sn-outline btn-sm"><i class="bi bi-clipboard2-check me-1"></i>Mark Attendance</a>
        <a href="<?= e(url('warden/visitors.php')) ?>" class="btn btn-sn-outline btn-sm"><i class="bi bi-person-badge me-1"></i>Visitors (<?= $stats['visitors_in'] ?>)</a>
        <a href="<?= e(url('warden/announcements.php')) ?>" class="btn btn-sn-outline btn-sm"><i class="bi bi-megaphone me-1"></i>Post Announcement</a>
        <a href="<?= e(url('warden/students.php')) ?>" class="btn btn-sn-outline btn-sm"><i class="bi bi-door-open me-1"></i>Check-In / Out</a>
      </div>

      <div class="row g-4">
        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header">
              <h2 class="h6 fw-bold mb-0">Pending Leave Requests</h2>
              <a href="<?= e(url('warden/leave-requests.php')) ?>" class="small fw-semibold">View All</a>
            </div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Student</th><th>Type</th><th>Dates</th><th>Status</th></tr></thead>
                <tbody>
                  <?php if (!$pendingLeaves): ?>
                    <tr><td colspan="4" class="text-center text-muted small py-4">No pending leave requests.</td></tr>
                  <?php else: foreach ($pendingLeaves as $lv): ?>
                    <tr>
                      <td class="small fw-bold"><?= e($lv['name']) ?> <span class="text-muted fw-normal">(<?= e($lv['register_no']) ?>)</span></td>
                      <td class="small"><?= e($lv['leave_type']) ?></td>
                      <td class="small"><?= date('d M', strtotime($lv['start_date'])) ?> – <?= date('d M', strtotime($lv['end_date'])) ?></td>
                      <td><span class="<?= statusBadgeClass($lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="sn-card">
            <div class="sn-card-header">
              <h2 class="h6 fw-bold mb-0"><i class="bi bi-telephone-fill text-danger me-2"></i>Emergency Contacts</h2>
            </div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Student</th><th>Room</th><th>Guardian Phone</th></tr></thead>
                <tbody>
                  <?php if (!$emergencyContacts): ?>
                    <tr><td colspan="3" class="text-center text-muted small py-4">No emergency contacts recorded.</td></tr>
                  <?php else: foreach ($emergencyContacts as $ec): ?>
                    <tr>
                      <td class="small"><strong><?= e($ec['full_name']) ?></strong><div class="text-muted" style="font-size:0.72rem;"><?= e($ec['blood_group'] ?: '—') ?></div></td>
                      <td class="small"><?= e($ec['room_number'] ?: '—') ?></td>
                      <td class="small"><strong><?= e($ec['emergency_contact_phone']) ?></strong><div class="text-muted" style="font-size:0.72rem;"><?= e($ec['emergency_contact_name']) ?></div></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
