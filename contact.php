<?php
require_once __DIR__ . '/includes/functions.php';
if (is_post()) {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $msg = trim($_POST['message'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 10) {
        flash('error', 'Please enter your name, a valid email and a message of at least 10 characters.');
    } else {
        q('INSERT INTO contact_messages (name,email,message) VALUES (?,?,?)', [mb_substr($name, 0, 100), $email, mb_substr($msg, 0, 2000)]);
        flash('success', 'Thanks for reaching out! Our team will reply within 24 hours.');
    }
    redirect('contact.php');
}
$pageTitle = 'Contact Us';
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero"><div class="container"><div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Contact</div><h1>Contact Us</h1></div></div>
<div class="container grid-2">
  <div class="card">
    <h3>Send us a message</h3>
    <form method="post"><?= csrf_field() ?>
      <div class="form-group"><label>Name</label><input class="form-control" name="name" required></div>
      <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
      <div class="form-group"><label>Message</label><textarea class="form-control" name="message" required minlength="10"></textarea></div>
      <button class="btn btn-primary">Send message</button>
    </form>
  </div>
  <div class="card">
    <h3>Get in touch</h3>
    <p>📍 House 21, Road 11, Banani, Dhaka 1213</p>
    <p>📞 Hotline: <a href="tel:09610000000">09610-000000</a></p>
    <p>✉️ <a href="mailto:support@remedix.com">support@remedix.com</a></p>
    <p>🕗 Every day, 8 AM - 11 PM</p>
    <img src="https://images.unsplash.com/photo-1580281657527-47f249e8f4df?auto=format&fit=crop&w=900&q=70" alt="Remedix pharmacy" style="border-radius:14px;margin-top:10px" loading="lazy" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'">
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
