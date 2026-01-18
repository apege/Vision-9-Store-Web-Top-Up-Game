<?php
// public/login.php
// Redirect ke Google OAuth
require_once '../config/config.php';

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan redirect tujuan setelah login — default ke public index
// Jika Anda ingin kembali ke halaman lain, set `?return_to=/path` pada link login
if (isset($_GET['return_to']) && is_string($_GET['return_to']) && strlen($_GET['return_to']) > 0 && $_GET['return_to'][0] === '/') {
    $_SESSION['return_to'] = $_GET['return_to'];
} else {
    $_SESSION['return_to'] = '/index';
}

// Generate random state untuk security
$_SESSION['oauth_state'] = bin2hex(random_bytes(16));

// Simpan juga di cookie pendek sebagai fallback bila session hilang di callback
// Cookie ini hanya untuk validasi state dan akan dihapus segera setelah digunakan
setcookie('oauth_state', $_SESSION['oauth_state'], [
    'expires' => time() + 300,
    'path' => '/',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Debug: log state value (temporary)
error_log('LOGIN - oauth_state set: ' . $_SESSION['oauth_state']);

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'email profile',
    'state' => $_SESSION['oauth_state'],
    'access_type' => 'online',
    'prompt' => 'select_account'
];

$google_oauth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $google_oauth_url);
exit;
?>