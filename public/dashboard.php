<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_login();

$pageTitle = 'Dashboard';
$role = user_role();
$today = date('Y-m-d');

/* ------------------------------------------------------------------ stats */
$stats = [];
$recentAppointments = [];
$sidePanel = null;

if (in_array($role, ['admin', 'receptionist'], true)) {
    $stats = [
        ['Patients',     (int) Database::scalar('SELECT COUNT(*) FROM patients'),                         'people-fill',          'bg-grad-teal',   'patients.php'],
        ['Doctors',      (int) Database::scalar('SELECT COUNT(*) FROM doctors WHERE is_active = 1'),       'person-badge-fill',    'bg-grad-indigo', 'doctors.php'],
        ["Today's Appts", (int) Database::scalar('SELECT COUNT(*) FROM appointments WHERE appointment_date = ?', [$today]), 'calendar2-check-fill', 'bg-grad-violet', 'appointments.php'],
        ['Revenue',      (float) Database::scalar("SELECT COALESCE(SUM(total),0) FROM invoices WHERE status='paid'"), 'cash-stack', 'bg-grad-green', 'billing.php'],
    ];
    $recentAppointments = Database::all(
        'SELECT a.*, p.full_name AS patient, d.full_name AS doctor
         FROM appointments a
         JOIN patients p ON p.id = a.patient_id
         JOIN doctors  d ON d.id = a.doctor_id
         ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 8'
    );
    // Low stock medicines for side panel
    $sidePanel = Database::all('SELECT name, stock_qty, reorder_level FROM medicines WHERE stock_qty <= reorder_level ORDER BY stock_qty ASC LIMIT 6');
} elseif ($role === 'doctor') {
    $docId = current_doctor_id() ?? 0;
    $stats = [
        ['My Patients',  (int) Database::scalar('SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?', [$docId]), 'people-fill', 'bg-grad-teal', 'patients.php'],
        ["Today's Appts", (int) Database::scalar('SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = ?', [$docId, $today]), 'calendar2-check-fill', 'bg-grad-indigo', 'appointments.php'],
        ['Upcoming',     (int) Database::scalar('SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date > ?', [$docId, $today]), 'clock-history', 'bg-grad-violet', 'appointments.php'],
        ['Prescriptions', (int) Database::scalar('SELECT COUNT(*) FROM prescriptions WHERE doctor_id = ?', [$docId]), 'capsule', 'bg-grad-pink', 'prescriptions.php'],
    ];
    $recentAppointments = Database::all(
        'SELECT a.*, p.full_name AS patient, d.full_name AS doctor
         FROM appointments a
         JOIN patients p ON p.id = a.patient_id
         JOIN doctors  d ON d.id = a.doctor_id
         WHERE a.doctor_id = ?
         ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 8',
        [$docId]
    );
} else { // patient
    $patId = current_patient_id() ?? 0;
    $stats = [
        ['My Appointments', (int) Database::scalar('SELECT COUNT(*) FROM appointments WHERE patient_id = ?', [$patId]), 'calendar2-check-fill', 'bg-grad-teal', 'appointments.php'],
        ['Upcoming',        (int) Database::scalar('SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND appointment_date >= ?', [$patId, $today]), 'clock-history', 'bg-grad-indigo', 'appointments.php'],
        ['Prescriptions',   (int) Database::scalar('SELECT COUNT(*) FROM prescriptions WHERE patient_id = ?', [$patId]), 'capsule', 'bg-grad-violet', 'prescriptions.php'],
        ['Unpaid Bills',    (float) Database::scalar("SELECT COALESCE(SUM(total),0) FROM invoices WHERE patient_id = ? AND status <> 'paid'", [$patId]), 'receipt', 'bg-grad-amber', 'billing.php'],
    ];
    $recentAppointments = Database::all(
        'SELECT a.*, p.full_name AS patient, d.full_name AS doctor
         FROM appointments a
         JOIN patients p ON p.id = a.patient_id
         JOIN doctors  d ON d.id = a.doctor_id
         WHERE a.patient_id = ?
         ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 8',
        [$patId]
    );
}

