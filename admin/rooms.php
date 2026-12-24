<?php
/**
 * Admin: Hostel Rooms CRUD + Maintenance Toggle
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $num = strtoupper(cleanText($_POST['room_number'] ?? '', 20));
        $blk = cleanText($_POST['block_name'] ?? '', 50);
        $flr = max(1, (int)($_POST['floor_no'] ?? 1));
        $typ = in_array($_POST['room_type'] ?? '', ['Single','Double','Shared'], true) ? $_POST['room_type'] : 'Double';
        $cap = max(1, (int)($_POST['capacity'] ?? 2));
        $fee = max(0, (float)($_POST['hostel_fee'] ?? 0));
        $amn = cleanText($_POST['amenities'] ?? '', 255);
        try {
            $pdo->prepare('INSERT INTO hostel_rooms (room_number, block_name, floor_no, room_type, capacity, occupied_beds, hostel_fee, amenities, status) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)')
                ->execute([$num, $blk, $flr, $typ, $cap, $fee, $amn, 'Available']);
            setFlash('success', "Room {$num} added successfully.");
        } catch (PDOException) {
            setFlash('danger', "Room {$num} already exists.");
        }
    } elseif ($action === 'toggle_maint') {
        $rid = (int)($_POST['room_id'] ?? 0);
        $st = $pdo->prepare('SELECT status, capacity, occupied_beds FROM hostel_rooms WHERE room_id = ?');
        $st->execute([$rid]);
        $rm = $st->fetch();
        if ($rm) {
            if ($rm['status'] === 'Maintenance') {
                syncRoomStatus($pdo, $rid, true);
                setFlash('success', 'Room returned to service.');
            } else {
                $pdo->prepare("UPDATE hostel_rooms SET status='Maintenance' WHERE room_id=?")->execute([$rid]);
                setFlash('warning', 'Room marked as Under Maintenance.');
            }
        }
    } elseif ($action === 'delete') {
        $rid = (int)($_POST['room_id'] ?? 0);
        $st = $pdo->prepare('SELECT occupied_beds, room_number FROM hostel_rooms WHERE room_id = ?');
        $st->execute([$rid]);
        $rm = $st->fetch();
        if ($rm && (int)$rm['occupied_beds'] === 0) {
            $pdo->prepare('DELETE FROM hostel_rooms WHERE room_id = ?')->execute([$rid]);
            setFlash('success', "Room {$rm['room_number']} deleted.");
        } else {
            setFlash('danger', 'Cannot delete a room with active occupants.');
        }
    }
    redirect('admin/rooms.php');
}

$rooms = $pdo->query('SELECT * FROM hostel_rooms ORDER BY block_name, floor_no, room_number')->fetchAll();

$pageTitle = 'Rooms & Inventory';
$pageSubtitle = 'Manage buildings, floors, capacities, pricing & maintenance';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <a href="<?= e(url('warden/rooms.php')) ?>" class="btn btn-sm btn-sn-outline"><i class="bi bi-map me-1"></i>Open Visual Room Map</a>
        <button type="button" class="btn btn-sm btn-sn-primary" data-bs-toggle="modal" data-bs-target="#addRoomModal"><i class="bi bi-plus-lg me-1"></i>Add Room</button>
      </div>
      <div class="sn-card">
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Room</th><th>Wing / Floor</th><th>Type</th><th>Occupancy</th><th>Fee</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($rooms as $r): ?>
                <tr>
                  <td class="fw-bold small"><?= e($r['room_number']) ?></td>
                  <td class="small"><?= e($r['block_name']) ?> • F<?= (int)$r['floor_no'] ?></td>
                  <td class="small"><?= e($r['room_type']) ?></td>
                  <td class="small"><?= (int)$r['occupied_beds'] ?> / <?= (int)$r['capacity'] ?></td>
                  <td class="small fw-semibold"><?= formatMoney((float)$r['hostel_fee']) ?></td>
                  <td><span class="<?= statusBadgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                  <td class="d-flex gap-1">
                    <form method="POST">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="toggle_maint">
                      <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
                      <button type="submit" class="btn btn-sm btn-sn-outline py-1 px-2" title="Toggle Maintenance"><i class="bi bi-wrench"></i></button>
                    </form>
                    <?php if ((int)$r['occupied_beds'] === 0): ?>
                      <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-sn-outline text-danger py-1 px-2" data-confirm="Delete room <?= e($r['room_number']) ?>?"><i class="bi bi-trash"></i></button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>

    <div class="modal fade" id="addRoomModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content" style="border-radius:18px;">
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header"><h5 class="modal-title fw-bold">Add Hostel Room</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body d-grid gap-3">
              <div class="row g-2">
                <div class="col-6"><label class="form-label">Room Number</label><input type="text" name="room_number" class="form-control" placeholder="D-101" required></div>
                <div class="col-6"><label class="form-label">Floor No</label><input type="number" name="floor_no" min="1" max="10" value="1" class="form-control" required></div>
              </div>
              <div><label class="form-label">Block / Wing Name</label><input type="text" name="block_name" class="form-control" value="Block A (Emerald Wing)" required></div>
              <div class="row g-2">
                <div class="col-4"><label class="form-label">Type</label><select name="room_type" class="form-select"><option>Single</option><option selected>Double</option><option>Shared</option></select></div>
                <div class="col-4"><label class="form-label">Capacity</label><input type="number" name="capacity" min="1" max="8" value="2" class="form-control" required></div>
                <div class="col-4"><label class="form-label">Fee (INR)</label><input type="number" step="0.01" name="hostel_fee" value="32000" class="form-control" required></div>
              </div>
              <div><label class="form-label">Amenities</label><input type="text" name="amenities" class="form-control" value="Study Desk, Wardrobe, Ceiling Fan, High-Speed Wi-Fi"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sn-outline" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sn-primary">Save Room</button></div>
          </form>
        </div>
      </div>
    </div>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
