<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect('index.php');
$errors = [];
if (is_post()) {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = in_array($_POST['role'] ?? '', ['customer', 'pharmacist', 'delivery'], true) ? $_POST['role'] : 'customer';

    if (mb_strlen($name) < 3) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (!preg_match('/^01[3-9]\d{8}$/', $phone)) $errors[] = 'Please enter a valid 11-digit mobile number (01XXXXXXXXX).';
    if (strlen($pass) < 8 || !preg_match('/\d/', $pass) || !preg_match('/[A-Za-z]/', $pass)) $errors[] = 'Password must be at least 8 characters and include letters and numbers.';
    if ($pass !== ($_POST['password_confirm'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!$errors && q('SELECT id FROM users WHERE email=?', [$email])->fetch()) $errors[] = 'An account with this email already exists.';

    if (!$errors) {
        // Staff accounts must be approved by an admin before they can log in.
        $status = $role === 'customer' ? 'active' : 'pending';
        q('INSERT INTO users (name,email,phone,password_hash,role,status) VALUES (?,?,?,?,?,?)', [$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT), $role, $status]);
        if ($status === 'active') {
            login_user(['id' => (int)db()->lastInsertId()]);
            flash('success', 'Welcome to Remedix, ' . $name . '!');
            redirect('index.php');
        }
        flash('success', 'Registration received. An admin will approve your ' . $role . ' account soon.');
        redirect('login.php');
    }
}
$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-side" style="--auth-img:url('https://images.unsplash.com/photo-1471864190281-a93a3070b6de?auto=format&fit=crop&w=900&q=70')">
      <h2>Join Remedix</h2>
      <p>Genuine medicines, pharmacist-verified prescriptions and doorstep delivery across Bangladesh.</p>
    </div>
    <div class="auth-form">
      <h1>Create account</h1>
      <p class="muted">Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p>
      <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-group"><label>Full name</label><input class="form-control" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></div>
        <div class="form-row">
          <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
          <div class="form-group"><label>Mobile</label><input class="form-control" name="phone" placeholder="01XXXXXXXXX" required value="<?= e($_POST['phone'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Password</label><input class="form-control" type="password" name="password" required minlength="8"></div>
          <div class="form-group"><label>Confirm password</label><input class="form-control" type="password" name="password_confirm" required></div>
        </div>
        <div class="form-group"><label>I am a</label>
          <select class="form-control" name="role">
            <option value="customer">Customer</option>
            <option value="pharmacist" <?= ($_POST['role'] ?? '') === 'pharmacist' ? 'selected' : '' ?>>Pharmacist (needs admin approval)</option>
            <option value="delivery" <?= ($_POST['role'] ?? '') === 'delivery' ? 'selected' : '' ?>>Delivery man (needs admin approval)</option>
          </select>
        </div>
        <button class="btn btn-primary btn-block">Create account</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
