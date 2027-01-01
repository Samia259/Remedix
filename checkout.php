<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_role('customer');

$items = q('SELECT c.quantity, m.id, m.name, m.price, m.requires_prescription, m.image FROM cart_items c JOIN medicines m ON m.id=c.medicine_id WHERE c.user_id=?', [$u['id']])->fetchAll();
if (!$items) { flash('info', 'Your cart is empty.'); redirect('cart.php'); }
$subtotal = 0; $needsRx = false;
foreach ($items as $it) { $subtotal += $it['price'] * $it['quantity']; $needsRx = $needsRx || $it['requires_prescription']; }
$fee = delivery_fee($subtotal);
$addresses = q('SELECT * FROM addresses WHERE user_id=? ORDER BY id', [$u['id']])->fetchAll();
$errors = [];

if (is_post()) {
    csrf_check();
    // Address: existing or new
    $addressId = (int)($_POST['address_id'] ?? 0);
    if ($addressId === 0) {
        $new = array_map('trim', [
            'recipient' => $_POST['recipient'] ?? '', 'phone' => $_POST['phone'] ?? '',
            'line1' => $_POST['line1'] ?? '', 'area' => $_POST['area'] ?? '', 'city' => $_POST['city'] ?? 'Dhaka',
        ]);
        if (in_array('', $new, true)) $errors[] = 'Please fill in all delivery address fields.';
        elseif (!preg_match('/^01[3-9]\d{8}$/', $new['phone'])) $errors[] = 'Please enter a valid 11-digit Bangladeshi mobile number.';
    } else {
        $addr = q('SELECT * FROM addresses WHERE id=? AND user_id=?', [$addressId, $u['id']])->fetch();
        if (!$addr) $errors[] = 'Please choose a delivery address.';
    }
    // Stock check (only non-expired batches)
    foreach ($items as $it) {
        if ($it['quantity'] > stock_available($it['id'])) $errors[] = $it['name'] . ' does not have enough stock. Please reduce the quantity.';
    }
    // Prescription file
    $rxFile = null;
    if (!$errors && $needsRx) {
        try { $rxFile = save_prescription_upload($_FILES['prescription'] ?? null); }
        catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($addressId === 0) {
                q('INSERT INTO addresses (user_id,label,recipient,phone,line1,area,city) VALUES (?,?,?,?,?,?,?)', [$u['id'], 'Home', $new['recipient'], $new['phone'], $new['line1'], $new['area'], $new['city']]);
                $addressId = (int)$pdo->lastInsertId();
                $addr = $new;
            }
            $shipTo = implode(', ', [$addr['recipient'], $addr['phone'], $addr['line1'], $addr['area'], $addr['city']]);
            q('INSERT INTO orders (user_id,address_id,ship_to,status,subtotal,delivery_fee,total,needs_prescription,note) VALUES (?,?,?,?,?,?,?,?,?)',
              [$u['id'], $addressId, $shipTo, 'Placed', $subtotal, $fee, $subtotal + $fee, $needsRx ? 1 : 0, mb_substr(trim($_POST['note'] ?? ''), 0, 255) ?: null]);
            $orderId = (int)$pdo->lastInsertId();
            foreach ($items as $it) {
                q('INSERT INTO order_items (order_id,medicine_id,quantity,price) VALUES (?,?,?,?)', [$orderId, $it['id'], $it['quantity'], $it['price']]);
            }
            if ($rxFile) {
                q('INSERT INTO prescriptions (user_id,order_id,file_path,status) VALUES (?,?,?,?)', [$u['id'], $orderId, $rxFile, 'Pending']);
            }
            add_history($orderId, 'Placed', $needsRx ? 'Order placed. Awaiting prescription review.' : 'Order placed by customer.');
            q('DELETE FROM cart_items WHERE user_id=?', [$u['id']]);
            $pdo->commit();
            flash('success', 'Thank you! Your order #' . $orderId . ' has been placed.');
            redirect('order.php?id=' . $orderId);
        } catch (Throwable $ex) {
            $pdo->rollBack();
            if ($rxFile) @unlink(UPLOAD_DIR . '/' . $rxFile);
            $errors[] = 'Something went wrong while placing your order. Please try again.';
        }
    }
}
$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('cart.php') ?>">Cart</a> / Checkout</div><h1>Checkout</h1></div></div>
<div class="container">
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" class="cart-layout">
    <?= csrf_field() ?>
    <div>
      <div class="card">
        <h3>1. Delivery address</h3>
        <?php foreach ($addresses as $i => $a): ?>
          <label class="address-option"><input type="radio" name="address_id" value="<?= $a['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>>
            <div><strong><?= e($a['label']) ?> · <?= e($a['recipient']) ?></strong><br><span class="muted"><?= e($a['line1']) ?>, <?= e($a['area']) ?>, <?= e($a['city']) ?> · <?= e($a['phone']) ?></span></div>
          </label>
        <?php endforeach; ?>
        <label class="address-option"><input type="radio" name="address_id" value="0" <?= !$addresses ? 'checked' : '' ?>> <div><strong>+ Deliver to a new address</strong></div></label>
        <div class="mt-2" id="newAddress">
          <div class="form-row">
            <div class="form-group"><label>Recipient name</label><input class="form-control" name="recipient" value="<?= e($_POST['recipient'] ?? $u['name']) ?>"></div>
            <div class="form-group"><label>Mobile number</label><input class="form-control" name="phone" placeholder="01XXXXXXXXX" value="<?= e($_POST['phone'] ?? $u['phone']) ?>"></div>
          </div>
          <div class="form-group"><label>House / Road / Block</label><input class="form-control" name="line1" value="<?= e($_POST['line1'] ?? '') ?>"></div>
          <div class="form-row">
            <div class="form-group"><label>Area</label><input class="form-control" name="area" value="<?= e($_POST['area'] ?? '') ?>"></div>
            <div class="form-group"><label>City</label><input class="form-control" name="city" value="<?= e($_POST['city'] ?? 'Dhaka') ?>"></div>
          </div>
        </div>
      </div>

      <?php if ($needsRx): ?>
      <div class="card">
        <h3>2. Upload prescription <span class="badge badge-red">Required</span></h3>
        <p class="muted">Your cart has prescription medicines. Upload a clear photo or PDF of a valid prescription. A pharmacist will verify it before your order is confirmed.</p>
        <input type="file" name="prescription" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
        <p class="form-hint">JPG, PNG, WEBP or PDF · up to 5 MB</p>
      </div>
      <?php endif; ?>

      <div class="card">
        <h3><?= $needsRx ? '3' : '2' ?>. Payment</h3>
        <label class="address-option"><input type="radio" checked disabled> <div><strong>💵 Cash on Delivery</strong><br><span class="muted">Pay in cash when your order arrives.</span></div></label>
        <div class="form-group"><label>Note for the pharmacist / rider (optional)</label><input class="form-control" name="note" maxlength="255" value="<?= e($_POST['note'] ?? '') ?>"></div>
      </div>
    </div>

    <aside class="card">
      <h3>Your order</h3>
      <?php foreach ($items as $it): ?>
        <div class="summary-row"><span><?= e($it['name']) ?> × <?= (int)$it['quantity'] ?></span><span><?= money($it['price'] * $it['quantity']) ?></span></div>
      <?php endforeach; ?>
      <div class="summary-row" style="border-top:1px solid var(--line);margin-top:6px"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
      <div class="summary-row"><span>Delivery</span><span><?= $fee ? money($fee) : 'FREE' ?></span></div>
      <div class="summary-row summary-total"><span>Total</span><span><?= money($subtotal + $fee) ?></span></div>
      <button class="btn btn-accent btn-block mt-2" type="submit">Place order</button>
      <p class="form-hint text-center">By placing the order you agree to our terms and return policy.</p>
    </aside>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
