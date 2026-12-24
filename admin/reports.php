<?php
/**
 * Admin: Reports & CSV Export Hub
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$pageTitle = 'Reports & Exports';
$pageSubtitle = 'Download live CSV reports for audits and records';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <div class="row g-4">
        <div class="col-md-4">
          <div class="sn-card p-4 h-100 d-flex flex-column">
            <div class="sn-stat-icon sn-icon-emerald mb-3"><i class="bi bi-people"></i></div>
            <h2 class="h6 fw-bold mb-1">Student Directory Report</h2>
            <p class="small text-muted flex-grow-1">Export all registered students with register numbers, courses, rooms, and check-in statuses.</p>
            <a href="<?= e(url('reports/export-students.php')) ?>" class="btn btn-sn-primary btn-sm"><i class="bi bi-download me-1"></i>Download CSV</a>
          </div>
        </div>
        <div class="col-md-4">
          <div class="sn-card p-4 h-100 d-flex flex-column">
            <div class="sn-stat-icon sn-icon-info mb-3"><i class="bi bi-cash-stack"></i></div>
            <h2 class="h6 fw-bold mb-1">Fee Payments Report</h2>
            <p class="small text-muted flex-grow-1">Download all recorded fee transactions with receipt numbers, methods, verification status, and dates.</p>
            <a href="<?= e(url('reports/export-payments.php')) ?>" class="btn btn-sn-primary btn-sm"><i class="bi bi-download me-1"></i>Download CSV</a>
          </div>
        </div>
        <div class="col-md-4">
          <div class="sn-card p-4 h-100 d-flex flex-column">
            <div class="sn-stat-icon sn-icon-amber mb-3"><i class="bi bi-clipboard2-check"></i></div>
            <h2 class="h6 fw-bold mb-1">Monthly Attendance Report</h2>
            <p class="small text-muted flex-grow-1">Choose any month to export daily roll-call records across all hostel residents.</p>
            <form method="GET" action="<?= e(url('reports/export-attendance.php')) ?>" class="d-flex gap-2">
              <input type="month" name="month" class="form-control form-control-sm" value="<?= date('Y-m') ?>" required>
              <button type="submit" class="btn btn-sn-primary btn-sm text-nowrap">CSV</button>
            </form>
          </div>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
