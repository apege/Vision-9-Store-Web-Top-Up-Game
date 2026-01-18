<?php
/**
 * Auth Middleware - Proteksi halaman admin
 * Include file ini di setiap halaman admin yang butuh proteksi
 */

// Ensure config is loaded so BASE_URL and helpers are available
if (!defined('BASE_URL')) {
    $cfg = __DIR__ . '/config.php';
    if (file_exists($cfg)) {
        require_once $cfg;
    }
}

// Start session kalo belum, prefer safe_session_start if available
if (function_exists('safe_session_start')) {
    safe_session_start();
} else {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Build admin URL - helper untuk konstruksi URL admin yang benar
 * FIXED: Pakai relative path saja, jangan gabungkan dengan BASE_URL
 */
function buildAdminUrl($path = '') {
    // Pakai relative path saja dari folder Admin
    $path = ltrim($path, '/');
    return $path;
}

/**
 * Require authentication - redirect to login if not authenticated
 */
function requireAuth() {
    if (!isAuthenticated()) {
        // Redirect ke admin login (relative path)
        header('Location: login.php');
        exit;
    }
}

/**
 * Get current admin data
 */
function getCurrentAdmin() {
    if (!isAuthenticated()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'],
        'name' => $_SESSION['admin_name'] ?? '',
        'email' => $_SESSION['admin_email'] ?? ''
    ];
}

/**
 * Logout function
 */
function logout() {
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Redirect to admin login (relative path)
    header('Location: login.php');
    exit;
}

/**
 * Refresh session - prevent session fixation
 */
function refreshSession() {
    if (isAuthenticated()) {
        session_regenerate_id(true);
    }
}

// Auto-call requireAuth jika file ini di-include (kecuali dari login.php)
$currentFile = basename($_SERVER['PHP_SELF']);
if ($currentFile !== 'login.php' && !defined('SKIP_AUTH_CHECK')) {
    requireAuth();
}