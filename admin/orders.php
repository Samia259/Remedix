<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$active = 'orders.php';
if (is_post()) {
    csrf_check();
    $id = (int)($_POST['order_id'] ?? 0);
    $o = q('SELECT * FROM orders WHERE id=?', [$id])->fetch();
    if ($o && ($_POST['action'] ?? '') === 'cancel' && !in_array($o['status'], ['Delivered', 'Cancelled'], true)) {
        db()->beginTransaction();
        if ($o['status'] !== 'Placed') restock_order($id);
        q("UPDATE orders SET status='Cancelled' WHERE id=?", [$id]);
        add_history($id, 'Cancelled', 'Cancelled by admin.');
        db()->commit();
        flash('info', "Order #$id cancelled.");
    } elseif ($o && ($_POST['action'] ?? '') === 'assign' && $o['status'] === 'Packed') {
        $rider = (int)$_POST['delivery_man_id'];
        if (q("SELECT id FROM users WHERE id=? AND role='delivery' AND status='active'", [$rider])->fetch()) {
            q('UPDATE orders SET delivery_man_id=? WHERE id=?', [$rider, $id]);
            add_history($id, 'Packed', 'Delivery man reassigned by admin.');
            flash('success', 'Rider reassigned.');
        }
    }
    redirect('orders.php?' . http_build_query($_GET));
}
$status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$where = ['1']; $params = [];
if (in_array($status, array_merge(ORDER_FLOW, ['Cancelled']), true)) { $where[] = 'o.status=?'; $params[] = $status; }
if ($search !== '') { $where[] = '(u.name LIKE ? OR o.id = ?)'; array_push($params, "%$search%", (int)$search); }
$w = implode(' AND ', $where);
$total = (int)q("SELECT COUNT(*) FROM orders o JOIN users u ON u.id=o.user_id WHERE $w", $params)->fetchColumn();
$per = 15; $pages = (int)ceil($total / $per); $off = ($page - 1) * $per;
$orders = q("SELECT o.*, u.name AS customer, d.name AS rider FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN users d ON d.id=o.delivery_man_id WHERE $w ORDER BY o.created_at DESC LIMIT $per OFFSET $off", $params)->fetchAll();
$riders = q("SELECT id, name FROM users WHERE role='delivery' AND status='active'")->fetchAll();
$pageTitle = 'All Orders';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Orders</h1>
  <form method="get" style="display:flex;gap:6px"><input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Order # or customer" style="padding:8px 12px"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="btn btn-ghost btn-sm">Search</button></form>
</div>
<div class="tabs"><a href="?" class="<?= $status === '' ? 'active' : '' ?>">All</a><?php foreach (array_merge(ORDER_FLOW, ['Cancelled']) as $s): ?><a href="?status=<?= urlencode($s) ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= $s ?></a><?php endforeach; ?></div>
<div class="card"><div class="table-wrap"><table class="table">
  <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th>Rider</th><th></th></tr></thead>
  <tbody>
  <?php if (!$orders): ?><tr><td colspan="8" class="muted">No orders.</td></tr><?php endif; ?>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><a href="<?= url('order.php?id=' . $o['id']) ?>"><strong>#<?= $o['id'] ?></strong></a></td><td><?= e($o['customer']) ?></td>
      <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td><td><?= money($o['total']) ?></td>
      <td><?= status_badge($o['status']) ?></td><td><?= status_badge($o['payment_status']) ?></td>
      <td><?php if ($o['status'] === 'Packed'): ?>
        <form method="post" style="display:flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><input type="hidden" name="action" value="assign">
          <select name="delivery_man_id" class="form-control" style="padding:4px;width:auto" onchange="this.form.submit()"><?php foreach ($riders as $r): ?><option value="<?= $r['id'] ?>" <?= $o['delivery_man_id'] == $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></form>
        <?php else: ?><?= e($o['rider'] ?? '-') ?><?php endif; ?></td>
      <td style="white-space:nowrap"><a href="<?= url('invoice.php?id=' . $o['id']) ?>" class="btn btn-ghost btn-xs">Invoice</a>
        <?php if (!in_array($o['status'], ['Delivered', 'Cancelled'], true)): ?><form method="post" class="inline-form" data-confirm="Cancel order #<?= $o['id'] ?>?"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button name="action" value="cancel" class="btn btn-ghost btn-xs">Cancel</button></form><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div><?= pagination($page, $pages) ?></div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
