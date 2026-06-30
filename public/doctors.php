<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_role('admin', 'receptionist', 'patient');

$pageTitle = 'Doctors';
$canEdit = has_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$canEdit) {
        http_response_code(403);
        flash('danger', 'Only administrators can manage doctors.');
        redirect('doctors.php');
    }
    $act = input('action');

    if ($act === 'delete') {
        Database::run('DELETE FROM doctors WHERE id = ?', [(int) input('id')]);
        log_activity('doctor_delete', 'id=' . input('id'));
        flash('success', 'Doctor removed.');
        redirect('doctors.php');
    }

    $data = [
        'full_name'        => input('full_name'),
        'email'            => input('email') ?: null,
        'phone'            => input('phone') ?: null,
        'department_id'    => input('department_id') !== '' ? (int) input('department_id') : null,
        'specialization'   => input('specialization') ?: null,
        'qualification'    => input('qualification') ?: null,
        'experience_yrs'   => (int) input('experience_yrs'),
        'consultation_fee' => (float) input('consultation_fee'),
        'gender'           => in_array(input('gender'), ['male','female','other'], true) ? input('gender') : 'male',
        'available_days'   => input('available_days') ?: 'Mon,Tue,Wed,Thu,Fri',
        'bio'              => input('bio') ?: null,
    ];
    if (mb_strlen($data['full_name']) < 2) {
        flash('danger', 'Doctor name is required.');
        redirect('doctors.php');
    }

    if ($act === 'create') {
        // Optionally create a linked login account.
        $userId = null;
        $tempNote = '';
        if ($data['email'] && is_email($data['email'])) {
            $existing = Database::scalar('SELECT id FROM users WHERE email = ?', [$data['email']]);
            if ($existing) {
                $userId = (int) $existing;
            } else {
                $userId = Database::insert(
                    'INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?,?,?,?,?)',
                    [$data['full_name'], $data['email'], $data['phone'], password_hash('Passw0rd!', PASSWORD_BCRYPT), 'doctor']
                );
                $tempNote = ' A login was created (password: Passw0rd!).';
            }
        }
        Database::run(
            'INSERT INTO doctors (user_id, department_id, full_name, email, phone, specialization, qualification, experience_yrs, consultation_fee, gender, available_days, bio)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$userId, $data['department_id'], $data['full_name'], $data['email'], $data['phone'], $data['specialization'], $data['qualification'], $data['experience_yrs'], $data['consultation_fee'], $data['gender'], $data['available_days'], $data['bio']]
        );
        log_activity('doctor_create', $data['full_name']);
        flash('success', "Dr. {$data['full_name']} added." . $tempNote);
    } elseif ($act === 'update') {
        Database::run(
            'UPDATE doctors SET department_id=?, full_name=?, email=?, phone=?, specialization=?, qualification=?, experience_yrs=?, consultation_fee=?, gender=?, available_days=?, bio=? WHERE id=?',
            [$data['department_id'], $data['full_name'], $data['email'], $data['phone'], $data['specialization'], $data['qualification'], $data['experience_yrs'], $data['consultation_fee'], $data['gender'], $data['available_days'], $data['bio'], (int) input('id')]
        );
        flash('success', 'Doctor updated.');
    }
    redirect('doctors.php');
}

$search = query('q');
$deptFilter = query('dept');
$conds = [];
$params = [];
if ($search !== '') { $conds[] = '(dr.full_name LIKE ? OR dr.specialization LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($deptFilter !== '') { $conds[] = 'dr.department_id = ?'; $params[] = (int) $deptFilter; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$doctors = Database::all(
    "SELECT dr.*, dep.name AS department FROM doctors dr LEFT JOIN departments dep ON dep.id = dr.department_id {$where} ORDER BY dr.full_name",
    $params
);
$departments = Database::all('SELECT id, name FROM departments ORDER BY name');

