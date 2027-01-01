<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        if (mb_strlen($name) < 3 || !preg_match('/^01[3-9]\d{8}$/', $phone)) flash('error', 'Please enter a valid name and 11-digit mobile number.');
        else { q('UPDATE users SET name=?, phone=? WHERE id=?', [$name, $phone, $u['id']]); flash('success', 'Profile updated.'); }
    } elseif ($action === 'password') {
        $row = q('SELECT password_hash FROM users WHERE id=?', [$u['id']])->fetch();
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $row['password_hash'])) flash('error', 'Current password is incorrect.');
        elseif (strlen($new) < 8 || !preg_match('/\d/', $new) || !preg_match('/[A-Za-z]/', $new)) flash('error', 'New password must be at least 8 characters with letters and numbers.');
        else { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); flash('success', 'Password changed.'); }
    } elseif ($action === 'add_address') {
        $f = array_map('trim', ['label' => $_POST['label'] ?? 'Home', 'recipient' => $_POST['recipient'] ?? '', 'phone' => $_POST['phone'] ?? '', 'line1' => $_POST['line1'] ?? '', 'area' => $_POST['area'] ?? '', 'city' => $_POST['city'] ?? '']);
        if (in_array('', $f, true) || !preg_match('/^01[3-9]\d{8}$/', $f['phone'])) flash('error', 'Please fill in every address field with a valid mobile number.');
        else { q('INSERT INTO addresses (user_id,label,recipient,phone,line1,area,city) VALUES (?,?,?,?,?,?,?)', [$u['id'], ...array_values($f)]); flash('success', 'Address added.'); }
    } elseif ($action === 'delete_address') {
        q('DELETE FROM addresses WHERE id=? AND user_id=?', [(int)$_POST['address_id'], $u['id']]);
        flash('info', 'Address removed.');
    }
    redirect('profile.php');
}
$addresses = q('SELECT * FROM addresses WHERE user_id=?', [$u['id']])->fetchAll();
$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Profile</div><h1>My Profile</h1></div></div>
<div class="container grid-2">
  <div>
    <div class="card">
      <h3>Personal information</h3>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <div class="form-group"><label>Full name</label><input class="form-control" name="name" value="<?= e($u['name']) ?>" required></div>
        <div class="form-group"><label>Email</label><input class="form-control" value="<?= e($u['email']) ?>" disabled></div>
        <div class="form-group"><label>Mobile</label><input class="form-control" name="phone" value="<?= e($u['phone']) ?>" required></div>
        <button class="btn btn-primary">Save changes</button>
      </form>
    </div>
    <div class="card">
      <h3>Change password</h3>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
        <div class="form-group"><label>Current password</label><input class="form-control" type="password" name="current_password" required></div>
        <div class="form-group"><label>New password</label><input class="form-control" type="password" name="new_password" required minlength="8"></div>
        <button class="btn btn-primary">Update password</button>
      </form>
    </div>
  </div>
  <div>
    <div class="card">
      <h3>Saved addresses</h3>
      <?php if (!$addresses): ?><p class="muted">No saved addresses.</p><?php endif; ?>
      <?php foreach ($addresses as $a): ?>
        <div class="address-option" style="justify-content:space-between;cursor:default">
          <div><strong><?= e($a['label']) ?> · <?= e($a['recipient']) ?></strong><br><span class="muted"><?= e($a['line1']) ?>, <?= e($a['area']) ?>, <?= e($a['city']) ?> · <?= e($a['phone']) ?></span></div>
          <form method="post" data-confirm="Delete this address?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_address"><input type="hidden" name="address_id" value="<?= $a['id'] ?>"><button class="btn btn-ghost btn-xs">✕</button></form>
        </div>
      <?php endforeach; ?>
      <h4 class="mt-3">Add new address</h4>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_address">
        <div class="form-row">
          <div class="form-group"><label>Label</label><input class="form-control" name="label" value="Home"></div>
          <div class="form-group"><label>Recipient</label><input class="form-control" name="recipient" value="<?= e($u['name']) ?>"></div>
        </div>
        <div class="form-group"><label>Mobile</label><input class="form-control" name="phone" value="<?= e($u['phone']) ?>"></div>
        <div class="form-group"><label>House / Road</label><input class="form-control" name="line1"></div>
        <div class="form-row">
          <div class="form-group"><label>Area</label><input class="form-control" name="area"></div>
          <div class="form-group"><label>City</label><input class="form-control" name="city" value="Dhaka"></div>
        </div>
        <button class="btn btn-outline">Add address</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
