<?php
require_once __DIR__ . '/includes/functions.php';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$reset = is_string($token) && $token !== ''
    ? q('SELECT * FROM password_resets WHERE token_hash=? AND used=0 AND expires_at > NOW()', [hash('sha256', $token)])->fetch()
    : false;
$error = '';
if ($reset && is_post()) {
    csrf_check();
    $pass = $_POST['password'] ?? '';
    if (strlen($pass) < 8 || !preg_match('/\d/', $pass) || !preg_match('/[A-Za-z]/', $pass)) {
        $error = 'Password must be at least 8 characters and include letters and numbers.';
    } elseif ($pass !== ($_POST['password_confirm'] ?? '')) {
        $error = 'Passwords do not match.';
    } else {
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $reset['user_id']]);
        q('UPDATE password_resets SET used=1 WHERE id=?', [$reset['id']]);
        flash('success', 'Password updated. You can now log in.');
        redirect('login.php');
    }
}
$pageTitle = 'Reset password';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="card" style="max-width:480px;width:100%">
    <h1>Reset password</h1>
    <?php if (!$reset): ?>
      <div class="alert alert-error">This reset link is invalid or has expired.</div>
      <a href="<?= url('forgot-password.php') ?>" class="btn btn-primary">Request a new link</a>
    <?php else: ?>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="form-group"><label>New password</label><input class="form-control" type="password" name="password" required minlength="8"></div>
        <div class="form-group"><label>Confirm new password</label><input class="form-control" type="password" name="password_confirm" required></div>
        <button class="btn btn-primary btn-block">Update password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
