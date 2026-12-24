<?php
/**
 * Student Fees & Payments (Breakdown, Simulated Verification Payment, Due Reminders, History)
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $feeType = trim((string)($_POST['fee_type'] ?? 'Combined'));
    $amountRaw = trim((string)($_POST['amount'] ?? ''));
    $method = trim((string)($_POST['payment_method'] ?? 'UPI'));
    $txRef = cleanText($_POST['transaction_ref'] ?? '', 60);

    $validTypes = ['Course', 'Hostel', 'Combined'];
    $validMethods = ['UPI', 'Debit Card', 'Credit Card', 'Net Banking'];

    if (!in_array($feeType, $validTypes, true) || !in_array($method, $validMethods, true) || !is_numeric($amountRaw)) {
        setFlash('danger', 'Please provide valid fee type, amount, and payment method.');
        redirect('student/fees.php');
    }

    $amount = round((float)$amountRaw, 2);
    $fees = getStudentFeeSummary($pdo, $userId);
    if ($amount <= 0 || $amount > $fees['pending_fee'] + 0.001) {
        setFlash('danger', 'Payment amount must be positive and cannot exceed pending balance (' . formatMoney($fees['pending_fee']) . ').');
        redirect('student/fees.php');
    }

    $receiptNo = generateReferenceNo('RCP');
    $ref = $txRef !== '' ? $txRef : 'DEMO-' . strtoupper(bin2hex(random_bytes(4)));

    // Demo academic note: saved as 'Pending Verification' if user chooses manual verification, or simulated 'Success'
    $pdo->prepare(
        'INSERT INTO fee_payments (user_id, receipt_no, fee_type, amount, payment_method, transaction_ref, due_date, status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $userId, $receiptNo, $feeType, $amount, $method, $ref,
        $fees['next_due'], 'Pending Verification',
        'Simulated academic payment awaiting admin verification (no real money charged).'
    ]);

    logActivity($pdo, $userId, 'Fee Payment Submitted', "Receipt {$receiptNo} for " . formatMoney($amount) . " (Pending Verification)");
    notifyRole($pdo, 'admin', 'Payment Pending Verification', "{$user['name']} submitted {$receiptNo} for " . formatMoney($amount) . ".", 'warning', 'admin/fees.php');
    setFlash('success', "Payment recorded (Receipt: {$receiptNo}). It is marked Pending Verification until reviewed by Admin.");
    redirect('student/receipt.php?receipt_no=' . urlencode($receiptNo));
}

$fees = getStudentFeeSummary($pdo, $userId);
$payments = $pdo->prepare('SELECT * FROM fee_payments WHERE user_id = ? ORDER BY payment_id DESC');
$payments->execute([$userId]);
$paymentRows = $payments->fetchAll();

$pageTitle = 'Fees & Receipts';
$pageSubtitle = 'Transparent breakdown of course and hostel dues';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Course Fee</div><div class="sn-stat-value"><?= formatMoney($fees['course_fee']) ?></div></div><div class="sn-stat-icon sn-icon-info"><i class="bi bi-mortarboard"></i></div></div></div>
        <div class="col-6 col-lg-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Hostel Fee</div><div class="sn-stat-value"><?= formatMoney($fees['hostel_fee']) ?></div></div><div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-building"></i></div></div></div>
        <div class="col-6 col-lg-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Verified Paid</div><div class="sn-stat-value" style="color:var(--sn-primary);"><?= formatMoney($fees['paid_fee']) ?></div></div><div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-check-circle"></i></div></div></div>
        <div class="col-6 col-lg-3"><div class="sn-stat-card"><div><div class="sn-stat-label">Pending Balance</div><div class="sn-stat-value" style="color:<?= $fees['pending_fee'] > 0 ? 'var(--sn-danger)' : 'var(--sn-primary)' ?>;"><?= formatMoney($fees['pending_fee']) ?></div><div class="sn-stat-sub"><?= $fees['next_due'] ? 'Due: ' . date('d M Y', strtotime($fees['next_due'])) : 'No dues' ?></div></div><div class="sn-stat-icon sn-icon-danger"><i class="bi bi-exclamation-circle"></i></div></div></div>
      </div>

      <div class="row g-4">
        <div class="col-lg-5">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Submit Simulated Payment</h2></div>
            <div class="sn-card-body">
              <div class="alert alert-warning rounded-4 small py-2">
                <i class="bi bi-shield-exclamation me-1"></i><strong>Demo Mode:</strong> No real financial transaction is performed. Submitted payments require admin verification before reducing your pending balance.
              </div>
              <?php if ($fees['pending_fee'] <= 0): ?>
                <div class="text-center py-4 text-success fw-semibold"><i class="bi bi-patch-check-fill fs-2 d-block mb-2"></i>All verified fees are paid in full!</div>
              <?php else: ?>
                <form method="POST" data-loading>
                  <?= csrfField() ?>
                  <div class="mb-3">
                    <label class="form-label">Fee Category</label>
                    <select name="fee_type" class="form-select" required>
                      <option>Combined</option><option>Hostel</option><option>Course</option>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Amount (INR) — Max <?= formatMoney($fees['pending_fee']) ?></label>
                    <input type="number" step="0.01" min="1" max="<?= e($fees['pending_fee']) ?>" name="amount" class="form-control" value="<?= e($fees['pending_fee']) ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-select" required>
                      <option>UPI</option><option>Net Banking</option><option>Debit Card</option><option>Credit Card</option>
                    </select>
                  </div>
                  <div class="mb-4">
                    <label class="form-label">Demo Reference / UTR (Optional)</label>
                    <input type="text" name="transaction_ref" class="form-control" placeholder="Auto-generated if blank">
                  </div>
                  <button type="submit" class="btn btn-sn-primary w-100">Submit for Verification</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Payment History &amp; Receipts</h2></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Receipt</th><th>Type / Method</th><th>Amount</th><th>Status</th><th></th></tr></thead>
                <tbody>
                  <?php if (!$paymentRows): ?>
                    <tr><td colspan="5" class="text-center text-muted small py-4">No payments recorded yet.</td></tr>
                  <?php else: foreach ($paymentRows as $p): ?>
                    <tr>
                      <td>
                        <div class="fw-bold small"><?= e($p['receipt_no']) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= date('d M Y', strtotime($p['payment_date'])) ?></div>
                      </td>
                      <td class="small"><?= e($p['fee_type']) ?> <span class="text-muted">• <?= e($p['payment_method']) ?></span></td>
                      <td class="small fw-bold"><?= formatMoney((float)$p['amount']) ?></td>
                      <td><span class="<?= statusBadgeClass($p['status']) ?>"><?= e($p['status']) ?></span></td>
                      <td><a href="<?= e(url('student/receipt.php?receipt_no=' . urlencode($p['receipt_no']))) ?>" class="btn btn-sm btn-sn-outline py-1 px-2"><i class="bi bi-printer"></i></a></td>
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
