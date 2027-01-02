<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('pharmacist');
$active = 'medicines.php';
$edit = isset($_GET['edit']) ? q('SELECT * FROM medicines WHERE id=?', [(int)$_GET['edit']])->fetch() : null;

if (is_post()) {
    csrf_check();
    if (($_POST['action'] ?? '') === 'toggle') {
        q('UPDATE medicines SET is_active = 1 - is_active WHERE id=?', [(int)$_POST['id']]);
        flash('success', 'Medicine visibility updated.');
        redirect('medicines.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $f = [
        'name' => trim($_POST['name'] ?? ''), 'generic_name' => trim($_POST['generic_name'] ?? ''),
        'strength' => trim($_POST['strength'] ?? ''), 'form' => trim($_POST['form'] ?? 'Tablet'),
        'pack_size' => trim($_POST['pack_size'] ?? ''), 'category_id' => (int)($_POST['category_id'] ?? 0),
        'brand_id' => (int)($_POST['brand_id'] ?? 0), 'requires_prescription' => isset($_POST['requires_prescription']) ? 1 : 0,
        'price' => (float)($_POST['price'] ?? 0), 'mrp' => ($_POST['mrp'] ?? '') === '' ? null : (float)$_POST['mrp'],
        'description' => trim($_POST['description'] ?? ''), 'image' => trim($_POST['image'] ?? ''),
        'low_stock_threshold' => max(0, (int)($_POST['low_stock_threshold'] ?? 20)),
    ];
    $err = null;
    if ($f['name'] === '' || $f['generic_name'] === '' || !$f['category_id'] || !$f['brand_id'] || $f['price'] <= 0) $err = 'Name, generic name, category, brand and a positive price are required.';
    if (!$err && $f['image'] !== '' && !filter_var($f['image'], FILTER_VALIDATE_URL)) $err = 'Image must be a valid URL (or upload a file).';
    // Optional image upload
    if (!$err && !empty($_FILES['image_file']['name'])) {
        $file = $_FILES['image_file'];
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
        if (!isset($types[$mime]) || $file['size'] > 2 * 1024 * 1024) $err = 'Product image must be JPG, PNG or WEBP under 2 MB.';
        else {
            $name = 'products/med_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
            move_uploaded_file($file['tmp_name'], APP_ROOT . '/assets/img/' . $name);
            $f['image'] = $name;
        }
    }
    if ($err) { flash('error', $err); redirect('medicines.php' . ($id ? '?edit=' . $id : '')); }
    if ($id) {
        q('UPDATE medicines SET name=?,generic_name=?,strength=?,form=?,pack_size=?,category_id=?,brand_id=?,requires_prescription=?,price=?,mrp=?,description=?,image=?,low_stock_threshold=? WHERE id=?', [...array_values($f), $id]);
        flash('success', 'Medicine updated.');
    } else {
        q('INSERT INTO medicines (name,generic_name,strength,form,pack_size,category_id,brand_id,requires_prescription,price,mrp,description,image,low_stock_threshold) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array_values($f));
        flash('success', 'Medicine added. Now add a stock-in batch for it.');
    }
    redirect('medicines.php');
}

$search = trim($_GET['q'] ?? '');
$list = q("SELECT m.*, c.name AS cat, b.name AS brand, COALESCE((SELECT SUM(quantity) FROM medicine_batches mb WHERE mb.medicine_id=m.id AND mb.expiry_date > CURDATE()),0) AS stock
           FROM medicines m JOIN categories c ON c.id=m.category_id JOIN brands b ON b.id=m.brand_id
           WHERE m.name LIKE ? OR m.generic_name LIKE ? ORDER BY m.name", ["%$search%", "%$search%"])->fetchAll();
$cats = q('SELECT * FROM categories ORDER BY name')->fetchAll();
$brands = q('SELECT * FROM brands ORDER BY name')->fetchAll();
$v = $edit ?: ['id' => 0, 'name' => '', 'generic_name' => '', 'strength' => '', 'form' => 'Tablet', 'pack_size' => '', 'category_id' => 0, 'brand_id' => 0, 'requires_prescription' => 0, 'price' => '', 'mrp' => '', 'description' => '', 'image' => '', 'low_stock_threshold' => 20];
$pageTitle = 'Medicines';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/dash_start.php';
?>
<div class="dash-title"><h1>Medicines</h1><form method="get" style="display:flex;gap:6px"><input class="form-control" name="q" placeholder="Search…" value="<?= e($search) ?>" style="padding:8px 12px"><button class="btn btn-ghost btn-sm">Search</button></form></div>

<div class="card">
  <h3><?= $edit ? 'Edit: ' . e($edit['name']) : 'Add new medicine' ?></h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
    <div class="form-row-3">
      <div class="form-group"><label>Brand name</label><input class="form-control" name="name" value="<?= e($v['name']) ?>" required></div>
      <div class="form-group"><label>Generic name</label><input class="form-control" name="generic_name" value="<?= e($v['generic_name']) ?>" required></div>
      <div class="form-group"><label>Strength</label><input class="form-control" name="strength" value="<?= e($v['strength']) ?>" placeholder="500 mg"></div>
    </div>
    <div class="form-row-3">
      <div class="form-group"><label>Form</label><select class="form-control" name="form"><?php foreach (['Tablet', 'Capsule', 'Syrup', 'Suspension', 'Drops', 'Cream', 'Lotion', 'Serum', 'Softgel', 'Effervescent', 'Injection', 'Device'] as $fm): ?><option <?= $v['form'] === $fm ? 'selected' : '' ?>><?= $fm ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Category</label><select class="form-control" name="category_id" required><option value="">Choose…</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $v['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Manufacturer / Brand</label><select class="form-control" name="brand_id" required><option value="">Choose…</option><?php foreach ($brands as $b): ?><option value="<?= $b['id'] ?>" <?= $v['brand_id'] == $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-row-3">
      <div class="form-group"><label>Selling price (৳)</label><input class="form-control" type="number" step="0.01" min="0.01" name="price" value="<?= e($v['price']) ?>" required></div>
      <div class="form-group"><label>MRP (৳, optional)</label><input class="form-control" type="number" step="0.01" min="0" name="mrp" value="<?= e($v['mrp']) ?>"></div>
      <div class="form-group"><label>Pack size</label><input class="form-control" name="pack_size" value="<?= e($v['pack_size']) ?>" placeholder="10 tablets / strip"></div>
    </div>
    <div class="form-row-3">
      <div class="form-group"><label>Image URL</label><input class="form-control" name="image" value="<?= e(preg_match('~^https?://~', (string)$v['image']) ? $v['image'] : '') ?>" placeholder="https://images.unsplash.com/..."></div>
      <div class="form-group"><label>…or upload image</label><input class="form-control" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp"></div>
      <div class="form-group"><label>Low-stock alert at</label><input class="form-control" type="number" min="0" name="low_stock_threshold" value="<?= (int)$v['low_stock_threshold'] ?>"></div>
    </div>
    <div class="form-group"><label>Description</label><textarea class="form-control" name="description"><?= e($v['description']) ?></textarea></div>
    <label style="display:flex;gap:8px;align-items:center;margin-bottom:14px"><input type="checkbox" name="requires_prescription" <?= $v['requires_prescription'] ? 'checked' : '' ?>> Requires prescription (Rx)</label>
    <button class="btn btn-primary"><?= $edit ? 'Save changes' : 'Add medicine' ?></button>
    <?php if ($edit): ?><a href="medicines.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Medicine</th><th>Category</th><th>Price</th><th>Valid stock</th><th>Rx</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $m): ?>
      <tr>
        <td><div class="cell-flex"><img class="thumb" src="<?= e(img_src($m['image'])) ?>" alt="" onerror="this.onerror=null;this.src='<?= asset('img/placeholder.svg') ?>'"><div><strong><?= e($m['name']) ?></strong><br><small class="muted"><?= e($m['generic_name']) ?> · <?= e($m['brand']) ?></small></div></div></td>
        <td><?= e($m['cat']) ?></td><td><?= money($m['price']) ?></td>
        <td><strong class="<?= $m['stock'] == 0 ? 'stock-out' : ($m['stock'] <= $m['low_stock_threshold'] ? 'stock-low' : 'stock-ok') ?>"><?= (int)$m['stock'] ?></strong></td>
        <td><?= $m['requires_prescription'] ? '<span class="badge badge-red">Rx</span>' : '-' ?></td>
        <td><?= $m['is_active'] ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-gray">Hidden</span>' ?></td>
        <td style="white-space:nowrap"><a class="btn btn-ghost btn-xs" href="?edit=<?= $m['id'] ?>">Edit</a> <a class="btn btn-ghost btn-xs" href="stock.php?medicine_id=<?= $m['id'] ?>">Stock</a>
          <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn btn-ghost btn-xs"><?= $m['is_active'] ? 'Hide' : 'Show' ?></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/../includes/dash_end.php'; require __DIR__ . '/../includes/footer.php'; ?>
