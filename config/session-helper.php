<?php
// config/session-helper.php
// Helper untuk memastikan session selalu berjalan dengan baik

/**
 * Memulai session dengan aman
 * Fungsi ini akan:
 * 1. Mengecek apakah session sudah dimulai
 * 2. Memulai session jika belum
 * 3. Memastikan $_SESSION adalah array
 */
function safe_session_start() {
    // Cek apakah session sudah dimulai
    if (session_status() === PHP_SESSION_NONE) {
        // Set parameter session untuk keamanan HANYA jika headers belum dikirim
        if (!headers_sent()) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_secure', 0); // Set 1 jika menggunakan HTTPS
        }
        
        // Start session dengan error suppression
        @session_start();
    }
    
    // Pastikan $_SESSION adalah array
    if (!isset($_SESSION)) {
        $_SESSION = array();
    }
    
    return true;
}

/**
 * Cek apakah user sudah login
 */
function is_user_logged_in() {
    safe_session_start();
    return (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true);
}

/**
 * Get user data dengan fallback
 */
function get_user_data($key, $default = '') {
    safe_session_start();
    return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
}

/**
 * Set user data ke session
 */
function set_user_data($key, $value) {
    safe_session_start();
    $_SESSION[$key] = $value;
    return true;
}

/**
 * Destroy session dengan aman
 */
function safe_session_destroy() {
    safe_session_start();
    
    // Hapus semua data session
    $_SESSION = array();
    
    // Hapus cookie session
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    return true;
}
?>