include __DIR__ . '/partials/app_header.php';
?>
<!-- Welcome banner -->
<div class="card-glass mb-4" data-aos="fade-up">
  <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
      <img src="<?= url('assets/img/icon-hero.svg') ?>" alt="" width="64" height="64">
      <div>
        <h2 class="h4 mb-1">Hello, <?= e(current_user()['full_name']) ?> 👋</h2>
        <p class="text-muted mb-0">Here's what's happening at <?= e(APP_NAME) ?> today.</p>
      </div>
    </div>
    <div class="page-actions">
      <a href="<?= url('appointments.php?action=new') ?>" class="btn btn-gradient"><i class="bi bi-plus-lg me-1"></i> New appointment</a>
    </div>
  </div>
</div>

<!-- Stat cards -->
<div class="row g-3 g-md-4 mb-4">
  <?php foreach ($stats as $i => [$label, $value, $icon, $grad, $link]): ?>
    <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
      <a href="<?= url($link) ?>" class="text-decoration-none">
        <div class="stat-card">
          <div class="stat-ic <?= $grad ?>"><i class="bi bi-<?= e($icon) ?>"></i></div>
          <?php if ($label === 'Revenue' || $label === 'Unpaid Bills'): ?>
            <div class="stat-n" data-count="<?= (float) $value ?>" data-prefix="<?= e(APP_CURRENCY) ?>"><?= money($value) ?></div>
          <?php else: ?>
            <div class="stat-n" data-count="<?= (int) $value ?>"><?= (int) $value ?></div>
          <?php endif; ?>
          <div class="stat-label"><?= e($label) ?></div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <!-- Recent appointments -->
  <div class="col-lg-<?= $sidePanel !== null ? '8' : '12' ?>" data-aos="fade-up">
    <div class="card-glass">
      <div class="card-header">
        <span><i class="bi bi-calendar2-week me-2"></i>Recent appointments</span>
        <a href="<?= url('appointments.php') ?>" class="btn btn-soft btn-sm">View all</a>
      </div>
      <div class="card-body p-0">
        <?php if (!$recentAppointments): ?>
          <div class="empty-state"><div class="ic"><i class="bi bi-calendar-x"></i></div>No appointments yet.</div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="hms-table">
              <thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($recentAppointments as $a): ?>
                  <tr>
                    <td>
                      <div class="cell-avatar">
                        <span class="avatar"><?= e(strtoupper(mb_substr($a['patient'], 0, 1))) ?></span>
                        <div><div class="fw-semibold"><?= e($a['patient']) ?></div></div>
                      </div>
                    </td>
                    <td><?= e($a['doctor']) ?></td>
                    <td><?= format_date($a['appointment_date']) ?></td>
                    <td><?= format_time($a['appointment_time']) ?></td>
                    <td><span class="badge bg-<?= status_badge($a['status']) ?>"><?= e(label($a['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Side panel: low stock (admin/receptionist) -->
  <?php if ($sidePanel !== null): ?>
    <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
      <div class="card-glass h-100">
        <div class="card-header"><span><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low stock alerts</span></div>
        <div class="card-body">
          <?php if (!$sidePanel): ?>
            <div class="empty-state py-4"><div class="ic"><i class="bi bi-check2-circle"></i></div>All medicines well stocked.</div>
          <?php else: ?>
            <?php foreach ($sidePanel as $m): ?>
              <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                  <div class="fw-semibold"><?= e($m['name']) ?></div>
                  <div class="cell-sub"><?= (int) $m['stock_qty'] ?> in stock · reorder at <?= (int) $m['reorder_level'] ?></div>
                </div>
                <span class="badge bg-<?= $m['stock_qty'] == 0 ? 'danger' : 'warning' ?>"><?= $m['stock_qty'] == 0 ? 'Out' : 'Low' ?></span>
              </div>
              <div class="progress mb-3"><div class="progress-bar" style="width: <?= min(100, (int) ($m['stock_qty'] / max(1, $m['reorder_level']) * 50)) ?>%"></div></div>
            <?php endforeach; ?>
            <a href="<?= url('pharmacy.php') ?>" class="btn btn-soft btn-sm w-100">Manage pharmacy</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
