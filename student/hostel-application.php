<?php
/**
 * Student Hostel Application
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$blocks = $pdo->query('SELECT DISTINCT block_name FROM hostel_rooms ORDER BY block_name')->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $roomType = trim((string)($_POST['preferred_room_type'] ?? ''));
    $block    = trim((string)($_POST['preferred_block'] ?? ''));
    $remarks  = cleanText($_POST['remarks'] ?? '', 400);

    if (!in_array($roomType, ['Single', 'Double', 'Shared'], true)) {
        setFlash('danger', 'Please select a valid room type.');
        redirect('student/hostel-application.php');
    }

    $active = $pdo->prepare("SELECT 1 FROM hostel_applications WHERE user_id = ? AND status IN ('Pending','Approved') LIMIT 1");
    $active->execute([$userId]);
    if ($active->fetchColumn()) {
        setFlash('warning', 'You already have an active or pending hostel application.');
        redirect('student/hostel-application.php');
    }

    $appNo = generateReferenceNo('HST');
    $pdo->prepare(
        'INSERT INTO hostel_applications (user_id, application_no, preferred_room_type, preferred_block, application_date, remarks, status)
         VALUES (?, ?, ?, ?, CURDATE(), ?, ?)'
    )->execute([$userId, $appNo, $roomType, $block ?: null, $remarks, 'Pending']);

    logActivity($pdo, $userId, 'Hostel Applied', "Submitted {$appNo} ({$roomType})");
    notifyRole($pdo, 'warden', 'New Hostel Application', "{$user['name']} applied for a {$roomType} room ({$appNo}).", 'info', 'warden/hostel-applications.php');
    setFlash('success', "Hostel application {$appNo} submitted! The warden will review it soon.");
    redirect('student/hostel-application.php');
}

$apps = $pdo->prepare(
    'SELECT ha.*, hr.room_number, hr.block_name
     FROM hostel_applications ha
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     WHERE ha.user_id = ? ORDER BY ha.hostel_app_id DESC'
);
$apps->execute([$userId]);
$list = $apps->fetchAll();

$pageTitle = 'Hostel Application';
$pageSubtitle = 'Apply for accommodation and view allocation status';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="row g-4">
        <div class="col-lg-5">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Apply for Hostel Room</h2></div>
            <div class="sn-card-body">
              <form method="POST" data-loading>
                <?= csrfField() ?>
                <div class="mb-3">
                  <label class="form-label">Preferred Room Type</label>
                  <select name="preferred_room_type" class="form-select" required>
                    <?php foreach (getRoomTypeCatalog() as $type => $meta): ?>
                      <option value="<?= e($type) ?>"><?= e($meta['label']) ?> — <?= formatMoney($meta['rate']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Preferred Wing / Block (Optional)</label>
                  <select name="preferred_block" class="form-select">
                    <option value="">No preference</option>
                    <?php foreach ($blocks as $b): ?>
                      <option value="<?= e($b) ?>"><?= e($b) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-4">
                  <label class="form-label">Additional Notes / Accessibility Needs</label>
                  <textarea name="remarks" class="form-control" rows="3" placeholder="Optional preferences..."></textarea>
                </div>
                <button type="submit" class="btn btn-sn-primary w-100">Submit Hostel Application</button>
              </form>
              <div class="mt-3 text-center">
                <a href="<?= e(url('student/rooms.php')) ?>" class="small fw-semibold"><i class="bi bi-map me-1"></i>Explore Smart Room Availability Map</a>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">My Hostel Applications</h2></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>App No</th><th>Preference</th><th>Allocated Room</th><th>Fee</th><th>Status</th></tr></thead>
                <tbody>
                  <?php if (!$list): ?>
                    <tr><td colspan="5" class="text-center text-muted small py-4">No hostel applications submitted yet.</td></tr>
                  <?php else: foreach ($list as $a): ?>
                    <tr>
                      <td>
                        <div class="fw-bold small"><?= e($a['application_no']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= date('d M Y', strtotime($a['application_date'])) ?></div>
                      </td>
                      <td class="small"><?= e($a['preferred_room_type']) ?></td>
                      <td class="small"><?= $a['room_number'] ? e($a['room_number']) . ($a['bed_number'] ? ' (Bed ' . (int)$a['bed_number'] . ')' : '') : 'Pending' ?></td>
                      <td class="small fw-semibold"><?= (float)$a['hostel_fee'] > 0 ? formatMoney((float)$a['hostel_fee']) : '—' ?></td>
                      <td><span class="<?= statusBadgeClass($a['status']) ?>"><?= e($a['status']) ?></span></td>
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
