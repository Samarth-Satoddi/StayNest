<?php
/**
 * Warden/Admin: Transactional Room Change Requests Approval
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $reqId = (int)($_POST['request_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($reqId > 0 && $action === 'Rejected') {
        $pdo->prepare("UPDATE room_requests SET status='Rejected', reviewed_by=? WHERE request_id=? AND status='Pending'")
            ->execute([$user['user_id'], $reqId]);
        setFlash('success', 'Room change request rejected.');
        redirect('warden/room-requests.php');
    }
    if ($reqId > 0 && $action === 'Approved') {
        try {
            $pdo->beginTransaction();
            $rqSt = $pdo->prepare('SELECT * FROM room_requests WHERE request_id=? FOR UPDATE');
            $rqSt->execute([$reqId]);
            $rq = $rqSt->fetch();
            if (!$rq || $rq['status'] !== 'Pending' || empty($rq['requested_room_id'])) {
                $pdo->rollBack();
                setFlash('danger', 'Invalid or already processed request.');
                redirect('warden/room-requests.php');
            }
            $currId = (int)$rq['current_room_id'];
            $newId  = (int)$rq['requested_room_id'];
            $ids = [min($currId, $newId), max($currId, $newId)];
            $rmSt = $pdo->prepare('SELECT * FROM hostel_rooms WHERE room_id IN (?, ?) ORDER BY room_id ASC FOR UPDATE');
            $rmSt->execute($ids);
            $rooms = [];
            foreach ($rmSt->fetchAll() as $rm) $rooms[(int)$rm['room_id']] = $rm;

            $currRoom = $rooms[$currId] ?? null;
            $newRoom  = $rooms[$newId] ?? null;
            if (!$currRoom || !$newRoom || $newRoom['status'] === 'Maintenance' || (int)$newRoom['occupied_beds'] >= (int)$newRoom['capacity']) {
                $pdo->rollBack();
                setFlash('danger', 'Target room has no available capacity.');
                redirect('warden/room-requests.php');
            }

            // Pick next free bed in target room
            $usedSt = $pdo->prepare("SELECT bed_number FROM hostel_applications WHERE room_id=? AND status='Approved' AND bed_number IS NOT NULL");
            $usedSt->execute([$newId]);
            $used = array_map('intval', $usedSt->fetchAll(PDO::FETCH_COLUMN));
            $freeBed = null;
            for ($b = 1; $b <= (int)$newRoom['capacity']; $b++) {
                if (!in_array($b, $used, true)) { $freeBed = $b; break; }
            }

            $pdo->prepare("UPDATE hostel_applications SET room_id=?, bed_number=?, hostel_fee=? WHERE user_id=? AND status='Approved' AND room_id=?")
                ->execute([$newId, $freeBed, (float)$newRoom['hostel_fee'], (int)$rq['user_id'], $currId]);

            $currOcc = max(0, (int)$currRoom['occupied_beds'] - 1);
            $currStat = $currRoom['status'] === 'Maintenance' ? 'Maintenance' : ($currOcc >= (int)$currRoom['capacity'] ? 'Full' : 'Available');
            $pdo->prepare('UPDATE hostel_rooms SET occupied_beds=?, status=? WHERE room_id=?')->execute([$currOcc, $currStat, $currId]);

            $newOcc = (int)$newRoom['occupied_beds'] + 1;
            $newStat = $newOcc >= (int)$newRoom['capacity'] ? 'Full' : 'Available';
            $pdo->prepare('UPDATE hostel_rooms SET occupied_beds=?, status=? WHERE room_id=?')->execute([$newOcc, $newStat, $newId]);

            $pdo->prepare("UPDATE room_requests SET status='Approved', reviewed_by=? WHERE request_id=?")->execute([$user['user_id'], $reqId]);

            createNotification($pdo, (int)$rq['user_id'], 'Room Transfer Approved', "You have been moved to Room {$newRoom['room_number']} (Bed {$freeBed}).", 'success', 'student/room-request.php');
            $pdo->commit();
            setFlash('success', "Student transferred from {$currRoom['room_number']} to {$newRoom['room_number']}.");
        } catch (Throwable) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlash('danger', 'Could not complete room transfer.');
        }
    }
    redirect('warden/room-requests.php');
}

$list = $pdo->query(
    "SELECT rr.*, u.name, c.room_number AS curr_no, t.room_number AS target_no
     FROM room_requests rr
     INNER JOIN users u ON rr.user_id = u.user_id
     INNER JOIN hostel_rooms c ON rr.current_room_id = c.room_id
     LEFT JOIN hostel_rooms t ON rr.requested_room_id = t.room_id
     ORDER BY FIELD(rr.status,'Pending','Approved','Rejected'), rr.request_id DESC"
)->fetchAll();

$pageTitle = 'Room Change Requests';
$pageSubtitle = 'Approve or reject transfers with automatic occupancy sync';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="sn-card">
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Ref / Student</th><th>Transfer</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if (!$list): ?>
                <tr><td colspan="5" class="text-center text-muted small py-4">No room change requests.</td></tr>
              <?php else: foreach ($list as $rq): ?>
                <tr>
                  <td class="small"><strong><?= e($rq['request_ref_no']) ?></strong><div class="text-muted"><?= e($rq['name']) ?></div></td>
                  <td class="small"><?= e($rq['curr_no']) ?> → <strong><?= e($rq['target_no'] ?? '—') ?></strong></td>
                  <td class="small text-muted"><?= e($rq['reason']) ?></td>
                  <td><span class="<?= statusBadgeClass($rq['status']) ?>"><?= e($rq['status']) ?></span></td>
                  <td>
                    <?php if ($rq['status'] === 'Pending'): ?>
                      <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="request_id" value="<?= (int)$rq['request_id'] ?>">
                        <button type="submit" name="action" value="Approved" class="btn btn-sm btn-sn-primary py-1">Approve</button>
                        <button type="submit" name="action" value="Rejected" class="btn btn-sm btn-sn-outline text-danger py-1">Reject</button>
                      </form>
                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                  </td>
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
