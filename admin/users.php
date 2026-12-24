<?php
/**
 * Admin: Staff Account Management (Admins & Wardens)
 */
require_once __DIR__ . '/../includes/auth.php';
$currentUser = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name  = cleanText($_POST['name'] ?? '', 100);
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $role  = in_array($_POST['role'] ?? '', ['warden', 'admin'], true) ? $_POST['role'] : 'warden';
        $phone = trim((string)($_POST['phone'] ?? ''));
        $pw    = (string)($_POST['password'] ?? '');

        if ($name === '' || !isValidEmail($email) || !isStrongPassword($pw)) {
            setFlash('danger', 'Enter valid name, email, and strong password (8+ chars, upper, lower, number).');
        } else {
            try {
                $pdo->prepare('INSERT INTO users (name, email, password, role, phone, is_active) VALUES (?, ?, ?, ?, ?, 1)')
                    ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $phone]);
                setFlash('success', ucfirst($role) . " account created for {$name}.");
            } catch (PDOException) {
                setFlash('danger', 'An account with that email already exists.');
            }
        }
    } elseif ($action === 'toggle') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0 && $uid !== $currentUser['user_id']) {
            $pdo->prepare('UPDATE users SET is_active = IF(is_active=1,0,1) WHERE user_id = ?')->execute([$uid]);
            setFlash('success', 'Account status toggled.');
        }
    }
    redirect('admin/users.php');
}

$staff = $pdo->query("SELECT * FROM users WHERE role IN ('admin','warden') ORDER BY role, name")->fetchAll();

$pageTitle = 'Staff Accounts';
$pageSubtitle = 'Create and manage warden and administrator accounts';
require __DIR__ . '/../components/head.php';
?>
<div class="sn-shell">
  <?php require __DIR__ . '/../components/sidebar.php'; ?>
  <div class="sn-main">
    <?php require __DIR__ . '/../components/topbar.php'; ?>
    <main class="sn-content">
      <?php require __DIR__ . '/../components/flash.php'; ?>
      <div class="row g-4">
        <div class="col-lg-5">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Create Staff Account</h2></div>
            <div class="sn-card-body">
              <form method="POST" data-loading>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create">
                <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                <div class="row g-2 mb-3">
                  <div class="col-6"><label class="form-label">Role</label><select name="role" class="form-select"><option value="warden">Warden</option><option value="admin">Admin</option></select></div>
                  <div class="col-6"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control"></div>
                </div>
                <div class="mb-3"><label class="form-label">Temporary Password</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                <button type="submit" class="btn btn-sn-primary w-100">Create Account</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="sn-card">
            <div class="sn-card-header"><h2 class="h6 fw-bold mb-0">Active Staff</h2></div>
            <div class="table-responsive">
              <table class="sn-table">
                <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($staff as $st): ?>
                    <tr>
                      <td class="small"><strong><?= e($st['name']) ?></strong><div class="text-muted"><?= e($st['email']) ?></div></td>
                      <td><span class="sn-badge sn-badge-neutral"><?= e(ucfirst($st['role'])) ?></span></td>
                      <td><span class="sn-badge <?= (int)$st['is_active'] ? 'sn-badge-success' : 'sn-badge-danger' ?>"><?= (int)$st['is_active'] ? 'Active' : 'Disabled' ?></span></td>
                      <td>
                        <?php if ((int)$st['user_id'] !== $currentUser['user_id']): ?>
                          <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="user_id" value="<?= (int)$st['user_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-sn-outline py-1"><?= (int)$st['is_active'] ? 'Disable' : 'Enable' ?></button>
                          </form>
                        <?php else: ?><span class="small text-muted">You</span><?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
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
