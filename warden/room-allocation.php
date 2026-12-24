<?php
/**
 * Warden/Admin: Transactional Room & Bed Allocation (Prevents Duplicate Bed Assignment)
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $appId  = (int)($_POST['hostel_app_id'] ?? 0);
    $roomId = (int)($_POST['room_id'] ?? 0);
    $bedNo  = (int)($_POST['bed_number'] ?? 0);

    if ($appId <= 0 || $roomId <= 0) {
        setFlash('danger', 'Please select both an application and an available room.');
        redirect('warden/room-allocation.php');
    }

    try {
        $pdo->beginTransaction();

        $appStmt = $pdo->prepare('SELECT * FROM hostel_applications WHERE hostel_app_id = ? FOR UPDATE');
        $appStmt->execute([$appId]);
        $app = $appStmt->fetch();

        if (!$app || $app['status'] === 'Rejected' || !empty($app['room_id'])) {
            $pdo->rollBack();
            setFlash('danger', 'Application is invalid, rejected, or already allocated.');
            redirect('warden/room-allocation.php');
        }

        // Prevent duplicate active allocation for same student
        $dupStmt = $pdo->prepare("SELECT 1 FROM hostel_applications WHERE user_id = ? AND status = 'Approved' AND room_id IS NOT NULL LIMIT 1");
        $dupStmt->execute([(int)$app['user_id']]);
        if ($dupStmt->fetchColumn()) {
            $pdo->rollBack();
            setFlash('danger', 'This student already has an active allocated room.');
            redirect('warden/room-allocation.php');
        }

        $roomStmt = $pdo->prepare('SELECT * FROM hostel_rooms WHERE room_id = ? FOR UPDATE');
        $roomStmt->execute([$roomId]);
        $room = $roomStmt->fetch();

        if (!$room || $room['status'] === 'Maintenance') {
            $pdo->rollBack();
            setFlash('danger', 'Selected room is unavailable or under maintenance.');
            redirect('warden/room-allocation.php');
        }

        if ((int)$room['occupied_beds'] >= (int)$room['capacity']) {
            $pdo->rollBack();
            setFlash('danger', "Room {$room['room_number']} is already at full capacity.");
            redirect('warden/room-allocation.php');
        }

        // Determine free bed slot
        $usedStmt = $pdo->prepare("SELECT bed_number FROM hostel_applications WHERE room_id = ? AND status = 'Approved' AND bed_number IS NOT NULL");
        $usedStmt->execute([$roomId]);
        $usedBeds = array_map('intval', $usedStmt->fetchAll(PDO::FETCH_COLUMN));

        if ($bedNo <= 0 || $bedNo > (int)$room['capacity'] || in_array($bedNo, $usedBeds, true)) {
            $bedNo = 0;
            for ($b = 1; $b <= (int)$room['capacity']; $b++) {
                if (!in_array($b, $usedBeds, true)) {
                    $bedNo = $b;
                    break;
                }
            }
        }
        if ($bedNo <= 0) {
            $pdo->rollBack();
            setFlash('danger', "No free bed slots available in Room {$room['room_number']}.");
            redirect('warden/room-allocation.php');
        }

        $pdo->prepare("UPDATE hostel_applications SET room_id = ?, bed_number = ?, status = 'Approved', hostel_fee = ? WHERE hostel_app_id = ?")
            ->execute([$roomId, $bedNo, (float)$room['hostel_fee'], $appId]);

        $newOcc = (int)$room['occupied_beds'] + 1;
        $newStatus = $newOcc >= (int)$room['capacity'] ? 'Full' : 'Available';
        $pdo->prepare('UPDATE hostel_rooms SET occupied_beds = ?, status = ? WHERE room_id = ?')
            ->execute([$newOcc, $newStatus, $roomId]);

        createNotification($pdo, (int)$app['user_id'], "Room {$room['room_number']} Allocated", "Bed {$bedNo} in Room {$room['room_number']} ({$room['block_name']}) has been assigned to you.", 'success', 'student/rooms.php');
        logActivity($pdo, (int)$app['user_id'], 'Room Allocated', "Assigned {$room['room_number']} Bed {$bedNo}");

        $pdo->commit();
        setFlash('success', "Room {$room['room_number']} (Bed {$bedNo}) allocated successfully!");
    } catch (Throwable) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        setFlash('danger', 'Room allocation failed due to a conflict or database error.');
    }
    redirect('warden/room-allocation.php');
}

$selectedAppId = (int)($_GET['app_id'] ?? 0);
$pendingApps = $pdo->query(
    "SELECT ha.*, u.name FROM hostel_applications ha INNER JOIN users u ON ha.user_id = u.user_id WHERE ha.status='Pending' AND ha.room_id IS NULL ORDER BY ha.hostel_app_id ASC"
)->fetchAll();

$availRooms = $pdo->query(
    "SELECT * FROM hostel_rooms WHERE status='Available' AND occupied_beds < capacity ORDER BY block_name, floor_no, room_number"
)->fetchAll();

$pageTitle = 'Room & Bed Allocation';
$pageSubtitle = 'Transactional bed assignment preventing duplicate allocations';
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
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Assign Room &amp; Bed</h2></div>
            <div class="sn-card-body">
              <?php if (!$pendingApps): ?>
                <div class="alert alert-info rounded-4 small mb-0">No pending hostel applications awaiting allocation.</div>
              <?php else: ?>
                <form method="POST" data-loading>
                  <?= csrfField() ?>
                  <div class="mb-3">
                    <label class="form-label">Pending Application</label>
                    <select name="hostel_app_id" class="form-select" required>
                      <option value="">Select student application...</option>
                      <?php foreach ($pendingApps as $pa): ?>
                        <option value="<?= (int)$pa['hostel_app_id'] ?>" <?= $selectedAppId === (int)$pa['hostel_app_id'] ? 'selected' : '' ?>>
                          <?= e($pa['application_no']) ?> — <?= e($pa['name']) ?> (Pref: <?= e($pa['preferred_room_type']) ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Available Room</label>
                    <select name="room_id" class="form-select" required>
                      <option value="">Select room...</option>
                      <?php foreach ($availRooms as $rm): ?>
                        <option value="<?= (int)$rm['room_id'] ?>">
                          <?= e($rm['room_number']) ?> — <?= e($rm['block_name']) ?> (<?= e($rm['room_type']) ?>, <?= (int)($rm['capacity'] - $rm['occupied_beds']) ?> free)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="mb-4">
                    <label class="form-label">Bed Number (optional — auto-assigned if blank)</label>
                    <input type="number" name="bed_number" min="1" max="8" class="form-control" placeholder="Auto-assign next free bed">
                  </div>
                  <button type="submit" class="btn btn-sn-primary w-100">Confirm Allocation</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Available Rooms Snapshot</h2><a href="<?= e(url('warden/rooms.php')) ?>" class="small fw-semibold">Open Visual Map</a></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Room</th><th>Wing / Floor</th><th>Type</th><th>Occupancy</th><th>Fee</th></tr></thead>
                <tbody>
                  <?php foreach ($availRooms as $rm): ?>
                    <tr>
                      <td class="fw-bold small"><?= e($rm['room_number']) ?></td>
                      <td class="small"><?= e($rm['block_name']) ?> • F<?= (int)$rm['floor_no'] ?></td>
                      <td class="small"><?= e($rm['room_type']) ?></td>
                      <td class="small"><span class="sn-badge sn-badge-success"><?= (int)$rm['occupied_beds'] ?> / <?= (int)$rm['capacity'] ?></span></td>
                      <td class="small fw-semibold"><?= formatMoney((float)$rm['hostel_fee']) ?></td>
                    </tr>
                  <?php endforeach; ?>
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
