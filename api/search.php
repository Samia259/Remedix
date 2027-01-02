<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
$term = trim($_GET['q'] ?? '');
if (mb_strlen($term) < 2) { echo '[]'; exit; }
$like = '%' . $term . '%';
$rows = q('SELECT m.id, m.name, m.generic_name, m.price, m.image FROM medicines m JOIN brands b ON b.id=m.brand_id
           WHERE m.is_active=1 AND (m.name LIKE ? OR m.generic_name LIKE ? OR b.name LIKE ?) ORDER BY m.name LIMIT 6', [$like, $like, $like])->fetchAll();
foreach ($rows as &$r) { $r['image'] = img_src($r['image']); $r['price'] = number_format((float)$r['price'], 2); }
echo json_encode($rows);
