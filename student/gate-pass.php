<?php
/**
 * Printable Digital Gate Pass with Unique Verification Code & Expiry Validation
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireLogin();
$leaveId = (int)($_GET['id'] ?? 0);

$sql = 'SELECT la.*, u.name, u.email, hr.room_number, hr.block_name
        FROM leave_applications la
        INNER JOIN users u ON la.user_id = u.user_id
        LEFT JOIN hostel_applications ha ON ha.user_id = la.user_id AND ha.status = "Approved"
        LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
        WHERE la.leave_id = ?';
$params = [$leaveId];
if ($user['role'] === 'student') {
    $sql .= ' AND la.user_id = ?';
    $params[] = $user['user_id'];
}
$sql .= ' LIMIT 1';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$gp = $stmt->fetch();

if (!$gp || $gp['status'] !== 'Approved' || empty($gp['gate_pass_code'])) {
    setFlash('danger', 'Valid approved gate pass not found.');
    redirect($user['role'] === 'student' ? 'student/leave.php' : 'warden/leave-requests.php');
}

$isExpired = !empty($gp['gate_pass_expires_at']) && strtotime($gp['gate_pass_expires_at']) < time();
$pageTitle = 'Gate Pass ' . $gp['gate_pass_code'];
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <div class="sn-card p-4 p-md-5 mx-auto" style="max-width:640px;">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
          <div class="d-flex align-items-center gap-2">
            <img src="<?= e(asset('images/logo.svg')) ?>" alt="StayNest" width="40" height="40">
            <div>
              <div class="fw-bold fs-5 lh-1">StayNest Digital Gate Pass</div>
              <div class="small text-muted">Hostel Exit / Return Authorization</div>
            </div>
          </div>
          <span class="sn-badge <?= $isExpired ? 'sn-badge-danger' : 'sn-badge-success' ?>">
            <?= $isExpired ? 'EXPIRED' : 'VALID PASS' ?>
          </span>
        </div>

        <div class="text-center p-4 rounded-4 border mb-4" style="background:var(--sn-bg);border-style:dashed!important;border-color:var(--sn-primary)!important;">
          <div class="small text-muted text-uppercase fw-semibold mb-1">Verification Code</div>
          <div class="display-6 fw-bold" style="letter-spacing:0.12em;color:var(--sn-primary);"><?= e($gp['gate_pass_code']) ?></div>
          <div class="small text-muted mt-2">
            Expires: <strong><?= $gp['gate_pass_expires_at'] ? date('d M Y, h:i A', strtotime($gp['gate_pass_expires_at'])) : 'N/A' ?></strong>
          </div>
        </div>

        <div class="row g-3 small mb-4">
          <div class="col-6"><div class="text-muted">Student Name</div><div class="fw-bold fs-6"><?= e($gp['name']) ?></div></div>
          <div class="col-6"><div class="text-muted">Register No</div><div class="fw-bold"><?= e($gp['register_no']) ?></div></div>
          <div class="col-6"><div class="text-muted">Room / Block</div><div class="fw-semibold"><?= e($gp['room_number'] ?: 'N/A') ?> <?= $gp['block_name'] ? '• ' . e($gp['block_name']) : '' ?></div></div>
          <div class="col-6"><div class="text-muted">Leave Type</div><div class="fw-semibold"><?= e($gp['leave_type']) ?></div></div>
          <div class="col-6"><div class="text-muted">Departure</div><div class="fw-semibold"><?= date('d M Y', strtotime($gp['start_date'])) ?></div></div>
          <div class="col-6"><div class="text-muted">Expected Return</div><div class="fw-semibold"><?= date('d M Y', strtotime($gp['end_date'])) ?></div></div>
          <div class="col-6"><div class="text-muted">Destination</div><div class="fw-semibold"><?= e($gp['destination'] ?: '—') ?></div></div>
          <div class="col-6"><div class="text-muted">Emergency Contact</div><div class="fw-semibold"><?= e($gp['emergency_phone'] ?: '—') ?></div></div>
          <div class="col-12"><div class="text-muted">Reason</div><div><?= e($gp['reason']) ?></div></div>
          <?php if ($gp['review_note']): ?>
            <div class="col-12"><div class="p-2 rounded-3 bg-light border text-dark"><strong>Warden Note:</strong> <?= e($gp['review_note']) ?></div></div>
          <?php endif; ?>
        </div>

        <div class="d-flex justify-content-between no-print">
          <a href="<?= e(url($user['role'] === 'student' ? 'student/leave.php' : 'warden/leave-requests.php')) ?>" class="btn btn-sn-outline"><i class="bi bi-arrow-left me-1"></i>Back</a>
          <button type="button" onclick="window.print()" class="btn btn-sn-primary"><i class="bi bi-printer me-1"></i>Print Gate Pass</button>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
