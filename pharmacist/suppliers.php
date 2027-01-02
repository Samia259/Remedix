<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('pharmacist');
$active = 'suppliers.php';
if (is_post()) {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '' || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) flash('error', 'Enter a supplier name and a valid email (optional).');
    else { q('INSERT INTO suppliers (name, phone, email) VALUES (?,?,?)', [$name, trim($_POST['phone'] ?? '') ?: null, $email ?: null]); flash('success', 'Supplier added.'); }
    redirect('suppliers.php');
}
$rows = q('SELECT s.*, (SELECT COUNT(*) FROM medicine_batches b WHERE b.supplier_id=s.id) AS batches FROM suppliers s ORDER BY s.name')->fetchAll();
$pageTitle = 'Suppliers';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Suppliers</h1></div>
<div class="grid-2">
  <div class="card"><h3>Add supplier</h3>
    <form method="post"><?= csrf_field() ?>
      <div class="form-group"><label>Name</label><input class="form-control" name="name" required></div>
      <div class="form-group"><label>Phone</label><input class="form-control" name="phone"></div>
      <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email"></div>
      <button class="btn btn-primary">Add supplier</button>
    </form>
  </div>
  <div class="card"><h3>All suppliers</h3>
    <table class="table"><thead><tr><th>Name</th><th>Contact</th><th>Batches</th></tr></thead><tbody>
      <?php foreach ($rows as $s): ?><tr><td><strong><?= e($s['name']) ?></strong></td><td><?= e($s['phone'] ?? '-') ?><br><small class="muted"><?= e($s['email'] ?? '') ?></small></td><td><?= (int)$s['batches'] ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
