<?php
/**
 * Warden/Admin: Lost & Found Verification & Claim Approvals
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $action = $_POST['action'] ?? '';
    if ($action === 'claim') {
        $claimId = (int)($_POST['claim_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        if ($claimId > 0 && in_array($decision, ['Approved', 'Rejected'], true)) {
            $st = $pdo->prepare('SELECT * FROM lost_found_claims WHERE claim_id = ?');
            $st->execute([$claimId]);
            $cl = $st->fetch();
            if ($cl) {
                $pdo->prepare('UPDATE lost_found_claims SET status=?, verified_by=? WHERE claim_id=?')->execute([$decision, $user['user_id'], $claimId]);
                if ($decision === 'Approved') {
                    $pdo->prepare("UPDATE lost_found_items SET status='Returned' WHERE item_id=?")->execute([(int)$cl['item_id']]);
                }
                createNotification($pdo, (int)$cl['claimant_user_id'], "Lost & Found Claim {$decision}", "Your claim request has been {$decision}.", $decision === 'Approved' ? 'success' : 'warning', 'student/lost-found.php');
                setFlash('success', "Claim marked as {$decision}.");
            }
        }
    } elseif ($action === 'return') {
        $pdo->prepare("UPDATE lost_found_items SET status='Returned' WHERE item_id=?")->execute([(int)($_POST['item_id'] ?? 0)]);
        setFlash('success', 'Item marked as Returned.');
    }
    redirect($user['role'] === 'admin' ? 'admin/lost-found.php' : 'warden/lost-found.php');
}

$claims = $pdo->query(
    "SELECT c.*, i.title AS item_title, i.item_ref_no, u.name AS claimant_name
     FROM lost_found_claims c
     INNER JOIN lost_found_items i ON c.item_id = i.item_id
     INNER JOIN users u ON c.claimant_user_id = u.user_id
     ORDER BY FIELD(c.status,'Pending','Approved','Rejected'), c.claim_id DESC"
)->fetchAll();

$items = $pdo->query(
    "SELECT i.*, u.name AS reporter FROM lost_found_items i INNER JOIN users u ON i.reported_by = u.user_id ORDER BY i.item_id DESC"
)->fetchAll();

$pageTitle = 'Lost & Found Verification';
$pageSubtitle = 'Verify ownership claims and mark returned items';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="sn-card mb-4">
        <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Claim Requests</h2></div>
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Item</th><th>Claimant</th><th>Proof Details</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if (!$claims): ?>
                <tr><td colspan="5" class="text-center text-muted small py-4">No claim requests pending.</td></tr>
              <?php else: foreach ($claims as $cl): ?>
                <tr>
                  <td class="small"><strong><?= e($cl['item_title']) ?></strong><div class="text-muted"><?= e($cl['item_ref_no']) ?></div></td>
                  <td class="small"><?= e($cl['claimant_name']) ?></td>
                  <td class="small text-muted"><?= e($cl['proof_details']) ?></td>
                  <td><span class="<?= statusBadgeClass($cl['status']) ?>"><?= e($cl['status']) ?></span></td>
                  <td>
                    <?php if ($cl['status'] === 'Pending'): ?>
                      <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="claim">
                        <input type="hidden" name="claim_id" value="<?= (int)$cl['claim_id'] ?>">
                        <button type="submit" name="decision" value="Approved" class="btn btn-sm btn-sn-primary py-1">Approve</button>
                        <button type="submit" name="decision" value="Rejected" class="btn btn-sm btn-sn-outline text-danger py-1">Reject</button>
                      </form>
                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="sn-card">
        <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">All Reported Items</h2></div>
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Ref / Item</th><th>Type</th><th>Location</th><th>Reporter</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td class="small"><strong><?= e($it['title']) ?></strong><div class="text-muted"><?= e($it['item_ref_no']) ?></div></td>
                  <td><span class="<?= statusBadgeClass($it['item_type']) ?>"><?= e($it['item_type']) ?></span></td>
                  <td class="small"><?= e($it['location']) ?></td>
                  <td class="small"><?= e($it['reporter']) ?></td>
                  <td><span class="<?= statusBadgeClass($it['status']) ?>"><?= e($it['status']) ?></span></td>
                  <td>
                    <?php if ($it['status'] !== 'Returned'): ?>
                      <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="return">
                        <input type="hidden" name="item_id" value="<?= (int)$it['item_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-sn-outline py-1">Mark Returned</button>
                      </form>
                    <?php else: ?><span class="text-muted small">Done</span><?php endif; ?>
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
