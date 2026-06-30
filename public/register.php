<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle = 'Create account';
$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['full_name'] = input('full_name');
    $old['email']     = input('email');
    $old['phone']     = input('phone');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');
    $gender   = in_array(input('gender'), ['male', 'female', 'other'], true) ? input('gender') : 'male';

    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Please enter your full name.';
    }
    if (!is_email($old['email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors) {
        $exists = Database::scalar('SELECT id FROM users WHERE email = ?', [$old['email']]);
        if ($exists) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (!$errors) {
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $userId = Database::insert(
                'INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)',
                [$old['full_name'], $old['email'], $old['phone'], password_hash($password, PASSWORD_BCRYPT), 'patient']
            );
            $mrn = sprintf('MRN-%04d', (int) Database::scalar('SELECT COUNT(*) FROM patients') + 1);
            Database::run(
                'INSERT INTO patients (user_id, mrn, full_name, email, phone, gender) VALUES (?, ?, ?, ?, ?, ?)',
                [$userId, $mrn, $old['full_name'], $old['email'], $old['phone'], $gender]
            );
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Could not create your account. Please try again.';
        }

        if (!$errors) {
            $user = Database::first('SELECT * FROM users WHERE id = ?', [$userId]);
            login_user($user);
            log_activity('register');
            flash('success', 'Your account is ready. Welcome to ' . APP_NAME . '!');
            redirect('dashboard.php');
        }
    }
}

include __DIR__ . '/partials/head.php';
?>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="auth-wrap">
  <aside class="auth-aside">
    <a href="<?= url('index.php') ?>" class="brand text-white text-decoration-none d-inline-flex align-items-center gap-2">
      <span class="brand-logo"><i class="bi bi-heart-pulse-fill"></i></span>
      <span class="fw-bold fs-5"><?= e(APP_NAME) ?></span>
    </a>
    <div>
      <img src="<?= url('assets/img/icon-patients.svg') ?>" alt="" width="120" height="120" class="mb-4">
      <p class="quote">Your health record,<br><span class="gradient-text">one tap away.</span></p>
      <ul class="list-tick list-unstyled mt-3">
        <li><i class="bi bi-check-circle-fill"></i> Book appointments online</li>
        <li><i class="bi bi-check-circle-fill"></i> View prescriptions &amp; invoices</li>
        <li><i class="bi bi-check-circle-fill"></i> Secure, private &amp; encrypted</li>
      </ul>
    </div>
    <span class="text-muted small">Staff accounts are created by an administrator.</span>
  </aside>

  <main class="auth-form-wrap">
    <div class="auth-card" data-aos="fade-up">
      <h1 class="h3 fw-bold mb-1">Create your account</h1>
      <p class="text-muted mb-4">Register as a patient in under a minute.</p>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Full name</label>
          <input type="text" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" placeholder="Jane Doe" required>
        </div>
        <div class="row g-3">
          <div class="col-sm-7 mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" placeholder="jane@email.com" required>
          </div>
          <div class="col-sm-5 mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" placeholder="+1 555…">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="row g-3">
          <div class="col-sm-6 mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Min. 8 characters" required>
          </div>
          <div class="col-sm-6 mb-3">
            <label class="form-label">Confirm password</label>
            <input type="password" name="password_confirm" class="form-control" placeholder="Repeat password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-gradient w-100 btn-lg mt-2"><i class="bi bi-person-plus-fill me-2"></i>Create account</button>
      </form>

      <p class="text-center text-muted mt-4 mb-0">Already registered? <a href="<?= url('login.php') ?>">Sign in</a></p>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
