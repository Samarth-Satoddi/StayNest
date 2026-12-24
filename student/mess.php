<?php
/**
 * Student Mess Menu — Weekly Schedule, Average Ratings & AJAX Rating Submission
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);

$menuStmt = $pdo->query(
    "SELECT m.*,
            ROUND(AVG(r.rating), 1) AS avg_rating,
            COUNT(r.rating_id) AS rating_count
     FROM mess_menu m
     LEFT JOIN mess_ratings r ON m.menu_id = r.menu_id
     GROUP BY m.menu_id
     ORDER BY FIELD(m.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
              FIELD(m.meal_type,'Breakfast','Lunch','Snacks','Dinner')"
);
$byDay = [];
foreach ($menuStmt->fetchAll() as $row) {
    $byDay[$row['day_of_week']][] = $row;
}

$today = date('l');
$pageTitle = 'Hostel Mess Menu';
$pageSubtitle = 'Weekly dining schedule and live meal ratings';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <!-- Day Tabs -->
      <ul class="nav nav-pills gap-2 mb-4 flex-nowrap overflow-auto pb-1" role="tablist">
        <?php foreach (array_keys($byDay) as $day): ?>
          <li class="nav-item" role="presentation">
            <button class="nav-link rounded-3 fw-semibold <?= $day === $today ? 'active' : '' ?>"
                    style="<?= $day === $today ? 'background:var(--sn-primary);color:#fff;' : 'background:var(--sn-card);color:var(--sn-text);border:1px solid var(--sn-border);' ?>"
                    data-bs-toggle="tab" data-bs-target="#day-<?= e($day) ?>" type="button">
              <?= e(substr($day, 0, 3)) ?><?= $day === $today ? ' (Today)' : '' ?>
            </button>
          </li>
        <?php endforeach; ?>
      </ul>

      <div class="tab-content">
        <?php foreach ($byDay as $day => $meals): ?>
          <div class="tab-pane fade <?= $day === $today ? 'show active' : '' ?>" id="day-<?= e($day) ?>">
            <div class="row g-3">
              <?php foreach ($meals as $m): ?>
                <div class="col-md-6">
                  <div class="sn-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <div>
                        <span class="sn-badge sn-badge-success"><?= e($m['meal_type']) ?></span>
                        <div class="small text-muted mt-1"><i class="bi bi-clock me-1"></i><?= e($m['serving_time']) ?> <?= $m['calories_info'] ? '• ' . e($m['calories_info']) : '' ?></div>
                      </div>
                      <div class="text-end">
                        <div class="fw-bold small" id="avg-<?= (int)$m['menu_id'] ?>">
                          <i class="bi bi-star-fill text-warning me-1"></i><?= $m['avg_rating'] ? e($m['avg_rating']) : '—' ?>
                        </div>
                        <div class="text-muted" style="font-size:0.7rem;" id="cnt-<?= (int)$m['menu_id'] ?>"><?= (int)$m['rating_count'] ?> ratings</div>
                      </div>
                    </div>
                    <p class="mb-3 flex-grow-1"><?= e($m['menu_items']) ?></p>
                    <form class="sn-mess-rate-form border-top pt-3 d-flex flex-wrap gap-2 align-items-center" data-menu-id="<?= (int)$m['menu_id'] ?>">
                      <select name="rating" class="form-select form-select-sm" style="width:auto;" required>
                        <option value="">Rate meal</option>
                        <option value="5">5 ★</option><option value="4">4 ★</option><option value="3">3 ★</option><option value="2">2 ★</option><option value="1">1 ★</option>
                      </select>
                      <input type="text" name="feedback" class="form-control form-control-sm flex-grow-1" placeholder="Short feedback (optional)">
                      <button type="submit" class="btn btn-sm btn-sn-primary py-1">Submit</button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </main>
    <?php
    $extraScripts = <<<'HTML'
<script>
document.querySelectorAll('.sn-mess-rate-form').forEach(form => {
  form.addEventListener('submit', e => {
    e.preventDefault();
    const mid = form.dataset.menuId;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const data = new URLSearchParams({
      menu_id: mid,
      rating: form.rating.value,
      feedback: form.feedback.value,
      csrf_token: csrf
    });
    fetch((window.STAYNEST_BASE||'') + '/ajax/mess-rating.php', {
      method: 'POST',
      headers: {'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf, 'Content-Type': 'application/x-www-form-urlencoded'},
      body: data.toString()
    }).then(r => r.json()).then(res => {
      if (res.success) {
        document.getElementById('avg-' + mid).innerHTML = '<i class="bi bi-star-fill text-warning me-1"></i>' + res.avg_rating;
        document.getElementById('cnt-' + mid).textContent = res.count + ' ratings';
        window.snToast(res.message, 'success');
        form.reset();
      } else {
        window.snToast(res.message || 'Could not save rating.', 'danger');
      }
    });
  });
});
</script>
HTML;
    require __DIR__ . '/../components/footer_app.php';
    ?>
  </div>
</div>
