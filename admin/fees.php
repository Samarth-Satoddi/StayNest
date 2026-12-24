<?php
/**
 * Admin: Fee Management, Payment Verification & Monthly Collection Report
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $pid = (int)($_POST['payment_id'] ?? 0);
    $act = $_POST['action'] ?? '';
    if ($pid > 0 && in_array($act, ['Success', 'Failed'], true)) {
        $st = $pdo->prepare('SELECT user_id, receipt_no, amount FROM fee_payments WHERE payment_id = ?');
        $st->execute([$pid]);
        $p = $st->fetch();
        if ($p) {
            $pdo->prepare('UPDATE fee_payments SET status=?, verified_by=? WHERE payment_id=?')->execute([$act, $user['user_id'], $pid]);
            createNotification($pdo, (int)$p['user_id'], "Payment {$act}", "Receipt {$p['receipt_no']} (" . formatMoney((float)$p['amount']) . ") marked as {$act}.", $act === 'Success' ? 'success' : 'danger', 'student/fees.php');
            setFlash('success', "Receipt {$p['receipt_no']} updated to {$act}.");
        }
    }
    redirect('admin/fees.php');
}

$payments = $pdo->query(
    "SELECT fp.*, u.name, sp.register_no
     FROM fee_payments fp
     INNER JOIN users u ON fp.user_id = u.user_id
     LEFT JOIN student_profiles sp ON fp.user_id = sp.user_id
     ORDER BY FIELD(fp.status,'Pending Verification','Success','Failed'), fp.payment_id DESC"
)->fetchAll();

$monthly = $pdo->query(
    "SELECT DATE_FORMAT(payment_date, '%M %Y') AS mlabel, COUNT(*) AS tx_count, SUM(amount) AS total
     FROM fee_payments WHERE status='Success'
     GROUP BY DATE_FORMAT(payment_date, '%Y-%m'), mlabel ORDER BY MIN(payment_date) DESC"
)->fetchAll();

$pageTitle = 'Fees & Payments';
$pageSubtitle = 'Verify student payments and review monthly revenue';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <div class="d-flex justify-content-end mb-3">
        <a href="<?= e(url('reports/export-payments.php')) ?>" class="btn btn-sm btn-sn-outline"><i class="bi bi-download me-1"></i>Export Payments CSV</a>
      </div>

      <div class="sn-card mb-4">
        <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Payment Transactions</h2></div>
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Receipt</th><th>Student</th><th>Type / Method</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td class="small"><strong><?= e($p['receipt_no']) ?></strong><div class="text-muted"><?= date('d M Y', strtotime($p['payment_date'])) ?></div></td>
                  <td class="small"><strong><?= e($p['name']) ?></strong><div class="text-muted"><?= e($p['register_no'] ?? '') ?></div></td>
                  <td class="small"><?= e($p['fee_type']) ?> • <?= e($p['payment_method']) ?><div class="text-muted" style="font-size:0.72rem;">Ref: <?= e($p['transaction_ref'] ?? '—') ?></div></td>
                  <td class="small fw-bold"><?= formatMoney((float)$p['amount']) ?></td>
                  <td><span class="<?= statusBadgeClass($p['status']) ?>"><?= e($p['status']) ?></span></td>
                  <td class="d-flex gap-1 align-items-center">
                    <a href="<?= e(url('student/receipt.php?receipt_no=' . urlencode($p['receipt_no']))) ?>" class="btn btn-sm btn-sn-outline py-1 px-2" title="Receipt"><i class="bi bi-printer"></i></a>
                    <?php if ($p['status'] === 'Pending Verification'): ?>
                      <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="payment_id" value="<?= (int)$p['payment_id'] ?>">
                        <button type="submit" name="action" value="Success" class="btn btn-sm btn-sn-primary py-1">Verify</button>
                        <button type="submit" name="action" value="Failed" class="btn btn-sm btn-sn-outline text-danger py-1">Reject</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="sn-card">
        <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Monthly Collection Summary</h2></div>
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Month</th><th>Verified Payments</th><th class="text-end">Total Collected</th></tr></thead>
            <tbody>
              <?php foreach ($monthly as $m): ?>
                <tr>
                  <td class="small fw-semibold"><?= e($m['mlabel']) ?></td>
                  <td class="small"><?= (int)$m['tx_count'] ?></td>
                  <td class="small fw-bold text-end" style="color:var(--sn-primary);"><?= formatMoney((float)$m['total']) ?></td>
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
