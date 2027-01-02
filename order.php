<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
$id = (int)($_GET['id'] ?? 0);
$order = q('SELECT o.*, d.name AS rider_name, d.phone AS rider_phone FROM orders o LEFT JOIN users d ON d.id=o.delivery_man_id WHERE o.id=?', [$id])->fetch();
// Customers see only their orders; staff can see all.
if (!$order || ($u['role'] === 'customer' && $order['user_id'] != $u['id']) || $u['role'] === 'delivery' && $order['delivery_man_id'] != $u['id']) {
    flash('error', 'Order not found.'); redirect($u['role'] === 'customer' ? 'orders.php' : dashboard_path($u['role']));
}

// Customer can cancel while the order is still "Placed"
if (is_post() && ($_POST['action'] ?? '') === 'cancel' && $u['role'] === 'customer') {
    csrf_check();
    if ($order['status'] === 'Placed') {
        q("UPDATE orders SET status='Cancelled' WHERE id=?", [$id]);
        add_history($id, 'Cancelled', 'Cancelled by customer.');
        flash('success', 'Your order has been cancelled.');
    } else {
        flash('error', 'This order can no longer be cancelled.');
    }
    redirect('order.php?id=' . $id);
}

$items = q('SELECT oi.*, m.name, m.image, m.generic_name FROM order_items oi JOIN medicines m ON m.id=oi.medicine_id WHERE oi.order_id=?', [$id])->fetchAll();
$history = q('SELECT * FROM order_status_history WHERE order_id=? ORDER BY created_at, id', [$id])->fetchAll();
$rx = q('SELECT * FROM prescriptions WHERE order_id=? ORDER BY id DESC LIMIT 1', [$id])->fetch();
$currentIdx = array_search($order['status'], ORDER_FLOW, true);
$pageTitle = 'Order #' . $id;
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('orders.php') ?>">My Orders</a> / #<?= $id ?></div><h1>Order #<?= $id ?> <?= status_badge($order['status']) ?></h1></div></div>
<div class="container">
  <div class="card">
    <div class="card-head">
      <h3>Track your order</h3>
      <div>
        <a href="<?= url('invoice.php?id=' . $id) ?>" class="btn btn-ghost btn-sm">🧾 Invoice</a>
        <?php if ($u['role'] === 'customer' && $order['status'] === 'Placed'): ?>
          <form method="post" class="inline-form" data-confirm="Cancel this order?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn-danger btn-sm">Cancel order</button></form>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($order['status'] === 'Cancelled'): ?>
      <div class="alert alert-error">This order was cancelled.</div>
    <?php else: ?>
      <div class="tracker">
        <?php foreach (ORDER_FLOW as $i => $st): ?>
          <div class="track-step <?= $currentIdx !== false && $i <= $currentIdx ? 'done' : '' ?>"><div class="dot"><?= $currentIdx !== false && $i <= $currentIdx ? '✓' : $i + 1 ?></div><?= e($st) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($order['needs_prescription'] && $order['status'] === 'Placed'): ?>
      <div class="alert alert-<?= ($rx && $rx['status'] === 'Rejected') ? 'error' : 'info' ?> mt-2">
        <?php if (!$rx): ?>No prescription has been uploaded for this order yet. <a href="<?= url('upload-prescription.php?order=' . $id) ?>"><b>Upload now</b></a>
        <?php elseif ($rx['status'] === 'Rejected'): ?>Your prescription was rejected: <?= e($rx['review_note'] ?: 'not valid') ?>. <a href="<?= url('upload-prescription.php?order=' . $id) ?>"><b>Upload a new one</b></a>
        <?php else: ?>Your prescription is waiting for pharmacist review. We'll confirm your order shortly.<?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($order['rider_name'] && in_array($order['status'], ['Packed', 'Out for Delivery'], true)): ?>
      <p class="mt-2">🛵 Your rider: <strong><?= e($order['rider_name']) ?></strong> · <a href="tel:<?= e($order['rider_phone']) ?>"><?= e($order['rider_phone']) ?></a></p>
    <?php endif; ?>
  </div>

  <div class="grid-2">
    <div class="card">
      <h3>Items</h3>
      <?php foreach ($items as $it): ?>
        <div class="cell-flex" style="padding:8px 0;border-bottom:1px solid var(--line)">
          <img class="thumb" style="width:48px;height:48px;object-fit:cover;border-radius:8px" src="<?= e(img_src($it['image'])) ?>" alt="" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'">
          <div style="flex:1"><a href="<?= url('product.php?id=' . $it['medicine_id']) ?>"><strong><?= e($it['name']) ?></strong></a><br><small class="muted"><?= (int)$it['quantity'] ?> × <?= money($it['price']) ?></small></div>
          <strong><?= money($it['price'] * $it['quantity']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="summary-row mt-2"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
      <div class="summary-row"><span>Delivery</span><span><?= money($order['delivery_fee']) ?></span></div>
      <div class="summary-row summary-total"><span>Total (<?= e($order['payment_method']) ?>)</span><span><?= money($order['total']) ?></span></div>
    </div>
    <div>
      <div class="card"><h3>Delivery address</h3><p class="mt-0"><?= e($order['ship_to']) ?></p><?php if ($order['note']): ?><p class="muted">Note: <?= e($order['note']) ?></p><?php endif; ?></div>
      <div class="card"><h3>Order timeline</h3>
        <ul class="timeline">
          <?php foreach ($history as $h): ?><li><strong><?= e($h['status']) ?></strong> <small class="muted">· <?= e(date('d M Y, h:i A', strtotime($h['created_at']))) ?></small><?php if ($h['note']): ?><br><span class="muted"><?= e($h['note']) ?></span><?php endif; ?></li><?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
