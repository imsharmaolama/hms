<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_role('admin');

$pageTitle = 'Departments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = input('action');

    if ($act === 'delete') {
        Database::run('DELETE FROM departments WHERE id = ?', [(int) input('id')]);
        log_activity('department_delete', 'id=' . input('id'));
        flash('success', 'Department deleted.');
        redirect('departments.php');
    }

    $name = input('name');
    $desc = input('description') ?: null;
    $icon = input('icon') ?: 'hospital';
    if (mb_strlen($name) < 2) {
        flash('danger', 'Department name is required.');
        redirect('departments.php');
    }

    if ($act === 'create') {
        try {
            Database::run('INSERT INTO departments (name, description, icon) VALUES (?,?,?)', [$name, $desc, $icon]);
            flash('success', "Department \"{$name}\" created.");
        } catch (PDOException) {
            flash('danger', 'A department with that name already exists.');
        }
    } elseif ($act === 'update') {
        Database::run('UPDATE departments SET name=?, description=?, icon=? WHERE id=?', [$name, $desc, $icon, (int) input('id')]);
        flash('success', 'Department updated.');
    }
    redirect('departments.php');
}

$departments = Database::all(
    'SELECT d.*, (SELECT COUNT(*) FROM doctors WHERE department_id = d.id) AS doctor_count
     FROM departments d ORDER BY d.name'
);
$iconChoices = ['heart-pulse-fill','cpu-fill','person-arms-up','emoji-smile-fill','droplet-fill','truck-front-fill','broadcast','emoji-laughing-fill','hospital','bandaid-fill','lungs-fill','eyeglasses'];

include __DIR__ . '/partials/app_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2" data-aos="fade-up">
  <div><h2 class="h4 mb-0">Departments</h2><p class="text-muted mb-0">Organise clinical specialties.</p></div>
  <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#deptModal" onclick="resetDeptForm()"><i class="bi bi-plus-lg me-1"></i>Add department</button>
</div>

<div class="row g-3 g-md-4">
  <?php if (!$departments): ?>
    <div class="col-12"><div class="card-glass"><div class="empty-state"><div class="ic"><i class="bi bi-diagram-3"></i></div>No departments yet.</div></div></div>
  <?php endif; ?>
  <?php foreach ($departments as $i => $d): ?>
    <div class="col-sm-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= ($i % 3) * 80 ?>">
      <div class="card-glass h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <span class="stat-ic bg-grad-indigo" style="width:48px;height:48px;font-size:1.3rem"><i class="bi bi-<?= e($d['icon']) ?>"></i></span>
            <div class="dropdown">
              <button class="btn btn-ghost btn-sm" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#deptModal" onclick='editDept(<?= json_encode($d, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil me-2"></i>Edit</button></li>
                <li>
                  <form method="post" data-confirm="Delete this department?">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button>
                  </form>
                </li>
              </ul>
            </div>
          </div>
          <h3 class="h5 mt-3 mb-1"><?= e($d['name']) ?></h3>
          <p class="text-muted small mb-3"><?= e($d['description'] ?? 'No description provided.') ?></p>
          <span class="chip"><i class="bi bi-person-badge"></i> <?= (int) $d['doctor_count'] ?> doctor<?= $d['doctor_count'] == 1 ? '' : 's' ?></span>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="modal fade" id="deptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="d_action" value="create">
        <input type="hidden" name="id" id="d_id">
        <div class="modal-header"><h5 class="modal-title" id="deptModalTitle">Add department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Name *</label><input type="text" name="name" id="d_name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" id="d_description" class="form-control" rows="2"></textarea></div>
          <div class="mb-3"><label class="form-label">Icon</label>
            <select name="icon" id="d_icon" class="form-select">
              <?php foreach ($iconChoices as $ic): ?><option value="<?= $ic ?>"><?= $ic ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gradient">Save</button></div>
      </form>
    </div>
  </div>
</div>
<script>
function resetDeptForm() {
  document.getElementById('deptModalTitle').textContent='Add department';
  document.getElementById('d_action').value='create';
  document.getElementById('d_id').value='';
  document.getElementById('d_name').value='';
  document.getElementById('d_description').value='';
  document.getElementById('d_icon').value='hospital';
}
function editDept(d) {
  document.getElementById('deptModalTitle').textContent='Edit department';
  document.getElementById('d_action').value='update';
  document.getElementById('d_id').value=d.id;
  document.getElementById('d_name').value=d.name||'';
  document.getElementById('d_description').value=d.description||'';
  document.getElementById('d_icon').value=d.icon||'hospital';
}
</script>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
