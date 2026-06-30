<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_login();

$pageTitle = 'Profile & Settings';
$uid = (int) current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = input('action');

    if ($act === 'profile') {
        $name = input('full_name');
        $phone = input('phone') ?: null;
        if (mb_strlen($name) < 2) {
            flash('danger', 'Please enter your name.');
            redirect('profile.php');
        }
        Database::run('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$name, $phone, $uid]);
        // keep linked patient/doctor names in sync
        Database::run('UPDATE patients SET full_name = ?, phone = ? WHERE user_id = ?', [$name, $phone, $uid]);
        Database::run('UPDATE doctors  SET full_name = ?, phone = ? WHERE user_id = ?', [$name, $phone, $uid]);
        $_SESSION['user']['full_name'] = $name;
        log_activity('profile_update');
        flash('success', 'Profile updated.');
        redirect('profile.php');
    }

    if ($act === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $row = Database::first('SELECT password_hash FROM users WHERE id = ?', [$uid]);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('danger', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            flash('danger', 'New passwords do not match.');
        } else {
            Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_BCRYPT), $uid]);
            log_activity('password_change');
            flash('success', 'Password changed successfully.');
        }
        redirect('profile.php');
    }
}

$user = Database::first('SELECT * FROM users WHERE id = ?', [$uid]);
$role = user_role();
$linked = null;
if ($role === 'patient') {
    $linked = Database::first('SELECT * FROM patients WHERE user_id = ?', [$uid]);
} elseif ($role === 'doctor') {
    $linked = Database::first('SELECT dr.*, dep.name AS department FROM doctors dr LEFT JOIN departments dep ON dep.id = dr.department_id WHERE dr.user_id = ?', [$uid]);
}

include __DIR__ . '/partials/app_header.php';
?>
<div class="row g-4">
  <div class="col-lg-4" data-aos="fade-up">
    <div class="card-glass h-100">
      <div class="card-body text-center">
        <span class="avatar mx-auto mb-3" style="width:84px;height:84px;font-size:2rem"><?= e(strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
        <h3 class="h5 mb-1"><?= e($user['full_name']) ?></h3>
        <p class="text-muted mb-2"><?= e($user['email']) ?></p>
        <span class="role-chip role-<?= e($role) ?>"><i class="bi bi-shield-check"></i><?= e(label($role)) ?></span>
        <hr style="border-color:var(--border)">
        <div class="text-start small text-muted">
          <div class="d-flex justify-content-between mb-2"><span>Phone</span><span class="text-light"><?= e($user['phone'] ?? '—') ?></span></div>
          <div class="d-flex justify-content-between mb-2"><span>Member since</span><span class="text-light"><?= format_date($user['created_at']) ?></span></div>
          <div class="d-flex justify-content-between"><span>Last login</span><span class="text-light"><?= $user['last_login_at'] ? format_date($user['last_login_at'], 'M j, Y g:i A') : '—' ?></span></div>
        </div>
        <?php if ($linked && $role === 'patient'): ?>
          <hr style="border-color:var(--border)">
          <div class="text-start small">
            <div class="text-muted mb-2 fw-semibold">Medical record</div>
            <div class="d-flex justify-content-between mb-1"><span class="text-muted">MRN</span><span><?= e($linked['mrn']) ?></span></div>
            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Blood group</span><span><?= e($linked['blood_group'] === 'unknown' ? '—' : $linked['blood_group']) ?></span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Allergies</span><span><?= e($linked['allergies'] ?? 'None') ?></span></div>
          </div>
        <?php elseif ($linked && $role === 'doctor'): ?>
          <hr style="border-color:var(--border)">
          <div class="text-start small">
            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Department</span><span><?= e($linked['department'] ?? '—') ?></span></div>
            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Specialization</span><span><?= e($linked['specialization'] ?? '—') ?></span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Fee</span><span><?= money($linked['consultation_fee']) ?></span></div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-glass mb-4" data-aos="fade-up">
      <div class="card-header"><span><i class="bi bi-person-gear me-2"></i>Account details</span></div>
      <div class="card-body">
        <form method="post" class="row g-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="profile">
          <div class="col-md-6"><label class="form-label">Full name</label><input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required></div>
          <div class="col-md-6"><label class="form-label">Email (read-only)</label><input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled></div>
          <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>"></div>
          <div class="col-12"><button class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i>Save changes</button></div>
        </form>
      </div>
    </div>

    <div class="card-glass" data-aos="fade-up" data-aos-delay="80">
      <div class="card-header"><span><i class="bi bi-shield-lock me-2"></i>Change password</span></div>
      <div class="card-body">
        <form method="post" class="row g-3">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="password">
          <div class="col-md-4"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required></div>
          <div class="col-md-4"><label class="form-label">New password</label><input type="password" name="new_password" class="form-control" placeholder="Min. 8 chars" required></div>
          <div class="col-md-4"><label class="form-label">Confirm new</label><input type="password" name="confirm_password" class="form-control" required></div>
          <div class="col-12"><button class="btn btn-gradient"><i class="bi bi-key me-1"></i>Update password</button></div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
