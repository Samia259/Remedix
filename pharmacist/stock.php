<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('pharmacist');
$active = 'stock.php';

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'stock_in') {
        $mid = (int)($_POST['medicine_id'] ?? 0);
        $batch = trim($_POST['batch_no'] ?? '');
        $qty = (int)($_POST['quantity'] ?? 0);
        $exp = $_POST['expiry_date'] ?? '';
        $sup = (int)($_POST['supplier_id'] ?? 0) ?: null;
        $cost = ($_POST['purchase_price'] ?? '') === '' ? null : (float)$_POST['purchase_price'];
        $d = DateTime::createFromFormat('Y-m-d', $exp);
        if (!$mid || $batch === '' || $qty <= 0 || !$d) flash('error', 'Medicine, batch number, a positive quantity and expiry date are required.');
        elseif ($d <= new DateTime('today')) flash('error', 'You cannot stock in an expired batch.');
        else {
            q('INSERT INTO medicine_batches (medicine_id,supplier_id,batch_no,quantity,purchase_price,expiry_date) VALUES (?,?,?,?,?,?)', [$mid, $sup, $batch, $qty, $cost, $exp]);
            flash('success', "Stock-in recorded: $qty units, batch $batch.");
        }
    } elseif ($action === 'dispose') {
        q('UPDATE medicine_batches SET quantity=0 WHERE id=? AND expiry_date <= CURDATE()', [(int)$_POST['batch_id']]);
        flash('info', 'Expired batch disposed (quantity set to 0).');
    }
    redirect('stock.php' . (isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : ''));
}

$filter = $_GET['filter'] ?? 'all';
$medId = (int)($_GET['medicine_id'] ?? 0);
$where = 'WHERE 1';
$params = [];
if ($filter === 'expired') $where .= ' AND b.expiry_date <= CURDATE() AND b.quantity > 0';
if ($filter === 'near') { $where .= ' AND b.expiry_date > CURDATE() AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) AND b.quantity > 0'; $params[] = NEAR_EXPIRY_DAYS; }
if ($medId) { $where .= ' AND b.medicine_id = ?'; $params[] = $medId; }
$batches = q("SELECT b.*, m.name, s.name AS supplier, DATEDIFF(b.expiry_date, CURDATE()) AS days_left
              FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id LEFT JOIN suppliers s ON s.id=b.supplier_id $where ORDER BY b.expiry_date", $params)->fetchAll();
$meds = q('SELECT id, name, strength FROM medicines ORDER BY name')->fetchAll();
$suppliers = q('SELECT id, name FROM suppliers ORDER BY name')->fetchAll();
$pageTitle = 'Stock & Batches';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Stock-in &amp; Batches</h1></div>
<div class="card">
  <h3>New stock-in entry</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="stock_in">
    <div class="form-row-3">
      <div class="form-group"><label>Medicine</label><select class="form-control" name="medicine_id" required><option value="">Choose…</option><?php foreach ($meds as $m): ?><option value="<?= $m['id'] ?>" <?= $medId === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?> <?= e($m['strength']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Batch number</label><input class="form-control" name="batch_no" required placeholder="e.g. PCM-2502"></div>
      <div class="form-group"><label>Supplier</label><select class="form-control" name="supplier_id"><option value="">-</option><?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-row-3">
      <div class="form-group"><label>Quantity</label><input class="form-control" type="number" min="1" name="quantity" required></div>
      <div class="form-group"><label>Purchase price / unit (৳)</label><input class="form-control" type="number" step="0.01" min="0" name="purchase_price"></div>
      <div class="form-group"><label>Expiry date</label><input class="form-control" type="date" name="expiry_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
    </div>
    <button class="btn btn-primary">Add stock</button>
  </form>
</div>
<div class="tabs">
  <a href="stock.php" class="<?= $filter === 'all' && !$medId ? 'active' : '' ?>">All batches</a>
  <a href="?filter=near" class="<?= $filter === 'near' ? 'active' : '' ?>">Near expiry</a>
  <a href="?filter=expired" class="<?= $filter === 'expired' ? 'active' : '' ?>">Expired</a>
</div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Medicine</th><th>Batch</th><th>Supplier</th><th>Qty</th><th>Expiry</th><th>State</th><th></th></tr></thead>
    <tbody>
    <?php if (!$batches): ?><tr><td colspan="7" class="muted">No batches.</td></tr><?php endif; ?>
    <?php foreach ($batches as $b): $dl = (int)$b['days_left']; ?>
      <tr>
        <td><?= e($b['name']) ?></td><td><?= e($b['batch_no']) ?></td><td><?= e($b['supplier'] ?? '-') ?></td><td><strong><?= (int)$b['quantity'] ?></strong></td>
        <td><?= e(date('d M Y', strtotime($b['expiry_date']))) ?></td>
        <td><?php if ($dl <= 0): ?><span class="badge badge-red">Expired · blocked</span><?php elseif ($dl <= NEAR_EXPIRY_DAYS): ?><span class="badge badge-orange"><?= $dl ?> days left</span><?php else: ?><span class="badge badge-green">Valid</span><?php endif; ?></td>
        <td><?php if ($dl <= 0 && $b['quantity'] > 0): ?><form method="post" data-confirm="Dispose this expired batch?"><?= csrf_field() ?><input type="hidden" name="action" value="dispose"><input type="hidden" name="batch_id" value="<?= $b['id'] ?>"><button class="btn btn-danger btn-xs">Dispose</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
