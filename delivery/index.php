<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('delivery');
$active = 'index.php';

if (is_post()) {
    csrf_check();
    $id = (int)($_POST['order_id'] ?? 0);
    $o = q('SELECT * FROM orders WHERE id=? AND delivery_man_id=?', [$id, $user['id']])->fetch();
    $action = $_POST['action'] ?? '';
    if (!$o) flash('error', 'Order not found.');
    elseif ($action === 'accept' && $o['status'] === 'Packed') {
        q("UPDATE orders SET status='Out for Delivery' WHERE id=?", [$id]);
        add_history($id, 'Out for Delivery', 'Rider ' . $user['name'] . ' picked up the order.');
        flash('success', "Order #$id is now out for delivery.");
    } elseif ($action === 'delivered' && $o['status'] === 'Out for Delivery') {
        q("UPDATE orders SET status='Delivered', payment_status='Paid' WHERE id=?", [$id]);
        add_history($id, 'Delivered', 'Delivered. Cash collected: ' . money($o['total']) . '.');
        flash('success', "Order #$id delivered and cash collected.");
    } else flash('error', 'That action is not allowed.');
    redirect('index.php');
}

$active_orders = q("SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id=o.user_id WHERE o.delivery_man_id=? AND o.status IN ('Packed','Out for Delivery') ORDER BY o.status DESC, o.created_at", [$user['id']])->fetchAll();
$done = q("SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id=o.user_id WHERE o.delivery_man_id=? AND o.status='Delivered' ORDER BY o.created_at DESC LIMIT 20", [$user['id']])->fetchAll();
$todayCash = (float)q("SELECT COALESCE(SUM(o.total),0) FROM orders o JOIN order_status_history h ON h.order_id=o.id AND h.status='Delivered' WHERE o.delivery_man_id=? AND DATE(h.created_at)=CURDATE()", [$user['id']])->fetchColumn();
$totalDelivered = (int)q("SELECT COUNT(*) FROM orders WHERE delivery_man_id=? AND status='Delivered'", [$user['id']])->fetchColumn();
$pageTitle = 'My Deliveries';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>My Deliveries</h1></div>
<div class="kpis">
  <div class="kpi"><span>Waiting for pickup</span><strong><?= count(array_filter($active_orders, fn($o) => $o['status'] === 'Packed')) ?></strong></div>
  <div class="kpi k-accent"><span>Out for delivery</span><strong><?= count(array_filter($active_orders, fn($o) => $o['status'] === 'Out for Delivery')) ?></strong></div>
  <div class="kpi k-mint"><span>Cash collected today</span><strong><?= money($todayCash) ?></strong></div>
  <div class="kpi k-warn"><span>Total delivered</span><strong><?= $totalDelivered ?></strong></div>
</div>
<div class="card">
  <h3>Active orders</h3>
  <?php if (!$active_orders): ?><p class="muted">No orders assigned right now.</p><?php endif; ?>
  <?php foreach ($active_orders as $o): ?>
    <div class="address-option" style="cursor:default;justify-content:space-between;flex-wrap:wrap">
      <div>
        <strong>Order #<?= $o['id'] ?></strong> <?= status_badge($o['status']) ?><br>
        <span>👤 <?= e($o['customer']) ?></span><br>
        <span class="muted">📍 <?= e($o['ship_to']) ?></span>
        <?php if ($o['note']): ?><br><small class="muted">Note: <?= e($o['note']) ?></small><?php endif; ?>
      </div>
      <div style="text-align:right">
        <div class="big-price" style="font-size:22px"><?= money($o['total']) ?></div>
        <small class="muted">Collect in cash</small><br>
        <form method="post" class="mt-2" <?= $o['status'] === 'Out for Delivery' ? 'data-confirm="Confirm delivery and cash collected?"' : '' ?>><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>">
          <?php if ($o['status'] === 'Packed'): ?><button name="action" value="accept" class="btn btn-primary btn-sm">Accept &amp; start delivery</button>
          <?php else: ?><button name="action" value="delivered" class="btn btn-success btn-sm">✓ Delivered &amp; cash collected</button><?php endif; ?>
        </form>
        <a href="<?= url('invoice.php?id=' . $o['id']) ?>" class="btn btn-ghost btn-xs mt-2">Invoice</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<div class="card">
  <h3>Recently delivered</h3>
  <table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Amount</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($done as $o): ?><tr><td>#<?= $o['id'] ?></td><td><?= e($o['customer']) ?></td><td><?= money($o['total']) ?></td><td><?= status_badge('Delivered') ?></td></tr><?php endforeach; ?>
    <?php if (!$done): ?><tr><td colspan="4" class="muted">None yet.</td></tr><?php endif; ?>
  </tbody></table>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
