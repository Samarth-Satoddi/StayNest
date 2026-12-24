<?php
/**
 * Warden/Admin: Complaint Management & Responses
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $cid = (int)($_POST['complaint_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? 'In Progress'));
    $resp = cleanText($_POST['admin_response'] ?? '', 600);
    if ($cid > 0 && in_array($status, ['Pending', 'In Progress', 'Resolved'], true)) {
        $st = $pdo->prepare('SELECT user_id, tracking_no FROM complaints WHERE complaint_id = ?');
        $st->execute([$cid]);
        $c = $st->fetch();
        if ($c) {
            $resAt = $status === 'Resolved' ? date('Y-m-d H:i:s') : null;
            $pdo->prepare('UPDATE complaints SET status=?, admin_response=?, resolved_by=?, resolved_at=? WHERE complaint_id=?')
                ->execute([$status, $resp, $status === 'Resolved' ? $user['user_id'] : null, $resAt, $cid]);
            createNotification($pdo, (int)$c['user_id'], "Complaint {$c['tracking_no']}: {$status}", $resp ?: "Your complaint status changed to {$status}.", $status === 'Resolved' ? 'success' : 'info', 'student/complaints.php');
            setFlash('success', "Complaint {$c['tracking_no']} updated to {$status}.");
        }
    }
    redirect('warden/complaints.php');
}

$filter = trim((string)($_GET['status'] ?? ''));
$sql = 'SELECT c.*, u.name FROM complaints c INNER JOIN users u ON c.user_id = u.user_id';
$params = [];
if (in_array($filter, ['Pending', 'In Progress', 'Resolved'], true)) {
    $sql .= ' WHERE c.status = ?';
    $params[] = $filter;
}
$sql .= " ORDER BY FIELD(c.status,'Pending','In Progress','Resolved'), FIELD(c.priority,'Urgent','High','Medium','Low'), c.complaint_id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Complaint Management';
$pageSubtitle = 'Respond to student maintenance requests and track resolution';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach (['' => 'All', 'Pending' => 'Pending', 'In Progress' => 'In Progress', 'Resolved' => 'Resolved'] as $k => $lbl): ?>
          <a href="<?= e(url('warden/complaints.php' . ($k ? '?status=' . urlencode($k) : ''))) ?>" class="btn btn-sm <?= $filter === $k ? 'btn-sn-primary' : 'btn-sn-outline' ?>"><?= e($lbl) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="d-grid gap-3">
        <?php if (!$rows): ?>
          <div class="sn-card p-5 text-center text-muted small">No complaints in this view.</div>
        <?php else: foreach ($rows as $c): ?>
          <div class="sn-card p-4">
            <div class="row g-3">
              <div class="col-lg-7">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                  <span class="fw-bold small"><?= e($c['tracking_no']) ?></span>
                  <span class="sn-badge sn-badge-neutral"><?= e($c['category']) ?></span>
                  <span class="<?= statusBadgeClass($c['priority']) ?>"><?= e($c['priority']) ?></span>
                  <span class="<?= statusBadgeClass($c['status']) ?>"><?= e($c['status']) ?></span>
                </div>
                <h3 class="h6 fw-bold mb-1"><?= e($c['subject']) ?></h3>
                <div class="small text-muted mb-2">By <strong><?= e($c['name']) ?></strong> <?= $c['room_number'] ? '• Room ' . e($c['room_number']) : '' ?> &bull; <?= date('d M Y, h:i A', strtotime($c['created_at'])) ?></div>
                <p class="small mb-2"><?= e($c['description']) ?></p>
                <?php if ($c['attachment_path']): ?>
                  <a href="<?= e(url($c['attachment_path'])) ?>" target="_blank" class="small fw-semibold"><i class="bi bi-image me-1"></i>View Attachment</a>
                <?php endif; ?>
              </div>
              <div class="col-lg-5">
                <form method="POST" class="d-grid gap-2">
                  <?= csrfField() ?>
                  <input type="hidden" name="complaint_id" value="<?= (int)$c['complaint_id'] ?>">
                  <select name="status" class="form-select form-select-sm">
                    <option <?= $c['status']==='Pending'?'selected':'' ?>>Pending</option>
                    <option <?= $c['status']==='In Progress'?'selected':'' ?>>In Progress</option>
                    <option <?= $c['status']==='Resolved'?'selected':'' ?>>Resolved</option>
                  </select>
                  <textarea name="admin_response" class="form-control form-control-sm" rows="2" placeholder="Write response or resolution note..."><?= e($c['admin_response'] ?? '') ?></textarea>
                  <button type="submit" class="btn btn-sm btn-sn-primary">Update Complaint</button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
