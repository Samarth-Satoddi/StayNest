<?php
/**
 * Student Digital Leave & Gate Pass Requests
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$profStmt = $pdo->prepare('SELECT register_no FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$registerNo = (string)($profStmt->fetchColumn() ?: 'PENDING');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $leaveType = cleanText($_POST['leave_type'] ?? '', 50);
    $startDate = trim((string)($_POST['start_date'] ?? ''));
    $endDate   = trim((string)($_POST['end_date'] ?? ''));
    $dest      = cleanText($_POST['destination'] ?? '', 150);
    $emPhone   = trim((string)($_POST['emergency_phone'] ?? ''));
    $reason    = cleanText($_POST['reason'] ?? '', 500);

    if (!isValidDate($startDate) || !isValidDate($endDate) || $endDate < $startDate || $reason === '') {
        setFlash('danger', 'Please enter valid leave dates (return date cannot precede departure date) and a reason.');
        redirect('student/leave.php');
    }

    $ref = generateReferenceNo('LVE');
    $pdo->prepare(
        'INSERT INTO leave_applications (user_id, leave_ref_no, register_no, leave_type, start_date, end_date, destination, emergency_phone, reason, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$userId, $ref, $registerNo, $leaveType, $startDate, $endDate, $dest, $emPhone, $reason, 'Pending']);

    logActivity($pdo, $userId, 'Leave Requested', "{$ref} ({$leaveType}) from {$startDate} to {$endDate}");
    notifyRole($pdo, 'warden', 'New Leave Request', "{$user['name']} requested {$leaveType} leave ({$ref}).", 'info', 'warden/leave-requests.php');
    setFlash('success', "Leave request {$ref} submitted for warden approval.");
    redirect('student/leave.php');
}

$rows = $pdo->prepare('SELECT * FROM leave_applications WHERE user_id = ? ORDER BY leave_id DESC');
$rows->execute([$userId]);
$leaves = $rows->fetchAll();

$pageTitle = 'Leave & Digital Gate Pass';
$pageSubtitle = 'Submit leave requests and print verified gate passes';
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
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Apply for Leave</h2></div>
            <div class="sn-card-body">
              <form method="POST" data-loading>
                <?= csrfField() ?>
                <div class="mb-3">
                  <label class="form-label">Leave Type</label>
                  <select name="leave_type" class="form-select" required>
                    <option>Home Visit</option><option>Medical</option><option>Academic / Event</option><option>Emergency</option><option>Day Out</option>
                  </select>
                </div>
                <div class="row g-3 mb-3">
                  <div class="col-6">
                    <label class="form-label">Departure Date</label>
                    <input type="date" name="start_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                  </div>
                  <div class="col-6">
                    <label class="form-label">Return Date</label>
                    <input type="date" name="end_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                  </div>
                </div>
                <div class="row g-3 mb-3">
                  <div class="col-md-7">
                    <label class="form-label">Destination</label>
                    <input type="text" name="destination" class="form-control" placeholder="City / Address">
                  </div>
                  <div class="col-md-5">
                    <label class="form-label">Parent / Emergency Phone</label>
                    <input type="tel" name="emergency_phone" class="form-control" placeholder="9876543210">
                  </div>
                </div>
                <div class="mb-4">
                  <label class="form-label">Reason for Leave</label>
                  <textarea name="reason" class="form-control" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-sn-primary w-100">Submit Leave Request</button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Leave History &amp; Gate Passes</h2></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Ref</th><th>Dates</th><th>Status</th><th>Gate Pass</th></tr></thead>
                <tbody>
                  <?php if (!$leaves): ?>
                    <tr><td colspan="4" class="text-center text-muted small py-4">No leave applications yet.</td></tr>
                  <?php else: foreach ($leaves as $lv): ?>
                    <tr>
                      <td>
                        <div class="fw-bold small"><?= e($lv['leave_ref_no']) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= e($lv['leave_type']) ?></div>
                      </td>
                      <td class="small"><?= date('d M', strtotime($lv['start_date'])) ?> – <?= date('d M Y', strtotime($lv['end_date'])) ?></td>
                      <td><span class="<?= statusBadgeClass($lv['status']) ?>"><?= e($lv['status']) ?></span></td>
                      <td>
                        <?php if ($lv['status'] === 'Approved' && $lv['gate_pass_code']): ?>
                          <a href="<?= e(url('student/gate-pass.php?id=' . (int)$lv['leave_id'])) ?>" class="btn btn-sm btn-sn-outline py-1 px-2">
                            <i class="bi bi-qr-code me-1"></i>Pass
                          </a>
                        <?php else: ?>
                          <span class="text-muted small">—</span>
                        <?php endif; ?>
                      </td>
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
