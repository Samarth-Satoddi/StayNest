<?php
/**
 * Warden: Hostel Applications Review
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $appId = (int)($_POST['hostel_app_id'] ?? 0);
    $act   = $_POST['action'] ?? '';
    if ($appId > 0 && $act === 'Rejected') {
        $st = $pdo->prepare("SELECT user_id, application_no FROM hostel_applications WHERE hostel_app_id = ? AND status='Pending'");
        $st->execute([$appId]);
        $row = $st->fetch();
        if ($row) {
            $pdo->prepare("UPDATE hostel_applications SET status='Rejected' WHERE hostel_app_id = ?")->execute([$appId]);
            createNotification($pdo, (int)$row['user_id'], 'Hostel Application Rejected', "Application {$row['application_no']} was rejected by the warden.", 'danger', 'student/hostel-application.php');
            setFlash('success', "Application {$row['application_no']} rejected.");
        }
    }
    redirect('warden/hostel-applications.php');
}

$apps = $pdo->query(
    "SELECT ha.*, u.name, u.email, hr.room_number
     FROM hostel_applications ha
     INNER JOIN users u ON ha.user_id = u.user_id
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     ORDER BY FIELD(ha.status,'Pending','Approved','Rejected'), ha.hostel_app_id DESC"
)->fetchAll();

$pageTitle = 'Hostel Applications';
$pageSubtitle = 'Review student housing requests and allocate rooms';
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
            <thead><tr><th>App No</th><th>Student</th><th>Preference</th><th>Room</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($apps as $a): ?>
                <tr>
                  <td class="small fw-bold"><?= e($a['application_no']) ?><div class="text-muted fw-normal" style="font-size:0.74rem;"><?= date('d M Y', strtotime($a['application_date'])) ?></div></td>
                  <td class="small"><strong><?= e($a['name']) ?></strong><div class="text-muted" style="font-size:0.74rem;"><?= e($a['email']) ?></div></td>
                  <td class="small"><?= e($a['preferred_room_type']) ?><div class="text-muted" style="font-size:0.74rem;"><?= e($a['preferred_block'] ?: 'Any wing') ?></div></td>
                  <td class="small"><?= $a['room_number'] ? e($a['room_number']) . ($a['bed_number'] ? ' (B' . (int)$a['bed_number'] . ')' : '') : '—' ?></td>
                  <td><span class="<?= statusBadgeClass($a['status']) ?>"><?= e($a['status']) ?></span></td>
                  <td>
                    <?php if ($a['status'] === 'Pending'): ?>
                      <a href="<?= e(url('warden/room-allocation.php?app_id=' . (int)$a['hostel_app_id'])) ?>" class="btn btn-sm btn-sn-primary py-1">Allocate</a>
                      <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="hostel_app_id" value="<?= (int)$a['hostel_app_id'] ?>">
                        <button type="submit" name="action" value="Rejected" class="btn btn-sm btn-sn-outline text-danger py-1" data-confirm="Reject this hostel application?">Reject</button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">—</span>
                    <?php endif; ?>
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
