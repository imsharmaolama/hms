<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_role('admin', 'receptionist', 'patient');

$pageTitle = 'Billing';
$role = user_role();
$isStaff = has_role('admin', 'receptionist');
$isPatient = $role === 'patient';
$myPatientId = current_patient_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = input('action');

    if ($act === 'status' && $isStaff) {
        $status = input('status');
        if (in_array($status, ['unpaid','partial','paid','cancelled'], true)) {
            Database::run('UPDATE invoices SET status = ? WHERE id = ?', [$status, (int) input('id')]);
            log_activity('invoice_status', input('id') . ';' . $status);
            flash('success', 'Invoice marked as ' . label($status) . '.');
        }
        redirect('billing.php');
    }

    if ($act === 'delete' && $isStaff) {
        Database::run('DELETE FROM invoices WHERE id = ?', [(int) input('id')]);
        flash('success', 'Invoice deleted.');
        redirect('billing.php');
    }

    if ($act === 'create' && $isStaff) {
        $patientId = (int) input('patient_id');
        $apptId    = input('appointment_id') !== '' ? (int) input('appointment_id') : null;
        $taxRate   = (float) input('tax_rate');     // percentage
        $discount  = (float) input('discount');

        $descs = $_POST['item_desc'] ?? [];
        $qtys  = $_POST['item_qty'] ?? [];
        $prices = $_POST['item_price'] ?? [];

        if (!$patientId) {
            flash('danger', 'Please choose a patient.');
            redirect('billing.php?action=new');
        }

        $items = [];
        $subtotal = 0.0;
        foreach ($descs as $i => $desc) {
            $desc = trim((string) $desc);
            if ($desc === '') continue;
            $qty = max(1, (int) ($qtys[$i] ?? 1));
            $price = max(0, (float) ($prices[$i] ?? 0));
            $amount = $qty * $price;
            $subtotal += $amount;
            $items[] = [$desc, $qty, $price, $amount];
        }
        if (!$items) {
            flash('danger', 'Add at least one line item.');
            redirect('billing.php?action=new');
        }
        $tax = round($subtotal * ($taxRate / 100), 2);
        $total = max(0, $subtotal + $tax - $discount);

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $invoiceNo = next_reference('INV', 'invoices', 'invoice_no');
            $invId = Database::insert(
                'INSERT INTO invoices (invoice_no, patient_id, appointment_id, subtotal, tax, discount, total, status) VALUES (?,?,?,?,?,?,?,?)',
                [$invoiceNo, $patientId, $apptId, $subtotal, $tax, $discount, $total, 'unpaid']
            );
            foreach ($items as [$desc, $qty, $price, $amount]) {
                Database::run('INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, amount) VALUES (?,?,?,?,?)', [$invId, $desc, $qty, $price, $amount]);
            }
            $pdo->commit();
            log_activity('invoice_create', $invoiceNo);
            flash('success', "Invoice {$invoiceNo} created (" . money($total) . ').');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', 'Could not create the invoice.');
        }
        redirect('billing.php');
    }
}

