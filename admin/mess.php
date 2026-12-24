<?php
/**
 * Admin: Weekly Mess Menu Management & Student Ratings Overview
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $menuId = (int)($_POST['menu_id'] ?? 0);
    $items  = cleanText($_POST['menu_items'] ?? '', 255);
    $time   = cleanText($_POST['serving_time'] ?? '', 40);
    $cal    = cleanText($_POST['calories_info'] ?? '', 50);

    if ($menuId > 0 && $items !== '') {
        $pdo->prepare('UPDATE mess_menu SET menu_items=?, serving_time=?, calories_info=? WHERE menu_id=?')
            ->execute([$items, $time, $cal, $menuId]);
        setFlash('success', 'Mess menu updated successfully.');
    }
    redirect('admin/mess.php');
}

$menu = $pdo->query(
    "SELECT m.*, ROUND(AVG(r.rating), 1) AS avg_rating, COUNT(r.rating_id) AS rating_cnt
     FROM mess_menu m LEFT JOIN mess_ratings r ON m.menu_id = r.menu_id
     GROUP BY m.menu_id
     ORDER BY FIELD(m.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
              FIELD(m.meal_type,'Breakfast','Lunch','Snacks','Dinner')"
)->fetchAll();

$pageTitle = 'Mess Menu Management';
$pageSubtitle = 'Update daily dishes, serving timings & inspect student ratings';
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
            <thead><tr><th>Day / Meal</th><th>Menu Items</th><th>Timing &amp; Calories</th><th>Avg Rating</th><th>Save</th></tr></thead>
            <tbody>
              <?php foreach ($menu as $m): ?>
                <tr>
                  <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="menu_id" value="<?= (int)$m['menu_id'] ?>">
                    <td class="small"><strong><?= e($m['day_of_week']) ?></strong><div class="text-muted"><?= e($m['meal_type']) ?></div></td>
                    <td style="min-width:260px;"><input type="text" name="menu_items" class="form-control form-control-sm" value="<?= e($m['menu_items']) ?>" required></td>
                    <td style="min-width:170px;">
                      <input type="text" name="serving_time" class="form-control form-control-sm mb-1" value="<?= e($m['serving_time']) ?>" required>
                      <input type="text" name="calories_info" class="form-control form-control-sm" value="<?= e($m['calories_info'] ?? '') ?>" placeholder="~500 kcal">
                    </td>
                    <td class="small fw-bold"><i class="bi bi-star-fill text-warning me-1"></i><?= $m['avg_rating'] ?: '—' ?><div class="text-muted fw-normal" style="font-size:0.72rem;"><?= (int)$m['rating_cnt'] ?> ratings</div></td>
                    <td><button type="submit" class="btn btn-sm btn-sn-primary py-1">Update</button></td>
                  </form>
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
