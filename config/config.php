<?php
// config/config.php
require_once __DIR__ . '/env.php';

// Deteksi environment (localhost atau hosting)
$isLocalhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', 'localhost:8080', '127.0.0.1:8080']);

if ($isLocalhost) {
    // Konfigurasi untuk localhost
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $base_path = '/Vision9';

    if (strpos($host, '127.0.0.1') !== false) {
        $host = str_replace('127.0.0.1', 'localhost', $host);
    }

    define('BASE_URL', rtrim($protocol . '://' . $host . $base_path, '/'));
} else {
    // Konfigurasi untuk hosting (vision9store.com)
    define('BASE_URL', 'https://vision9store.com');
}

// Helper untuk membangun URL asset
if (!function_exists('build_asset_url')) {
    function build_asset_url($path = '/')
    {
        $p = '/' . ltrim($path, '/');
        $base = rtrim(BASE_URL, '/');

        // Hapus '/public' dari path jika ada
        if (strpos($p, '/public') === 0) {
            $p = substr($p, 7);
            if ($p === false || $p === '')
                $p = '/';
        }

        return $base . $p;
    }
}

// Konfigurasi Google OAuth dari $_ENV
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI', $_ENV['GOOGLE_REDIRECT_URI'] ?? '');

// Mulai session hanya jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection menggunakan $_ENV
$db_host = $_ENV['DB_HOST'] ?? 'localhost';
$db_user = $_ENV['DB_USERNAME'] ?? 'root';
$db_pass = $_ENV['DB_PASSWORD'] ?? '';
$db_name = $_ENV['DB_DATABASE'] ?? 'website_topup2';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    die('Terjadi kesalahan sistem. Silakan coba lagi nanti.');
}
?>