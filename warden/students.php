<?php
/**
 * Warden: Student Directory, Emergency Contacts & Check-In / Check-Out
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $sid = (int)($_POST['user_id'] ?? 0);
    $act = $_POST['checkin_action'] ?? '';
    if ($sid > 0 && in_array($act, ['checkin', 'checkout'], true)) {
        if ($act === 'checkin') {
            $pdo->prepare("UPDATE student_profiles SET checkin_status = 'Checked In', last_checkin_at = NOW() WHERE user_id = ?")->execute([$sid]);
            logActivity($pdo, $sid, 'Hostel Check-In', "Checked in by {$user['name']}");
            setFlash('success', 'Student marked as Checked In.');
        } else {
            $pdo->prepare("UPDATE student_profiles SET checkin_status = 'Checked Out', last_checkout_at = NOW() WHERE user_id = ?")->execute([$sid]);
            logActivity($pdo, $sid, 'Hostel Check-Out', "Checked out by {$user['name']}");
            setFlash('success', 'Student marked as Checked Out.');
        }
    }
    redirect('warden/students.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT u.user_id, u.name, u.email, sp.*, hr.room_number, ha.bed_number
        FROM users u
        LEFT JOIN student_profiles sp ON u.user_id = sp.user_id
        LEFT JOIN hostel_applications ha ON u.user_id = ha.user_id AND ha.status='Approved'
        LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
        WHERE u.role = 'student'";
$params = [];
if ($q !== '') {
    $sql .= " AND (u.name LIKE ? OR sp.register_no LIKE ? OR hr.room_number LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY u.name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$pageTitle = 'Students & Check-In';
$pageSubtitle = 'Student roster, emergency details, and hostel check-in/out';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="sn-card p-3 mb-4">
        <form method="GET" class="d-flex flex-wrap gap-2">
          <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, reg no, or room..." value="<?= e($q) ?>" style="max-width:300px;">
          <button type="submit" class="btn btn-sm btn-sn-primary">Search</button>
          <?php if ($q !== ''): ?><a href="<?= e(url('warden/students.php')) ?>" class="btn btn-sm btn-sn-outline">Clear</a><?php endif; ?>
        </form>
      </div>
      <div class="sn-card">
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Student</th><th>Room</th><th>Emergency Contact</th><th>Check-In Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($students as $s): ?>
                <tr>
                  <td>
                    <div class="fw-bold small"><?= e($s['name']) ?></div>
                    <div class="text-muted" style="font-size:0.75rem;"><?= e($s['register_no'] ?? '') ?> &bull; <?= e($s['mobile'] ?? '') ?></div>
                  </td>
                  <td class="small"><?= $s['room_number'] ? e($s['room_number']) . ($s['bed_number'] ? ' (B' . (int)$s['bed_number'] . ')' : '') : 'Unassigned' ?></td>
                  <td class="small"><?= e($s['emergency_contact_phone'] ?: '—') ?><div class="text-muted" style="font-size:0.72rem;"><?= e($s['emergency_contact_name'] ?? '') ?></div></td>
                  <td><span class="<?= statusBadgeClass($s['checkin_status'] ?? 'Not Checked In') ?>"><?= e($s['checkin_status'] ?? 'Not Checked In') ?></span></td>
                  <td>
                    <form method="POST" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="user_id" value="<?= (int)$s['user_id'] ?>">
                      <?php if (($s['checkin_status'] ?? '') !== 'Checked In'): ?>
                        <button type="submit" name="checkin_action" value="checkin" class="btn btn-sm btn-sn-primary py-1">Check In</button>
                      <?php else: ?>
                        <button type="submit" name="checkin_action" value="checkout" class="btn btn-sm btn-sn-outline py-1" data-confirm="Mark this student as Checked Out?">Check Out</button>
                      <?php endif; ?>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
