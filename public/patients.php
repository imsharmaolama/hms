<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_role('admin', 'receptionist', 'doctor');

$pageTitle = 'Patients';
$canEdit = has_role('admin', 'receptionist');

/* --------------------------------------------------------- POST actions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$canEdit) {
        http_response_code(403);
        flash('danger', 'You do not have permission to modify patients.');
        redirect('patients.php');
    }
    $act = input('action');

    if ($act === 'delete') {
        Database::run('DELETE FROM patients WHERE id = ?', [(int) input('id')]);
        log_activity('patient_delete', 'id=' . input('id'));
        flash('success', 'Patient deleted.');
        redirect('patients.php');
    }

    // create / update shared validation
    $data = [
        'full_name'         => input('full_name'),
        'email'             => input('email') ?: null,
        'phone'             => input('phone') ?: null,
        'gender'            => in_array(input('gender'), ['male','female','other'], true) ? input('gender') : 'male',
        'date_of_birth'     => input('date_of_birth') ?: null,
        'blood_group'       => in_array(input('blood_group'), ['A+','A-','B+','B-','AB+','AB-','O+','O-','unknown'], true) ? input('blood_group') : 'unknown',
        'address'           => input('address') ?: null,
        'emergency_contact' => input('emergency_contact') ?: null,
        'allergies'         => input('allergies') ?: null,
    ];

    if (mb_strlen($data['full_name']) < 2) {
        flash('danger', 'Patient name is required.');
        redirect('patients.php');
    }
    if ($data['email'] !== null && !is_email($data['email'])) {
        flash('danger', 'Please provide a valid email address.');
        redirect('patients.php');
    }

    if ($act === 'create') {
        $mrn = sprintf('MRN-%04d', (int) Database::scalar('SELECT COUNT(*) FROM patients') + 1);
        Database::run(
            'INSERT INTO patients (mrn, full_name, email, phone, gender, date_of_birth, blood_group, address, emergency_contact, allergies)
             VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$mrn, $data['full_name'], $data['email'], $data['phone'], $data['gender'], $data['date_of_birth'], $data['blood_group'], $data['address'], $data['emergency_contact'], $data['allergies']]
        );
        log_activity('patient_create', $mrn);
        flash('success', "Patient {$data['full_name']} added ({$mrn}).");
    } elseif ($act === 'update') {
        Database::run(
            'UPDATE patients SET full_name=?, email=?, phone=?, gender=?, date_of_birth=?, blood_group=?, address=?, emergency_contact=?, allergies=? WHERE id=?',
            [$data['full_name'], $data['email'], $data['phone'], $data['gender'], $data['date_of_birth'], $data['blood_group'], $data['address'], $data['emergency_contact'], $data['allergies'], (int) input('id')]
        );
        log_activity('patient_update', 'id=' . input('id'));
        flash('success', 'Patient updated.');
    }
    redirect('patients.php');
}

/* --------------------------------------------------------------- listing */
$search = query('q');
$params = [];
$where = '';
if ($search !== '') {
    $where = 'WHERE full_name LIKE ? OR mrn LIKE ? OR email LIKE ? OR phone LIKE ?';
    $like = "%{$search}%";
    $params = [$like, $like, $like, $like];
}
$patients = Database::all("SELECT * FROM patients {$where} ORDER BY created_at DESC LIMIT 200", $params);

