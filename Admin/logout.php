<?php
/**
 * Logout Page
 * Menghapus session dan redirect ke login
 */

// Skip auth check untuk halaman logout
define('SKIP_AUTH_CHECK', true);

require_once __DIR__ . '/../config/auth.php';

// Call logout function
logout();