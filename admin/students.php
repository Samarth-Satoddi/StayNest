<?php
/**
 * Admin: Students Management (Search, Filter, Sort, Pagination)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$q = trim((string)($_GET['q'] ?? ''));
$sort = in_array($_GET['sort'] ?? '', ['name', 'created_at', 'register_no'], true) ? $_GET['sort'] : 'created_at';
$dir = (($_GET['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = "WHERE u.role = 'student'";
$params = [];
if ($q !== '') {
    $where .= " AND (u.name LIKE ? OR u.email LIKE ? OR sp.register_no LIKE ? OR sp.course LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$cntSt = $pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN student_profiles sp ON u.user_id=sp.user_id {$where}");
$cntSt->execute($params);
$totalRows = (int)$cntSt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$orderCol = match ($sort) {
    'name'        => 'u.name',
    'register_no' => 'sp.register_no',
    default       => 'u.created_at',
};

$sql = "SELECT u.user_id, u.name, u.email, u.phone, u.is_active, u.created_at,
               sp.register_no, sp.course, sp.checkin_status, hr.room_number
        FROM users u
        LEFT JOIN student_profiles sp ON u.user_id = sp.user_id
        LEFT JOIN hostel_applications ha ON u.user_id = ha.user_id AND ha.status='Approved'
        LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
        {$where}
        ORDER BY {$orderCol} {$dir}
        LIMIT {$perPage} OFFSET {$offset}";
$st = $pdo->prepare($sql);
$st->execute($params);
$students = $st->fetchAll();

$pageTitle = 'Students Directory';
$pageSubtitle = "Showing {$totalRows} registered student accounts";
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <div class="sn-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="GET" class="d-flex flex-wrap gap-2">
          <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, reg no..." value="<?= e($q) ?>" style="width:240px;">
          <select name="sort" class="form-select form-select-sm" style="width:auto;">
            <option value="created_at" <?= $sort==='created_at'?'selected':'' ?>>Sort: Newest</option>
            <option value="name" <?= $sort==='name'?'selected':'' ?>>Sort: Name</option>
            <option value="register_no" <?= $sort==='register_no'?'selected':'' ?>>Sort: Reg No</option>
          </select>
          <select name="dir" class="form-select form-select-sm" style="width:auto;">
            <option value="desc" <?= $dir==='DESC'?'selected':'' ?>>Desc</option>
            <option value="asc" <?= $dir==='ASC'?'selected':'' ?>>Asc</option>
          </select>
          <button type="submit" class="btn btn-sm btn-sn-primary">Apply</button>
        </form>
        <a href="<?= e(url('reports/export-students.php')) ?>" class="btn btn-sm btn-sn-outline"><i class="bi bi-download me-1"></i>Export CSV</a>
      </div>

      <div class="sn-card">
        <div class="table-responsive">
          <table class="sn-table">
            <thead><tr><th>Student</th><th>Reg No</th><th>Course</th><th>Room</th><th>Check-In</th><th>Joined</th></tr></thead>
            <tbody>
              <?php if (!$students): ?>
                <tr><td colspan="6" class="text-center text-muted small py-4">No students found.</td></tr>
              <?php else: foreach ($students as $s): ?>
                <tr>
                  <td class="small"><strong><?= e($s['name']) ?></strong><div class="text-muted"><?= e($s['email']) ?></div></td>
                  <td class="small fw-semibold"><?= e($s['register_no'] ?? '—') ?></td>
                  <td class="small"><?= e($s['course'] ?: '—') ?></td>
                  <td class="small"><?= e($s['room_number'] ?: 'Unassigned') ?></td>
                  <td><span class="<?= statusBadgeClass($s['checkin_status'] ?? 'Not Checked In') ?>"><?= e($s['checkin_status'] ?? 'Not Checked In') ?></span></td>
                  <td class="small text-muted"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($totalPages > 1): ?>
          <div class="p-3 border-top d-flex justify-content-between align-items-center">
            <span class="small text-muted">Page <?= $page ?> of <?= $totalPages ?></span>
            <div class="d-flex gap-1">
              <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?q=<?= urlencode($q) ?>&sort=<?= e($sort) ?>&dir=<?= strtolower($dir) ?>&page=<?= $i ?>" class="btn btn-sm <?= $i === $page ? 'btn-sn-primary' : 'btn-sn-outline' ?> py-1 px-2"><?= $i ?></a>
              <?php endfor; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
