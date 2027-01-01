<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) redirect(dashboard_path(current_user()['role']));
$error = '';
if (is_post()) {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    // Basic brute-force throttle per session
    $_SESSION['login_fails'] = $_SESSION['login_fails'] ?? 0;
    if ($_SESSION['login_fails'] >= 5 && time() - ($_SESSION['login_last'] ?? 0) < 60) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } else {
        $user = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
        if ($user && password_verify($pass, $user['password_hash'])) {
            if ($user['status'] === 'pending') {
                $error = 'Your account is waiting for admin approval.';
            } elseif ($user['status'] === 'blocked') {
                $error = 'Your account has been blocked. Please contact support.';
            } else {
                $_SESSION['login_fails'] = 0;
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
                }
                login_user($user);
                flash('success', 'Welcome back, ' . $user['name'] . '!');
                $next = $_SESSION['after_login'] ?? null;
                unset($_SESSION['after_login']);
                if ($next && $user['role'] === 'customer' && str_starts_with($next, '/')) { header('Location: ' . $next); exit; }
                redirect(dashboard_path($user['role']));
            }
        } else {
            $_SESSION['login_fails']++;
            $_SESSION['login_last'] = time();
            $error = 'Incorrect email or password.';
        }
    }
}
$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-side" style="--auth-img:url('https://images.unsplash.com/photo-1580281657527-47f249e8f4df?auto=format&fit=crop&w=900&q=70')">
      <h2>Welcome back to Remedix</h2>
      <p>Track orders, re-order medicines and manage your prescriptions in one place.</p>
    </div>
    <div class="auth-form">
      <h1>Log in</h1>
      <p class="muted">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label for="email">Email</label><input class="form-control" type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email"></div>
        <div class="form-group"><label for="password">Password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
        <p style="text-align:right;margin-top:-6px"><a href="<?= url('forgot-password.php') ?>">Forgot password?</a></p>
        <button class="btn btn-primary btn-block" type="submit">Log in</button>
      </form>
      <div class="demo-box">
        <strong>Demo accounts</strong> (password <code>password123</code>)<br>
        Customer: <code>customer@remedix.com</code><br>
        Pharmacist: <code>pharmacist@remedix.com</code><br>
        Delivery: <code>delivery@remedix.com</code><br>
        Admin: <code>admin@remedix.com</code>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
