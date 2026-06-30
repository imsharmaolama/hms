<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_role('admin', 'receptionist', 'doctor');

$pageTitle = 'Pharmacy';
$canEdit = has_role('admin', 'receptionist');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$canEdit) {
        http_response_code(403);
        flash('danger', 'You cannot modify the inventory.');
        redirect('pharmacy.php');
    }
    $act = input('action');

    if ($act === 'delete') {
        Database::run('DELETE FROM medicines WHERE id = ?', [(int) input('id')]);
        flash('success', 'Medicine removed.');
        redirect('pharmacy.php');
    }

    if ($act === 'adjust') {
        $delta = (int) input('delta');
        Database::run('UPDATE medicines SET stock_qty = GREATEST(0, stock_qty + ?) WHERE id = ?', [$delta, (int) input('id')]);
        flash('success', 'Stock updated.');
        redirect('pharmacy.php');
    }

    $data = [
        'name'          => input('name'),
        'category'      => input('category') ?: null,
        'manufacturer'  => input('manufacturer') ?: null,
        'unit_price'    => (float) input('unit_price'),
        'stock_qty'     => (int) input('stock_qty'),
        'reorder_level' => (int) input('reorder_level'),
        'expiry_date'   => input('expiry_date') ?: null,
    ];
    if (mb_strlen($data['name']) < 2) {
        flash('danger', 'Medicine name is required.');
        redirect('pharmacy.php');
    }

    if ($act === 'create') {
        Database::run('INSERT INTO medicines (name, category, manufacturer, unit_price, stock_qty, reorder_level, expiry_date) VALUES (?,?,?,?,?,?,?)',
            array_values($data));
        flash('success', "{$data['name']} added to inventory.");
    } elseif ($act === 'update') {
        Database::run('UPDATE medicines SET name=?, category=?, manufacturer=?, unit_price=?, stock_qty=?, reorder_level=?, expiry_date=? WHERE id=?',
            [...array_values($data), (int) input('id')]);
        flash('success', 'Medicine updated.');
    }
    redirect('pharmacy.php');
}

$search = query('q');
$where = '';
$params = [];
if ($search !== '') { $where = 'WHERE name LIKE ? OR category LIKE ? OR manufacturer LIKE ?'; $like = "%$search%"; $params = [$like, $like, $like]; }
$medicines = Database::all("SELECT * FROM medicines {$where} ORDER BY name LIMIT 300", $params);

$totalItems = (int) Database::scalar('SELECT COUNT(*) FROM medicines');
$lowStock = (int) Database::scalar('SELECT COUNT(*) FROM medicines WHERE stock_qty <= reorder_level');
$stockValue = (float) Database::scalar('SELECT COALESCE(SUM(unit_price * stock_qty),0) FROM medicines');

include __DIR__ . '/partials/app_header.php';
?>
<div class="row g-3 g-md-4 mb-4">
  <div class="col-6 col-lg-4" data-aos="fade-up"><div class="stat-card"><div class="stat-ic bg-grad-teal"><i class="bi bi-capsule-pill"></i></div><div class="stat-n" data-count="<?= $totalItems ?>"><?= $totalItems ?></div><div class="stat-label">Medicines</div></div></div>
  <div class="col-6 col-lg-4" data-aos="fade-up" data-aos-delay="80"><div class="stat-card"><div class="stat-ic bg-grad-amber"><i class="bi bi-exclamation-triangle"></i></div><div class="stat-n" data-count="<?= $lowStock ?>"><?= $lowStock ?></div><div class="stat-label">Low / out of stock</div></div></div>
  <div class="col-12 col-lg-4" data-aos="fade-up" data-aos-delay="160"><div class="stat-card"><div class="stat-ic bg-grad-green"><i class="bi bi-cash-stack"></i></div><div class="stat-n"><?= money($stockValue) ?></div><div class="stat-label">Inventory value</div></div></div>
</div>

