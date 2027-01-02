<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$active = 'messages.php';
$rows = q('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 100')->fetchAll();
$pageTitle = 'Messages';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Contact Messages</h1></div>
<div class="card">
  <?php if (!$rows): ?><p class="muted">No messages yet.</p><?php endif; ?>
  <?php foreach ($rows as $m): ?>
    <div class="review"><strong><?= e($m['name']) ?></strong> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> <small class="muted">· <?= e(date('d M Y, h:i A', strtotime($m['created_at']))) ?></small><p class="mt-0"><?= nl2br(e($m['message'])) ?></p></div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
