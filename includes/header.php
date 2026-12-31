<?php
/** @var string $pageTitle */
require_once __DIR__ . '/functions.php';
$user = current_user();
$pageTitle = $pageTitle ?? APP_TAGLINE;
$navCats = q('SELECT id,name,icon FROM categories ORDER BY id')->fetchAll();
$searchQ = $_GET['q'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Remedix - order genuine medicines, healthcare and wellness products online with prescription verification and doorstep delivery.">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">

<!-- ===== Top bar ===== -->
<div class="topbar">
  <div class="container topbar-inner">
    <span>📞 Hotline: <a href="tel:09610000000">09610-000000</a> (8 AM - 11 PM)</span>
    <span class="hide-sm">🚚 Free delivery on orders over <?= money(FREE_DELIVERY_MIN) ?> · Cash on Delivery</span>
    <a href="<?= url('upload-prescription.php') ?>" class="topbar-link">📄 Upload Prescription</a>
  </div>
</div>

<!-- ===== Main header ===== -->
<header class="site-header">
  <div class="container header-main">
    <button class="menu-toggle" aria-label="Open menu" data-toggle="mobile-nav">
      <span></span><span></span><span></span>
    </button>

    <a href="<?= url('index.php') ?>" class="logo" aria-label="Remedix home">
      <img src="<?= asset('img/logo.svg') ?>" alt="" width="40" height="40">
      <span class="logo-text">Remedi<span>x</span></span>
    </a>

    <form class="search-bar" action="<?= url('shop.php') ?>" method="get" role="search">
      <input type="search" name="q" value="<?= e($searchQ) ?>" placeholder="Search medicines, generics, brands..." aria-label="Search medicines" autocomplete="off" id="searchInput">
      <button type="submit" aria-label="Search">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </button>
      <div class="search-suggest" id="searchSuggest"></div>
    </form>

    <nav class="header-actions">
      <?php if (!$user || $user['role'] === 'customer'): ?>
        <a href="<?= url('wishlist.php') ?>" class="icon-btn" title="Wishlist">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
          <span class="hide-sm">Wishlist</span>
        </a>
        <a href="<?= url('cart.php') ?>" class="icon-btn cart-btn" title="Cart">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
          <span class="cart-count" id="cartCount"><?= cart_count() ?></span>
          <span class="hide-sm">Cart</span>
        </a>
      <?php endif; ?>

      <?php if ($user): ?>
        <div class="dropdown">
          <button class="icon-btn account-btn" data-toggle="dropdown">
            <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
            <span class="hide-sm"><?= e(explode(' ', $user['name'])[0]) ?> ▾</span>
          </button>
          <div class="dropdown-menu">
            <div class="dropdown-head"><strong><?= e($user['name']) ?></strong><small><?= e(ucfirst($user['role'])) ?></small></div>
            <?php if ($user['role'] === 'customer'): ?>
              <a href="<?= url('profile.php') ?>">My Profile &amp; Addresses</a>
              <a href="<?= url('orders.php') ?>">My Orders</a>
              <a href="<?= url('wishlist.php') ?>">Wishlist</a>
            <?php else: ?>
              <a href="<?= url(dashboard_path($user['role'])) ?>">Dashboard</a>
              <a href="<?= url('profile.php') ?>">My Profile</a>
            <?php endif; ?>
            <a href="<?= url('logout.php') ?>" class="logout">Log out</a>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= url('login.php') ?>" class="btn btn-primary btn-sm">Login / Sign up</a>
      <?php endif; ?>
    </nav>
  </div>

  <!-- ===== Category nav ===== -->
  <nav class="cat-nav" id="mobile-nav">
    <div class="container cat-nav-inner">
      <a href="<?= url('index.php') ?>">Home</a>
      <a href="<?= url('shop.php') ?>">All Medicines</a>
      <?php foreach (array_slice($navCats, 0, 7) as $c): ?>
        <a href="<?= url('shop.php?category=' . $c['id']) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('about.php') ?>">About</a>
      <a href="<?= url('contact.php') ?>">Contact</a>
    </div>
  </nav>
</header>

<?= render_flash() ?>
<main class="site-main">
