<?php
// public/logout.php
require_once '../config/config.php';

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log logout untuk debugging
if (isset($_SESSION['user_email'])) {
    error_log('User logout: ' . $_SESSION['user_email']);
}

// Hapus semua data session
$_SESSION = array();

// Hancurkan session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Hancurkan session
session_destroy();

// Redirect ke halaman login
header('Location: ' . BASE_URL . '/index');
exit;
?>