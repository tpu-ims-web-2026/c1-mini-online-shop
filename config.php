<?php
// config.php: ALL database settings and shared helpers live here.
// No other file contains a database host name, database name, or password.
date_default_timezone_set('Europe/Istanbul');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('SITE_NAME', 'IST STORE');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('MAX_UPLOAD_BYTES', 1024 * 1024); // Strict 1 MB upload limit

// Switch automatically between local development (php -S localhost:8000 / XAMPP) and live host
$server_name = $_SERVER['SERVER_NAME'] ?? '';
$local = ($server_name === 'localhost' || $server_name === '127.0.0.1' || PHP_SAPI === 'cli');

$host = $local ? 'localhost' : 'sqlXXX.infinityfree.com';
$name = $local ? 'ist_store' : 'if0_XXXXXXXX_ist_store';
$user = $local ? 'root'      : 'if0_XXXXXXXX';
$pass = $local ? ''          : '***'; // Replace '***' only on the live server, never commit real password

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$name};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Database Error</title></head>';
    echo '<body style="font-family:Segoe UI,Arial,sans-serif;background:#f4f5f7;padding:40px 16px;">';
    echo '<div style="max-width:600px;margin:0 auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#7f1d1d;">';
    echo '<h2 style="margin:0 0 8px;">Database connection failed</h2>';
    echo '<p style="margin:0 0 8px;">Make sure MySQL is running, <code>database.sql</code> has been imported, and the settings in <code>config.php</code> match your environment.</p>';
    if ($local) {
        echo '<p style="font-size:13px;color:#991b1b;margin:0;">Local detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    }
    echo '</div></body></html>';
    exit;
}

// Escape all dynamic output against XSS
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Format amounts in Turkish Lira
function format_price($amount) {
    return number_format((float)$amount, 2, ',', '.') . ' TL';
}

// Return a safe relative path for product images
function product_image_url($filename) {
    $safe = basename((string)$filename);
    if ($safe === '' || !is_file(UPLOAD_DIR . '/' . $safe)) {
        return 'uploads/no-image.svg';
    }
    return 'uploads/' . $safe;
}

// Authentication and role helpers
function is_logged_in() {
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}

function is_admin() {
    return is_logged_in() && (($_SESSION['user_role'] ?? '') === 'admin');
}

function require_login($redirect = '') {
    if (!is_logged_in()) {
        $url = 'login.php?msg=login_required';
        if ($redirect !== '') {
            $url .= '&redirect=' . urlencode($redirect);
        }
        header('Location: ' . $url);
        exit;
    }
}

function require_admin() {
    if (!is_admin()) {
        set_flash('error', 'Admin panel access requires an administrator account.');
        header('Location: login.php?redirect=admin');
        exit;
    }
}

// Total quantity of items currently stored in the session cart
function cart_count() {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $total += max(0, (int)$qty);
    }
    return $total;
}

// One-time flash notifications
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash() {
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// Allow only safe internal relative redirect URLs (prevents open redirects)
function safe_return_url($raw, $fallback = 'index.php') {
    $raw = trim((string)$raw);
    if ($raw === '' || strpos($raw, '..') !== false || strpos($raw, '//') !== false) {
        return $fallback;
    }
    if (preg_match('/^(index|product|favorites|cart|my_orders)\.php(\?[a-zA-Z0-9_=&%+\-\.]*)?$/', $raw)) {
        return $raw;
    }
    return $fallback;
}
