<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Upload Prescription';
$user = current_user();
$orderId = (int)($_GET['order'] ?? $_POST['order'] ?? 0);
$order = null;
if ($user && $orderId) {
    $order = q("SELECT * FROM orders WHERE id=? AND user_id=? AND status='Placed' AND needs_prescription=1", [$orderId, $user['id']])->fetch();
}

if (is_post()) {
    csrf_check();
    $u = require_role('customer');
    try {
        $file = save_prescription_upload($_FILES['prescription'] ?? null);
        q('INSERT INTO prescriptions (user_id, order_id, file_path, status, customer_note) VALUES (?,?,?,?,?)',
          [$u['id'], $order['id'] ?? null, $file, 'Pending', mb_substr(trim($_POST['note'] ?? ''), 0, 255) ?: null]);
        if ($order) add_history((int)$order['id'], 'Placed', 'New prescription uploaded by customer.');
        flash('success', 'Prescription uploaded. A pharmacist will review it shortly.');
        redirect($order ? 'order.php?id=' . $order['id'] : 'orders.php#prescriptions');
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect('upload-prescription.php' . ($order ? '?order=' . $order['id'] : ''));
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Upload Prescription</div><h1>Upload Prescription</h1></div></div>
<div class="container">
  <div class="rx-banner">
    <div class="rx-banner-text">
      <?php if ($order): ?>
        <h2>Prescription for order #<?= (int)$order['id'] ?></h2>
        <p>Upload a new or clearer copy of your prescription for this order.</p>
      <?php else: ?>
        <h2>Order with your prescription</h2>
        <p>Upload your prescription and tell us what you need. Our pharmacist will review it and call you to confirm the medicines. For a faster checkout, you can also add Rx medicines to your cart and upload at checkout.</p>
      <?php endif; ?>

      <?php if (!$user): ?>
        <div class="alert alert-info">Please <a href="<?= url('login.php') ?>"><b>log in</b></a> or <a href="<?= url('register.php') ?>"><b>create an account</b></a> to upload a prescription.</div>
      <?php elseif ($user['role'] !== 'customer'): ?>
        <div class="alert alert-warning">Prescription upload is for customer accounts.</div>
      <?php else: ?>
        <form method="post" enctype="multipart/form-data" class="mt-2">
          <?= csrf_field() ?>
          <?php if ($order): ?><input type="hidden" name="order" value="<?= (int)$order['id'] ?>"><?php endif; ?>
          <div class="form-group"><label>Prescription file</label><input type="file" name="prescription" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" required><p class="form-hint">JPG, PNG, WEBP or PDF · up to 5 MB. Make sure the doctor's name, date and medicines are readable.</p></div>
          <div class="form-group"><label>Note (optional)</label><input type="text" name="note" class="form-control" maxlength="255" placeholder="e.g. Need 1 month supply"></div>
          <button class="btn btn-primary">Upload prescription</button>
        </form>
      <?php endif; ?>
      <div class="steps">
        <div class="step"><b>✓</b>Valid prescription from a registered doctor</div>
        <div class="step"><b>✓</b>Patient name and date clearly visible</div>
        <div class="step"><b>✓</b>Your data is kept private and secure</div>
      </div>
    </div>
    <img src="https://images.unsplash.com/photo-1576091358783-a212ec293ff3?auto=format&fit=crop&w=900&q=70" alt="Pharmacist explaining a prescription to a customer" loading="lazy" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'">
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
