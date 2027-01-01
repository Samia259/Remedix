<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$m = q(MEDICINE_SELECT . ' WHERE m.id=? AND m.is_active=1', [$id])->fetch();
if (!$m) { http_response_code(404); flash('error', 'That medicine could not be found.'); redirect('shop.php'); }
$user = current_user();

// Submit a review (only customers who received this medicine)
if (is_post() && ($_POST['action'] ?? '') === 'review') {
    csrf_check();
    $u = require_role('customer');
    $bought = q("SELECT COUNT(*) FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.user_id=? AND oi.medicine_id=? AND o.status='Delivered'", [$u['id'], $id])->fetchColumn();
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if (!$bought) {
        flash('error', 'You can review a medicine after it has been delivered to you.');
    } elseif ($rating < 1 || $rating > 5) {
        flash('error', 'Please choose a rating from 1 to 5.');
    } else {
        q('INSERT INTO reviews (user_id, medicine_id, rating, comment) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment), created_at=NOW()', [$u['id'], $id, $rating, mb_substr($comment, 0, 1000)]);
        flash('success', 'Thank you! Your review has been saved.');
    }
    redirect('product.php?id=' . $id . '#reviews');
}

$stock = stock_available($id);
$reviews = q('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.medicine_id=? ORDER BY r.created_at DESC', [$id])->fetchAll();
$related = q(MEDICINE_SELECT . ' WHERE m.is_active=1 AND m.id<>? AND (m.category_id=? OR m.generic_name=?) ORDER BY RAND() LIMIT 5', [$id, $m['category_id'], $m['generic_name']])->fetchAll();
$canReview = $user && $user['role'] === 'customer' && q("SELECT COUNT(*) FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.user_id=? AND oi.medicine_id=? AND o.status='Delivered'", [$user['id'], $id])->fetchColumn();
$off = ($m['mrp'] && $m['mrp'] > $m['price']) ? round(100 - $m['price'] / $m['mrp'] * 100) : 0;
$pageTitle = $m['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top:24px">
  <div class="breadcrumb" style="color:var(--muted)"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('shop.php?category=' . $m['category_id']) ?>"><?= e($m['category_name']) ?></a> / <?= e($m['name']) ?></div>
  <div class="product-detail mt-2">
    <div class="product-gallery">
      <img src="<?= e(img_src($m['image'])) ?>" alt="<?= e($m['name']) ?>" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'">
    </div>
    <div class="product-info">
      <p class="product-brand"><?= e($m['brand_name']) ?></p>
      <h1><?= e($m['name']) ?></h1>
      <p class="muted mt-0"><?= e($m['generic_name']) ?> <?= $m['strength'] ? '· ' . e($m['strength']) : '' ?></p>
      <?php if ($m['avg_rating']): ?><p><?= stars((float)$m['avg_rating']) ?> <span class="muted"><?= e($m['avg_rating']) ?> (<?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?>)</span></p><?php endif; ?>
      <div class="price-row">
        <span class="big-price"><?= money($m['price']) ?></span>
        <?php if ($off): ?><span class="mrp"><?= money($m['mrp']) ?></span><span class="badge badge-orange"><?= $off ?>% OFF</span><?php endif; ?>
      </div>
      <p class="muted mt-0">Price per <?= e($m['pack_size'] ?: 'unit') ?></p>
      <?php if ($stock <= 0): ?><p class="stock-out">● Out of stock</p>
      <?php elseif ($stock <= $m['low_stock_threshold']): ?><p class="stock-low">● Only <?= $stock ?> left in stock</p>
      <?php else: ?><p class="stock-ok">● In stock</p><?php endif; ?>

      <?php if ($m['requires_prescription']): ?>
        <div class="rx-note"><b>Rx · Prescription required.</b> You can add this to your cart; you'll be asked to upload a valid prescription at checkout. A pharmacist will verify it before your order is confirmed.</div>
      <?php endif; ?>

      <?php if ($stock > 0): ?>
      <form method="post" action="<?= url('cart.php') ?>" class="add-cart-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="medicine_id" value="<?= $m['id'] ?>">
        <div class="buy-row">
          <div class="qty"><button data-step="-" type="button">−</button><input type="number" name="quantity" value="1" min="1" max="<?= min(50, $stock) ?>" aria-label="Quantity"><button data-step="+" type="button">+</button></div>
          <button class="btn btn-primary" type="submit">🛒 Add to cart</button>
        </div>
      </form>
      <?php endif; ?>
      <form method="post" action="<?= url('api/cart.php') ?>" class="add-cart-form" style="display:inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="wishlist"><input type="hidden" name="medicine_id" value="<?= $m['id'] ?>">
        <button class="btn btn-ghost btn-sm" type="submit">♡ Save to wishlist</button>
      </form>

      <ul class="meta-list">
        <li><span>Generic</span><?= e($m['generic_name']) ?></li>
        <li><span>Form</span><?= e($m['form']) ?></li>
        <li><span>Strength</span><?= e($m['strength'] ?: '-') ?></li>
        <li><span>Pack size</span><?= e($m['pack_size'] ?: '-') ?></li>
        <li><span>Manufacturer</span><?= e($m['brand_name']) ?></li>
        <li><span>Category</span><?= e($m['category_name']) ?></li>
      </ul>
      <h3>Description</h3>
      <p><?= nl2br(e($m['description'])) ?></p>
      <p class="form-hint">Information is for reference only. Always follow your doctor's advice.</p>
    </div>
  </div>

  <div class="grid-2 mt-3" id="reviews">
    <div class="card">
      <h3>Customer reviews</h3>
      <?php if (!$reviews): ?><p class="muted">No reviews yet.</p><?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div class="review"><?= stars((float)$r['rating']) ?> <strong><?= e($r['name']) ?></strong> <small class="muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></small><p class="mt-0"><?= e($r['comment']) ?></p></div>
      <?php endforeach; ?>
    </div>
    <div class="card">
      <h3>Write a review</h3>
      <?php if ($canReview): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="review">
          <div class="form-group"><label>Rating</label>
            <select name="rating" class="form-control" required><option value="">Choose…</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= str_repeat('★', $i) ?> (<?= $i ?>)</option><?php endfor; ?></select>
          </div>
          <div class="form-group"><label>Comment</label><textarea name="comment" class="form-control" maxlength="1000"></textarea></div>
          <button class="btn btn-primary">Submit review</button>
        </form>
      <?php else: ?>
        <p class="muted">Only customers who have received this medicine can leave a review.</p>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($related): ?>
  <section class="section">
    <div class="section-head"><h2>Related products</h2></div>
    <div class="product-grid"><?php foreach ($related as $r) echo product_card($r); ?></div>
  </section>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
