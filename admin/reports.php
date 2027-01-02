<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$active = 'reports.php';
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-6 months'));
$to = $_GET['to'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $from)) $from = date('Y-m-d', strtotime('-6 months'));
if (!DateTime::createFromFormat('Y-m-d', $to)) $to = date('Y-m-d');
$range = [$from . ' 00:00:00', $to . ' 23:59:59'];

$salesRows = q("SELECT o.id, o.created_at, u.name customer, o.status, o.payment_status, o.subtotal, o.delivery_fee, o.total
                FROM orders o JOIN users u ON u.id=o.user_id WHERE o.created_at BETWEEN ? AND ? ORDER BY o.created_at DESC", $range)->fetchAll();
$topRows = q("SELECT m.name, m.generic_name, SUM(oi.quantity) units, SUM(oi.quantity*oi.price) revenue
              FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN medicines m ON m.id=oi.medicine_id
              WHERE o.status<>'Cancelled' AND o.created_at BETWEEN ? AND ? GROUP BY m.id ORDER BY units DESC LIMIT 20", $range)->fetchAll();
$stockRows = q("SELECT m.name, m.generic_name, m.low_stock_threshold,
                  COALESCE(SUM(CASE WHEN b.expiry_date > CURDATE() THEN b.quantity END),0) valid_stock,
                  COALESCE(SUM(CASE WHEN b.expiry_date <= CURDATE() THEN b.quantity END),0) expired_stock,
                  MIN(CASE WHEN b.expiry_date > CURDATE() AND b.quantity>0 THEN b.expiry_date END) next_expiry
                FROM medicines m LEFT JOIN medicine_batches b ON b.medicine_id=m.id GROUP BY m.id ORDER BY valid_stock")->fetchAll();

// CSV export
$export = $_GET['export'] ?? '';
if (in_array($export, ['sales', 'top', 'stock'], true)) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="remedix-' . $export . '-report-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
    $rows = ['sales' => $salesRows, 'top' => $topRows, 'stock' => $stockRows][$export];
    if ($rows) fputcsv($out, array_keys($rows[0]));
    foreach ($rows as $r) {
        // Guard against CSV/formula injection when opened in Excel
        fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v, $r));
    }
    exit;
}

$delivered = array_filter($salesRows, fn($r) => $r['status'] === 'Delivered');
$revenue = array_sum(array_column($delivered, 'total'));
$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
$qs = fn($x) => '?' . http_build_query(['from' => $from, 'to' => $to, 'export' => $x]);
?>
<div class="dash-title"><h1>Reports &amp; Export</h1><button onclick="window.print()" class="btn btn-ghost btn-sm no-print">🖨 Print / Save PDF</button></div>
<form class="card no-print" method="get" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
  <div><label class="muted">From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div><label class="muted">To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <button class="btn btn-primary">Apply</button>
</form>
<div class="kpis">
  <div class="kpi k-mint"><span>Revenue (delivered)</span><strong><?= money($revenue) ?></strong></div>
  <div class="kpi"><span>Orders in range</span><strong><?= count($salesRows) ?></strong></div>
  <div class="kpi k-accent"><span>Delivered</span><strong><?= count($delivered) ?></strong></div>
  <div class="kpi k-warn"><span>Avg. order value</span><strong><?= money($delivered ? $revenue / count($delivered) : 0) ?></strong></div>
</div>

<div class="card">
  <div class="card-head"><h3>Sales report</h3><a class="btn btn-outline btn-sm no-print" href="<?= e($qs('sales')) ?>">⬇ CSV</a></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Status</th><th>Payment</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($salesRows as $r): ?><tr><td>#<?= $r['id'] ?></td><td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= e($r['customer']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= status_badge($r['payment_status']) ?></td><td><?= money($r['total']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Top medicines</h3><a class="btn btn-outline btn-sm no-print" href="<?= e($qs('top')) ?>">⬇ CSV</a></div>
    <table class="table"><thead><tr><th>Medicine</th><th>Units</th><th>Revenue</th></tr></thead><tbody>
      <?php foreach ($topRows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= (int)$r['units'] ?></td><td><?= money($r['revenue']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card">
    <div class="card-head"><h3>Stock report</h3><a class="btn btn-outline btn-sm no-print" href="<?= e($qs('stock')) ?>">⬇ CSV</a></div>
    <table class="table"><thead><tr><th>Medicine</th><th>Valid</th><th>Expired</th><th>Next expiry</th></tr></thead><tbody>
      <?php foreach ($stockRows as $r): ?><tr><td><?= e($r['name']) ?></td><td class="<?= $r['valid_stock'] <= $r['low_stock_threshold'] ? 'stock-low' : '' ?>"><?= (int)$r['valid_stock'] ?></td><td class="<?= $r['expired_stock'] ? 'stock-out' : '' ?>"><?= (int)$r['expired_stock'] ?></td><td><?= $r['next_expiry'] ? e(date('d M Y', strtotime($r['next_expiry']))) : '-' ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
