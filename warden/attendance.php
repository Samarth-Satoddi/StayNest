<?php
/**
 * Warden/Admin: Daily Attendance Marking, Date Filter & CSV Export
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);
$date = isValidDate($_GET['date'] ?? '') ? (string)$_GET['date'] : date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $postDate = isValidDate($_POST['attendance_date'] ?? '') ? (string)$_POST['attendance_date'] : date('Y-m-d');
    $statuses = $_POST['status'] ?? [];
    $remarks  = $_POST['remarks'] ?? [];

    $stmt = $pdo->prepare(
        'INSERT INTO attendance (user_id, attendance_date, status, remarks, marked_by)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), marked_by = VALUES(marked_by)'
    );
    foreach ($statuses as $uid => $stVal) {
        if (!in_array($stVal, ['Present', 'Absent', 'On Leave'], true)) continue;
        $rem = cleanText($remarks[$uid] ?? '', 150);
        $stmt->execute([(int)$uid, $postDate, $stVal, $rem, $user['user_id']]);
    }
    setFlash('success', "Attendance saved for {$postDate}.");
    redirect('warden/attendance.php?date=' . urlencode($postDate));
}

$students = $pdo->prepare(
    "SELECT u.user_id, u.name, sp.register_no, hr.room_number,
            a.status AS att_status, a.remarks AS att_remarks
     FROM users u
     LEFT JOIN student_profiles sp ON u.user_id = sp.user_id
     LEFT JOIN hostel_applications ha ON u.user_id = ha.user_id AND ha.status='Approved'
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     LEFT JOIN attendance a ON a.user_id = u.user_id AND a.attendance_date = ?
     WHERE u.role = 'student'
     ORDER BY u.name ASC"
);
$students->execute([$date]);
$rows = $students->fetchAll();

$pageTitle = 'Attendance Management';
$pageSubtitle = 'Mark daily hostel roll call and export attendance sheets';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="sn-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="form-label mb-0">Date:</label>
          <input type="date" name="date" class="form-control form-control-sm" value="<?= e($date) ?>" style="width:auto;">
          <button type="submit" class="btn btn-sm btn-sn-primary">Load</button>
        </form>
        <a href="<?= e(url('reports/export-attendance.php?month=' . substr($date, 0, 7))) ?>" class="btn btn-sm btn-sn-outline">
          <i class="bi bi-download me-1"></i>Export Month CSV
        </a>
      </div>

      <form method="POST" class="sn-card">
        <?= csrfField() ?>
        <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
        <div class="sn-card-header">
          <h2 class="h6 fw-bold mb-0">Roll Call — <?= date('d M Y (l)', strtotime($date)) ?></h2>
          <button type="submit" class="btn btn-sm btn-sn-primary">Save Attendance</button>
        </div>
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Student</th><th>Room</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): $cur = $r['att_status'] ?: 'Present'; ?>
                <tr>
                  <td class="small"><strong><?= e($r['name']) ?></strong><div class="text-muted"><?= e($r['register_no'] ?? '') ?></div></td>
                  <td class="small"><?= e($r['room_number'] ?: '—') ?></td>
                  <td style="min-width:150px;">
                    <select name="status[<?= (int)$r['user_id'] ?>]" class="form-select form-select-sm">
                      <option value="Present" <?= $cur==='Present'?'selected':'' ?>>Present</option>
                      <option value="Absent" <?= $cur==='Absent'?'selected':'' ?>>Absent</option>
                      <option value="On Leave" <?= $cur==='On Leave'?'selected':'' ?>>On Leave</option>
                    </select>
                  </td>
                  <td><input type="text" name="remarks[<?= (int)$r['user_id'] ?>]" class="form-control form-control-sm" value="<?= e($r['att_remarks'] ?? '') ?>" placeholder="Optional note..."></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </form>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
