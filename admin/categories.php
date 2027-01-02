<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$active = 'categories.php';
if (is_post()) {
    csrf_check();
    $a = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    try {
        if ($a === 'add_cat' && $name !== '') { q('INSERT INTO categories (name, icon, image) VALUES (?,?,?)', [$name, trim($_POST['icon'] ?? '') ?: '💊', trim($_POST['image'] ?? '') ?: null]); flash('success', 'Category added.'); }
        elseif ($a === 'add_brand' && $name !== '') { q('INSERT INTO brands (name) VALUES (?)', [$name]); flash('success', 'Brand added.'); }
        elseif ($a === 'del_cat') { q('DELETE FROM categories WHERE id=?', [(int)$_POST['id']]); flash('info', 'Category deleted.'); }
        elseif ($a === 'del_brand') { q('DELETE FROM brands WHERE id=?', [(int)$_POST['id']]); flash('info', 'Brand deleted.'); }
        else flash('error', 'Please enter a name.');
    } catch (PDOException $e) {
        flash('error', $e->getCode() == 23000 ? 'That name already exists, or it is still used by medicines.' : 'Database error.');
    }
    redirect('categories.php');
}
$cats = q('SELECT c.*, (SELECT COUNT(*) FROM medicines m WHERE m.category_id=c.id) n FROM categories c ORDER BY c.name')->fetchAll();
$brands = q('SELECT b.*, (SELECT COUNT(*) FROM medicines m WHERE m.brand_id=b.id) n FROM brands b ORDER BY b.name')->fetchAll();
$pageTitle = 'Categories & Brands';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Categories &amp; Brands</h1></div>
<div class="grid-2">
  <div class="card">
    <h3>Categories</h3>
    <form method="post" style="display:flex;gap:6px;flex-wrap:wrap" class="mb-2"><?= csrf_field() ?><input type="hidden" name="action" value="add_cat">
      <input class="form-control" name="icon" placeholder="Icon" style="width:70px"><input class="form-control" name="name" placeholder="Category name" style="flex:1" required>
      <input class="form-control" name="image" placeholder="Image URL (optional)" style="flex-basis:100%"><button class="btn btn-primary btn-sm">Add</button></form>
    <table class="table"><thead><tr><th>Category</th><th>Medicines</th><th></th></tr></thead><tbody>
      <?php foreach ($cats as $c): ?><tr><td><?= e($c['icon']) ?> <?= e($c['name']) ?></td><td><?= (int)$c['n'] ?></td><td><?php if (!$c['n']): ?><form method="post" data-confirm="Delete category?"><?= csrf_field() ?><input type="hidden" name="action" value="del_cat"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-ghost btn-xs">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card">
    <h3>Brands / Manufacturers</h3>
    <form method="post" style="display:flex;gap:6px" class="mb-2"><?= csrf_field() ?><input type="hidden" name="action" value="add_brand"><input class="form-control" name="name" placeholder="Brand name" required><button class="btn btn-primary btn-sm">Add</button></form>
    <table class="table"><thead><tr><th>Brand</th><th>Medicines</th><th></th></tr></thead><tbody>
      <?php foreach ($brands as $b): ?><tr><td><?= e($b['name']) ?></td><td><?= (int)$b['n'] ?></td><td><?php if (!$b['n']): ?><form method="post" data-confirm="Delete brand?"><?= csrf_field() ?><input type="hidden" name="action" value="del_brand"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn btn-ghost btn-xs">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
