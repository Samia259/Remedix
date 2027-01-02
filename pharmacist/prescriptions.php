<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('pharmacist');
$active = 'prescriptions.php';

if (is_post()) {
    csrf_check();
    $rx = q('SELECT * FROM prescriptions WHERE id=?', [(int)($_POST['id'] ?? 0)])->fetch();
    $decision = $_POST['decision'] ?? '';
    $note = mb_substr(trim($_POST['note'] ?? ''), 0, 255) ?: null;
    if (!$rx || $rx['status'] !== 'Pending' || !in_array($decision, ['Approved', 'Rejected'], true)) {
        flash('error', 'Invalid request.');
    } elseif ($decision === 'Rejected' && !$note) {
        flash('error', 'Please give a reason when rejecting a prescription.');
    } else {
        q('UPDATE prescriptions SET status=?, reviewed_by=?, review_note=? WHERE id=?', [$decision, $user['id'], $note, $rx['id']]);
        if ($rx['order_id']) {
            if ($decision === 'Approved') {
                $err = verify_order((int)$rx['order_id'], 'Prescription approved and order verified by pharmacist.');
                flash($err ? 'warning' : 'success', $err ? 'Prescription approved, but: ' . $err : 'Prescription approved and order #' . $rx['order_id'] . ' verified.');
            } else {
                add_history((int)$rx['order_id'], 'Placed', 'Prescription rejected: ' . $note . ' Customer asked to upload a new one.');
                flash('info', 'Prescription rejected. The customer has been asked to upload a new one.');
            }
        } else {
            flash('success', 'Prescription marked as ' . strtolower($decision) . '.');
        }
    }
    redirect('prescriptions.php');
}

$status = in_array($_GET['status'] ?? '', ['Pending', 'Approved', 'Rejected'], true) ? $_GET['status'] : 'Pending';
$rows = q('SELECT p.*, u.name AS customer, u.phone, r.name AS reviewer, o.total
           FROM prescriptions p JOIN users u ON u.id=p.user_id LEFT JOIN users r ON r.id=p.reviewed_by LEFT JOIN orders o ON o.id=p.order_id
           WHERE p.status=? ORDER BY p.created_at DESC', [$status])->fetchAll();
$pageTitle = 'Prescriptions';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Prescription Review</h1></div>
<div class="tabs"><?php foreach (['Pending', 'Approved', 'Rejected'] as $s): ?><a href="?status=<?= $s ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= $s ?></a><?php endforeach; ?></div>
<div class="card">
  <?php if (!$rows): ?><p class="muted">No <?= strtolower($status) ?> prescriptions.</p><?php endif; ?>
  <?php foreach ($rows as $r):
      $items = $r['order_id'] ? q('SELECT oi.quantity, m.name, m.requires_prescription FROM order_items oi JOIN medicines m ON m.id=oi.medicine_id WHERE oi.order_id=?', [$r['order_id']])->fetchAll() : [];
      $isPdf = str_ends_with(strtolower($r['file_path']), '.pdf'); ?>
    <div class="cell-flex" style="align-items:flex-start;padding:16px 0;border-bottom:1px solid var(--line);flex-wrap:wrap">
      <a href="<?= url('prescription-file.php?id=' . $r['id']) ?>" target="_blank" title="Open full size">
        <?php if ($isPdf): ?><div class="rx-thumb" style="display:grid;place-items:center;font-weight:800;color:var(--danger)">PDF</div>
        <?php else: ?><img class="rx-thumb" src="<?= url('prescription-file.php?id=' . $r['id']) ?>" alt="Prescription"><?php endif; ?>
      </a>
      <div style="flex:1;min-width:220px">
        <strong>Rx #<?= $r['id'] ?></strong> · <?= e($r['customer']) ?> (<?= e($r['phone']) ?>) · <small class="muted"><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></small><br>
        <?= $r['order_id'] ? 'Order <strong>#' . $r['order_id'] . '</strong> · ' . money($r['total']) : '<span class="badge badge-gray">Standalone upload</span>' ?>
        <?php if ($items): ?><br><small><?php foreach ($items as $it) echo e($it['name']) . ' × ' . (int)$it['quantity'] . ($it['requires_prescription'] ? ' <span class="badge badge-red">Rx</span>' : '') . ' &nbsp; '; ?></small><?php endif; ?>
        <?php if ($r['customer_note']): ?><br><small class="muted">Customer note: <?= e($r['customer_note']) ?></small><?php endif; ?>
        <?php if ($r['status'] !== 'Pending'): ?><br><small><?= status_badge($r['status']) ?> by <?= e($r['reviewer'] ?? '-') ?><?= $r['review_note'] ? ' · ' . e($r['review_note']) : '' ?></small><?php endif; ?>
      </div>
      <?php if ($r['status'] === 'Pending'): ?>
        <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input class="form-control" name="note" placeholder="Note (required to reject)" style="width:220px;padding:8px 10px">
          <button class="btn btn-success btn-sm" name="decision" value="Approved">✓ Approve</button>
          <button class="btn btn-danger btn-sm" name="decision" value="Rejected">✕ Reject</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
