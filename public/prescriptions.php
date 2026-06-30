<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_role('admin', 'doctor', 'patient');

$pageTitle = 'Prescriptions';
$role = user_role();
$isDoctor = $role === 'doctor';
$isPatient = $role === 'patient';
$isAdmin = $role === 'admin';
$myDoctorId = current_doctor_id();
$myPatientId = current_patient_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$isDoctor && !$isAdmin) {
        http_response_code(403);
        flash('danger', 'Only doctors can issue prescriptions.');
        redirect('prescriptions.php');
    }
    $act = input('action');

    if ($act === 'delete') {
        Database::run('DELETE FROM prescriptions WHERE id = ?', [(int) input('id')]);
        flash('success', 'Prescription deleted.');
        redirect('prescriptions.php');
    }

    if ($act === 'create') {
        $patientId = (int) input('patient_id');
        $doctorId  = $isDoctor ? (int) $myDoctorId : (int) input('doctor_id');
        $apptId    = input('appointment_id') !== '' ? (int) input('appointment_id') : null;
        $diagnosis = input('diagnosis') ?: null;
        $notes     = input('notes') ?: null;

        $names = $_POST['med_name'] ?? [];
        $dosages = $_POST['med_dosage'] ?? [];
        $freqs = $_POST['med_frequency'] ?? [];
        $durs = $_POST['med_duration'] ?? [];
        $instrs = $_POST['med_instructions'] ?? [];

        if (!$patientId || !$doctorId) {
            flash('danger', 'Patient and doctor are required.');
            redirect('prescriptions.php?action=new');
        }

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $rxId = Database::insert(
                'INSERT INTO prescriptions (patient_id, doctor_id, appointment_id, diagnosis, notes) VALUES (?,?,?,?,?)',
                [$patientId, $doctorId, $apptId, $diagnosis, $notes]
            );
            foreach ($names as $i => $nm) {
                $nm = trim((string) $nm);
                if ($nm === '') continue;
                Database::run(
                    'INSERT INTO prescription_items (prescription_id, medicine_name, dosage, frequency, duration, instructions) VALUES (?,?,?,?,?,?)',
                    [$rxId, $nm, trim((string) ($dosages[$i] ?? '')) ?: null, trim((string) ($freqs[$i] ?? '')) ?: null, trim((string) ($durs[$i] ?? '')) ?: null, trim((string) ($instrs[$i] ?? '')) ?: null]
                );
            }
            $pdo->commit();
            log_activity('prescription_create', "id={$rxId}");
            flash('success', 'Prescription issued.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', 'Could not save the prescription.');
        }
        redirect('prescriptions.php');
    }
}

