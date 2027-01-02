<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$active = 'index.php';
$sales = (float)q("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='Delivered'")->fetchColumn();
$ordersCount = (int)q('SELECT COUNT(*) FROM orders')->fetchColumn();
$customers = (int)q("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$pendingStaff = (int)q("SELECT COUNT(*) FROM users WHERE status='pending'")->fetchColumn();

// Monthly sales, last 6 months
$monthly = q("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, SUM(total) s FROM orders WHERE status='Delivered' AND created_at >= DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
$mLabels = $mData = [];
for ($i = 5; $i >= 0; $i--) { $ym = date('Y-m', strtotime("first day of -$i month")); $mLabels[] = date('M Y', strtotime($ym . '-01')); $mData[] = round((float)($monthly[$ym] ?? 0), 2); }
$byStatus = q('SELECT status, COUNT(*) c FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$top = q("SELECT m.name, SUM(oi.quantity) qty FROM order_items oi JOIN medicines m ON m.id=oi.medicine_id JOIN orders o ON o.id=oi.order_id WHERE o.status<>'Cancelled' GROUP BY m.id ORDER BY qty DESC LIMIT 6")->fetchAll();
$byCat = q("SELECT c.name, SUM(oi.quantity*oi.price) s FROM order_items oi JOIN medicines m ON m.id=oi.medicine_id JOIN categories c ON c.id=m.category_id JOIN orders o ON o.id=oi.order_id WHERE o.status='Delivered' GROUP BY c.id ORDER BY s DESC")->fetchAll();
$recent = q('SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 6')->fetchAll();
$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Admin Dashboard</h1><a href="reports.php" class="btn btn-primary btn-sm">📈 Reports</a></div>
<div class="kpis">
  <div class="kpi k-mint"><span>Total sales (delivered)</span><strong><?= money($sales) ?></strong></div>
  <div class="kpi"><span>Total orders</span><strong><?= $ordersCount ?></strong></div>
  <div class="kpi k-accent"><span>Customers</span><strong><?= $customers ?></strong></div>
  <a class="kpi k-warn" href="users.php?status=pending"><span>Pending approvals</span><strong><?= $pendingStaff ?></strong></a>
</div>
<div class="grid-2">
  <div class="card"><h3>Monthly sales</h3><div class="chart-box"><canvas id="salesChart"></canvas></div></div>
  <div class="card"><h3>Orders by status</h3><div class="chart-box"><canvas id="statusChart"></canvas></div></div>
  <div class="card"><h3>Top medicines (units)</h3><div class="chart-box"><canvas id="topChart"></canvas></div></div>
  <div class="card"><h3>Sales by category</h3><div class="chart-box"><canvas id="catChart"></canvas></div></div>
</div>
<div class="card">
  <div class="card-head"><h3>Recent orders</h3><a href="orders.php" class="link-arrow">All orders →</a></div>
  <table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?><tr><td><a href="<?= url('order.php?id=' . $o['id']) ?>">#<?= $o['id'] ?></a></td><td><?= e($o['customer']) ?></td><td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td><td><?= money($o['total']) ?></td><td><?= status_badge($o['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
</div>
<?php
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script><script>
const C = ["#1f5fd6","#ff6a3d","#12b886","#f08c00","#7048e8","#e03131","#0c8599","#868e96"];
Chart.defaults.font.family = "Plus Jakarta Sans, sans-serif";
new Chart(salesChart, {type:"line", data:{labels:' . json_encode($mLabels) . ', datasets:[{label:"Sales (৳)", data:' . json_encode($mData) . ', borderColor:C[0], backgroundColor:"rgba(31,95,214,.12)", fill:true, tension:.35, pointRadius:4}]}, options:{maintainAspectRatio:false, plugins:{legend:{display:false}}}});
new Chart(statusChart, {type:"doughnut", data:{labels:' . json_encode(array_keys($byStatus)) . ', datasets:[{data:' . json_encode(array_map('intval', array_values($byStatus))) . ', backgroundColor:C}]}, options:{maintainAspectRatio:false, plugins:{legend:{position:"right"}}}});
new Chart(topChart, {type:"bar", data:{labels:' . json_encode(array_column($top, 'name')) . ', datasets:[{label:"Units sold", data:' . json_encode(array_map('intval', array_column($top, 'qty'))) . ', backgroundColor:C[0], borderRadius:6}]}, options:{indexAxis:"y", maintainAspectRatio:false, plugins:{legend:{display:false}}}});
new Chart(catChart, {type:"pie", data:{labels:' . json_encode(array_column($byCat, 'name')) . ', datasets:[{data:' . json_encode(array_map('floatval', array_column($byCat, 's'))) . ', backgroundColor:C}]}, options:{maintainAspectRatio:false, plugins:{legend:{position:"right"}}}});
</script>';
require __DIR__ . '/../includes/dash_end.php';
require __DIR__ . '/../includes/footer.php';
