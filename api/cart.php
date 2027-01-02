<?php
/** AJAX add-to-cart / add-to-wishlist endpoint. */
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
if (!is_post()) { http_response_code(405); echo json_encode(['message' => 'Method not allowed']); exit; }
csrf_check();
$u = current_user();
if (!$u) { $_SESSION['after_login'] = url('shop.php'); flash('info', 'Please log in to add items to your cart.'); echo json_encode(['login' => true]); exit; }
if ($u['role'] !== 'customer') { echo json_encode(['message' => 'Only customer accounts can shop.']); exit; }

$mid = (int)($_POST['medicine_id'] ?? 0);
$qty = max(1, min(50, (int)($_POST['quantity'] ?? 1)));
$med = q('SELECT id,name FROM medicines WHERE id=? AND is_active=1', [$mid])->fetch();
if (!$med) { echo json_encode(['message' => 'Medicine not found.']); exit; }

if (($_POST['action'] ?? 'add') === 'wishlist') {
    q('INSERT IGNORE INTO wishlist (user_id, medicine_id) VALUES (?,?)', [$u['id'], $mid]);
    echo json_encode(['message' => '♥ Saved to wishlist', 'count' => cart_count()]);
    exit;
}

$inCart = (int)q('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE user_id=? AND medicine_id=?', [$u['id'], $mid])->fetchColumn();
if ($inCart + $qty > stock_available($mid)) {
    echo json_encode(['message' => 'Sorry, not enough stock for ' . $med['name'], 'count' => cart_count()]);
    exit;
}
q('INSERT INTO cart_items (user_id, medicine_id, quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)', [$u['id'], $mid, $qty]);
echo json_encode(['message' => '✓ ' . $med['name'] . ' added to cart', 'count' => cart_count()]);
