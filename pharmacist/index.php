<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('pharmacist');
$active = 'index.php';
$pendingRx = (int)q("SELECT COUNT(*) FROM prescriptions WHERE status='Pending'")->fetchColumn();
$toVerify  = (int)q("SELECT COUNT(*) FROM orders WHERE status='Placed'")->fetchColumn();
$toPack    = (int)q("SELECT COUNT(*) FROM orders WHERE status='Verified'")->fetchColumn();
$lowStock = q("SELECT m.id, m.name, m.low_stock_threshold, COALESCE(SUM(CASE WHEN b.expiry_date > CURDATE() THEN b.quantity END),0) AS stock
               FROM medicines m LEFT JOIN medicine_batches b ON b.medicine_id=m.id WHERE m.is_active=1
               GROUP BY m.id HAVING stock <= m.low_stock_threshold ORDER BY stock")->fetchAll();
$nearExpiry = q("SELECT b.*, m.name, DATEDIFF(b.expiry_date, CURDATE()) AS days_left FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id
                 WHERE b.quantity > 0 AND b.expiry_date > CURDATE() AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY b.expiry_date", [NEAR_EXPIRY_DAYS])->fetchAll();
$expired = q("SELECT b.*, m.name FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.quantity > 0 AND b.expiry_date <= CURDATE() ORDER BY b.expiry_date")->fetchAll();
$pageTitle = 'Pharmacist Dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Pharmacist Dashboard</h1><a href="stock.php" class="btn btn-primary btn-sm">+ Stock-in</a></div>
<div class="kpis">
  <a class="kpi k-accent" href="prescriptions.php"><span>Pending prescriptions</span><strong><?= $pendingRx ?></strong></a>
  <a class="kpi" href="orders.php?status=Placed"><span>Orders to verify</span><strong><?= $toVerify ?></strong></a>
  <a class="kpi k-mint" href="orders.php?status=Verified"><span>Orders to pack</span><strong><?= $toPack ?></strong></a>
  <a class="kpi k-red" href="stock.php?filter=expired"><span>Expired batches in store</span><strong><?= count($expired) ?></strong></a>
</div>
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>⚠️ Low stock</h3><span class="badge badge-orange"><?= count($lowStock) ?></span></div>
    <?php if (!$lowStock): ?><p class="muted">All medicines are above their low-stock level.</p><?php else: ?>
    <table class="table"><thead><tr><th>Medicine</th><th>Valid stock</th><th>Alert at</th><th></th></tr></thead><tbody>
      <?php foreach ($lowStock as $l): ?><tr><td><?= e($l['name']) ?></td><td><strong class="<?= $l['stock'] == 0 ? 'stock-out' : 'stock-low' ?>"><?= (int)$l['stock'] ?></strong></td><td><?= (int)$l['low_stock_threshold'] ?></td><td><a class="btn btn-ghost btn-xs" href="stock.php?medicine_id=<?= $l['id'] ?>">Restock</a></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </div>
  <div class="card">
    <div class="card-head"><h3>⏳ Near expiry (<?= NEAR_EXPIRY_DAYS ?> days)</h3><span class="badge badge-orange"><?= count($nearExpiry) ?></span></div>
    <?php if (!$nearExpiry): ?><p class="muted">No batches expiring soon.</p><?php else: ?>
    <table class="table"><thead><tr><th>Medicine</th><th>Batch</th><th>Qty</th><th>Expires</th></tr></thead><tbody>
      <?php foreach ($nearExpiry as $b): ?><tr><td><?= e($b['name']) ?></td><td><?= e($b['batch_no']) ?></td><td><?= (int)$b['quantity'] ?></td><td><span class="badge badge-orange"><?= (int)$b['days_left'] ?> days</span></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </div>
</div>
<?php if ($expired): ?>
<div class="card">
  <div class="card-head"><h3>⛔ Expired batches (blocked from sale)</h3><a href="stock.php?filter=expired" class="btn btn-danger btn-sm">Review &amp; dispose</a></div>
  <table class="table"><thead><tr><th>Medicine</th><th>Batch</th><th>Qty</th><th>Expired on</th></tr></thead><tbody>
    <?php foreach ($expired as $b): ?><tr><td><?= e($b['name']) ?></td><td><?= e($b['batch_no']) ?></td><td><?= (int)$b['quantity'] ?></td><td><span class="badge badge-red"><?= e(date('d M Y', strtotime($b['expiry_date']))) ?></span></td></tr><?php endforeach; ?>
  </tbody></table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
