<?php
/** Opens the dashboard layout with a role-specific sidebar. Expects $user and $active. */
$links = match ($user['role']) {
    'admin' => [
        'index.php' => ['📊', 'Dashboard'], 'users.php' => ['👥', 'Users & Approvals'],
        'categories.php' => ['🗂️', 'Categories & Brands'], 'orders.php' => ['📦', 'Orders'],
        'reports.php' => ['📈', 'Reports & Export'], 'messages.php' => ['✉️', 'Messages'],
    ],
    'pharmacist' => [
        'index.php' => ['📊', 'Dashboard'], 'prescriptions.php' => ['📄', 'Prescriptions'],
        'orders.php' => ['📦', 'Orders'], 'medicines.php' => ['💊', 'Medicines'],
        'stock.php' => ['🏷️', 'Stock-in & Batches'], 'suppliers.php' => ['🚛', 'Suppliers'],
    ],
    'delivery' => ['index.php' => ['🛵', 'My Deliveries']],
    default => [],
};
?>
<div class="dash-layout container">
  <aside class="dash-sidebar">
    <div class="dash-user">
      <span class="avatar avatar-lg"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
      <div><strong><?= e($user['name']) ?></strong><small><?= e(ucfirst($user['role'])) ?> panel</small></div>
    </div>
    <nav>
      <?php foreach ($links as $file => [$icon, $label]): ?>
        <a href="<?= e($file) ?>" class="<?= $active === $file ? 'active' : '' ?>"><span><?= $icon ?></span> <?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('index.php') ?>"><span>🏠</span> View store</a>
      <a href="<?= url('logout.php') ?>"><span>🚪</span> Log out</a>
    </nav>
  </aside>
  <section class="dash-content">