include __DIR__ . '/partials/app_header.php';
?>
<div class="card-glass" data-aos="fade-up">
  <div class="card-header">
    <span><i class="bi bi-people-fill me-2"></i>Patients <span class="badge-soft ms-1"><?= count($patients) ?></span></span>
    <div class="page-actions">
      <form method="get" class="input-icon">
        <i class="bi bi-search"></i>
        <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search name, MRN, phone…" style="min-width:220px">
      </form>
      <?php if ($canEdit): ?>
        <button class="btn btn-gradient btn-sm" data-bs-toggle="modal" data-bs-target="#patientModal" onclick="resetPatientForm()"><i class="bi bi-plus-lg me-1"></i>Add patient</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <?php if (!$patients): ?>
      <div class="empty-state"><div class="ic"><i class="bi bi-people"></i></div>No patients found.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="hms-table">
          <thead><tr><th>Patient</th><th>MRN</th><th>Gender</th><th>Age</th><th>Blood</th><th>Phone</th><?php if ($canEdit): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
          <tbody>
            <?php foreach ($patients as $p): ?>
              <tr>
                <td>
                  <div class="cell-avatar">
                    <span class="avatar"><?= e(strtoupper(mb_substr($p['full_name'], 0, 1))) ?></span>
                    <div><div class="fw-semibold"><?= e($p['full_name']) ?></div><div class="cell-sub"><?= e($p['email'] ?? '—') ?></div></div>
                  </div>
                </td>
                <td><span class="badge-soft"><?= e($p['mrn']) ?></span></td>
                <td><?= e(label($p['gender'])) ?></td>
                <td><?= age_from($p['date_of_birth']) ?></td>
                <td><?= e($p['blood_group'] === 'unknown' ? '—' : $p['blood_group']) ?></td>
                <td><?= e($p['phone'] ?? '—') ?></td>
                <?php if ($canEdit): ?>
                  <td class="text-end">
                    <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#patientModal"
                      onclick='editPatient(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                    <form method="post" class="d-inline" data-confirm="Delete this patient and all their records?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                      <button class="btn btn-ghost btn-sm text-danger"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($canEdit): ?>
<!-- Patient modal -->
<div class="modal fade" id="patientModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="p_action" value="create">
        <input type="hidden" name="id" id="p_id">
        <div class="modal-header">
          <h5 class="modal-title" id="patientModalTitle">Add patient</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Full name *</label><input type="text" name="full_name" id="p_full_name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" id="p_email" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" id="p_phone" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Gender</label>
              <select name="gender" id="p_gender" class="form-select"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
            </div>
            <div class="col-md-3"><label class="form-label">Blood group</label>
              <select name="blood_group" id="p_blood_group" class="form-select">
                <?php foreach (['unknown','A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?><option value="<?= $bg ?>"><?= $bg === 'unknown' ? '—' : $bg ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4"><label class="form-label">Date of birth</label><input type="date" name="date_of_birth" id="p_dob" class="form-control"></div>
            <div class="col-md-8"><label class="form-label">Emergency contact</label><input type="text" name="emergency_contact" id="p_emergency" class="form-control"></div>
            <div class="col-12"><label class="form-label">Address</label><input type="text" name="address" id="p_address" class="form-control"></div>
            <div class="col-12"><label class="form-label">Allergies</label><input type="text" name="allergies" id="p_allergies" class="form-control" placeholder="e.g. Penicillin"></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i>Save patient</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function resetPatientForm() {
  document.getElementById('patientModalTitle').textContent = 'Add patient';
  document.getElementById('p_action').value = 'create';
  ['p_id','p_full_name','p_email','p_phone','p_dob','p_emergency','p_address','p_allergies'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('p_gender').value = 'male';
  document.getElementById('p_blood_group').value = 'unknown';
}
function editPatient(p) {
  document.getElementById('patientModalTitle').textContent = 'Edit patient';
  document.getElementById('p_action').value = 'update';
  document.getElementById('p_id').value = p.id;
  document.getElementById('p_full_name').value = p.full_name || '';
  document.getElementById('p_email').value = p.email || '';
  document.getElementById('p_phone').value = p.phone || '';
  document.getElementById('p_gender').value = p.gender || 'male';
  document.getElementById('p_blood_group').value = p.blood_group || 'unknown';
  document.getElementById('p_dob').value = p.date_of_birth || '';
  document.getElementById('p_emergency').value = p.emergency_contact || '';
  document.getElementById('p_address').value = p.address || '';
  document.getElementById('p_allergies').value = p.allergies || '';
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
