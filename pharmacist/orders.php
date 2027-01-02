<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('pharmacist');
$active = 'orders.php';

if (is_post()) {
    csrf_check();
    $id = (int)($_POST['order_id'] ?? 0);
    $o = q('SELECT * FROM orders WHERE id=?', [$id])->fetch();
    $action = $_POST['action'] ?? '';
    if (!$o) {
        flash('error', 'Order not found.');
    } elseif ($action === 'verify') {
        $err = verify_order($id);
        flash($err ? 'error' : 'success', $err ?: "Order #$id verified and stock deducted.");
    } elseif ($action === 'pack' && $o['status'] === 'Verified') {
        $rider = (int)($_POST['delivery_man_id'] ?? 0);
        $ok = q("SELECT id FROM users WHERE id=? AND role='delivery' AND status='active'", [$rider])->fetch();
        if (!$ok) { flash('error', 'Please choose a delivery man.'); }
        else {
            q("UPDATE orders SET status='Packed', delivery_man_id=? WHERE id=?", [$rider, $id]);
            add_history($id, 'Packed', 'Order packed and handed over to delivery.');
            flash('success', "Order #$id packed and assigned.");
        }
    } elseif ($action === 'cancel' && in_array($o['status'], ['Placed', 'Verified', 'Packed'], true)) {
        db()->beginTransaction();
        if ($o['status'] !== 'Placed') restock_order($id);
        q("UPDATE orders SET status='Cancelled' WHERE id=?", [$id]);
        add_history($id, 'Cancelled', 'Cancelled by pharmacist' . (trim($_POST['note'] ?? '') ? ': ' . mb_substr(trim($_POST['note']), 0, 200) : '.'));
        db()->commit();
        flash('info', "Order #$id cancelled" . ($o['status'] !== 'Placed' ? ' and stock returned.' : '.'));
    } else {
        flash('error', 'That action is not allowed for this order.');
    }
    redirect('orders.php?status=' . urlencode($_GET['status'] ?? 'Placed'));
}

$status = in_array($_GET['status'] ?? '', array_merge(ORDER_FLOW, ['Cancelled', 'All']), true) ? $_GET['status'] : 'Placed';
$sql = 'SELECT o.*, u.name AS customer, d.name AS rider,
          (SELECT status FROM prescriptions p WHERE p.order_id=o.id ORDER BY p.id DESC LIMIT 1) AS rx_status
        FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN users d ON d.id=o.delivery_man_id';
$orders = $status === 'All' ? q($sql . ' ORDER BY o.created_at DESC LIMIT 100')->fetchAll() : q($sql . ' WHERE o.status=? ORDER BY o.created_at', [$status])->fetchAll();
$riders = q("SELECT id, name FROM users WHERE role='delivery' AND status='active'")->fetchAll();
$pageTitle = 'Manage Orders';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Orders</h1></div>
<div class="tabs"><?php foreach (array_merge(ORDER_FLOW, ['Cancelled', 'All']) as $s): ?><a href="?status=<?= urlencode($s) ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= $s ?></a><?php endforeach; ?></div>
<div class="card">
  <?php if (!$orders): ?><p class="muted">No orders here.</p><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Rx</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><a href="<?= url('order.php?id=' . $o['id']) ?>"><strong>#<?= $o['id'] ?></strong></a></td>
        <td><?= e($o['customer']) ?></td>
        <td><?= e(date('d M, h:i A', strtotime($o['created_at']))) ?></td>
        <td><?= money($o['total']) ?></td>
        <td><?= $o['needs_prescription'] ? ($o['rx_status'] ? status_badge($o['rx_status']) : '<span class="badge badge-red">Missing</span>') : '-' ?></td>
        <td><?= status_badge($o['status']) ?><?= $o['rider'] ? '<br><small class="muted">🛵 ' . e($o['rider']) . '</small>' : '' ?></td>
        <td>
          <?php if ($o['status'] === 'Placed'): ?>
            <?php if (!$o['needs_prescription'] || $o['rx_status'] === 'Approved'): ?>
              <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button name="action" value="verify" class="btn btn-success btn-xs">Verify</button></form>
            <?php else: ?><a href="prescriptions.php" class="btn btn-ghost btn-xs">Review Rx</a><?php endif; ?>
          <?php elseif ($o['status'] === 'Verified'): ?>
            <form method="post" style="display:flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>">
              <select name="delivery_man_id" class="form-control" style="padding:5px;width:auto" required><option value="">Rider…</option><?php foreach ($riders as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select>
              <button name="action" value="pack" class="btn btn-primary btn-xs">Pack &amp; assign</button></form>
          <?php endif; ?>
          <?php if (in_array($o['status'], ['Placed', 'Verified', 'Packed'], true)): ?>
            <form method="post" class="inline-form" data-confirm="Cancel order #<?= $o['id'] ?>?"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button name="action" value="cancel" class="btn btn-ghost btn-xs">Cancel</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
