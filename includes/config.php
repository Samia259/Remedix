<?php
/**
 * Remedix configuration.
 * Change the database settings below if your MySQL user/password is different.
 * XAMPP default: user "root" with an empty password.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'remedix');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'Remedix');
define('APP_TAGLINE', 'Your trusted online pharmacy');
define('CURRENCY', '৳');
define('DELIVERY_FEE', 60);
define('FREE_DELIVERY_MIN', 999);   // free delivery on orders at or above this amount
define('NEAR_EXPIRY_DAYS', 60);      // batches expiring within N days raise an alert
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB prescription upload limit

date_default_timezone_set('Asia/Dhaka');

define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads/prescriptions');

/*
 * BASE_URL is detected automatically, so the site works both at
 * http://localhost/Remedix/ (XAMPP htdocs) and with "php -S localhost:8000".
 * If links ever look wrong, set it by hand, e.g. define('BASE_URL', '/Remedix');
 */
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $base = '';
    if ($docRoot) {
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $appRoot = str_replace('\\', '/', realpath(APP_ROOT));
        if (stripos($appRoot, $docRoot) === 0) {
            $base = substr($appRoot, strlen($docRoot));
        }
    }
    define('BASE_URL', rtrim($base, '/'));
}
