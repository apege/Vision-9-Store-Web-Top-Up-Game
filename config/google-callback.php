<?php
// config/google-callback.php
require_once 'config.php';

// Gunakan session-helper jika tersedia untuk konsistensi
$helper = __DIR__ . '/session-helper.php';
if (file_exists($helper)) {
    require_once $helper;
    safe_session_start();
} else {
    // Pastikan session sudah dimulai SEBELUM ada output apapun
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Debug log untuk troubleshooting
error_log('=== GOOGLE CALLBACK START ===');
error_log('GET params: ' . print_r($_GET, true));
error_log('Session oauth_state: ' . ($_SESSION['oauth_state'] ?? 'NOT SET'));
error_log('CALLBACK - HTTP_COOKIE: ' . ($_SERVER['HTTP_COOKIE'] ?? ''));
error_log('CALLBACK - $_COOKIE: ' . print_r($_COOKIE, true));
error_log('CALLBACK - session_name: ' . session_name());
error_log('CALLBACK - session_id: ' . session_id());
error_log('CALLBACK - session_status: ' . session_status());
error_log('CALLBACK - $_SESSION (before restore): ' . print_r($_SESSION, true));

// Jika session state hilang (session cookie terputus), fallback ke cookie oauth_state
if (!isset($_SESSION['oauth_state']) && isset($_COOKIE['oauth_state'])) {
    error_log('Found oauth_state in cookie, restoring to session for validation');
    $_SESSION['oauth_state'] = $_COOKIE['oauth_state'];
}

// Verifikasi state untuk mencegah CSRF
if (!isset($_GET['state']) || !isset($_SESSION['oauth_state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
    if (isset($_COOKIE['oauth_state'])) {
        setcookie('oauth_state', '', time() - 3600, '/');
    }
    unset($_SESSION['oauth_state']);
    error_log('OAuth state mismatch or missing');
    header('Location: ' . BASE_URL . '/login.php?error=invalid_state');
    exit;
}

// Clear state setelah validasi
unset($_SESSION['oauth_state']);
if (isset($_COOKIE['oauth_state'])) {
    setcookie('oauth_state', '', time() - 3600, '/');
}

// Cek apakah ada error dari Google
if (isset($_GET['error'])) {
    $error_msg = htmlspecialchars($_GET['error']);
    error_log('Google OAuth error: ' . $error_msg);
    header('Location: ' . BASE_URL . '/login.php?error=oauth_failed');
    exit;
}

// Cek authorization code
if (!isset($_GET['code'])) {
    error_log('No authorization code received');
    header('Location: ' . BASE_URL . '/login.php?error=no_code');
    exit;
}

$code = $_GET['code'];
error_log('Authorization code received: ' . substr($code, 0, 20) . '...');

// Tukar authorization code dengan access token
$token_url = 'https://oauth2.googleapis.com/token';
$token_data = [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

error_log('Token request data: ' . print_r([
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'client_id' => substr(GOOGLE_CLIENT_ID, 0, 20) . '...'
], true));

$ch = curl_init($token_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

// SSL verification - production harus true
$isLocalhost = in_array($_SERVER['SERVER_NAME'], ['localhost', '127.0.0.1']) || 
               strpos($_SERVER['SERVER_NAME'], '.test') !== false;
if ($isLocalhost) {
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
}

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    $error = curl_error($ch);
    curl_close($ch);
    error_log('cURL Error getting token: ' . $error);
    header('Location: ' . BASE_URL . '/login.php?error=connection_failed');
    exit;
}
curl_close($ch);

error_log('Token response HTTP code: ' . $http_code);

if ($http_code !== 200) {
    error_log('Token request failed with HTTP code: ' . $http_code . ' Response: ' . $response);
    header('Location: ' . BASE_URL . '/login.php?error=token_failed');
    exit;
}

$token_response = json_decode($response, true);

if (!isset($token_response['access_token'])) {
    error_log('Failed to get access token: ' . json_encode($token_response));
    header('Location: ' . BASE_URL . '/login.php?error=token_failed');
    exit;
}

$access_token = $token_response['access_token'];
error_log('Access token received successfully');

// Ambil informasi user dari Google
$user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
$ch = curl_init($user_info_url);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

if ($isLocalhost) {
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
}

$user_info_response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    $error = curl_error($ch);
    curl_close($ch);
    error_log('cURL Error getting user info: ' . $error);
    header('Location: ' . BASE_URL . '/login.php?error=userinfo_failed');
    exit;
}
curl_close($ch);

if ($http_code !== 200) {
    error_log('User info request failed with HTTP code: ' . $http_code);
    header('Location: ' . BASE_URL . '/login.php?error=userinfo_failed');
    exit;
}

$user_info = json_decode($user_info_response, true);
error_log('User info received: ' . json_encode($user_info));

if (!$user_info || !isset($user_info['id']) || !isset($user_info['email'])) {
    error_log('Invalid user info from Google: ' . json_encode($user_info));
    header('Location: ' . BASE_URL . '/login.php?error=invalid_userinfo');
    exit;
}

// Cek apakah user sudah ada di database
try {
    $pdo->beginTransaction();
    
    // Cek berdasarkan google_id
    $stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ? LIMIT 1");
    $stmt->execute([$user_info['id']]);
    $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing_user) {
        // User sudah ada, update data terakhir
        $stmt = $pdo->prepare("
            UPDATE users 
            SET name = ?, email = ?
            WHERE google_id = ?
        ");
        $stmt->execute([
            $user_info['name'] ?? $user_info['email'],
            $user_info['email'],
            $user_info['id']
        ]);
        
        $user_id = $existing_user['id'];
        $user_role = $existing_user['role'];
        error_log('Existing user updated: ' . $user_id);
    } else {
        // Cek apakah email sudah digunakan oleh user lain (tanpa google_id)
        $stmt = $pdo->prepare("SELECT id, role FROM users WHERE email = ? AND google_id IS NULL LIMIT 1");
        $stmt->execute([$user_info['email']]);
        $email_exists = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($email_exists) {
            // Email sudah ada, update user tersebut dengan google_id
            $stmt = $pdo->prepare("
                UPDATE users 
                SET google_id = ?, name = ?
                WHERE email = ? AND google_id IS NULL
            ");
            $stmt->execute([
                $user_info['id'],
                $user_info['name'] ?? $user_info['email'],
                $user_info['email']
            ]);
            
            $user_id = $email_exists['id'];
            $user_role = $email_exists['role'];
            error_log('Email exists, linked to Google: ' . $user_id);
        } else {
            // User baru, insert ke database
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, google_id, role, created_at) 
                VALUES (?, ?, ?, 'customer', CURRENT_TIMESTAMP)
            ");
            $stmt->execute([
                $user_info['name'] ?? $user_info['email'],
                $user_info['email'],
                $user_info['id']
            ]);
            
            $user_id = $pdo->lastInsertId();
            $user_role = 'customer';
            error_log('New user created: ' . $user_id);
        }
    }
    
    $pdo->commit();

    // Regenerate session ID untuk keamanan
    session_regenerate_id(true);
    
    // Simpan data user ke session
    $_SESSION['user_logged_in'] = true;
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_google_id'] = $user_info['id'];
    $_SESSION['user_email'] = $user_info['email'];
    $_SESSION['user_name'] = $user_info['name'] ?? $user_info['email'];
    $_SESSION['user_picture'] = $user_info['picture'] ?? '';
    $_SESSION['user_role'] = $user_role;
    $_SESSION['login_time'] = time();
    
    error_log('=== LOGIN SUCCESS ===');
    error_log('User ID: ' . $user_id);
    error_log('Email: ' . $user_info['email']);
    error_log('Session data saved: ' . print_r($_SESSION, true));
    
    // Redirect ke halaman yang diminta atau home
    $redirect_url = BASE_URL . '/index.php';
    if (!empty($_SESSION['return_to'])) {
        $return_to = $_SESSION['return_to'];
        unset($_SESSION['return_to']);
        if (is_string($return_to) && strlen($return_to) > 0 && $return_to[0] === '/') {
            $redirect_url = rtrim(BASE_URL, '/') . $return_to;
        }
    }
    error_log('Redirecting to: ' . $redirect_url);
    
    header('Location: ' . $redirect_url, true, 302);
    exit;

} catch(PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Database error in Google callback: ' . $e->getMessage());
    header('Location: ' . BASE_URL . '/login.php?error=database_error');
    exit;
}
?>