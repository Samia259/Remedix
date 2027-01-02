<?php
/** Serves a prescription file only to its owner, pharmacists and admins. */
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
$rx = q('SELECT * FROM prescriptions WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$rx || !($rx['user_id'] == $u['id'] || in_array($u['role'], ['pharmacist', 'admin'], true))) {
    http_response_code(404); exit('Not found');
}
$path = UPLOAD_DIR . '/' . basename($rx['file_path']);
if (!is_file($path)) { http_response_code(404); exit('File missing'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="prescription-' . (int)$rx['id'] . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
readfile($path);
