<?php
/**
 * Flash Alert Renderer
 */
$flash = function_exists('getFlash') ? getFlash() : null;
if ($flash):
  $iconMap = [
    'success' => 'bi-check-circle-fill',
    'danger'  => 'bi-exclamation-octagon-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'info'    => 'bi-info-circle-fill',
  ];
  $icon = $iconMap[$flash['type']] ?? 'bi-info-circle-fill';
?>
<div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show d-flex align-items-center gap-2 rounded-4 border-0 shadow-sm mb-3" role="alert">
  <i class="bi <?= e($icon) ?> fs-5"></i>
  <div class="small fw-semibold flex-grow-1"><?= e($flash['message']) ?></div>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
