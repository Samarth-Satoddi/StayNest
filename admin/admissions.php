<?php
/**
 * Admin: Admission Applications Review
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $admId = (int)($_POST['admission_id'] ?? 0);
    $act   = $_POST['action'] ?? '';
    if ($admId > 0 && in_array($act, ['Approved', 'Rejected'], true)) {
        $st = $pdo->prepare('SELECT user_id, application_no FROM admissions WHERE admission_id = ?');
        $st->execute([$admId]);
        $row = $st->fetch();
        if ($row) {
            $pdo->prepare('UPDATE admissions SET status=? WHERE admission_id=?')->execute([$act, $admId]);
            createNotification($pdo, (int)$row['user_id'], "Admission {$act}", "Your admission application {$row['application_no']} was {$act}.", $act === 'Approved' ? 'success' : 'danger', 'student/admission.php');
            setFlash('success', "Admission {$row['application_no']} marked as {$act}.");
        }
    }
    redirect('admin/admissions.php');
}

$rows = $pdo->query(
    "SELECT a.*, u.name, u.email FROM admissions a INNER JOIN users u ON a.user_id = u.user_id
     ORDER BY FIELD(a.status,'Pending','Approved','Rejected'), a.admission_id DESC"
)->fetchAll();

$pageTitle = 'Admissions';
$pageSubtitle = 'Review and approve academic admission applications';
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
            <thead><tr><th>App No / Student</th><th>Course &amp; Score</th><th>Course Fee</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $a): ?>
                <tr>
                  <td class="small"><strong><?= e($a['application_no']) ?></strong><div class="text-muted"><?= e($a['name']) ?></div></td>
                  <td class="small"><?= e($a['course']) ?><div class="text-muted"><?= e($a['qualifying_exam']) ?> • <?= e($a['percentage_cgpa']) ?>%</div></td>
                  <td class="small fw-bold"><?= formatMoney((float)$a['total_course_fee']) ?></td>
                  <td><span class="<?= statusBadgeClass($a['status']) ?>"><?= e($a['status']) ?></span></td>
                  <td>
                    <?php if ($a['status'] === 'Pending'): ?>
                      <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="admission_id" value="<?= (int)$a['admission_id'] ?>">
                        <button type="submit" name="action" value="Approved" class="btn btn-sm btn-sn-primary py-1">Approve</button>
                        <button type="submit" name="action" value="Rejected" class="btn btn-sm btn-sn-outline text-danger py-1">Reject</button>
                      </form>
                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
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
