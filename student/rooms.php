<?php
/**
 * Smart Room Availability Map (Student View)
 * Building & Floor selector, color + text labels, live bed slots via AJAX.
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['student', 'warden', 'admin']);

$blocks = $pdo->query('SELECT DISTINCT block_name FROM hostel_rooms ORDER BY block_name')->fetchAll(PDO::FETCH_COLUMN);
$floors = $pdo->query('SELECT DISTINCT floor_no FROM hostel_rooms ORDER BY floor_no')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Smart Room Availability Map';
$pageSubtitle = 'Visual building, floor, and bed-level availability';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <div class="sn-card p-3 mb-4">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Building / Wing</label>
            <select id="mapBlock" class="form-select">
              <option value="">All Wings</option>
              <?php foreach ($blocks as $b): ?><option value="<?= e($b) ?>"><?= e($b) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Floor</label>
            <select id="mapFloor" class="form-select">
              <option value="">All Floors</option>
              <?php foreach ($floors as $f): ?><option value="<?= (int)$f ?>">Floor <?= (int)$f ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Room Type</label>
            <select id="mapType" class="form-select">
              <option value="">All Types</option>
              <option>Single</option><option>Double</option><option>Shared</option>
            </select>
          </div>
          <div class="col-md-5">
            <div class="d-flex flex-wrap gap-2 justify-content-md-end">
              <span class="sn-bed-pill sn-bed-available"><i class="bi bi-check-circle-fill"></i> Available</span>
              <span class="sn-bed-pill sn-bed-occupied"><i class="bi bi-x-circle-fill"></i> Occupied</span>
              <span class="sn-bed-pill sn-bed-maintenance"><i class="bi bi-wrench-adjustable-circle-fill"></i> Maintenance</span>
            </div>
          </div>
        </div>
      </div>

      <div id="roomMapGrid" class="row g-3">
        <div class="col-12 text-center py-5 text-muted">
          <div class="spinner-border spinner-border-sm me-2"></div>Loading live room map...
        </div>
      </div>
    </main>
    <?php
    $extraScripts = <<<'HTML'
<script>
(function(){
  const grid = document.getElementById('roomMapGrid');
  function loadRooms(){
    const q = new URLSearchParams({
      block: document.getElementById('mapBlock').value,
      floor: document.getElementById('mapFloor').value,
      type: document.getElementById('mapType').value
    });
    fetch((window.STAYNEST_BASE||'') + '/ajax/rooms.php?' + q.toString(), {
      headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(res => {
      if (!res.success || !res.rooms.length) {
        grid.innerHTML = '<div class="col-12"><div class="sn-card p-5 text-center text-muted">No rooms match your filters.</div></div>';
        return;
      }
      grid.innerHTML = res.rooms.map(rm => {
        const st = rm.status.toLowerCase();
        const isMaint = rm.status === 'Maintenance';
        const usedSet = new Set((rm.occupants||[]).map(o => o.bed_number).filter(Boolean));
        let beds = '';
        for (let b = 1; b <= Number(rm.capacity); b++) {
          if (isMaint) {
            beds += `<span class="sn-bed-pill sn-bed-maintenance"><i class="bi bi-wrench"></i>Bed ${b}: Maint.</span>`;
          } else if (usedSet.has(b) || (usedSet.size === 0 && b <= Number(rm.occupied_beds))) {
            const occ = (rm.occupants||[]).find(o => o.bed_number === b);
            const lbl = occ && occ.occupant && occ.occupant !== 'Occupied' ? occ.occupant : 'Occupied';
            beds += `<span class="sn-bed-pill sn-bed-occupied" title="${lbl}"><i class="bi bi-person-fill"></i>Bed ${b}: ${lbl}</span>`;
          } else {
            beds += `<span class="sn-bed-pill sn-bed-available"><i class="bi bi-check2"></i>Bed ${b}: Free</span>`;
          }
        }
        return `<div class="col-md-6 col-xl-4">
          <div class="sn-room-tile status-${st}">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <h3 class="h5 fw-bold mb-0">${rm.room_number}</h3>
                <div class="small text-muted">${rm.block_name} &bull; Floor ${rm.floor_no}</div>
              </div>
              <span class="sn-badge ${isMaint?'sn-badge-warning':(rm.free_beds>0?'sn-badge-success':'sn-badge-danger')}">${rm.status}</span>
            </div>
            <div class="d-flex justify-content-between small mb-3">
              <span><strong>${rm.room_type}</strong> &bull; ${rm.occupied_beds}/${rm.capacity} Beds</span>
              <span class="fw-bold" style="color:var(--sn-primary);">₹${Number(rm.hostel_fee).toLocaleString('en-IN')}</span>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-3">${beds}</div>
            <div class="text-muted" style="font-size:0.75rem;"><i class="bi bi-stars me-1"></i>${rm.amenities || ''}</div>
          </div>
        </div>`;
      }).join('');
    });
  }
  ['mapBlock','mapFloor','mapType'].forEach(id => document.getElementById(id).addEventListener('change', loadRooms));
  loadRooms();
})();
</script>
HTML;
    require __DIR__ . '/../components/footer_app.php';
    ?>
  </div>
</div>
