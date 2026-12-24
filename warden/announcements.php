<?php
/**
 * Warden/Admin: Hostel Announcements
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM announcements WHERE announcement_id = ?')->execute([(int)($_POST['announcement_id'] ?? 0)]);
        setFlash('success', 'Announcement deleted.');
        redirect($user['role'] === 'admin' ? 'admin/announcements.php' : 'warden/announcements.php');
    }
    $title = cleanText($_POST['title'] ?? '', 150);
    $content = cleanText($_POST['content'] ?? '', 1000);
    $cat = in_array($_POST['category'] ?? '', ['General','Urgent','Maintenance','Event','Mess'], true) ? $_POST['category'] : 'General';
    $aud = in_array($_POST['audience'] ?? '', ['All','Students','Wardens'], true) ? $_POST['audience'] : 'All';
    $pin = !empty($_POST['is_pinned']) ? 1 : 0;

    if ($title !== '' && $content !== '') {
        $pdo->prepare('INSERT INTO announcements (title, content, category, audience, created_by, is_pinned) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$title, $content, $cat, $aud, $user['user_id'], $pin]);
        if ($aud !== 'Wardens') {
            notifyRole($pdo, 'student', "Announcement: {$title}", mb_substr($content, 0, 120), $cat === 'Urgent' ? 'warning' : 'info', 'student/dashboard.php');
        }
        setFlash('success', 'Announcement published!');
    }
    redirect($user['role'] === 'admin' ? 'admin/announcements.php' : 'warden/announcements.php');
}

$list = $pdo->query('SELECT a.*, u.name AS author FROM announcements a INNER JOIN users u ON a.created_by = u.user_id ORDER BY a.is_pinned DESC, a.announcement_id DESC')->fetchAll();

$pageTitle = 'Hostel Announcements';
$pageSubtitle = 'Publish notices to students and staff';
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
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Publish Announcement</h2></div>
            <div class="sn-card-body">
              <form method="POST" data-loading>
                <?= csrfField() ?>
                <div class="mb-3"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required maxlength="150"></div>
                <div class="row g-2 mb-3">
                  <div class="col-6"><label class="form-label">Category</label><select name="category" class="form-select"><option>General</option><option>Urgent</option><option>Maintenance</option><option>Event</option><option>Mess</option></select></div>
                  <div class="col-6"><label class="form-label">Audience</label><select name="audience" class="form-select"><option>All</option><option>Students</option><option>Wardens</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label">Message</label><textarea name="content" class="form-control" rows="4" required></textarea></div>
                <div class="form-check mb-3"><input type="checkbox" name="is_pinned" id="isPinned" class="form-check-input"><label class="form-check-label small" for="isPinned">Pin to top of dashboard</label></div>
                <button type="submit" class="btn btn-sn-primary w-100">Publish Notice</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-7 d-grid gap-3 align-content-start">
          <?php foreach ($list as $a): ?>
            <div class="sn-card p-4">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                  <span class="sn-badge sn-badge-neutral"><?= e($a['category']) ?></span>
                  <span class="sn-badge sn-badge-info ms-1"><?= e($a['audience']) ?></span>
                  <?php if ($a['is_pinned']): ?><span class="sn-badge sn-badge-warning ms-1"><i class="bi bi-pin-angle-fill"></i> Pinned</span><?php endif; ?>
                </div>
                <form method="POST">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="announcement_id" value="<?= (int)$a['announcement_id'] ?>">
                  <button type="submit" class="btn btn-sm btn-sn-outline text-danger py-0 px-2" data-confirm="Delete this announcement?"><i class="bi bi-trash"></i></button>
                </form>
              </div>
              <h3 class="h6 fw-bold mb-1"><?= e($a['title']) ?></h3>
              <p class="small text-muted mb-1"><?= e($a['content']) ?></p>
              <div class="text-muted" style="font-size:0.74rem;">By <?= e($a['author']) ?> &bull; <?= date('d M Y', strtotime($a['created_at'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