/* listing */
$conds = [];
$params = [];
if ($isPatient)    { $conds[] = 'rx.patient_id = ?'; $params[] = (int) $myPatientId; }
elseif ($isDoctor) { $conds[] = 'rx.doctor_id = ?';  $params[] = (int) $myDoctorId; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$prescriptions = Database::all(
    "SELECT rx.*, p.full_name AS patient, p.mrn, d.full_name AS doctor
     FROM prescriptions rx
     JOIN patients p ON p.id = rx.patient_id
     JOIN doctors  d ON d.id = rx.doctor_id
     {$where}
     ORDER BY rx.issued_at DESC LIMIT 200",
    $params
);
// attach items
foreach ($prescriptions as &$rx) {
    $rx['items'] = Database::all('SELECT * FROM prescription_items WHERE prescription_id = ?', [$rx['id']]);
}
unset($rx);

$showNew = query('action') === 'new' && ($isDoctor || $isAdmin);
$prefillAppt = (int) query('appointment');
$prefill = null;
if ($prefillAppt) {
    $prefill = Database::first('SELECT patient_id, doctor_id FROM appointments WHERE id = ?', [$prefillAppt]);
}
$patientsList = Database::all('SELECT id, full_name, mrn FROM patients ORDER BY full_name');
$doctorsList = $isAdmin ? Database::all('SELECT id, full_name FROM doctors ORDER BY full_name') : [];

include __DIR__ . '/partials/app_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2" data-aos="fade-up">
  <div><h2 class="h4 mb-0">Prescriptions</h2><p class="text-muted mb-0"><?= $isPatient ? 'Your medication history.' : 'Issue and review e-prescriptions.' ?></p></div>
  <?php if ($isDoctor || $isAdmin): ?><a href="<?= url('prescriptions.php?action=new') ?>" class="btn btn-gradient btn-sm"><i class="bi bi-plus-lg me-1"></i>New prescription</a><?php endif; ?>
</div>

<?php if ($showNew): ?>
<div class="card-glass mb-4" data-aos="fade-down">
  <div class="card-header"><span><i class="bi bi-capsule me-2"></i>New prescription</span></div>
  <div class="card-body">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="appointment_id" value="<?= $prefillAppt ?: '' ?>">
      <div class="row g-3">
        <div class="col-md-<?= $isAdmin ? '4' : '6' ?>">
          <label class="form-label">Patient *</label>
          <select name="patient_id" class="form-select" required>
            <option value="">Select patient…</option>
            <?php foreach ($patientsList as $p): ?>
              <option value="<?= (int) $p['id'] ?>" <?= $prefill && (int) $prefill['patient_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['full_name']) ?> (<?= e($p['mrn']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($isAdmin): ?>
          <div class="col-md-4"><label class="form-label">Doctor *</label>
            <select name="doctor_id" class="form-select" required><option value="">Select doctor…</option>
              <?php foreach ($doctorsList as $d): ?><option value="<?= (int) $d['id'] ?>" <?= $prefill && (int) $prefill['doctor_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['full_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
        <div class="col-md-<?= $isAdmin ? '4' : '6' ?>"><label class="form-label">Diagnosis</label><input type="text" name="diagnosis" class="form-control" placeholder="e.g. Hypertension"></div>
      </div>

      <hr class="my-3" style="border-color:var(--border)">
      <label class="form-label">Medicines</label>
      <div id="medRows"></div>
      <button type="button" class="btn btn-soft btn-sm mt-2" onclick="addMedRow()"><i class="bi bi-plus-lg me-1"></i>Add medicine</button>

      <div class="mt-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2" placeholder="Advice, follow-up…"></textarea></div>

      <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i>Issue prescription</button>
        <a href="<?= url('prescriptions.php') ?>" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>
<script>
function addMedRow(){
  const wrap = document.getElementById('medRows');
  const row = document.createElement('div');
  row.className = 'row g-2 align-items-end mb-2 med-row';
  row.innerHTML = `
    <div class="col-md-3"><input class="form-control form-control-sm" name="med_name[]" placeholder="Medicine"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="med_dosage[]" placeholder="Dosage"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="med_frequency[]" placeholder="Frequency"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="med_duration[]" placeholder="Duration"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="med_instructions[]" placeholder="Instructions"></div>
    <div class="col-md-1"><button type="button" class="btn btn-ghost btn-sm text-danger w-100" onclick="this.closest('.med-row').remove()"><i class="bi bi-x-lg"></i></button></div>`;
  wrap.appendChild(row);
}
addMedRow();
</script>
<?php endif; ?>

<div class="row g-3 g-md-4">
  <?php if (!$prescriptions): ?>
    <div class="col-12"><div class="card-glass"><div class="empty-state"><div class="ic"><i class="bi bi-capsule"></i></div>No prescriptions yet.</div></div></div>
  <?php endif; ?>
  <?php foreach ($prescriptions as $i => $rx): ?>
    <div class="col-lg-6" data-aos="fade-up" data-aos-delay="<?= ($i % 2) * 80 ?>">
      <div class="card-glass h-100">
        <div class="card-header">
          <span><i class="bi bi-file-medical me-2"></i>Rx #<?= (int) $rx['id'] ?> · <?= e($rx['diagnosis'] ?? 'General') ?></span>
          <span class="badge-soft"><?= format_date($rx['issued_at']) ?></span>
        </div>
        <div class="card-body">
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="chip"><i class="bi bi-person"></i><?= e($rx['patient']) ?> · <?= e($rx['mrn']) ?></span>
            <span class="chip"><i class="bi bi-person-badge"></i><?= e($rx['doctor']) ?></span>
          </div>
          <?php if ($rx['items']): ?>
            <div class="table-wrap">
              <table class="hms-table" style="min-width:auto">
                <thead><tr><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th></tr></thead>
                <tbody>
                  <?php foreach ($rx['items'] as $it): ?>
                    <tr><td class="fw-semibold"><?= e($it['medicine_name']) ?></td><td><?= e($it['dosage'] ?? '—') ?></td><td><?= e($it['frequency'] ?? '—') ?></td><td><?= e($it['duration'] ?? '—') ?></td></tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted small mb-0">No medicines listed.</p>
          <?php endif; ?>
          <?php if (!empty($rx['notes'])): ?><p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i><?= e($rx['notes']) ?></p><?php endif; ?>
        </div>
        <?php if ($isAdmin || ($isDoctor && (int) $rx['doctor_id'] === $myDoctorId)): ?>
          <div class="card-footer bg-transparent border-0 pb-3 px-3 text-end" style="border-top:1px solid var(--border)">
            <form method="post" data-confirm="Delete this prescription?" class="pt-2"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $rx['id'] ?>"><button class="btn btn-ghost btn-sm text-danger"><i class="bi bi-trash me-1"></i>Delete</button></form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
