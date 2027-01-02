<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
$id = (int)($_GET['id'] ?? 0);
$o = q('SELECT o.*, u.name AS customer, u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?', [$id])->fetch();
if (!$o || ($u['role'] === 'customer' && $o['user_id'] != $u['id']) || ($u['role'] === 'delivery' && $o['delivery_man_id'] != $u['id'])) {
    flash('error', 'Invoice not found.'); redirect('index.php');
}
$items = q('SELECT oi.*, m.name, m.generic_name, b.batch_no FROM order_items oi JOIN medicines m ON m.id=oi.medicine_id LEFT JOIN medicine_batches b ON b.id=oi.batch_id WHERE oi.order_id=?', [$id])->fetchAll();
$pageTitle = 'Invoice #' . $id;
require __DIR__ . '/includes/header.php';
?>
<div class="container">
  <div class="invoice">
    <div class="invoice-head">
      <div>
        <div class="logo"><img src="<?= asset('img/logo.svg') ?>" alt="" width="40" height="40"><span class="logo-text">Remedi<span>x</span></span></div>
        <p class="muted mt-2">House 21, Road 11, Banani, Dhaka 1213<br>support@remedix.com · 09610-000000</p>
      </div>
      <div style="text-align:right">
        <h2 style="margin:0">INVOICE</h2>
        <p class="mt-0">#INV-<?= str_pad((string)$id, 6, '0', STR_PAD_LEFT) ?><br><?= e(date('d M Y', strtotime($o['created_at']))) ?><br><?= status_badge($o['status']) ?> <?= status_badge($o['payment_status']) ?></p>
      </div>
    </div>
    <p><strong>Billed to:</strong> <?= e($o['customer']) ?> (<?= e($o['email']) ?>)<br><strong>Ship to:</strong> <?= e($o['ship_to']) ?></p>
    <table class="table">
      <thead><tr><th>#</th><th>Medicine</th><th>Batch</th><th>Qty</th><th>Unit price</th><th style="text-align:right">Amount</th></tr></thead>
      <tbody>
      <?php foreach ($items as $i => $it): ?>
        <tr><td><?= $i + 1 ?></td><td><strong><?= e($it['name']) ?></strong><br><small class="muted"><?= e($it['generic_name']) ?></small></td><td><?= e($it['batch_no'] ?: '-') ?></td><td><?= (int)$it['quantity'] ?></td><td><?= money($it['price']) ?></td><td style="text-align:right"><?= money($it['price'] * $it['quantity']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div style="max-width:320px;margin-left:auto" class="mt-2">
      <div class="summary-row"><span>Subtotal</span><span><?= money($o['subtotal']) ?></span></div>
      <div class="summary-row"><span>Delivery</span><span><?= money($o['delivery_fee']) ?></span></div>
      <div class="summary-row summary-total"><span>Total</span><span><?= money($o['total']) ?></span></div>
      <p class="muted">Payment: <?= e($o['payment_method']) ?></p>
    </div>
    <p class="muted text-center mt-3">Thank you for choosing Remedix. This is a computer-generated invoice.</p>
    <div class="text-center no-print"><button onclick="window.print()" class="btn btn-primary">🖨 Print / Save as PDF</button></div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
