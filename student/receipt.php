<?php
/**
 * Printable Fee Payment Receipt
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireLogin();
$receiptNo = trim((string)($_GET['receipt_no'] ?? ''));

if ($user['role'] === 'student') {
    $stmt = $pdo->prepare(
        'SELECT fp.*, u.name, u.email, sp.register_no, sp.course
         FROM fee_payments fp
         INNER JOIN users u ON fp.user_id = u.user_id
         LEFT JOIN student_profiles sp ON fp.user_id = sp.user_id
         WHERE fp.receipt_no = ? AND fp.user_id = ? LIMIT 1'
    );
    $stmt->execute([$receiptNo, $user['user_id']]);
} else {
    $stmt = $pdo->prepare(
        'SELECT fp.*, u.name, u.email, sp.register_no, sp.course
         FROM fee_payments fp
         INNER JOIN users u ON fp.user_id = u.user_id
         LEFT JOIN student_profiles sp ON fp.user_id = sp.user_id
         WHERE fp.receipt_no = ? LIMIT 1'
    );
    $stmt->execute([$receiptNo]);
}
$p = $stmt->fetch();
if (!$p) {
    setFlash('danger', 'Receipt not found or access denied.');
    redirect($user['role'] === 'student' ? 'student/fees.php' : 'admin/fees.php');
}

$pageTitle = 'Receipt ' . $p['receipt_no'];
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <div class="sn-card p-4 p-md-5 mx-auto" style="max-width:740px;">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-4 border-bottom mb-4">
          <div class="d-flex align-items-center gap-3">
            <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="46" height="46">
            <div>
              <h2 class="h4 fw-bold mb-0">StayNest</h2>
              <div class="small text-muted">Smart Hostel &amp; Student Management System</div>
            </div>
          </div>
          <div class="text-md-end">
            <div class="small text-muted">PAYMENT RECEIPT</div>
            <div class="fw-bold fs-5" style="color:var(--sn-primary);"><?= e($p['receipt_no']) ?></div>
            <span class="<?= statusBadgeClass($p['status']) ?> mt-1"><?= e($p['status']) ?></span>
          </div>
        </div>

        <div class="row g-3 small mb-4">
          <div class="col-sm-6">
            <div class="text-muted">Student Name</div>
            <div class="fw-bold fs-6"><?= e($p['name']) ?></div>
            <div class="text-muted"><?= e($p['register_no'] ?? '') ?> &bull; <?= e($p['email']) ?></div>
            <div><?= e($p['course'] ?? '') ?></div>
          </div>
          <div class="col-sm-6 text-sm-end">
            <div class="text-muted">Payment Date</div>
            <div class="fw-bold"><?= date('d M Y, h:i A', strtotime($p['payment_date'])) ?></div>
            <div class="text-muted mt-2">Method / Ref</div>
            <div class="fw-semibold"><?= e($p['payment_method']) ?> &bull; <?= e($p['transaction_ref'] ?? 'N/A') ?></div>
          </div>
        </div>

        <div class="table-responsive mb-4">
          <table class="sn-table border rounded-3 overflow-hidden">
            <thead><tr><th>Description</th><th class="text-end">Amount (INR)</th></tr></thead>
            <tbody>
              <tr>
                <td><?= e($p['fee_type']) ?> Fee Payment</td>
                <td class="text-end fw-bold"><?= formatMoney((float)$p['amount']) ?></td>
              </tr>
              <tr class="table-light">
                <td class="fw-bold">Total Recorded</td>
                <td class="text-end fw-bold fs-5" style="color:var(--sn-primary);"><?= formatMoney((float)$p['amount']) ?></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="p-3 rounded-4 border small text-muted mb-4" style="background:var(--sn-bg);">
          <strong>Note:</strong> <?= e($p['notes'] ?: 'This is a computer-generated simulated payment receipt for local academic demonstration.') ?>
        </div>

        <div class="d-flex justify-content-between gap-2 no-print">
          <a href="<?= e(url($user['role'] === 'student' ? 'student/fees.php' : 'admin/fees.php')) ?>" class="btn btn-sn-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
          <button type="button" onclick="window.print()" class="btn btn-sn-primary"><i class="bi bi-printer me-1"></i>Print Receipt</button>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
