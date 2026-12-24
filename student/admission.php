<?php
/**
 * Student Admission Application
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];
$courses = getCourseCatalog();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $dob      = trim((string)($_POST['dob'] ?? ''));
    $gender   = cleanText($_POST['gender'] ?? '', 20);
    $mobile   = trim((string)($_POST['mobile'] ?? ''));
    $address  = cleanText($_POST['address'] ?? '', 500);
    $exam     = cleanText($_POST['qualifying_exam'] ?? '', 100);
    $scoreRaw = trim((string)($_POST['percentage_cgpa'] ?? ''));
    $course   = trim((string)($_POST['course'] ?? ''));
    $mode     = trim((string)($_POST['study_mode'] ?? ''));

    if (!isValidDate($dob) || !isValidMobile($mobile) || $gender === '' || $address === '' || $exam === '' || !isset($courses[$course]) || !is_numeric($scoreRaw) || (float)$scoreRaw <= 0 || (float)$scoreRaw > 100) {
        setFlash('danger', 'Please complete all admission fields with valid values.');
        redirect('student/admission.php');
    }

    $appNo = generateReferenceNo('ADM');
    $fee = (float)$courses[$course];

    $pdo->prepare(
        'INSERT INTO admissions (user_id, application_no, dob, gender, mobile, address, qualifying_exam, percentage_cgpa, course, study_mode, total_course_fee, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$userId, $appNo, $dob, $gender, $mobile, $address, $exam, (float)$scoreRaw, $course, $mode ?: 'Full-Time', $fee, 'Pending']);

    $pdo->prepare('UPDATE student_profiles SET mobile = ?, address = ?, course = ?, academic_details = ? WHERE user_id = ?')
        ->execute([$mobile, $address, $course, "{$exam} - {$scoreRaw}% | {$mode}", $userId]);

    logActivity($pdo, $userId, 'Admission Submitted', "Application {$appNo} for {$course}");
    notifyRole($pdo, 'admin', 'New Admission Application', "{$user['name']} submitted {$appNo} ({$course}).", 'info', 'admin/admissions.php');
    setFlash('success', "Admission application {$appNo} submitted successfully!");
    redirect('student/admission.php');
}

$history = $pdo->prepare('SELECT * FROM admissions WHERE user_id = ? ORDER BY admission_id DESC');
$history->execute([$userId]);
$records = $history->fetchAll();

$pageTitle = 'Admission Application';
$pageSubtitle = 'Submit and track your academic admission record';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">New Admission Form</h2></div>
            <div class="sn-card-body">
              <form method="POST" data-loading>
                <?= csrfField() ?>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="dob" class="form-control" required max="<?= date('Y-m-d', strtotime('-14 years')) ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-select" required>
                      <option value="">Select...</option>
                      <option>Male</option><option>Female</option><option>Other</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Mobile Number</label>
                    <input type="tel" name="mobile" class="form-control" pattern="[6-9][0-9]{9}" placeholder="9876543210" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label">Study Mode</label>
                    <select name="study_mode" class="form-select" required>
                      <option>Full-Time</option><option>Part-Time</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <label class="form-label">Permanent Address</label>
                    <textarea name="address" class="form-control" rows="2" required></textarea>
                  </div>
                  <div class="col-md-7">
                    <label class="form-label">Qualifying Examination</label>
                    <input type="text" name="qualifying_exam" class="form-control" placeholder="e.g. CBSE Class XII" required>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label">Percentage / CGPA</label>
                    <input type="number" step="0.01" min="1" max="100" name="percentage_cgpa" class="form-control" placeholder="e.g. 88.50" required>
                  </div>
                  <div class="col-12">
                    <label class="form-label">Select Course</label>
                    <select name="course" class="form-select" required>
                      <option value="">Choose course...</option>
                      <?php foreach ($courses as $cname => $cfee): ?>
                        <option value="<?= e($cname) ?>"><?= e($cname) ?> — <?= formatMoney($cfee) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12">
                    <button type="submit" class="btn btn-sn-primary w-100">Submit Admission Application</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Application History</h2></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>App No</th><th>Course</th><th>Course Fee</th><th>Status</th></tr></thead>
                <tbody>
                  <?php if (!$records): ?>
                    <tr><td colspan="4" class="text-center text-muted small py-4">No admission applications submitted yet.</td></tr>
                  <?php else: foreach ($records as $r): ?>
                    <tr>
                      <td>
                        <div class="fw-bold small"><?= e($r['application_no']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= date('d M Y', strtotime($r['created_at'])) ?></div>
                      </td>
                      <td class="small"><?= e($r['course']) ?></td>
                      <td class="small fw-semibold"><?= formatMoney((float)$r['total_course_fee']) ?></td>
                      <td><span class="<?= statusBadgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
