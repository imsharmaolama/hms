<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle = 'Sign in';
$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = input('email');
    $password = (string) ($_POST['password'] ?? '');

    // --- Simple brute-force throttling (5 attempts / 5 minutes) ----------
    $now = time();
    $att = $_SESSION['_login_attempts'] ?? ['count' => 0, 'first' => $now];
    if ($now - $att['first'] > 300) {
        $att = ['count' => 0, 'first' => $now];
    }

    if ($att['count'] >= 5) {
        $errors[] = 'Too many attempts. Please wait a few minutes and try again.';
    } elseif (!is_email($email) || $password === '') {
        $errors[] = 'Please enter a valid email and password.';
    } else {
        $user = attempt_login($email, $password);
        if ($user === null) {
            $att['count']++;
            $_SESSION['_login_attempts'] = $att;
            log_activity('login_failed', $email);
            $errors[] = 'Invalid credentials. Please check your email and password.';
        } else {
            unset($_SESSION['_login_attempts']);
            login_user($user);
            log_activity('login_success');
            flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('dashboard.php');
        }
    }
}

include __DIR__ . '/partials/head.php';
?>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="auth-wrap">
  <!-- Left brand panel -->
  <aside class="auth-aside">
    <a href="<?= url('index.php') ?>" class="brand text-white text-decoration-none d-inline-flex align-items-center gap-2">
      <span class="brand-logo"><i class="bi bi-heart-pulse-fill"></i></span>
      <span class="fw-bold fs-5"><?= e(APP_NAME) ?></span>
    </a>
    <div>
      <img src="<?= url('assets/img/icon-hero.svg') ?>" alt="" width="120" height="120" class="mb-4">
      <p class="quote">Care that flows.<br>Data that's <span class="gradient-text">always in sync.</span></p>
      <p class="text-muted mt-3">Sign in to manage patients, appointments, prescriptions, pharmacy and billing — all in one secure place.</p>
    </div>
    <div class="d-flex gap-4 text-muted small">
      <span><i class="bi bi-shield-lock-fill text-success me-1"></i> Encrypted</span>
      <span><i class="bi bi-people-fill text-info me-1"></i> Multi-role</span>
    </div>
  </aside>

  <!-- Right form -->
  <main class="auth-form-wrap">
    <div class="auth-card" data-aos="fade-up">
      <h1 class="h3 fw-bold mb-1">Welcome back</h1>
      <p class="text-muted mb-4">Sign in to your <?= e(APP_NAME) ?> account.</p>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Email address</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="you@hospital.com" required autofocus>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
          </div>
        </div>
        <button type="submit" class="btn btn-gradient w-100 btn-lg mt-2"><i class="bi bi-box-arrow-in-right me-2"></i>Sign in</button>
      </form>

      <div class="demo-creds p-3 mt-4">
        <div class="fw-semibold mb-2"><i class="bi bi-magic me-1 text-warning"></i>Demo accounts <span class="text-muted">(click to fill · password <code>Passw0rd!</code>)</span></div>
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-soft btn-sm" data-fill-email="admin@hms.test">Admin</button>
          <button type="button" class="btn btn-soft btn-sm" data-fill-email="alice@hms.test">Doctor</button>
          <button type="button" class="btn btn-soft btn-sm" data-fill-email="reception@hms.test">Receptionist</button>
          <button type="button" class="btn btn-soft btn-sm" data-fill-email="john@hms.test">Patient</button>
        </div>
      </div>

      <p class="text-center text-muted mt-4 mb-0">New patient? <a href="<?= url('register.php') ?>">Create an account</a></p>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