/* listing */
$conds = [];
$params = [];
if ($isPatient) { $conds[] = 'i.patient_id = ?'; $params[] = (int) $myPatientId; }
$statusFilter = query('status');
if (in_array($statusFilter, ['unpaid','partial','paid','cancelled'], true)) { $conds[] = 'i.status = ?'; $params[] = $statusFilter; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$invoices = Database::all(
    "SELECT i.*, p.full_name AS patient, p.mrn FROM invoices i JOIN patients p ON p.id = i.patient_id {$where} ORDER BY i.issued_at DESC LIMIT 200",
    $params
);
foreach ($invoices as &$inv) {
    $inv['items'] = Database::all('SELECT * FROM invoice_items WHERE invoice_id = ?', [$inv['id']]);
}
unset($inv);

// Summary metrics
$sumParams = $isPatient ? [(int) $myPatientId] : [];
$sumWhere = $isPatient ? 'WHERE patient_id = ?' : '';
$totalPaid = (float) Database::scalar("SELECT COALESCE(SUM(total),0) FROM invoices {$sumWhere} " . ($sumWhere ? 'AND' : 'WHERE') . " status='paid'", $sumParams);
$totalDue = (float) Database::scalar("SELECT COALESCE(SUM(total),0) FROM invoices {$sumWhere} " . ($sumWhere ? 'AND' : 'WHERE') . " status IN ('unpaid','partial')", $sumParams);

$showNew = query('action') === 'new' && $isStaff;
$prefillAppt = (int) query('appointment');
$prefill = $prefillAppt ? Database::first('SELECT patient_id FROM appointments WHERE id = ?', [$prefillAppt]) : null;
$patientsList = $isStaff ? Database::all('SELECT id, full_name, mrn FROM patients ORDER BY full_name') : [];

include __DIR__ . '/partials/app_header.php';
?>
<div class="row g-3 g-md-4 mb-4">
  <div class="col-sm-6 col-lg-4" data-aos="fade-up"><div class="stat-card"><div class="stat-ic bg-grad-green"><i class="bi bi-check2-circle"></i></div><div class="stat-n"><?= money($totalPaid) ?></div><div class="stat-label">Total paid</div></div></div>
  <div class="col-sm-6 col-lg-4" data-aos="fade-up" data-aos-delay="80"><div class="stat-card"><div class="stat-ic bg-grad-amber"><i class="bi bi-hourglass-split"></i></div><div class="stat-n"><?= money($totalDue) ?></div><div class="stat-label">Outstanding</div></div></div>
  <div class="col-lg-4 d-flex align-items-center" data-aos="fade-up" data-aos-delay="160">
    <?php if ($isStaff): ?><a href="<?= url('billing.php?action=new') ?>" class="btn btn-gradient w-100 btn-lg"><i class="bi bi-receipt me-2"></i>Create invoice</a><?php endif; ?>
  </div>
</div>

<?php if ($showNew): ?>
<div class="card-glass mb-4" data-aos="fade-down">
  <div class="card-header"><span><i class="bi bi-receipt-cutoff me-2"></i>New invoice</span></div>
  <div class="card-body">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="appointment_id" value="<?= $prefillAppt ?: '' ?>">
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Patient *</label>
          <select name="patient_id" class="form-select" required><option value="">Select patient…</option>
            <?php foreach ($patientsList as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $prefill && (int) $prefill['patient_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['full_name']) ?> (<?= e($p['mrn']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3"><label class="form-label">Tax (%)</label><input type="number" step="0.01" min="0" name="tax_rate" id="taxRate" class="form-control" value="8" oninput="recalc()"></div>
        <div class="col-md-3"><label class="form-label">Discount</label><input type="number" step="0.01" min="0" name="discount" id="discount" class="form-control" value="0" oninput="recalc()"></div>
      </div>
      <label class="form-label">Line items</label>
      <div id="itemRows"></div>
      <button type="button" class="btn btn-soft btn-sm mt-2" onclick="addItemRow()"><i class="bi bi-plus-lg me-1"></i>Add item</button>

      <div class="d-flex justify-content-end mt-3">
        <div class="text-end">
          <div class="text-muted small">Subtotal: <span id="sumSubtotal"><?= money(0) ?></span></div>
          <div class="text-muted small">Tax: <span id="sumTax"><?= money(0) ?></span></div>
          <div class="h5 mt-1">Total: <span class="gradient-text" id="sumTotal"><?= money(0) ?></span></div>
        </div>
      </div>
      <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-gradient"><i class="bi bi-check-lg me-1"></i>Save invoice</button>
        <a href="<?= url('billing.php') ?>" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>
<script>
const CUR = <?= json_encode(APP_CURRENCY) ?>;
function money(n){ return CUR + (Number(n)||0).toFixed(2); }
function addItemRow(desc='', qty=1, price=0){
  const wrap = document.getElementById('itemRows');
  const row = document.createElement('div');
  row.className = 'row g-2 align-items-end mb-2 item-row';
  row.innerHTML = `
    <div class="col-md-6"><input class="form-control form-control-sm" name="item_desc[]" placeholder="Description" value="${desc}"></div>
    <div class="col-md-2"><input type="number" min="1" class="form-control form-control-sm i-qty" name="item_qty[]" value="${qty}" oninput="recalc()"></div>
    <div class="col-md-3"><input type="number" step="0.01" min="0" class="form-control form-control-sm i-price" name="item_price[]" value="${price}" oninput="recalc()"></div>
    <div class="col-md-1"><button type="button" class="btn btn-ghost btn-sm text-danger w-100" onclick="this.closest('.item-row').remove();recalc()"><i class="bi bi-x-lg"></i></button></div>`;
  wrap.appendChild(row);
}
function recalc(){
  let sub = 0;
  document.querySelectorAll('.item-row').forEach(r=>{
    const q = parseFloat(r.querySelector('.i-qty').value)||0;
    const p = parseFloat(r.querySelector('.i-price').value)||0;
    sub += q*p;
  });
  const tax = sub * ((parseFloat(document.getElementById('taxRate').value)||0)/100);
  const disc = parseFloat(document.getElementById('discount').value)||0;
  document.getElementById('sumSubtotal').textContent = money(sub);
  document.getElementById('sumTax').textContent = money(tax);
  document.getElementById('sumTotal').textContent = money(Math.max(0, sub+tax-disc));
}
addItemRow('Consultation fee', 1, 0); recalc();
</script>
<?php endif; ?>

<div class="card-glass" data-aos="fade-up">
  <div class="card-header">
    <span><i class="bi bi-receipt me-2"></i>Invoices <span class="badge-soft ms-1"><?= count($invoices) ?></span></span>
    <form method="get"><select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">All</option><?php foreach (['unpaid','partial','paid','cancelled'] as $s): ?><option value="<?= $s ?>" <?= $s === $statusFilter ? 'selected' : '' ?>><?= e(label($s)) ?></option><?php endforeach; ?>
    </select></form>
  </div>
  <div class="card-body p-0">
    <?php if (!$invoices): ?>
      <div class="empty-state"><div class="ic"><i class="bi bi-receipt"></i></div>No invoices found.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="hms-table">
          <thead><tr><th>Invoice</th><th>Patient</th><th>Issued</th><th>Total</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($invoices as $inv): ?>
              <tr>
                <td><span class="badge-soft"><?= e($inv['invoice_no']) ?></span></td>
                <td><div class="fw-semibold"><?= e($inv['patient']) ?></div><div class="cell-sub"><?= e($inv['mrn']) ?></div></td>
                <td><?= format_date($inv['issued_at']) ?></td>
                <td class="fw-bold"><?= money($inv['total']) ?></td>
                <td><span class="badge bg-<?= status_badge($inv['status']) ?>"><?= e(label($inv['status'])) ?></span></td>
                <td class="text-end">
                  <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#inv<?= (int) $inv['id'] ?>"><i class="bi bi-eye"></i></button>
                  <?php if ($isStaff): ?>
                    <div class="dropdown d-inline">
                      <button class="btn btn-ghost btn-sm" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <?php foreach (['paid','partial','unpaid','cancelled'] as $s): if ($s === $inv['status']) continue; ?>
                          <li><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $inv['id'] ?>"><input type="hidden" name="status" value="<?= $s ?>"><button class="dropdown-item">Mark <?= e(label($s)) ?></button></form></li>
                        <?php endforeach; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="post" data-confirm="Delete invoice?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $inv['id'] ?>"><button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</button></form></li>
                      </ul>
                    </div>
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

<!-- Invoice detail modals -->
<?php foreach ($invoices as $inv): ?>
<div class="modal fade" id="inv<?= (int) $inv['id'] ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= e($inv['invoice_no']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-between mb-3">
          <div><div class="text-muted small">Billed to</div><div class="fw-bold"><?= e($inv['patient']) ?></div><div class="cell-sub"><?= e($inv['mrn']) ?></div></div>
          <div class="text-end"><div class="text-muted small">Issued</div><div><?= format_date($inv['issued_at']) ?></div><span class="badge bg-<?= status_badge($inv['status']) ?> mt-1"><?= e(label($inv['status'])) ?></span></div>
        </div>
        <div class="table-wrap"><table class="hms-table" style="min-width:auto">
          <thead><tr><th>Description</th><th>Qty</th><th>Unit</th><th class="text-end">Amount</th></tr></thead>
          <tbody>
            <?php foreach ($inv['items'] as $it): ?>
              <tr><td><?= e($it['description']) ?></td><td><?= (int) $it['quantity'] ?></td><td><?= money($it['unit_price']) ?></td><td class="text-end"><?= money($it['amount']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>
        <div class="d-flex justify-content-end mt-3"><div class="text-end">
          <div class="text-muted small">Subtotal: <?= money($inv['subtotal']) ?></div>
          <div class="text-muted small">Tax: <?= money($inv['tax']) ?></div>
          <div class="text-muted small">Discount: −<?= money($inv['discount']) ?></div>
          <div class="h5 mt-1">Total: <span class="gradient-text"><?= money($inv['total']) ?></span></div>
        </div></div>
      </div>
      <div class="modal-footer"><button class="btn btn-ghost" data-bs-dismiss="modal">Close</button><button class="btn btn-gradient" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button></div>
    </div>
  </div>
</div>
<?php endforeach; ?>

<?php include __DIR__ . '/partials/app_footer.php'; ?>
