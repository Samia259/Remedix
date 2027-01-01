<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_role('customer');

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $mid = (int)($_POST['medicine_id'] ?? 0);
    if ($action === 'add') {
        $qty = max(1, min(50, (int)($_POST['quantity'] ?? 1)));
        $inCart = (int)q('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE user_id=? AND medicine_id=?', [$u['id'], $mid])->fetchColumn();
        if ($inCart + $qty > stock_available($mid)) {
            flash('error', 'Sorry, there is not enough stock for that quantity.');
        } else {
            q('INSERT INTO cart_items (user_id, medicine_id, quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)', [$u['id'], $mid, $qty]);
            flash('success', 'Added to your cart.');
        }
    } elseif ($action === 'update') {
        $qty = max(1, min(50, (int)($_POST['quantity'] ?? 1)));
        if ($qty > stock_available($mid)) {
            flash('error', 'Only ' . stock_available($mid) . ' units are available.');
        } else {
            q('UPDATE cart_items SET quantity=? WHERE user_id=? AND medicine_id=?', [$qty, $u['id'], $mid]);
        }
    } elseif ($action === 'remove') {
        q('DELETE FROM cart_items WHERE user_id=? AND medicine_id=?', [$u['id'], $mid]);
        flash('info', 'Item removed from cart.');
    } elseif ($action === 'to_wishlist') {
        q('INSERT IGNORE INTO wishlist (user_id, medicine_id) VALUES (?,?)', [$u['id'], $mid]);
        q('DELETE FROM cart_items WHERE user_id=? AND medicine_id=?', [$u['id'], $mid]);
        flash('success', 'Moved to wishlist.');
    }
    redirect('cart.php');
}

$items = q('SELECT c.quantity, m.*, b.name AS brand_name FROM cart_items c JOIN medicines m ON m.id=c.medicine_id JOIN brands b ON b.id=m.brand_id WHERE c.user_id=? ORDER BY c.id', [$u['id']])->fetchAll();
$subtotal = 0; $needsRx = false;
foreach ($items as $it) { $subtotal += $it['price'] * $it['quantity']; $needsRx = $needsRx || $it['requires_prescription']; }
$fee = delivery_fee($subtotal);
$pageTitle = 'My Cart';
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Cart</div><h1>Shopping Cart</h1></div></div>
<div class="container">
<?php if (!$items): ?>
  <div class="empty"><div class="big">🛒</div><h3>Your cart is empty</h3><p class="muted">Browse our catalogue and add the medicines you need.</p><a href="<?= url('shop.php') ?>" class="btn btn-primary">Start shopping</a></div>
<?php else: ?>
  <div class="cart-layout">
    <div class="card">
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><div class="cell-flex"><img class="thumb" src="<?= e(img_src($it['image'])) ?>" alt="" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'"><div><a href="<?= url('product.php?id=' . $it['id']) ?>"><strong><?= e($it['name']) ?></strong></a> <?= $it['requires_prescription'] ? '<span class="badge badge-red">Rx</span>' : '' ?><br><small class="muted"><?= e($it['generic_name']) ?> · <?= e($it['pack_size']) ?></small></div></div></td>
            <td><?= money($it['price']) ?></td>
            <td>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="medicine_id" value="<?= $it['id'] ?>">
                <div class="qty" data-autosubmit="1"><button data-step="-" type="button">−</button><input type="number" name="quantity" value="<?= (int)$it['quantity'] ?>" min="1" max="50" onchange="this.form.submit()" aria-label="Quantity"><button data-step="+" type="button">+</button></div>
              </form>
            </td>
            <td><strong><?= money($it['price'] * $it['quantity']) ?></strong></td>
            <td style="white-space:nowrap">
              <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="to_wishlist"><input type="hidden" name="medicine_id" value="<?= $it['id'] ?>"><button class="btn btn-ghost btn-xs" title="Move to wishlist">♡</button></form>
              <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="medicine_id" value="<?= $it['id'] ?>"><button class="btn btn-ghost btn-xs" title="Remove">✕</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <a href="<?= url('shop.php') ?>" class="btn btn-ghost btn-sm mt-2">← Continue shopping</a>
    </div>
    <aside class="card">
      <h3>Order Summary</h3>
      <div class="summary-row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
      <div class="summary-row"><span>Delivery</span><span><?= $fee ? money($fee) : '<span class="stock-ok">FREE</span>' ?></span></div>
      <?php if ($fee): ?><p class="form-hint">Add <?= money(FREE_DELIVERY_MIN - $subtotal) ?> more for free delivery.</p><?php endif; ?>
      <div class="summary-row summary-total"><span>Total</span><span><?= money($subtotal + $fee) ?></span></div>
      <?php if ($needsRx): ?><div class="rx-note mt-2">Your cart has prescription (Rx) medicines. You'll upload your prescription on the next step.</div><?php endif; ?>
      <a href="<?= url('checkout.php') ?>" class="btn btn-accent btn-block mt-2">Proceed to checkout</a>
    </aside>
  </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
