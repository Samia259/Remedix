<?php
require_once __DIR__ . '/includes/functions.php';
$resetLink = null;
if (is_post()) {
    csrf_check();
    $user = q("SELECT id FROM users WHERE email=? AND status<>'blocked'", [trim($_POST['email'] ?? '')])->fetch();
    if ($user) {
        $token = bin2hex(random_bytes(32));
        q('UPDATE password_resets SET used=1 WHERE user_id=?', [$user['id']]);
        q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))', [$user['id'], hash('sha256', $token)]);
        $scheme = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        // On a live server this link would be emailed (e.g. with PHPMailer).
        // On localhost/XAMPP there is no mail server, so it is shown on screen for testing.
        $resetLink = $scheme . url('reset-password.php?token=' . $token);
    }
    if (!$resetLink) flash('info', 'If that email is registered, a reset link has been sent.');
}
$pageTitle = 'Forgot password';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="card" style="max-width:480px;width:100%">
    <h1>Forgot password</h1>
    <p class="muted">Enter your account email and we'll send you a link to reset your password.</p>
    <?php if ($resetLink): ?>
      <div class="alert alert-success">A reset link has been generated. <br><small>Demo mode (no mail server on localhost):</small><br><a href="<?= e($resetLink) ?>">Click here to reset your password</a></div>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
      <button class="btn btn-primary btn-block">Send reset link</button>
    </form>
    <p class="text-center mt-2"><a href="<?= url('login.php') ?>">← Back to login</a></p>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
