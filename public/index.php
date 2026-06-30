<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Modern Hospital Management';
$loggedIn  = is_logged_in();

$features = [
    ['icon' => 'icon-patients.svg',     'title' => 'Patient Records',     'text' => 'Centralised electronic medical records with allergies, blood group, history and contacts — secure and searchable.'],
    ['icon' => 'icon-appointments.svg', 'title' => 'Smart Scheduling',    'text' => 'Book, confirm and track appointments across departments with real-time status and conflict-free slots.'],
    ['icon' => 'icon-records.svg',      'title' => 'e-Prescriptions',     'text' => 'Doctors issue digital prescriptions with dosage and duration, linked to each patient visit.'],
    ['icon' => 'icon-pharmacy.svg',     'title' => 'Pharmacy & Stock',    'text' => 'Live medicine inventory with reorder alerts, expiry tracking and category management.'],
    ['icon' => 'icon-billing.svg',      'title' => 'Billing & Invoices',  'text' => 'Generate itemised invoices with tax and discounts, and monitor paid / unpaid balances.'],
    ['icon' => 'icon-security.svg',     'title' => 'Roles & Security',     'text' => 'Role-based access for admins, doctors, receptionists and patients with hashed passwords and CSRF protection.'],
];

$departments = [
    ['Cardiology', 'heart-pulse-fill'], ['Neurology', 'cpu-fill'], ['Orthopedics', 'person-arms-up'],
    ['Pediatrics', 'emoji-smile-fill'], ['Dermatology', 'droplet-fill'], ['Emergency', 'truck-front-fill'],
    ['Radiology', 'broadcast'], ['Dental', 'emoji-laughing-fill'],
];

$steps = [
    ['Register or sign in', 'Create an account as a patient, or sign in with your staff credentials.'],
    ['Book an appointment', 'Choose a department and doctor, then pick an available date and time.'],
    ['Get care & records', 'Doctors add prescriptions and notes — all stored in your medical record.'],
    ['Pay & track', 'Review itemised invoices and payment status from your dashboard.'],
];

include __DIR__ . '/partials/head.php';
?>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>
<div class="orb orb-3"></div>

<!-- ============================ NAVBAR ============================ -->
<nav class="landing-nav">
  <div class="container d-flex align-items-center justify-content-between py-3">
    <a href="<?= url('index.php') ?>" class="brand">
      <span class="brand-logo"><i class="bi bi-heart-pulse-fill"></i></span>
      <?= e(APP_NAME) ?>
    </a>
    <div class="d-none d-md-flex align-items-center gap-4">
      <a href="#features" class="text-muted">Features</a>
      <a href="#departments" class="text-muted">Departments</a>
      <a href="#how" class="text-muted">How it works</a>
    </div>
    <div class="d-flex align-items-center gap-2">
      <?php if ($loggedIn): ?>
        <a href="<?= url('dashboard.php') ?>" class="btn btn-gradient btn-sm">Go to Dashboard <i class="bi bi-arrow-right ms-1"></i></a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="btn btn-ghost btn-sm">Sign in</a>
        <a href="<?= url('register.php') ?>" class="btn btn-gradient btn-sm d-none d-sm-inline-block">Get started</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- ============================ HERO ============================ -->
<header class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6" data-aos="fade-right">
        <span class="chip mb-3"><i class="bi bi-stars text-warning"></i> All-in-one hospital platform</span>
        <h1>Healthcare operations, <span class="gradient-text">beautifully managed</span>.</h1>
        <p class="lead mt-3">
          <?= e(APP_NAME) ?> digitises patients, appointments, prescriptions, pharmacy and billing
          in one secure, lightning-fast system — built on PHP &amp; MySQL.
        </p>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <a href="<?= url($loggedIn ? 'dashboard.php' : 'register.php') ?>" class="btn btn-gradient btn-lg">
            <i class="bi bi-rocket-takeoff-fill me-2"></i><?= $loggedIn ? 'Open Dashboard' : 'Start free' ?>
          </a>
          <a href="<?= url('login.php') ?>" class="btn btn-ghost btn-lg"><i class="bi bi-play-circle me-2"></i>Live demo</a>
        </div>
        <div class="d-flex flex-wrap gap-4 mt-4 text-muted small">
          <span><i class="bi bi-check-circle-fill text-success me-1"></i> HIPAA-style roles</span>
          <span><i class="bi bi-check-circle-fill text-success me-1"></i> Mobile ready</span>
          <span><i class="bi bi-check-circle-fill text-success me-1"></i> Open source</span>
        </div>
      </div>

      <div class="col-lg-6" data-aos="fade-left" data-aos-delay="100">
        <div class="hero-card">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-2">
              <img src="<?= url('assets/img/icon-hero.svg') ?>" alt="" width="64" height="64">
              <div>
                <div class="fw-bold">Today at a glance</div>
                <div class="text-muted small"><?= e(date('l, M j')) ?></div>
              </div>
            </div>
            <span class="badge-soft"><i class="bi bi-activity"></i> Live</span>
          </div>
          <div class="row g-3">
            <div class="col-6"><div class="hero-stat"><div class="n gradient-text" data-count="1240" data-suffix="+">0</div><div class="text-muted small">Patients managed</div></div></div>
            <div class="col-6"><div class="hero-stat"><div class="n gradient-text" data-count="98" data-suffix="%">0</div><div class="text-muted small">Satisfaction</div></div></div>
            <div class="col-6"><div class="hero-stat"><div class="n gradient-text" data-count="32">0</div><div class="text-muted small">Specialists</div></div></div>
            <div class="col-6"><div class="hero-stat"><div class="n gradient-text" data-count="24" data-suffix="/7">0</div><div class="text-muted small">Emergency care</div></div></div>
          </div>
          <div class="float-badge" style="top:-14px; right:18px;"><i class="bi bi-calendar2-check-fill text-success"></i> Appointment confirmed</div>
          <div class="float-badge" style="bottom:-16px; left:24px; animation-delay:-3s;"><i class="bi bi-capsule text-info"></i> Rx ready for pickup</div>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- ============================ FEATURES ============================ -->
