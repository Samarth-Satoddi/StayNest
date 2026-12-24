<?php
/**
 * Student Complaint Management (Submit w/ Image, Track ID, Feedback after Resolution)
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];
$room = getStudentAllocatedRoom($pdo, $userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'feedback') {
        $cid = (int)($_POST['complaint_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $fb = cleanText($_POST['student_feedback'] ?? '', 255);
        if ($cid > 0 && $rating >= 1 && $rating <= 5) {
            $pdo->prepare(
                "UPDATE complaints SET student_rating = ?, student_feedback = ?
                 WHERE complaint_id = ? AND user_id = ? AND status = 'Resolved'"
            )->execute([$rating, $fb, $cid, $userId]);
            setFlash('success', 'Thank you for rating the resolution!');
        }
        redirect('student/complaints.php');
    }

    $category = trim((string)($_POST['category'] ?? 'Other'));
    $priority = trim((string)($_POST['priority'] ?? 'Medium'));
    $subject  = cleanText($_POST['subject'] ?? '', 150);
    $desc     = cleanText($_POST['description'] ?? '', 1000);

    $validCats = ['Electrical', 'Water', 'Cleaning', 'Internet', 'Furniture', 'Security', 'Other'];
    $validPrio = ['Low', 'Medium', 'High', 'Urgent'];
    if (!in_array($category, $validCats, true) || !in_array($priority, $validPrio, true) || $subject === '' || $desc === '') {
        setFlash('danger', 'Please fill in all required complaint fields.');
        redirect('student/complaints.php');
    }

    $upload = handleImageUpload('attachment', 'complaints');
    if (!$upload['ok']) {
        setFlash('danger', $upload['error']);
        redirect('student/complaints.php');
    }

    $tracking = generateReferenceNo('CMP');
    $pdo->prepare(
        'INSERT INTO complaints (tracking_no, user_id, room_number, category, priority, subject, description, attachment_path, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$tracking, $userId, $room['room_number'] ?? null, $category, $priority, $subject, $desc, $upload['path'], 'Pending']);

    logActivity($pdo, $userId, 'Complaint Submitted', "{$tracking} — {$subject}");
    notifyRole($pdo, 'warden', "New {$priority} Complaint", "{$user['name']} reported: {$subject} ({$tracking}).", 'warning', 'warden/complaints.php');
    setFlash('success', "Complaint submitted! Tracking ID: {$tracking}");
    redirect('student/complaints.php');
}

$rows = $pdo->prepare('SELECT * FROM complaints WHERE user_id = ? ORDER BY complaint_id DESC');
$rows->execute([$userId]);
$complaints = $rows->fetchAll();

$pageTitle = 'Complaints & Maintenance';
$pageSubtitle = 'Report hostel issues and track resolution progress';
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
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Submit a Complaint</h2></div>
            <div class="sn-card-body">
              <form method="POST" enctype="multipart/form-data" data-loading>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create">
                <div class="row g-3 mb-3">
                  <div class="col-6">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select" required>
                      <option>Electrical</option><option>Water</option><option>Cleaning</option><option>Internet</option><option>Furniture</option><option>Security</option><option>Other</option>
                    </select>
                  </div>
                  <div class="col-6">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-select" required>
                      <option>Low</option><option selected>Medium</option><option>High</option><option>Urgent</option>
                    </select>
                  </div>
                </div>
                <div class="mb-3">
                  <label class="form-label">Subject</label>
                  <input type="text" name="subject" class="form-control" placeholder="Short summary of the issue" required maxlength="150">
                </div>
                <div class="mb-3">
                  <label class="form-label">Description</label>
                  <textarea name="description" class="form-control" rows="3" required placeholder="Describe the issue clearly..."></textarea>
                </div>
                <div class="mb-4">
                  <label class="form-label">Photo Attachment (Optional, JPG/PNG/WEBP, max 3MB)</label>
                  <input type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>
                <button type="submit" class="btn btn-sn-primary w-100">Submit Complaint</button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">My Complaint History</h2></div>
            <div class="sn-card-body d-grid gap-3">
              <?php if (!$complaints): ?>
                <div class="text-center text-muted small py-4">No complaints submitted yet.</div>
              <?php else: foreach ($complaints as $c): ?>
                <div class="p-3 rounded-4 border" style="background:var(--sn-bg);border-color:var(--sn-border)!important;">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <div>
                      <span class="fw-bold small"><?= e($c['tracking_no']) ?></span>
                      <span class="text-muted small"> &bull; <?= e($c['category']) ?></span>
                      <span class="<?= statusBadgeClass($c['priority']) ?> ms-1" style="font-size:0.68rem;"><?= e($c['priority']) ?></span>
                    </div>
                    <span class="<?= statusBadgeClass($c['status']) ?>"><?= e($c['status']) ?></span>
                  </div>
                  <div class="fw-bold mb-1"><?= e($c['subject']) ?></div>
                  <div class="small text-muted mb-2"><?= e($c['description']) ?></div>
                  <?php if ($c['attachment_path']): ?>
                    <a href="<?= e(url($c['attachment_path'])) ?>" target="_blank" class="small fw-semibold"><i class="bi bi-image me-1"></i>View Attachment</a>
                  <?php endif; ?>
                  <?php if ($c['admin_response']): ?>
                    <div class="mt-2 p-2 rounded-3 border small" style="background:var(--sn-card);">
                      <strong>Response:</strong> <?= e($c['admin_response']) ?>
                    </div>
                  <?php endif; ?>
                  <?php if ($c['status'] === 'Resolved' && !$c['student_rating']): ?>
                    <form method="POST" class="mt-2 pt-2 border-top d-flex flex-wrap gap-2 align-items-center">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="feedback">
                      <input type="hidden" name="complaint_id" value="<?= (int)$c['complaint_id'] ?>">
                      <select name="rating" class="form-select form-select-sm" style="width:auto;" required>
                        <option value="">Rate...</option>
                        <option value="5">5 ★ Great</option><option value="4">4 ★ Good</option><option value="3">3 ★ OK</option><option value="2">2 ★ Poor</option><option value="1">1 ★ Bad</option>
                      </select>
                      <input type="text" name="student_feedback" class="form-control form-control-sm flex-grow-1" placeholder="Optional feedback...">
                      <button type="submit" class="btn btn-sm btn-sn-primary py-1">Send</button>
                    </form>
                  <?php elseif ($c['student_rating']): ?>
                    <div class="small text-success mt-2"><i class="bi bi-star-fill text-warning me-1"></i>Rated <?= (int)$c['student_rating'] ?>/5 <?= $c['student_feedback'] ? '— ' . e($c['student_feedback']) : '' ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
