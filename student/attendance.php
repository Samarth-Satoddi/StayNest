<?php
/**
 * Student Attendance History & Monthly Percentage
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];
$month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) ? (string)$_GET['month'] : date('Y-m');

$stats = getStudentAttendanceStats($pdo, $userId, $month);
$rows = $pdo->prepare(
    "SELECT * FROM attendance WHERE user_id = ? AND DATE_FORMAT(attendance_date, '%Y-%m') = ? ORDER BY attendance_date DESC"
);
$rows->execute([$userId, $month]);
$records = $rows->fetchAll();

$pageTitle = 'My Attendance';
$pageSubtitle = 'Monthly attendance percentage and daily log';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <div class="sn-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="form-label mb-0">Select Month:</label>
          <input type="month" name="month" class="form-control form-control-sm" value="<?= e($month) ?>" style="width:auto;">
          <button type="submit" class="btn btn-sm btn-sn-primary">Filter</button>
        </form>
        <div class="small text-muted">Attendance percentage for <strong><?= date('F Y', strtotime($month . '-01')) ?></strong></div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Percentage</div><div class="sn-stat-value" style="color:var(--sn-primary);"><?= $stats['percentage'] ?>%</div></div><div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-pie-chart"></i></div></div></div>
        <div class="col-6 col-md-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Present</div><div class="sn-stat-value"><?= $stats['present_days'] ?></div></div><div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-check2-circle"></i></div></div></div>
        <div class="col-6 col-md-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Absent</div><div class="sn-stat-value"><?= $stats['absent_days'] ?></div></div><div class="sn-stat-icon sn-icon-danger"><i class="bi bi-x-circle"></i></div></div></div>
        <div class="col-6 col-md-3"><div class="sn-stat-card"><div><div class="sn-stat-label">On Leave</div><div class="sn-stat-value"><?= $stats['leave_days'] ?></div></div><div class="sn-stat-icon sn-icon-amber"><i class="bi bi-calendar2-minus"></i></div></div></div>
      </div>

      <div class="sn-card">
        <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Daily Attendance Log</h2></div>
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Date</th><th>Day</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
              <?php if (!$records): ?>
                <tr><td colspan="4" class="text-center text-muted small py-4">No attendance entries for this month.</td></tr>
              <?php else: foreach ($records as $r): ?>
                <tr>
                  <td class="small fw-semibold"><?= date('d M Y', strtotime($r['attendance_date'])) ?></td>
                  <td class="small text-muted"><?= date('l', strtotime($r['attendance_date'])) ?></td>
                  <td><span class="<?= statusBadgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                  <td class="small text-muted"><?= e($r['remarks'] ?: '—') ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