include __DIR__ . '/partials/app_header.php';
?>
<div class="card-glass" data-aos="fade-up">
  <div class="card-header">
    <span><i class="bi bi-person-badge-fill me-2"></i>Doctors <span class="badge-soft ms-1"><?= count($doctors) ?></span></span>
    <div class="page-actions">
      <form method="get" class="d-flex gap-2">
        <select name="dept" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:150px">
          <option value="">All departments</option>
          <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === $deptFilter ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
        </select>
        <div class="input-icon"><i class="bi bi-search"></i><input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search…"></div>
      </form>
      <?php if ($canEdit): ?><button class="btn btn-gradient btn-sm" data-bs-toggle="modal" data-bs-target="#docModal" onclick="resetDocForm()"><i class="bi bi-plus-lg me-1"></i>Add doctor</button><?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <?php if (!$doctors): ?>
      <div class="empty-state"><div class="ic"><i class="bi bi-person-x"></i></div>No doctors found.</div>
    <?php else: ?>
      <div class="row g-3 g-md-4">
        <?php foreach ($doctors as $i => $d): ?>
          <div class="col-md-6 col-xl-4" data-aos="fade-up" data-aos-delay="<?= ($i % 3) * 60 ?>">
            <div class="glass h-100">
              <div class="d-flex align-items-center gap-3 mb-3">
                <span class="avatar" style="width:54px;height:54px;font-size:1.3rem"><?= e(strtoupper(mb_substr($d['full_name'], 0, 1))) ?></span>
                <div>
                  <div class="fw-bold"><?= e($d['full_name']) ?></div>
                  <div class="cell-sub"><?= e($d['specialization'] ?? 'General') ?></div>
                </div>
              </div>
              <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="chip"><i class="bi bi-diagram-3"></i><?= e($d['department'] ?? 'Unassigned') ?></span>
                <span class="chip"><i class="bi bi-mortarboard"></i><?= e($d['qualification'] ?? '—') ?></span>
              </div>
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <div class="fw-bold gradient-text"><?= money($d['consultation_fee']) ?></div>
                  <div class="cell-sub"><?= (int) $d['experience_yrs'] ?> yrs exp · <?= e($d['available_days']) ?></div>
                </div>
                <?php if ($canEdit): ?>
                  <div class="d-flex gap-1">
                    <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#docModal" onclick='editDoc(<?= json_encode($d, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                    <form method="post" data-confirm="Remove this doctor?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn btn-ghost btn-sm text-danger"><i class="bi bi-trash"></i></button></form>
                  </div>
                <?php else: ?>
                  <a href="<?= url('appointments.php?action=new&doctor=' . (int) $d['id']) ?>" class="btn btn-soft btn-sm">Book</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($canEdit): ?>
<div class="modal fade" id="docModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="dr_action" value="create">
        <input type="hidden" name="id" id="dr_id">
        <div class="modal-header"><h5 class="modal-title" id="docModalTitle">Add doctor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Full name *</label><input type="text" name="full_name" id="dr_full_name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" id="dr_email" class="form-control" placeholder="creates a login if new"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" id="dr_phone" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Department</label>
              <select name="department_id" id="dr_department_id" class="form-select"><option value="">Unassigned</option>
                <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label">Specialization</label><input type="text" name="specialization" id="dr_specialization" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Qualification</label><input type="text" name="qualification" id="dr_qualification" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Experience (yrs)</label><input type="number" min="0" name="experience_yrs" id="dr_experience_yrs" class="form-control" value="0"></div>
            <div class="col-md-4"><label class="form-label">Consultation fee</label><input type="number" step="0.01" min="0" name="consultation_fee" id="dr_consultation_fee" class="form-control" value="0"></div>
            <div class="col-md-4"><label class="form-label">Gender</label><select name="gender" id="dr_gender" class="form-select"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></div>
            <div class="col-12"><label class="form-label">Available days</label><input type="text" name="available_days" id="dr_available_days" class="form-control" value="Mon,Tue,Wed,Thu,Fri"></div>
            <div class="col-12"><label class="form-label">Bio</label><textarea name="bio" id="dr_bio" class="form-control" rows="2"></textarea></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gradient">Save doctor</button></div>
      </form>
    </div>
  </div>
</div>
<script>
function resetDocForm(){
  document.getElementById('docModalTitle').textContent='Add doctor';
  document.getElementById('dr_action').value='create';
  ['dr_id','dr_full_name','dr_email','dr_phone','dr_specialization','dr_qualification','dr_bio'].forEach(i=>document.getElementById(i).value='');
  document.getElementById('dr_department_id').value='';
  document.getElementById('dr_experience_yrs').value='0';
  document.getElementById('dr_consultation_fee').value='0';
  document.getElementById('dr_gender').value='male';
  document.getElementById('dr_available_days').value='Mon,Tue,Wed,Thu,Fri';
}
function editDoc(d){
  document.getElementById('docModalTitle').textContent='Edit doctor';
  document.getElementById('dr_action').value='update';
  document.getElementById('dr_id').value=d.id;
  document.getElementById('dr_full_name').value=d.full_name||'';
  document.getElementById('dr_email').value=d.email||'';
  document.getElementById('dr_phone').value=d.phone||'';
  document.getElementById('dr_department_id').value=d.department_id||'';
  document.getElementById('dr_specialization').value=d.specialization||'';
  document.getElementById('dr_qualification').value=d.qualification||'';
  document.getElementById('dr_experience_yrs').value=d.experience_yrs||0;
  document.getElementById('dr_consultation_fee').value=d.consultation_fee||0;
  document.getElementById('dr_gender').value=d.gender||'male';
  document.getElementById('dr_available_days').value=d.available_days||'';
  document.getElementById('dr_bio').value=d.bio||'';
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
