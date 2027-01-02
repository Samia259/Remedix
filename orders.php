<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_role('customer');
$orders = q('SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id=o.id) AS items FROM orders o WHERE o.user_id=? ORDER BY o.created_at DESC', [$u['id']])->fetchAll();
$rxs = q('SELECT * FROM prescriptions WHERE user_id=? ORDER BY created_at DESC', [$u['id']])->fetchAll();
$pageTitle = 'My Orders';
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / My Orders</div><h1>My Orders</h1></div></div>
<div class="container">
  <div class="card">
    <div class="card-head"><h3>Order history</h3><a href="<?= url('shop.php') ?>" class="btn btn-primary btn-sm">+ New order</a></div>
    <?php if (!$orders): ?><p class="muted">You haven't placed any orders yet.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><strong>#<?= $o['id'] ?></strong> <?= $o['needs_prescription'] ? '<span class="badge badge-red">Rx</span>' : '' ?></td>
          <td><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></td>
          <td><?= (int)$o['items'] ?></td>
          <td><?= money($o['total']) ?></td>
          <td><?= status_badge($o['status']) ?></td>
          <td><?= status_badge($o['payment_status']) ?></td>
          <td style="white-space:nowrap"><a href="<?= url('order.php?id=' . $o['id']) ?>" class="btn btn-outline btn-xs">Track</a> <a href="<?= url('invoice.php?id=' . $o['id']) ?>" class="btn btn-ghost btn-xs">Invoice</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <div class="card" id="prescriptions">
    <div class="card-head"><h3>My prescriptions</h3><a href="<?= url('upload-prescription.php') ?>" class="btn btn-ghost btn-sm">Upload new</a></div>
    <?php if (!$rxs): ?><p class="muted">No prescriptions uploaded.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>#</th><th>Uploaded</th><th>Order</th><th>Status</th><th>Pharmacist note</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rxs as $r): ?>
        <tr><td><?= $r['id'] ?></td><td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
          <td><?= $r['order_id'] ? '<a href="' . url('order.php?id=' . $r['order_id']) . '">#' . $r['order_id'] . '</a>' : '-' ?></td>
          <td><?= status_badge($r['status']) ?></td><td><?= e($r['review_note'] ?: '-') ?></td>
          <td><a href="<?= url('prescription-file.php?id=' . $r['id']) ?>" target="_blank" class="btn btn-ghost btn-xs">View</a></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
