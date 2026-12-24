<?php
/**
 * Admin Dashboard — Real MySQL KPIs & Vanilla JS SVG/Canvas Charts
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['admin']);

$totalStudents   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$roomAgg         = $pdo->query("SELECT COUNT(*) AS rooms, COALESCE(SUM(capacity),0) AS cap, COALESCE(SUM(occupied_beds),0) AS occ, SUM(CASE WHEN status='Maintenance' THEN 1 ELSE 0 END) AS maint FROM hostel_rooms")->fetch();
$totalRooms      = (int)$roomAgg['rooms'];
$occupiedBeds    = (int)$roomAgg['occ'];
$availableBeds   = max(0, (int)$roomAgg['cap'] - $occupiedBeds);
$maintRooms      = (int)$roomAgg['maint'];
$pendingApps     = (int)$pdo->query("SELECT COUNT(*) FROM hostel_applications WHERE status='Pending'")->fetchColumn();
$collectedFees   = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM fee_payments WHERE status='Success'")->fetchColumn();
$totalAssessed   = (float)$pdo->query(
    "SELECT (SELECT COALESCE(SUM(total_course_fee),0) FROM admissions WHERE status!='Rejected')
          + (SELECT COALESCE(SUM(hostel_fee),0) FROM hostel_applications WHERE status='Approved')"
)->fetchColumn();
$outstandingFees = max(0.0, $totalAssessed - $collectedFees);
$pendingCmps     = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status != 'Resolved'")->fetchColumn();
$pendingLeaves   = (int)$pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status='Pending'")->fetchColumn();

// Monthly Revenue Chart Data (last 6 months)
$revRows = $pdo->query(
    "SELECT DATE_FORMAT(payment_date, '%b %y') AS label, DATE_FORMAT(payment_date, '%Y-%m') AS ym, SUM(amount) AS total
     FROM fee_payments WHERE status='Success'
     GROUP BY ym, label ORDER BY ym ASC LIMIT 6"
)->fetchAll();
$revLabels = array_column($revRows, 'label');
$revValues = array_map('floatval', array_column($revRows, 'total'));

// Application Status Chart Data
$appStatusRows = $pdo->query("SELECT status, COUNT(*) AS cnt FROM hostel_applications GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$appApproved = (int)($appStatusRows['Approved'] ?? 0);
$appPending  = (int)($appStatusRows['Pending'] ?? 0);
$appRejected = (int)($appStatusRows['Rejected'] ?? 0);

// Recent Registrations
$recentStudents = $pdo->query(
    "SELECT u.name, u.email, u.created_at, sp.register_no, sp.course
     FROM users u LEFT JOIN student_profiles sp ON u.user_id = sp.user_id
     WHERE u.role='student' ORDER BY u.user_id DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
$pageSubtitle = 'Live system analytics pulled directly from MySQL';
$loadCharts = true;
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <!-- KPI Cards -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Total Students</div><div class="sn-stat-value"><?= $totalStudents ?></div><div class="sn-stat-sub"><?= $pendingApps ?> pending hostel apps</div></div><div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-people"></i></div></div></div>
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Rooms &amp; Beds</div><div class="sn-stat-value"><?= $occupiedBeds ?>/<?= $occupiedBeds + $availableBeds ?></div><div class="sn-stat-sub"><?= $totalRooms ?> rooms • <?= $availableBeds ?> beds free</div></div><div class="sn-stat-icon sn-icon-info"><i class="bi bi-buildings"></i></div></div></div>
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Collected Fees</div><div class="sn-stat-value" style="color:var(--sn-primary);"><?= formatMoney($collectedFees) ?></div><div class="sn-stat-sub">Outstanding: <?= formatMoney($outstandingFees) ?></div></div><div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-cash-coin"></i></div></div></div>
        <div class="col-6 col-xl-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Pending Actions</div><div class="sn-stat-value"><?= $pendingCmps + $pendingLeaves ?></div><div class="sn-stat-sub"><?= $pendingCmps ?> complaints • <?= $pendingLeaves ?> leaves</div></div><div class="sn-stat-icon sn-icon-amber"><i class="bi bi-bell-fill"></i></div></div></div>
      </div>

      <!-- Charts Row -->
      <div class="row g-4 mb-4">
        <div class="col-xl-6">
          <div class="sn-card h-100">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Monthly Revenue (Verified Payments)</h2><a href="<?= e(url('admin/fees.php')) ?>" class="small fw-semibold">Manage Fees</a></div>
            <div class="sn-card-body"><canvas id="revenueChart" height="240"></canvas></div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="sn-card h-100">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Room Occupancy</h2></div>
            <div class="sn-card-body d-flex align-items-center"><div id="occupancyChart" class="w-100"></div></div>
          </div>
        </div>
        <div class="col-md-6 col-xl-3">
          <div class="sn-card h-100">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Hostel Applications</h2></div>
            <div class="sn-card-body d-flex align-items-center"><div id="appChart" class="w-100"></div></div>
          </div>
        </div>
      </div>

      <!-- Recent Registrations -->
      <div class="sn-card">
        <div class="sn-card-header">
          <h2 class="h6 fw-bold mb-0">Recent Student Registrations</h2>
          <a href="<?= e(url('admin/students.php')) ?>" class="small fw-semibold">View All Students</a>
        </div>
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Student</th><th>Register No</th><th>Course</th><th>Joined</th></tr></thead>
            <tbody>
              <?php foreach ($recentStudents as $rs): ?>
                <tr>
                  <td class="small"><strong><?= e($rs['name']) ?></strong><div class="text-muted"><?= e($rs['email']) ?></div></td>
                  <td class="small fw-semibold"><?= e($rs['register_no'] ?? '—') ?></td>
                  <td class="small"><?= e($rs['course'] ?: 'Not submitted') ?></td>
                  <td class="small text-muted"><?= date('d M Y', strtotime($rs['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
    <?php
    $chartData = json_encode([
        'revLabels' => $revLabels,
        'revValues' => $revValues,
        'occ'       => $occupiedBeds,
        'free'      => $availableBeds,
        'maint'     => $maintRooms,
        'appA'      => $appApproved,
        'appP'      => $appPending,
        'appR'      => $appRejected,
    ]);
    $extraScripts = "<script>
      document.addEventListener('DOMContentLoaded', function(){
        const d = {$chartData};
        function drawAll(){
          snBarChart('revenueChart', d.revLabels, d.revValues, '₹');
          snDonutChart('occupancyChart', [
            { label: 'Occupied', value: d.occ, color: '#065F46' },
            { label: 'Available', value: d.free, color: '#10B981' },
            { label: 'Maint. Rooms', value: d.maint, color: '#F59E0B' }
          ], d.occ, 'Occupied');
          snDonutChart('appChart', [
            { label: 'Approved', value: d.appA, color: '#10B981' },
            { label: 'Pending', value: d.appP, color: '#F59E0B' },
            { label: 'Rejected', value: d.appR, color: '#DC2626' }
          ], d.appA + d.appP + d.appR, 'Total');
        }
        drawAll();
        window.addEventListener('resize', () => snBarChart('revenueChart', d.revLabels, d.revValues, '₹'));
        document.querySelectorAll('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => setTimeout(drawAll, 50)));
      });
    </script>";
    require __DIR__ . '/../components/footer_app.php';
    ?>
  </div>
</div>
