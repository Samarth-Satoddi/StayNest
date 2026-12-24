<?php
/**
 * Student Room Change Request
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];
$currentRoom = getStudentAllocatedRoom($pdo, $userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    if (!$currentRoom) {
        setFlash('danger', 'You must have an allocated room before requesting a room change.');
        redirect('student/room-request.php');
    }
    $targetRoomId = (int)($_POST['requested_room_id'] ?? 0);
    $reason = cleanText($_POST['reason'] ?? '', 500);

    if ($targetRoomId <= 0 || $targetRoomId === (int)$currentRoom['room_id'] || mb_strlen($reason) < 8) {
        setFlash('danger', 'Please select a different available room and provide a clear reason.');
        redirect('student/room-request.php');
    }

    $chk = $pdo->prepare("SELECT room_id, room_number FROM hostel_rooms WHERE room_id = ? AND status = 'Available' AND occupied_beds < capacity LIMIT 1");
    $chk->execute([$targetRoomId]);
    $target = $chk->fetch();
    if (!$target) {
        setFlash('danger', 'Selected room is not available.');
        redirect('student/room-request.php');
    }

    $pending = $pdo->prepare("SELECT 1 FROM room_requests WHERE user_id = ? AND status = 'Pending' LIMIT 1");
    $pending->execute([$userId]);
    if ($pending->fetchColumn()) {
        setFlash('warning', 'You already have a pending room change request.');
        redirect('student/room-request.php');
    }

    $ref = generateReferenceNo('RCR');
    $pdo->prepare(
        'INSERT INTO room_requests (user_id, current_room_id, requested_room_id, request_ref_no, reason, status) VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([$userId, (int)$currentRoom['room_id'], $targetRoomId, $ref, $reason, 'Pending']);

    notifyRole($pdo, 'warden', 'Room Change Request', "{$user['name']} requested move to Room {$target['room_number']} ({$ref}).", 'info', 'warden/room-requests.php');
    setFlash('success', "Room change request {$ref} submitted for warden approval.");
    redirect('student/room-request.php');
}

$availRooms = [];
if ($currentRoom) {
    $st = $pdo->prepare("SELECT * FROM hostel_rooms WHERE status = 'Available' AND occupied_beds < capacity AND room_id != ? ORDER BY block_name, room_number");
    $st->execute([(int)$currentRoom['room_id']]);
    $availRooms = $st->fetchAll();
}

$hist = $pdo->prepare(
    'SELECT rr.*, c.room_number AS current_no, t.room_number AS target_no
     FROM room_requests rr
     INNER JOIN hostel_rooms c ON rr.current_room_id = c.room_id
     LEFT JOIN hostel_rooms t ON rr.requested_room_id = t.room_id
     WHERE rr.user_id = ? ORDER BY rr.request_id DESC'
);
$hist->execute([$userId]);
$requests = $hist->fetchAll();

$pageTitle = 'Room Change Request';
$pageSubtitle = 'Request a transfer to another available room';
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
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Request Transfer</h2></div>
            <div class="sn-card-body">
              <?php if (!$currentRoom): ?>
                <div class="alert alert-info rounded-4 small mb-0">
                  You do not have an allocated room yet. <a href="<?= e(url('student/hostel-application.php')) ?>" class="fw-bold">Apply for hostel first</a>.
                </div>
              <?php else: ?>
                <div class="p-3 rounded-4 border mb-3 small" style="background:var(--sn-bg);">
                  Current Room: <strong><?= e($currentRoom['room_number']) ?></strong> (<?= e($currentRoom['block_name']) ?>)
                </div>
                <form method="POST" data-loading>
                  <?= csrfField() ?>
                  <div class="mb-3">
                    <label class="form-label">Preferred Available Room</label>
                    <select name="requested_room_id" class="form-select" required>
                      <option value="">Select room...</option>
                      <?php foreach ($availRooms as $rm): ?>
                        <option value="<?= (int)$rm['room_id'] ?>">
                          <?= e($rm['room_number']) ?> — <?= e($rm['room_type']) ?> (<?= (int)($rm['capacity'] - $rm['occupied_beds']) ?> free, <?= formatMoney((float)$rm['hostel_fee']) ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Reason for Change</label>
                    <textarea name="reason" class="form-control" rows="3" required minlength="8" placeholder="Explain why you want to move..."></textarea>
                  </div>
                  <button type="submit" class="btn btn-sn-primary w-100">Submit Request</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Request History</h2></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Ref No</th><th>From → To</th><th>Reason</th><th>Status</th></tr></thead>
                <tbody>
                  <?php if (!$requests): ?>
                    <tr><td colspan="4" class="text-center text-muted small py-4">No room change requests yet.</td></tr>
                  <?php else: foreach ($requests as $rq): ?>
                    <tr>
                      <td class="small fw-bold"><?= e($rq['request_ref_no']) ?></td>
                      <td class="small"><?= e($rq['current_no']) ?> → <strong><?= e($rq['target_no'] ?? '—') ?></strong></td>
                      <td class="small text-muted"><?= e($rq['reason']) ?></td>
                      <td><span class="<?= statusBadgeClass($rq['status']) ?>"><?= e($rq['status']) ?></span></td>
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