<section class="section" id="features">
  <div class="container">
    <div class="text-center mb-5" data-aos="fade-up">
      <div class="section-eyebrow">Everything you need</div>
      <h2 class="section-title mt-2">One platform for the whole hospital</h2>
      <p class="text-muted mx-auto" style="max-width:620px">From the front desk to the pharmacy, manage every workflow with modern tools and 3D-clear clarity.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($features as $i => $f): ?>
        <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($i % 3) * 100 ?>">
          <div class="feature-card">
            <div class="icon3d"><img src="<?= url('assets/img/' . $f['icon']) ?>" alt="" width="84" height="84"></div>
            <h3><?= e($f['title']) ?></h3>
            <p><?= e($f['text']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================ DEPARTMENTS ============================ -->
<section class="section" id="departments" style="padding-top:0">
  <div class="container">
    <div class="d-flex flex-wrap align-items-end justify-content-between mb-4" data-aos="fade-up">
      <div>
        <div class="section-eyebrow">Specialties</div>
        <h2 class="section-title mt-2">Departments &amp; centres of excellence</h2>
      </div>
      <a href="<?= url('register.php') ?>" class="btn btn-soft">Browse doctors <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($departments as $i => $d): ?>
        <div class="col-6 col-md-4 col-lg-3" data-aos="zoom-in" data-aos-delay="<?= ($i % 4) * 80 ?>">
          <div class="dept-pill">
            <span class="ic"><i class="bi bi-<?= e($d[1]) ?>"></i></span>
            <span class="fw-semibold"><?= e($d[0]) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================ HOW IT WORKS ============================ -->
<section class="section" id="how" style="padding-top:0">
  <div class="container">
    <div class="text-center mb-5" data-aos="fade-up">
      <div class="section-eyebrow">Simple by design</div>
      <h2 class="section-title mt-2">How it works</h2>
    </div>
    <div class="row g-4">
      <?php foreach ($steps as $i => $s): ?>
        <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $i * 100 ?>">
          <div class="glass h-100">
            <div class="step-num mb-3"><?= $i + 1 ?></div>
            <h3 class="h5"><?= e($s[0]) ?></h3>
            <p class="text-muted mb-0"><?= e($s[1]) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================ CTA ============================ -->
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="cta-band text-center" data-aos="zoom-in">
      <img src="<?= url('assets/img/icon-hero.svg') ?>" alt="" width="96" height="96" class="mb-3">
      <h2 class="section-title">Ready to modernise your hospital?</h2>
      <p class="text-muted mx-auto mb-4" style="max-width:560px">Spin up the full system in minutes. Sign in with a demo account and explore every role.</p>
      <div class="d-flex flex-wrap gap-2 justify-content-center">
        <a href="<?= url('login.php') ?>" class="btn btn-gradient btn-lg"><i class="bi bi-box-arrow-in-right me-2"></i>Try the demo</a>
        <a href="<?= url('register.php') ?>" class="btn btn-ghost btn-lg">Create patient account</a>
      </div>
    </div>
  </div>
</section>

<!-- ============================ FOOTER ============================ -->
<footer class="landing-footer">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-md-6">
        <a href="#" class="brand mb-2 d-inline-flex"><span class="brand-logo"><i class="bi bi-heart-pulse-fill"></i></span> <span class="text-white fw-bold ms-1"><?= e(APP_NAME) ?></span></a>
        <p class="mb-0 small">A complete, open-source Hospital Management System built with PHP &amp; MySQL.</p>
      </div>
      <div class="col-md-6 text-md-end small">
        <p class="mb-1">3D icons inspired by <a href="https://3dicons.co" target="_blank" rel="noopener">3dicons.co</a></p>
        <p class="mb-0">UI motion inspired by <a href="https://21st.dev" target="_blank" rel="noopener">21st.dev</a> &amp; <a href="https://variant.com" target="_blank" rel="noopener">variant.com</a></p>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
