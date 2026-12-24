<?php
/**
 * Lost & Found Board (Report Lost/Found Items w/ Image, Search, Filter, Submit Claims)
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $action = $_POST['action'] ?? 'report';

    if ($action === 'claim') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $proof = cleanText($_POST['proof_details'] ?? '', 500);
        if ($itemId > 0 && mb_strlen($proof) >= 5) {
            try {
                $pdo->prepare('INSERT INTO lost_found_claims (item_id, claimant_user_id, proof_details, status) VALUES (?, ?, ?, ?)')
                    ->execute([$itemId, $userId, $proof, 'Pending']);
                $pdo->prepare("UPDATE lost_found_items SET status = 'Claim Pending' WHERE item_id = ? AND status = 'Open'")
                    ->execute([$itemId]);
                notifyRole($pdo, 'admin', 'New Lost & Found Claim', "{$user['name']} submitted a claim request.", 'info', 'admin/lost-found.php');
                setFlash('success', 'Claim request submitted! Admin/Warden will verify ownership.');
            } catch (PDOException) {
                setFlash('warning', 'You have already submitted a claim for this item.');
            }
        }
        redirect('student/lost-found.php');
    }

    $type     = in_array($_POST['item_type'] ?? '', ['Lost', 'Found'], true) ? $_POST['item_type'] : 'Lost';
    $title    = cleanText($_POST['title'] ?? '', 120);
    $category = cleanText($_POST['category'] ?? 'Personal', 50);
    $location = cleanText($_POST['location'] ?? '', 150);
    $date     = isValidDate($_POST['item_date'] ?? '') ? $_POST['item_date'] : date('Y-m-d');
    $desc     = cleanText($_POST['description'] ?? '', 600);

    if ($title === '' || $location === '' || $desc === '') {
        setFlash('danger', 'Please fill in all required item details.');
        redirect('student/lost-found.php');
    }

    $up = handleImageUpload('image', 'lost_found');
    if (!$up['ok']) {
        setFlash('danger', $up['error']);
        redirect('student/lost-found.php');
    }

    $ref = generateReferenceNo('LF');
    $pdo->prepare(
        'INSERT INTO lost_found_items (item_ref_no, reported_by, item_type, title, category, description, location, item_date, image_path, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$ref, $userId, $type, $title, $category, $desc, $location, $date, $up['path'], 'Open']);

    setFlash('success', "{$type} item reported ({$ref}).");
    redirect('student/lost-found.php');
}

$filterType = trim((string)($_GET['type'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT lf.*, u.name AS reporter_name FROM lost_found_items lf INNER JOIN users u ON lf.reported_by = u.user_id WHERE 1=1';
$params = [];
if (in_array($filterType, ['Lost', 'Found'], true)) {
    $sql .= ' AND lf.item_type = ?';
    $params[] = $filterType;
}
if ($search !== '') {
    $sql .= ' AND (lf.title LIKE ? OR lf.location LIKE ? OR lf.description LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY lf.item_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'Lost & Found';
$pageSubtitle = 'Report misplaced items and submit ownership claims';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <div class="sn-card p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search items or location..." value="<?= e($search) ?>" style="width:220px;">
            <select name="type" class="form-select form-select-sm" style="width:auto;">
              <option value="">All Items</option>
              <option value="Lost" <?= $filterType === 'Lost' ? 'selected' : '' ?>>Lost</option>
              <option value="Found" <?= $filterType === 'Found' ? 'selected' : '' ?>>Found</option>
            </select>
            <button type="submit" class="btn btn-sm btn-sn-outline">Filter</button>
          </form>
          <button type="button" class="btn btn-sm btn-sn-primary" data-bs-toggle="modal" data-bs-target="#reportItemModal">
            <i class="bi bi-plus-lg me-1"></i>Report Lost / Found
          </button>
        </div>
      </div>

      <div class="row g-3">
        <?php if (!$items): ?>
          <div class="col-12"><div class="sn-card p-5 text-center text-muted">No lost or found items match your search.</div></div>
        <?php else: foreach ($items as $it): ?>
          <div class="col-md-6 col-xl-4">
            <div class="sn-card h-100 overflow-hidden d-flex flex-column">
              <?php if ($it['image_path']): ?>
                <img src="<?= e(url($it['image_path'])) ?>" alt="" style="height:170px;width:100%;object-fit:cover;">
              <?php else: ?>
                <div class="d-flex align-items-center justify-content-center" style="height:110px;background:var(--sn-surface-alt);">
                  <i class="bi bi-box-seam fs-1 text-muted"></i>
                </div>
              <?php endif; ?>
              <div class="p-3 flex-grow-1 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="<?= statusBadgeClass($it['item_type']) ?>"><?= e($it['item_type']) ?></span>
                  <span class="<?= statusBadgeClass($it['status']) ?>"><?= e($it['status']) ?></span>
                </div>
                <h3 class="h6 fw-bold mb-1"><?= e($it['title']) ?></h3>
                <div class="small text-muted mb-2"><i class="bi bi-geo-alt me-1"></i><?= e($it['location']) ?> &bull; <?= date('d M Y', strtotime($it['item_date'])) ?></div>
                <p class="small text-muted mb-3 flex-grow-1"><?= e($it['description']) ?></p>
                <?php if ($it['status'] !== 'Returned' && (int)$it['reported_by'] !== $userId): ?>
                  <form method="POST" class="border-top pt-2 d-flex gap-2">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="claim">
                    <input type="hidden" name="item_id" value="<?= (int)$it['item_id'] ?>">
                    <input type="text" name="proof_details" class="form-control form-control-sm" placeholder="Describe proof of ownership..." required>
                    <button type="submit" class="btn btn-sm btn-sn-primary py-1">Claim</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </main>

    <!-- Report Item Modal -->
    <div class="modal fade" id="reportItemModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content" style="border-radius:18px;">
          <form method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="report">
            <div class="modal-header"><h5 class="modal-title fw-bold">Report Lost or Found Item</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body d-grid gap-3">
              <div class="row g-2">
                <div class="col-6"><label class="form-label">Type</label><select name="item_type" class="form-select"><option>Lost</option><option>Found</option></select></div>
                <div class="col-6"><label class="form-label">Category</label><select name="category" class="form-select"><option>Electronics</option><option>Personal</option><option>ID / Cards</option><option>Books</option><option>Keys</option><option>Other</option></select></div>
              </div>
              <div><label class="form-label">Item Title</label><input type="text" name="title" class="form-control" required></div>
              <div class="row g-2">
                <div class="col-7"><label class="form-label">Location</label><input type="text" name="location" class="form-control" required></div>
                <div class="col-5"><label class="form-label">Date</label><input type="date" name="item_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
              </div>
              <div><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2" required></textarea></div>
              <div><label class="form-label">Photo (Optional)</label><input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sn-outline" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sn-primary">Submit Report</button></div>
          </form>
        </div>
      </div>
    </div>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
