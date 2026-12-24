<?php
/**
 * Warden/Admin: Visitor Management (Register, Approve, Check Out)
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $action = $_POST['action'] ?? 'create';
    if ($action === 'status') {
        $vid = (int)($_POST['visitor_id'] ?? 0);
        $st  = $_POST['approval_status'] ?? '';
        if ($vid > 0 && in_array($st, ['Approved', 'Rejected', 'Checked Out'], true)) {
            if ($st === 'Checked Out') {
                $pdo->prepare("UPDATE visitors SET approval_status='Checked Out', exit_time=NOW(), approved_by=? WHERE visitor_id=?")->execute([$user['user_id'], $vid]);
            } else {
                $pdo->prepare("UPDATE visitors SET approval_status=?, approved_by=? WHERE visitor_id=?")->execute([$st, $user['user_id'], $vid]);
            }
            setFlash('success', "Visitor status updated to {$st}.");
        }
        redirect('warden/visitors.php');
    }

    $vName = cleanText($_POST['visitor_name'] ?? '', 100);
    $vPhone = trim((string)($_POST['visitor_phone'] ?? ''));
    $idProof = cleanText($_POST['id_proof_type'] ?? 'Government ID', 40);
    $sid = (int)($_POST['student_user_id'] ?? 0);
    $rel = cleanText($_POST['relationship'] ?? '', 50);
    $purpose = cleanText($_POST['purpose'] ?? '', 255);

    if ($vName === '' || !isValidMobile($vPhone) || $sid <= 0 || $rel === '') {
        setFlash('danger', 'Please enter valid visitor details, phone, relationship, and student.');
        redirect('warden/visitors.php');
    }

    $pdo->prepare(
        'INSERT INTO visitors (visitor_name, visitor_phone, id_proof_type, student_user_id, relationship, purpose, entry_time, approval_status, approved_by)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?)'
    )->execute([$vName, $vPhone, $idProof, $sid, $rel, $purpose, 'Approved', $user['user_id']]);

    createNotification($pdo, $sid, 'Visitor Registered', "{$vName} ({$rel}) checked in at the hostel gate.", 'info', null);
    setFlash('success', "Visitor {$vName} logged and approved.");
    redirect('warden/visitors.php');
}

$students = $pdo->query("SELECT user_id, name FROM users WHERE role='student' ORDER BY name ASC")->fetchAll();
$visitors = $pdo->query(
    "SELECT v.*, u.name AS student_name
     FROM visitors v INNER JOIN users u ON v.student_user_id = u.user_id
     ORDER BY v.visitor_id DESC"
)->fetchAll();

$pageTitle = 'Visitor Management';
$pageSubtitle = 'Restricted log of campus visitors, approvals & exit times';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="row g-4">
        <div class="col-lg-4">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Register Visitor</h2></div>
            <div class="sn-card-body">
              <form method="POST" data-loading>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create">
                <div class="mb-3"><label class="form-label">Visitor Name</label><input type="text" name="visitor_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Phone</label><input type="tel" name="visitor_phone" class="form-control" pattern="[6-9][0-9]{9}" required></div>
                <div class="mb-3"><label class="form-label">Student Visiting</label><select name="student_user_id" class="form-select" required><option value="">Select student...</option><?php foreach ($students as $s): ?><option value="<?= (int)$s['user_id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                <div class="row g-2 mb-3">
                  <div class="col-6"><label class="form-label">Relationship</label><input type="text" name="relationship" class="form-control" placeholder="Father / Mother" required></div>
                  <div class="col-6"><label class="form-label">ID Proof</label><select name="id_proof_type" class="form-select"><option>Aadhaar Card</option><option>Driving License</option><option>Passport</option><option>College ID</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label">Purpose</label><input type="text" name="purpose" class="form-control"></div>
                <button type="submit" class="btn btn-sn-primary w-100">Log &amp; Approve Entry</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Visitor History</h2></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Visitor</th><th>Visiting</th><th>Entry / Exit</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                  <?php if (!$visitors): ?>
                    <tr><td colspan="5" class="text-center text-muted small py-4">No visitors logged yet.</td></tr>
                  <?php else: foreach ($visitors as $v): ?>
                    <tr>
                      <td class="small"><strong><?= e($v['visitor_name']) ?></strong><div class="text-muted"><?= e($v['visitor_phone']) ?> • <?= e($v['relationship']) ?></div></td>
                      <td class="small"><?= e($v['student_name']) ?></td>
                      <td class="small"><?= date('d M, h:i A', strtotime($v['entry_time'])) ?><div class="text-muted"><?= $v['exit_time'] ? 'Out: ' . date('h:i A', strtotime($v['exit_time'])) : 'Inside' ?></div></td>
                      <td><span class="<?= statusBadgeClass($v['approval_status']) ?>"><?= e($v['approval_status']) ?></span></td>
                      <td>
                        <form method="POST" class="d-inline">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="status">
                          <input type="hidden" name="visitor_id" value="<?= (int)$v['visitor_id'] ?>">
                          <?php if ($v['approval_status'] === 'Pending'): ?>
                            <button type="submit" name="approval_status" value="Approved" class="btn btn-sm btn-sn-primary py-1">Approve</button>
                            <button type="submit" name="approval_status" value="Rejected" class="btn btn-sm btn-sn-outline text-danger py-1">Reject</button>
                          <?php elseif ($v['approval_status'] === 'Approved' && !$v['exit_time']): ?>
                            <button type="submit" name="approval_status" value="Checked Out" class="btn btn-sm btn-sn-outline py-1">Check Out</button>
                          <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                        </form>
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
