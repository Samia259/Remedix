<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Shop Medicines';

$search   = trim($_GET['q'] ?? '');
$catId    = (int)($_GET['category'] ?? 0);
$brandIds = array_filter(array_map('intval', (array)($_GET['brand'] ?? [])));
$rx       = $_GET['rx'] ?? '';
$min      = $_GET['min'] ?? '';
$max      = $_GET['max'] ?? '';
$sort     = $_GET['sort'] ?? 'newest';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;

$where = ['m.is_active=1'];
$params = [];
if ($search !== '') {
    $where[] = '(m.name LIKE ? OR m.generic_name LIKE ? OR b.name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($catId) { $where[] = 'm.category_id = ?'; $params[] = $catId; }
if ($brandIds) { $where[] = 'm.brand_id IN (' . implode(',', array_fill(0, count($brandIds), '?')) . ')'; array_push($params, ...$brandIds); }
if ($rx === '1' || $rx === '0') { $where[] = 'm.requires_prescription = ?'; $params[] = (int)$rx; }
if (is_numeric($min)) { $where[] = 'm.price >= ?'; $params[] = (float)$min; }
if (is_numeric($max)) { $where[] = 'm.price <= ?'; $params[] = (float)$max; }

$orderBy = match ($sort) {
    'price_asc'  => 'm.price ASC',
    'price_desc' => 'm.price DESC',
    'name'       => 'm.name ASC',
    'discount'   => '(COALESCE(m.mrp,m.price)-m.price)/COALESCE(m.mrp,m.price) DESC',
    'popular'    => '(SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi WHERE oi.medicine_id=m.id) DESC',
    default      => 'm.id DESC',
};
$whereSql = ' WHERE ' . implode(' AND ', $where);
$total = (int)q('SELECT COUNT(*) FROM medicines m JOIN brands b ON b.id=m.brand_id' . $whereSql, $params)->fetchColumn();
$pages = (int)ceil($total / $perPage);
$offset = ($page - 1) * $perPage;
$medicines = q(MEDICINE_SELECT . $whereSql . " ORDER BY $orderBy LIMIT $perPage OFFSET $offset", $params)->fetchAll();

$categories = q('SELECT * FROM categories ORDER BY name')->fetchAll();
$brands = q('SELECT * FROM brands ORDER BY name')->fetchAll();
$catName = $catId ? q('SELECT name FROM categories WHERE id=?', [$catId])->fetchColumn() : null;
require __DIR__ . '/includes/header.php';
?>
<div class="page-hero">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Shop<?= $catName ? ' / ' . e($catName) : '' ?></div>
    <h1><?= $search !== '' ? 'Results for "' . e($search) . '"' : e($catName ?: 'All Medicines') ?></h1>
  </div>
</div>

<div class="container shop-layout">
  <form class="filters" method="get">
    <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
    <h4>Category</h4>
    <label><input type="radio" name="category" value="0" <?= !$catId ? 'checked' : '' ?>> All categories</label>
    <?php foreach ($categories as $c): ?>
      <label><input type="radio" name="category" value="<?= $c['id'] ?>" <?= $catId === (int)$c['id'] ? 'checked' : '' ?>> <?= e($c['name']) ?></label>
    <?php endforeach; ?>
    <h4>Brand</h4>
    <?php foreach ($brands as $b): ?>
      <label><input type="checkbox" name="brand[]" value="<?= $b['id'] ?>" <?= in_array((int)$b['id'], $brandIds, true) ? 'checked' : '' ?>> <?= e($b['name']) ?></label>
    <?php endforeach; ?>
    <h4>Prescription</h4>
    <label><input type="radio" name="rx" value="" <?= $rx === '' ? 'checked' : '' ?>> Any</label>
    <label><input type="radio" name="rx" value="0" <?= $rx === '0' ? 'checked' : '' ?>> No prescription needed</label>
    <label><input type="radio" name="rx" value="1" <?= $rx === '1' ? 'checked' : '' ?>> Prescription (Rx) only</label>
    <h4>Price (৳)</h4>
    <div class="form-row">
      <input class="form-control" type="number" name="min" min="0" placeholder="Min" value="<?= e($min) ?>">
      <input class="form-control" type="number" name="max" min="0" placeholder="Max" value="<?= e($max) ?>">
    </div>
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <button class="btn btn-primary btn-block mt-2" type="submit">Apply filters</button>
    <a href="<?= url('shop.php') ?>" class="btn btn-ghost btn-block mt-2">Clear</a>
  </form>

  <div>
    <div class="shop-toolbar">
      <span class="muted"><?= $total ?> product<?= $total === 1 ? '' : 's' ?> found</span>
      <form method="get">
        <?php foreach ($_GET as $k => $v): if ($k === 'sort' || $k === 'page') continue;
          foreach ((array)$v as $vv): ?><input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e($vv) ?>"><?php endforeach; endforeach; ?>
        <select name="sort" class="form-control" onchange="this.form.submit()" aria-label="Sort products">
          <?php foreach (['newest' => 'Newest', 'popular' => 'Most popular', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'discount' => 'Biggest discount', 'name' => 'Name A-Z'] as $k => $label): ?>
            <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
    <?php if ($medicines): ?>
      <div class="product-grid"><?php foreach ($medicines as $m) echo product_card($m); ?></div>
      <?= pagination($page, $pages) ?>
    <?php else: ?>
      <div class="empty"><div class="big">🔍</div><h3>No medicines found</h3><p class="muted">Try a different name, generic or brand, or upload your prescription and we'll find it for you.</p><a class="btn btn-primary" href="<?= url('upload-prescription.php') ?>">Upload Prescription</a></div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
