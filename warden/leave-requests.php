<?php
/**
 * Warden/Admin: Leave Request Approval & Digital Gate Pass Issuance
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $leaveId = (int)($_POST['leave_id'] ?? 0);
    $status  = $_POST['action'] ?? '';
    $note    = cleanText($_POST['review_note'] ?? '', 255);

    if ($leaveId > 0 && in_array($status, ['Approved', 'Rejected'], true)) {
        $st = $pdo->prepare("SELECT * FROM leave_applications WHERE leave_id = ? AND status = 'Pending'");
        $st->execute([$leaveId]);
        $lv = $st->fetch();
        if ($lv) {
            $gpCode = $status === 'Approved' ? generateGatePassCode() : null;
            $gpExp  = $status === 'Approved' ? ($lv['end_date'] . ' 23:59:59') : null;
            $pdo->prepare(
                'UPDATE leave_applications SET status=?, gate_pass_code=?, gate_pass_expires_at=?, reviewed_by=?, review_note=? WHERE leave_id=?'
            )->execute([$status, $gpCode, $gpExp, $user['user_id'], $note, $leaveId]);

            $msg = $status === 'Approved'
                ? "Leave {$lv['leave_ref_no']} approved! Gate Pass Code: {$gpCode}"
                : "Leave {$lv['leave_ref_no']} was rejected." . ($note ? " Reason: {$note}" : '');
            createNotification($pdo, (int)$lv['user_id'], "Leave {$status}", $msg, $status === 'Approved' ? 'success' : 'danger', 'student/leave.php');
            setFlash('success', "Leave {$lv['leave_ref_no']} marked as {$status}.");
        }
    }
    redirect('warden/leave-requests.php');
}

$leaves = $pdo->query(
    "SELECT la.*, u.name FROM leave_applications la
     INNER JOIN users u ON la.user_id = u.user_id
     ORDER BY FIELD(la.status,'Pending','Approved','Rejected'), la.leave_id DESC"
)->fetchAll();

$pageTitle = 'Leave & Gate Pass Approvals';
$pageSubtitle = 'Review leave requests and generate verifiable gate passes';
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
            <thead><tr><th>Student / Ref</th><th>Dates &amp; Type</th><th>Reason</th><th>Status</th><th>Action / Pass</th></tr></thead>
            <tbody>
              <?php if (!$leaves): ?>
                <tr><td colspan="5" class="text-center text-muted small py-4">No leave applications found.</td></tr>
              <?php else: foreach ($leaves as $lv): ?>
                <tr>
                  <td class="small"><strong><?= e($lv['name']) ?></strong><div class="text-muted"><?= e($lv['leave_ref_no']) ?> • <?= e($lv['register_no']) ?></div></td>
                  <td class="small"><?= date('d M', strtotime($lv['start_date'])) ?> – <?= date('d M Y', strtotime($lv['end_date'])) ?><div class="text-muted"><?= e($lv['leave_type']) ?></div></td>
                  <td class="small text-muted" style="max-width:260px;"><?= e($lv['reason']) ?></td>
                  <td><span class="<?= statusBadgeClass($lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                  <td>
                    <?php if ($lv['status'] === 'Pending'): ?>
                      <form method="POST" class="d-flex flex-column gap-1" style="min-width:190px;">
                        <?= csrfField() ?>
                        <input type="hidden" name="leave_id" value="<?= (int)$lv['leave_id'] ?>">
                        <input type="text" name="review_note" class="form-control form-control-sm" placeholder="Optional note...">
                        <div class="d-flex gap-1">
                          <button type="submit" name="action" value="Approved" class="btn btn-sm btn-sn-primary py-1 flex-grow-1">Approve</button>
                          <button type="submit" name="action" value="Rejected" class="btn btn-sm btn-sn-outline text-danger py-1 flex-grow-1">Reject</button>
                        </div>
                      </form>
                    <?php elseif ($lv['status'] === 'Approved' && $lv['gate_pass_code']): ?>
                      <a href="<?= e(url('student/gate-pass.php?id=' . (int)$lv['leave_id'])) ?>" class="btn btn-sm btn-sn-outline py-1">
                        <i class="bi bi-qr-code me-1"></i><?= e($lv['gate_pass_code']) ?>
                      </a>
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
