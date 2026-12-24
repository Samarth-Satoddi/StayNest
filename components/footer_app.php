<?php
/**
 * App Shell Footer + Confirmation Modal + Toast Container + Scripts
 */
?>
<footer class="px-4 py-3 border-top small text-muted d-flex flex-wrap justify-content-between gap-2 no-print" style="border-color:var(--sn-border)!important;background:var(--sn-card);">
  <span>&copy; <?= date('Y') ?> <strong>StayNest</strong> — Smart Hostel &amp; Student Management System</span>
  <span>v<?= e(APP_VERSION) ?> &bull; Core PHP + MySQL</span>
</footer>

<!-- Reusable Confirmation Modal -->
<div class="modal fade" id="snConfirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:18px;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="snConfirmTitle">Please Confirm</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body py-3">
        <p class="text-muted mb-0" id="snConfirmMessage">Are you sure you want to continue?</p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-sn-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-sn-primary" id="snConfirmBtn">Confirm</button>
      </div>
    </div>
  </div>
</div>

<div id="snToastContainer" class="sn-toast-container"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/staynest.js')) ?>"></script>
<?php if (!empty($loadCharts)): ?>
<script src="<?= e(asset('js/charts.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
