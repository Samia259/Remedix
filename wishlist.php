<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_role('customer');
if (is_post()) {
    csrf_check();
    q('DELETE FROM wishlist WHERE user_id=? AND medicine_id=?', [$u['id'], (int)($_POST['medicine_id'] ?? 0)]);
    flash('info', 'Removed from wishlist.');
    redirect('wishlist.php');
}
$items = q(MEDICINE_SELECT . ' JOIN wishlist w ON w.medicine_id=m.id WHERE w.user_id=? ORDER BY w.id DESC', [$u['id']])->fetchAll();
$pageTitle = 'My Wishlist';
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Wishlist</div><h1>My Wishlist</h1></div></div>
<div class="container">
  <?php if (!$items): ?>
    <div class="empty"><div class="big">♡</div><h3>Your wishlist is empty</h3><p class="muted">Save medicines you buy often for quick re-ordering.</p><a href="<?= url('shop.php') ?>" class="btn btn-primary">Browse medicines</a></div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($items as $m): ?>
        <div>
          <?= product_card($m) ?>
          <form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="medicine_id" value="<?= $m['id'] ?>"><button class="btn btn-ghost btn-sm btn-block">Remove</button></form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
