<?php
/**
 * Student Profile Update, Avatar Upload & Password Change
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'password') {
        $curr = (string)($_POST['current_password'] ?? '');
        $new  = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        $uStmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
        $uStmt->execute([$userId]);
        $hash = (string)$uStmt->fetchColumn();

        if (!password_verify($curr, $hash)) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (!isStrongPassword($new) || $new !== $conf) {
            setFlash('danger', 'New password must match confirmation and be 8+ chars with upper, lower & number.');
        } else {
            $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            setFlash('success', 'Password changed successfully.');
        }
        redirect('student/profile.php');
    }

    $name     = cleanText($_POST['full_name'] ?? '', 100);
    $mobile   = trim((string)($_POST['mobile'] ?? ''));
    $emName   = cleanText($_POST['emergency_contact_name'] ?? '', 100);
    $emPhone  = trim((string)($_POST['emergency_contact_phone'] ?? ''));
    $blood    = cleanText($_POST['blood_group'] ?? '', 10);
    $address  = cleanText($_POST['address'] ?? '', 500);

    if (mb_strlen($name) < 2 || !isValidMobile($mobile)) {
        setFlash('danger', 'Please provide a valid name and 10-digit mobile number.');
        redirect('student/profile.php');
    }

    $avatarUp = handleImageUpload('avatar', 'avatars');
    if (!$avatarUp['ok']) {
        setFlash('danger', $avatarUp['error']);
        redirect('student/profile.php');
    }

    $pdo->prepare('UPDATE student_profiles SET full_name = ?, mobile = ?, emergency_contact_name = ?, emergency_contact_phone = ?, blood_group = ?, address = ? WHERE user_id = ?')
        ->execute([$name, $mobile, $emName, $emPhone, $blood, $address, $userId]);

    if ($avatarUp['path']) {
        $pdo->prepare('UPDATE users SET name = ?, phone = ?, avatar_path = ? WHERE user_id = ?')->execute([$name, $mobile, $avatarUp['path'], $userId]);
        $_SESSION['avatar_path'] = $avatarUp['path'];
    } else {
        $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE user_id = ?')->execute([$name, $mobile, $userId]);
    }
    $_SESSION['name'] = $name;

    setFlash('success', 'Profile updated successfully.');
    redirect('student/profile.php');
}

$pStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$pStmt->execute([$userId]);
$profile = $pStmt->fetch() ?: [];
$room = getStudentAllocatedRoom($pdo, $userId);

$pageTitle = 'My Profile';
$pageSubtitle = 'Personal details, emergency contacts & account security';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Personal Information</h2></div>
            <div class="sn-card-body">
              <form method="POST" enctype="multipart/form-data" data-loading>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="profile">
                <div class="d-flex align-items-center gap-3 mb-4">
                  <?php if (!empty($user['avatar_path'])): ?>
                    <img src="<?= e(url($user['avatar_path'])) ?>" alt="" class="sn-avatar sn-avatar-lg">
                  <?php else: ?>
                    <div class="sn-avatar sn-avatar-lg"><?= e(getUserInitials($user['name'])) ?></div>
                  <?php endif; ?>
                  <div>
                    <label class="form-label mb-1">Profile Photo (optional)</label>
                    <input type="file" name="avatar" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                  </div>
                </div>
                <div class="row g-3">
                  <div class="col-md-6"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" value="<?= e($profile['full_name'] ?? $user['name']) ?>" required></div>
                  <div class="col-md-6"><label class="form-label">Register Number</label><input type="text" class="form-control" value="<?= e($profile['register_no'] ?? '') ?>" disabled></div>
                  <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled></div>
                  <div class="col-md-6"><label class="form-label">Mobile</label><input type="tel" name="mobile" class="form-control" value="<?= e($profile['mobile'] ?? '') ?>" pattern="[6-9][0-9]{9}" required></div>
                  <div class="col-md-5"><label class="form-label">Emergency Contact Name</label><input type="text" name="emergency_contact_name" class="form-control" value="<?= e($profile['emergency_contact_name'] ?? '') ?>"></div>
                  <div class="col-md-4"><label class="form-label">Emergency Phone</label><input type="tel" name="emergency_contact_phone" class="form-control" value="<?= e($profile['emergency_contact_phone'] ?? '') ?>"></div>
                  <div class="col-md-3"><label class="form-label">Blood Group</label><input type="text" name="blood_group" class="form-control" value="<?= e($profile['blood_group'] ?? '') ?>" placeholder="O+"></div>
                  <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= e($profile['address'] ?? '') ?></textarea></div>
                  <div class="col-12"><button type="submit" class="btn btn-sn-primary">Save Changes</button></div>
                </div>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-5 d-grid gap-4 align-content-start">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Academic &amp; Room Summary</h2></div>
            <div class="sn-card-body small d-grid gap-2">
              <div class="d-flex justify-content-between"><span class="text-muted">Course</span><strong><?= e($profile['course'] ?: 'Not set') ?></strong></div>
              <div class="d-flex justify-content-between"><span class="text-muted">Year</span><strong><?= e($profile['academic_year'] ?? '—') ?></strong></div>
              <div class="d-flex justify-content-between"><span class="text-muted">Room</span><strong><?= $room ? e($room['room_number']) . ' (' . e($room['block_name']) . ')' : 'Not Allocated' ?></strong></div>
              <div class="d-flex justify-content-between"><span class="text-muted">Check-In Status</span><span class="<?= statusBadgeClass($profile['checkin_status'] ?? 'Not Checked In') ?>"><?= e($profile['checkin_status'] ?? 'Not Checked In') ?></span></div>
            </div>
          </div>

          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Change Password</h2></div>
            <div class="sn-card-body">
              <form method="POST" data-loading>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="password">
                <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="8"></div>
                <div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required minlength="8"></div>
                <button type="submit" class="btn btn-sn-outline w-100">Update Password</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </main>
    <?php require __DIR__ . '/../components/footer_app.php'; ?>
  </div>
</div>
