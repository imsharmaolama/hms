<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_login();

$pageTitle = 'Appointments';
$role = user_role();
$isStaff = has_role('admin', 'receptionist');
$isDoctor = $role === 'doctor';
$isPatient = $role === 'patient';
$myPatientId = current_patient_id();
$myDoctorId = current_doctor_id();

/* ----------------------------------------------------------- POST actions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = input('action');

    if ($act === 'status') {
        // Staff and the assigned doctor may change status.
        $apptId = (int) input('id');
        $status = input('status');
        $allowed = ['scheduled','confirmed','completed','cancelled','no_show'];
        if (!in_array($status, $allowed, true)) {
            flash('danger', 'Invalid status.');
            redirect('appointments.php');
        }
        $appt = Database::first('SELECT * FROM appointments WHERE id = ?', [$apptId]);
        $mayEdit = $isStaff || ($isDoctor && (int) $appt['doctor_id'] === $myDoctorId)
                   || ($isPatient && (int) $appt['patient_id'] === $myPatientId && $status === 'cancelled');
        if ($appt && $mayEdit) {
            Database::run('UPDATE appointments SET status = ? WHERE id = ?', [$status, $apptId]);
            log_activity('appointment_status', "id={$apptId};{$status}");
            flash('success', 'Appointment marked as ' . label($status) . '.');
        } else {
            http_response_code(403);
            flash('danger', 'Not allowed.');
        }
        redirect('appointments.php');
    }

    if ($act === 'delete' && $isStaff) {
        Database::run('DELETE FROM appointments WHERE id = ?', [(int) input('id')]);
        flash('success', 'Appointment deleted.');
        redirect('appointments.php');
    }

    if ($act === 'create') {
        // Patients can only book for themselves.
        $patientId = $isPatient ? (int) $myPatientId : (int) input('patient_id');
        $doctorId  = (int) input('doctor_id');
        $date      = input('appointment_date');
        $time      = input('appointment_time');
        $reason    = input('reason') ?: null;

        if (!$patientId || !$doctorId || $date === '' || $time === '') {
            flash('danger', 'Please complete all required fields.');
            redirect('appointments.php?action=new');
        }
        $deptId = Database::scalar('SELECT department_id FROM doctors WHERE id = ?', [$doctorId]) ?: null;
        // Prevent exact double-booking of a doctor.
        $clash = Database::scalar(
            'SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status <> "cancelled"',
            [$doctorId, $date, $time]
        );
        if ($clash) {
            flash('warning', 'That doctor already has an appointment at this time. Please pick another slot.');
            redirect('appointments.php?action=new');
        }
        Database::run(
            'INSERT INTO appointments (patient_id, doctor_id, department_id, appointment_date, appointment_time, reason, status, created_by)
             VALUES (?,?,?,?,?,?,?,?)',
            [$patientId, $doctorId, $deptId, $date, $time, $reason, $isStaff ? 'confirmed' : 'scheduled', current_user()['id']]
        );
        log_activity('appointment_create', "patient={$patientId};doctor={$doctorId}");
        flash('success', 'Appointment booked successfully.');
        redirect('appointments.php');
    }
}

/* ----------------------------------------------------------------- filters */
$statusFilter = query('status');
$conds = [];
$params = [];
if ($isPatient)      { $conds[] = 'a.patient_id = ?'; $params[] = (int) $myPatientId; }
elseif ($isDoctor)   { $conds[] = 'a.doctor_id = ?';  $params[] = (int) $myDoctorId; }
if (in_array($statusFilter, ['scheduled','confirmed','completed','cancelled','no_show'], true)) {
    $conds[] = 'a.status = ?'; $params[] = $statusFilter;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$appointments = Database::all(
    "SELECT a.*, p.full_name AS patient, p.mrn, d.full_name AS doctor, dep.name AS department
     FROM appointments a
     JOIN patients p ON p.id = a.patient_id
     JOIN doctors  d ON d.id = a.doctor_id
     LEFT JOIN departments dep ON dep.id = a.department_id
     {$where}
     ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 300",
    $params
);

$showNew = query('action') === 'new';
$prefillDoctor = (int) query('doctor');
$doctors = Database::all('SELECT id, full_name, specialization, consultation_fee FROM doctors WHERE is_active = 1 ORDER BY full_name');
$patientsList = $isStaff ? Database::all('SELECT id, full_name, mrn FROM patients ORDER BY full_name') : [];

include __DIR__ . '/partials/app_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2" data-aos="fade-up">
  <div>
    <h2 class="h4 mb-0">Appointments</h2>
    <p class="text-muted mb-0"><?= $isPatient ? 'Your bookings and visit history.' : 'Schedule and manage patient visits.' ?></p>
  </div>
  <div class="page-actions">
    <form method="get">
      <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">All statuses</option>
        <?php foreach (['scheduled','confirmed','completed','cancelled','no_show'] as $s): ?>
          <option value="<?= $s ?>" <?= $s === $statusFilter ? 'selected' : '' ?>><?= e(label($s)) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <a href="<?= url('appointments.php?action=new') ?>" class="btn btn-gradient btn-sm"><i class="bi bi-plus-lg me-1"></i>New appointment</a>
  </div>
</div>

<?php if ($showNew): ?>
<div class="card-glass mb-4" data-aos="fade-down">
  <div class="card-header"><span><i class="bi bi-calendar-plus me-2"></i>Book a new appointment</span></div>
  <div class="card-body">
    <form method="post" class="row g-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <?php if ($isStaff): ?>
        <div class="col-md-6">
          <label class="form-label">Patient *</label>
          <select name="patient_id" class="form-select" required>
            <option value="">Select patient…</option>
            <?php foreach ($patientsList as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['full_name']) ?> (<?= e($p['mrn']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
      <?php else: ?>
        <input type="hidden" name="patient_id" value="<?= (int) $myPatientId ?>">
      <?php endif; ?>
      <div class="col-md-6">
        <label class="form-label">Doctor *</label>
        <select name="doctor_id" class="form-select" required>
          <option value="">Select doctor…</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= $prefillDoctor === (int) $d['id'] ? 'selected' : '' ?>>
              <?= e($d['full_name']) ?> — <?= e($d['specialization'] ?? 'General') ?> (<?= money($d['consultation_fee']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Date *</label><input type="date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
      <div class="col-md-4"><label class="form-label">Time *</label><input type="time" name="appointment_time" class="form-control" value="09:00" required></div>
      <div class="col-md-4 d-flex align-items-end"><div class="w-100"><label class="form-label">Reason</label><input type="text" name="reason" class="form-control" placeholder="e.g. Follow-up"></div></div>
      <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i>Confirm booking</button>
        <a href="<?= url('appointments.php') ?>" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card-glass" data-aos="fade-up">
  <div class="card-header"><span><i class="bi bi-calendar2-week me-2"></i>All appointments <span class="badge-soft ms-1"><?= count($appointments) ?></span></span></div>
  <div class="card-body p-0">
    <?php if (!$appointments): ?>
      <div class="empty-state"><div class="ic"><i class="bi bi-calendar-x"></i></div>No appointments to show. <a href="<?= url('appointments.php?action=new') ?>">Book one</a>.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="hms-table">
          <thead><tr><th>Patient</th><th>Doctor</th><th>Department</th><th>Date</th><th>Time</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($appointments as $a): ?>
              <tr>
                <td>
                  <div class="cell-avatar"><span class="avatar"><?= e(strtoupper(mb_substr($a['patient'], 0, 1))) ?></span>
                    <div><div class="fw-semibold"><?= e($a['patient']) ?></div><div class="cell-sub"><?= e($a['mrn']) ?></div></div>
                  </div>
                </td>
                <td><?= e($a['doctor']) ?></td>
                <td><?= e($a['department'] ?? '—') ?></td>
                <td><?= format_date($a['appointment_date']) ?></td>
                <td><?= format_time($a['appointment_time']) ?></td>
                <td><span class="badge bg-<?= status_badge($a['status']) ?>"><?= e(label($a['status'])) ?></span></td>
                <td class="text-end">
                  <div class="dropdown">
                    <button class="btn btn-ghost btn-sm" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <?php
                        $canManage = $isStaff || ($isDoctor && (int) $a['doctor_id'] === $myDoctorId);
                        $transitions = $canManage ? ['confirmed','completed','no_show','cancelled'] : ($isPatient && (int) $a['patient_id'] === $myPatientId ? ['cancelled'] : []);
                      ?>
                      <?php foreach ($transitions as $t): ?>
                        <?php if ($t === $a['status']) continue; ?>
                        <li>
                          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="status" value="<?= $t ?>">
                            <button class="dropdown-item">Mark as <?= e(label($t)) ?></button>
                          </form>
                        </li>
                      <?php endforeach; ?>
                      <?php if ($canManage && in_array($role, ['admin','doctor'], true)): ?>
                        <li><a class="dropdown-item" href="<?= url('prescriptions.php?action=new&appointment=' . (int) $a['id']) ?>"><i class="bi bi-capsule me-2"></i>Add prescription</a></li>
                      <?php endif; ?>
                      <?php if ($isStaff): ?>
                        <li><a class="dropdown-item" href="<?= url('billing.php?action=new&appointment=' . (int) $a['id']) ?>"><i class="bi bi-receipt me-2"></i>Create invoice</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="post" data-confirm="Delete this appointment?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button></form></li>
                      <?php endif; ?>
                      <?php if (!$transitions && !$isStaff): ?><li><span class="dropdown-item-text text-muted small">No actions</span></li><?php endif; ?>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
