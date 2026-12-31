<?php
require_once __DIR__ . '/db.php';

/* ---------- Session (hardened cookie) ---------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('REMEDIXSESSID');
    session_start();
}

/* ---------- Output / URL helpers ---------- */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Medicine/category image: remote URL or local file in assets/img. */
function img_src(?string $src): string
{
    if (!$src) return asset('img/placeholder.svg');
    if (preg_match('~^https?://~i', $src)) return $src;
    return asset('img/' . $src);
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('~^https?://~', $path) ? $path : url($path)));
    exit;
}

function money($amount): string
{
    return CURRENCY . ' ' . number_format((float)$amount, 2);
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function render_flash(): string
{
    if (empty($_SESSION['flash'])) return '';
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '<button class="alert-close" aria-label="Close">&times;</button></div>';
    }
    unset($_SESSION['flash']);
    return '<div class="container flash-wrap">' . $html . '</div>';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Security token expired. Please go back, refresh the page and try again.');
    }
}

/* ---------- Auth ---------- */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = q('SELECT id,name,email,phone,role,status FROM users WHERE id=?', [$_SESSION['user_id']])->fetch() ?: null;
            if ($user && $user['status'] !== 'active') { // blocked while logged in
                $_SESSION = [];
                $user = null;
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string ...$roles): bool
{
    $u = current_user();
    return $u && in_array($u['role'], $roles, true);
}

function require_login(): array
{
    if (!is_logged_in()) {
        flash('info', 'Please log in to continue.');
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? url();
        redirect('login.php');
    }
    return current_user();
}

function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        flash('error', 'You do not have permission to open that page.');
        redirect(dashboard_path($u['role']));
    }
    return $u;
}

function dashboard_path(string $role): string
{
    return match ($role) {
        'admin'      => 'admin/index.php',
        'pharmacist' => 'pharmacist/index.php',
        'delivery'   => 'delivery/index.php',
        default      => 'index.php',
    };
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
}

/* ---------- Store helpers ---------- */
function cart_count(): int
{
    $u = current_user();
    if (!$u || $u['role'] !== 'customer') return 0;
    return (int)q('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE user_id=?', [$u['id']])->fetchColumn();
}

/** Units that can be sold: only non-expired batches count. */
function stock_available(int $medicineId): int
{
    return (int)q('SELECT COALESCE(SUM(quantity),0) FROM medicine_batches WHERE medicine_id=? AND expiry_date > CURDATE()', [$medicineId])->fetchColumn();
}

function delivery_fee(float $subtotal): float
{
    return ($subtotal <= 0 || $subtotal >= FREE_DELIVERY_MIN) ? 0 : DELIVERY_FEE;
}

function add_history(int $orderId, string $status, ?string $note = null): void
{
    $u = current_user();
    q('INSERT INTO order_status_history (order_id,status,note,changed_by) VALUES (?,?,?,?)', [$orderId, $status, $note, $u['id'] ?? null]);
}

/**
 * Deduct stock for an order from the earliest-expiring valid batches (FEFO).
 * Expired batches are never used. If one item is filled from several batches,
 * the order item is split so every row records its exact batch (used on invoices
 * and to restock on cancellation).
 * Returns false if there is not enough valid stock. Call inside a transaction.
 */
function deduct_stock(int $orderId): bool
{
    $items = q('SELECT id, medicine_id, quantity, price FROM order_items WHERE order_id=? AND batch_id IS NULL', [$orderId])->fetchAll();
    foreach ($items as $it) {
        $need = (int)$it['quantity'];
        $batches = q('SELECT id, quantity FROM medicine_batches WHERE medicine_id=? AND expiry_date > CURDATE() AND quantity > 0 ORDER BY expiry_date ASC, id ASC FOR UPDATE', [$it['medicine_id']])->fetchAll();
        $first = true;
        foreach ($batches as $b) {
            if ($need <= 0) break;
            $take = min($need, (int)$b['quantity']);
            q('UPDATE medicine_batches SET quantity = quantity - ? WHERE id=?', [$take, $b['id']]);
            if ($first) {
                q('UPDATE order_items SET batch_id=?, quantity=? WHERE id=?', [$b['id'], $take, $it['id']]);
                $first = false;
            } else {
                q('INSERT INTO order_items (order_id, medicine_id, batch_id, quantity, price) VALUES (?,?,?,?,?)', [$orderId, $it['medicine_id'], $b['id'], $take, $it['price']]);
            }
            $need -= $take;
        }
        if ($need > 0) return false;
    }
    return true;
}

/** Put stock back into the batches an order was filled from (used when a verified order is cancelled). */
function restock_order(int $orderId): void
{
    foreach (q('SELECT batch_id, quantity FROM order_items WHERE order_id=? AND batch_id IS NOT NULL', [$orderId])->fetchAll() as $it) {
        q('UPDATE medicine_batches SET quantity = quantity + ? WHERE id=?', [$it['quantity'], $it['batch_id']]);
    }
}

/**
 * Pharmacist verifies an order: checks the prescription (if needed), deducts stock
 * and moves the order to "Verified". Returns an error message or null on success.
 */