<div class="card-glass" data-aos="fade-up">
  <div class="card-header">
    <span><i class="bi bi-capsule-pill me-2"></i>Inventory</span>
    <div class="page-actions">
      <form method="get" class="input-icon"><i class="bi bi-search"></i><input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search medicine…"></form>
      <?php if ($canEdit): ?><button class="btn btn-gradient btn-sm" data-bs-toggle="modal" data-bs-target="#medModal" onclick="resetMedForm()"><i class="bi bi-plus-lg me-1"></i>Add medicine</button><?php endif; ?>
    </div>
  </div>
  <div class="card-body p-0">
    <?php if (!$medicines): ?>
      <div class="empty-state"><div class="ic"><i class="bi bi-capsule"></i></div>No medicines found.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="hms-table">
          <thead><tr><th>Medicine</th><th>Category</th><th>Price</th><th>Stock</th><th>Expiry</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($medicines as $m):
              $low = $m['stock_qty'] <= $m['reorder_level'];
              $expSoon = $m['expiry_date'] && strtotime($m['expiry_date']) < strtotime('+90 days'); ?>
              <tr>
                <td><div class="fw-semibold"><?= e($m['name']) ?></div><div class="cell-sub"><?= e($m['manufacturer'] ?? '—') ?></div></td>
                <td><span class="badge-soft"><?= e($m['category'] ?? 'General') ?></span></td>
                <td><?= money($m['unit_price']) ?></td>
                <td>
                  <span class="badge bg-<?= $m['stock_qty'] == 0 ? 'danger' : ($low ? 'warning' : 'success') ?>"><?= (int) $m['stock_qty'] ?></span>
                  <?php if ($low): ?><span class="cell-sub d-block">reorder ≤ <?= (int) $m['reorder_level'] ?></span><?php endif; ?>
                </td>
                <td><?= format_date($m['expiry_date']) ?><?php if ($expSoon): ?> <i class="bi bi-clock-history text-warning" title="Expiring soon"></i><?php endif; ?></td>
                <td class="text-end">
                  <?php if ($canEdit): ?>
                    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="adjust"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="delta" value="10"><button class="btn btn-ghost btn-sm" title="+10 stock"><i class="bi bi-plus-circle"></i></button></form>
                    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="adjust"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="delta" value="-10"><button class="btn btn-ghost btn-sm" title="-10 stock"><i class="bi bi-dash-circle"></i></button></form>
                    <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#medModal" onclick='editMed(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                    <form method="post" class="d-inline" data-confirm="Remove this medicine?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-ghost btn-sm text-danger"><i class="bi bi-trash"></i></button></form>
                  <?php else: ?>
                    <span class="cell-sub">View only</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($canEdit): ?>
<div class="modal fade" id="medModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" id="m_action" value="create">
        <input type="hidden" name="id" id="m_id">
        <div class="modal-header"><h5 class="modal-title" id="medModalTitle">Add medicine</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Name *</label><input type="text" name="name" id="m_name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Category</label><input type="text" name="category" id="m_category" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Manufacturer</label><input type="text" name="manufacturer" id="m_manufacturer" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Unit price</label><input type="number" step="0.01" min="0" name="unit_price" id="m_unit_price" class="form-control" value="0"></div>
            <div class="col-md-4"><label class="form-label">Stock qty</label><input type="number" min="0" name="stock_qty" id="m_stock_qty" class="form-control" value="0"></div>
            <div class="col-md-4"><label class="form-label">Reorder level</label><input type="number" min="0" name="reorder_level" id="m_reorder_level" class="form-control" value="10"></div>
            <div class="col-12"><label class="form-label">Expiry date</label><input type="date" name="expiry_date" id="m_expiry_date" class="form-control"></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gradient">Save</button></div>
      </form>
    </div>
  </div>
</div>
<script>
function resetMedForm(){
  document.getElementById('medModalTitle').textContent='Add medicine';
  document.getElementById('m_action').value='create';
  ['m_id','m_name','m_category','m_manufacturer','m_expiry_date'].forEach(i=>document.getElementById(i).value='');
  document.getElementById('m_unit_price').value='0';
  document.getElementById('m_stock_qty').value='0';
  document.getElementById('m_reorder_level').value='10';
}
function editMed(m){
  document.getElementById('medModalTitle').textContent='Edit medicine';
  document.getElementById('m_action').value='update';
  document.getElementById('m_id').value=m.id;
  document.getElementById('m_name').value=m.name||'';
  document.getElementById('m_category').value=m.category||'';
  document.getElementById('m_manufacturer').value=m.manufacturer||'';
  document.getElementById('m_unit_price').value=m.unit_price||0;
  document.getElementById('m_stock_qty').value=m.stock_qty||0;
  document.getElementById('m_reorder_level').value=m.reorder_level||10;
  document.getElementById('m_expiry_date').value=m.expiry_date||'';
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
