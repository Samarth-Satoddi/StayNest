<?php
/**
 * Full Notification Centre
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireLogin();
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    if (($_POST['action'] ?? '') === 'mark_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
        setFlash('success', 'All notifications marked as read.');
    } elseif (($_POST['action'] ?? '') === 'mark_one') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?')
            ->execute([(int)($_POST['notification_id'] ?? 0), $userId]);
    }
    redirect('student/notifications.php');
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
$stmt->execute([$userId]);
$list = $stmt->fetchAll();

$pageTitle = 'Notifications';
$pageSubtitle = 'Stay updated on approvals, fees, leaves, and complaints';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="sn-card">
        <div class="sn-card-header">
          <h2 class="h6 fw-bold mb-0">All Notifications</h2>
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="mark_all">
            <button type="submit" class="btn btn-sm btn-sn-outline">Mark All Read</button>
          </form>
        </div>
        <div class="sn-card-body p-0">
          <?php if (!$list): ?>
            <div class="p-5 text-center text-muted small">You are all caught up!</div>
          <?php else: foreach ($list as $n): ?>
            <div class="p-3 border-bottom d-flex justify-content-between align-items-start gap-3 <?= (int)$n['is_read'] === 0 ? 'sn-notif-item unread' : '' ?>" style="border-color:var(--sn-border)!important;">
              <div>
                <div class="fw-bold small"><?= e($n['title']) ?></div>
                <div class="text-muted small"><?= e($n['message']) ?></div>
                <div class="text-muted mt-1" style="font-size:0.72rem;"><?= e(timeAgo($n['created_at'])) ?></div>
              </div>
              <div class="d-flex gap-2">
                <?php if ($n['link']): ?>
                  <a href="<?= e(url($n['link'])) ?>" class="btn btn-sm btn-sn-outline py-1 px-2">Open</a>
                <?php endif; ?>
                <?php if ((int)$n['is_read'] === 0): ?>
                  <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="mark_one">
                    <input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>">
                    <button type="submit" class="btn btn-sm btn-sn-primary py-1 px-2" title="Mark read"><i class="bi bi-check2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