function verify_order(int $orderId, ?string $note = null): ?string
{
    $o = q('SELECT * FROM orders WHERE id=?', [$orderId])->fetch();
    if (!$o || $o['status'] !== 'Placed') return 'Only orders in "Placed" status can be verified.';
    if ($o['needs_prescription']) {
        $ok = q("SELECT COUNT(*) FROM prescriptions WHERE order_id=? AND status='Approved'", [$orderId])->fetchColumn();
        if (!$ok) return 'This order needs an approved prescription first.';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (!deduct_stock($orderId)) {
            $pdo->rollBack();
            return 'Not enough non-expired stock to fill this order.';
        }
        q("UPDATE orders SET status='Verified' WHERE id=?", [$orderId]);
        add_history($orderId, 'Verified', $note ?: 'Order verified by pharmacist. Stock reserved from earliest-expiry batch.');
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        $pdo->rollBack();
        return 'Could not verify the order: ' . $e->getMessage();
    }
}

function status_badge(string $status): string
{
    $map = [
        'Placed' => 'blue', 'Verified' => 'teal', 'Packed' => 'purple', 'Out for Delivery' => 'orange',
        'Delivered' => 'green', 'Cancelled' => 'red', 'Pending' => 'orange', 'Approved' => 'green',
        'Rejected' => 'red', 'active' => 'green', 'pending' => 'orange', 'blocked' => 'red',
        'Paid' => 'green', 'Unpaid' => 'gray',
    ];
    return '<span class="badge badge-' . ($map[$status] ?? 'gray') . '">' . e(ucfirst($status)) . '</span>';
}

function stars(float $rating): string
{
    $full = (int)round($rating);
    return '<span class="stars" aria-label="' . e($rating) . ' out of 5">' . str_repeat('★', $full) . '<span class="off">' . str_repeat('★', 5 - $full) . '</span></span>';
}

const ORDER_FLOW = ['Placed', 'Verified', 'Packed', 'Out for Delivery', 'Delivered'];

/** Simple pagination links, keeps the current query string. */
function pagination(int $page, int $pages): string
{
    if ($pages <= 1) return '';
    $qs = $_GET;
    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $qs['page'] = $i;
        $html .= '<a class="' . ($i === $page ? 'active' : '') . '" href="?' . e(http_build_query($qs)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

/** One product card used on home, shop and wishlist pages. */
function product_card(array $m): string
{
    $href = url('product.php?id=' . (int)$m['id']);
    $off = ($m['mrp'] && $m['mrp'] > $m['price']) ? round(100 - $m['price'] / $m['mrp'] * 100) : 0;
    $h  = '<article class="product-card">';
    $h .= '<a href="' . $href . '" class="product-img">';
    $h .= '<img src="' . e(img_src($m['image'])) . '" alt="' . e($m['name']) . '" loading="lazy" onerror="this.onerror=null;this.src=\'' . asset('img/placeholder.svg') . '\'">';
    if ($off > 0) $h .= '<span class="tag tag-off">' . $off . '% OFF</span>';
    if ($m['requires_prescription']) $h .= '<span class="tag tag-rx" title="Prescription required">Rx</span>';
    $h .= '</a><div class="product-body">';
    $h .= '<p class="product-brand">' . e($m['brand_name'] ?? '') . '</p>';
    $h .= '<h3><a href="' . $href . '">' . e($m['name']) . '</a></h3>';
    $h .= '<p class="product-generic">' . e($m['generic_name']) . ($m['pack_size'] ? ' · ' . e($m['pack_size']) : '') . '</p>';
    $h .= '<div class="price-row"><span class="price">' . money($m['price']) . '</span>';
    if ($off > 0) $h .= '<span class="mrp">' . money($m['mrp']) . '</span>';
    $h .= '</div>';
    $h .= '<form method="post" action="' . url('cart.php') . '" class="add-cart-form">' . csrf_field()
        . '<input type="hidden" name="action" value="add"><input type="hidden" name="medicine_id" value="' . (int)$m['id'] . '">'
        . '<button class="btn btn-primary btn-block btn-sm" type="submit">Add to cart</button></form>';
    $h .= '</div></article>';
    return $h;
}

/** Base SELECT for medicine listings with brand/category names and rating. */
const MEDICINE_SELECT = 'SELECT m.*, b.name AS brand_name, c.name AS category_name,
    (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.medicine_id=m.id) AS avg_rating
    FROM medicines m JOIN brands b ON b.id=m.brand_id JOIN categories c ON c.id=m.category_id';

/**
 * Validate and store an uploaded prescription file.
 * Returns the stored file name, or throws RuntimeException with a user-friendly message.
 */
function save_prescription_upload(?array $file): string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Please choose your prescription file.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed. Please try again.');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('File is too large. Maximum size is 5 MB.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Only JPG, PNG, WEBP or PDF files are allowed.');
    }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = 'rx_' . date('Ymd') . '_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Could not save the file. Check that the uploads folder is writable.');
    }
    return $name;
}
