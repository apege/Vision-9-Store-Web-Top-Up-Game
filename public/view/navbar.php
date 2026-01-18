<?php
// PENTING: File ini tidak boleh di-include setelah ada output HTML
// Pastikan tidak ada BOM atau whitespace sebelum <?php

// Load session helper jika ada
$helper_path = __DIR__ . '/../../config/session-helper.php';
if (file_exists($helper_path)) {
    require_once $helper_path;
    safe_session_start();
} else {
    // Fallback jika helper tidak ada
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (!isset($_SESSION)) {
        $_SESSION = array();
    }
}

$current = basename($_SERVER['PHP_SELF'] ?? '');

// Helper untuk membangun URL yang aman terhadap duplikasi '/public'
if (!function_exists('build_url')) {
    function build_url($path = '/')
    {
        $p = '/' . ltrim($path, '/');
        if (defined('BASE_URL') && BASE_URL) {
            $base = rtrim(BASE_URL, '/');
        } else {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
            $projectFolder = basename(dirname(__DIR__, 2));
            $base = $protocol . '://' . $host . '/' . $projectFolder;
            $base = rtrim($base, '/');
        }
        if (strpos($p, '/public') !== 0) {
            $p = '/public' . $p;
        }
        if (strpos($base, '/public') !== false && strpos($p, '/public') === 0) {
            $p = substr($p, 7);
            if ($p === false)
                $p = '/';
        }
        return $base . $p;
    }
}

// Helper khusus untuk file static di folder assets (root project)
if (!function_exists('build_asset_url')) {
    function build_asset_url($path = '/')
    {
        $p = '/' . ltrim($path, '/');
        if (defined('BASE_URL') && BASE_URL) {
            $base = rtrim(BASE_URL, '/');
        } else {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
            $projectFolder = basename(dirname(__DIR__, 2));
            $base = $protocol . '://' . $host . '/' . $projectFolder;
            $base = rtrim($base, '/');
        }
        if (strpos($p, '/public') === 0) {
            $p = substr($p, 7);
            if ($p === false)
                $p = '/';
        }
        return $base . $p;
    }
}

// Cek apakah user sudah login - dengan pengecekan yang lebih aman
$is_logged_in = (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true);
$user_name = (isset($_SESSION['user_name']) && !empty($_SESSION['user_name'])) ? $_SESSION['user_name'] : 'User';
$user_picture = isset($_SESSION['user_picture']) ? $_SESSION['user_picture'] : '';
$user_email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';

// Debug (hapus setelah selesai)
if ($is_logged_in) {
    error_log('Navbar - User logged in: ' . $user_email);
    error_log('Navbar - User picture URL: ' . $user_picture);
} else {
    error_log('Navbar - User not logged in. Session status: ' . session_status());
}
?>
<!-- Navbar -->
<style>
    #global-navbar {
        box-sizing: border-box;
    }

    #global-navbar .nav-inner {
        height: 5rem;
        display: flex;
        align-items: center;
    }

    #global-navbar .nav-inner>.max-w-7xl {
        width: 100%;
    }

    :root {
        --brand-dark: #C2410C;
        --brand-orange: #F7941D;
        --brand-gradient-from: #D97706;
        --brand-gradient-to: #F7941D;
    }

    .btn-brand {
        background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
        color: white;
    }

    .btn-brand:hover {
        box-shadow: 0 12px 30px rgba(255, 45, 110, 0.28);
        transform: translateY(-2px);
    }

    .text-brand {
        color: var(--brand-orange);
    }

    .nav-dot {
        display: inline-block;
        width: 0.375rem;
        height: 0.375rem;
        border-radius: 2px;
        background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
    }

    .glass-effect {
        background: rgba(255, 255, 255, 0.03);
        -webkit-backdrop-filter: blur(16px);
        backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    /* User dropdown styles */
    .user-dropdown {
        position: relative;
    }

    .user-menu {
        position: absolute;
        top: 100%;
        right: 0;
        margin-top: 0.5rem;
        min-width: 200px;
        background: rgba(30, 30, 30, 0.95);
        backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 0.5rem;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px);
        transition: all 0.3s ease;
        z-index: 100;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    }

    .user-dropdown:hover .user-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .user-menu-item {
        display: block;
        padding: 0.75rem 1rem;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        transition: background 0.2s;
    }

    .user-menu-item:hover {
        background: rgba(255, 255, 255, 0.1);
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--brand-orange);
        background: rgba(255, 255, 255, 0.1);
    }

    .user-avatar-fallback {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--brand-gradient-from), var(--brand-gradient-to));
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1.2rem;
        color: white;
    }

    /* Perbaikan untuk error handling gambar */
    .user-avatar.error {
        display: none;
    }

    /* PERBAIKAN: Mobile Menu Button - Area klik lebih besar & z-index lebih tinggi */
    #mobileMenuBtn {
        position: relative;
        z-index: 70 !important;
        min-width: 48px;
        min-height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
        touch-action: manipulation;
    }

    #mobileMenuBtn:active {
        transform: scale(0.95);
    }

    /* Pastikan grid dots-nya juga bisa diklik */
    #mobileMenuBtn>div {
        pointer-events: none;
    }

    /* HIDE di desktop - hanya tampil di mobile */
    @media (min-width: 768px) {
        #mobileMenuBtn {
            display: none !important;
        }
    }
</style>

<nav id="global-navbar" class="glass-effect fixed w-full top-0 z-50 shadow-lg">
    <div class="max-w-7xl mx-auto px-6 lg:px-8">
        <div class="flex justify-between items-center h-20 nav-inner">
            <!-- Logo -->
            <div class="flex items-center space-x-3">
                <div
                    class="w-12 h-12 bg-gradient-to-r from-orange-500 to-amber-600 rounded-xl flex items-center justify-center font-bold text-xl shadow-lg overflow-hidden">
                    <img src="/assets/img/vision.png" alt="vision9 Logo" class="w-full h-full object-cover"
                        onerror="this.style.display='none';">
                </div>
                <span class="text-xl md:text-2xl font-bold">Vision9 Store</span>
            </div>

            <!-- Navigation Menu Desktop -->
            <div class="hidden md:flex items-center space-x-8">
                <a href="index"
                    class="<?php echo $current === 'index.php' ? 'text-brand transition duration-300 font-semibold' : 'hover:text-brand transition duration-300'; ?>">Beranda</a>
                <a href="products"
                    class="<?php echo $current === 'products.php' ? 'text-brand transition duration-300 font-semibold' : 'hover:text-brand transition duration-300'; ?>">Produk</a>
                <a href="testimoni"
                    class="<?php echo $current === 'testimoni.php' ? 'text-brand transition duration-300 font-semibold' : 'hover:text-brand transition duration-300'; ?>">Testimoni</a>
                <a href="kontak"
                    class="<?php echo $current === 'kontak.php' ? 'text-brand transition duration-300 font-semibold' : 'hover:text-brand transition duration-300'; ?>">Kontak</a>

                <?php if ($is_logged_in): ?>
                    <!-- User Logged In -->
                    <div class="user-dropdown">
                        <button class="flex items-center space-x-2 hover:opacity-80 transition duration-300">
                            <?php if (!empty($user_picture) && filter_var($user_picture, FILTER_VALIDATE_URL)): ?>
                                <img src="<?php echo htmlspecialchars($user_picture); ?>"
                                    alt="<?php echo htmlspecialchars($user_name); ?>" class="user-avatar"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                    referrerpolicy="no-referrer">
                                <div class="user-avatar-fallback" style="display: none;">
                                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                                </div>
                            <?php else: ?>
                                <div class="user-avatar-fallback">
                                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <span class="font-semibold"><?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?></span>
                        </button>
                        <div class="user-menu">
                            <div class="px-3 py-2 border-b border-white/10 mb-2">
                                <p class="font-semibold text-sm"><?php echo htmlspecialchars($user_name); ?></p>
                                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($user_email); ?></p>
                            </div>
                            <a href="profile" class="user-menu-item">
                                <i class="fas fa-user mr-2"></i> Profil
                            </a>
                            <a href="my_orders" class="user-menu-item">
                                <i class="fas fa-shopping-bag mr-2"></i> Pesanan Saya
                            </a>
                            <a href="logout" class="user-menu-item text-red-400 hover:text-red-300">
                                <i class="fas fa-sign-out-alt mr-2"></i> Keluar
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Login Button -->
                    <a href="login"
                        class="btn-brand px-6 py-2.5 rounded-full font-semibold hover:shadow-lg hover:scale-105 transition duration-300">
                        Masuk
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile Menu Button - DIPERBESAR & DITAMBAH ARIA -->
            <button id="mobileMenuBtn" class="md:hidden p-3 hover:bg-white/10 rounded-lg transition duration-300"
                aria-label="Toggle mobile menu" aria-expanded="false" type="button">
                <div class="grid grid-cols-3 gap-1">
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                    <span class="nav-dot"></span>
                </div>
            </button>
        </div>
    </div>
</nav>

<!-- Mobile Menu -->
<div id="mobileMenu" class="mobile-menu glass-effect border-r border-white/10 md:hidden" aria-hidden="true">
    <div class="px-6 py-6 h-full flex flex-col">
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-brand rounded-lg flex items-center justify-center overflow-hidden">
                    <img src="/assets/img/vision.png" alt="Vision9 Logo" class="w-full h-full object-cover"
                        onerror="this.style.display='none';">
                </div>
                <span class="text-lg font-bold">Vision9 Store</span>
            </div>
            <button id="mobileMenuClose" class="p-2.5 hover:bg-white/10 rounded-lg text-2xl"
                aria-label="Close menu">✕</button>
        </div>

        <?php if ($is_logged_in): ?>
            <!-- User Info Mobile -->
            <div class="flex items-center space-x-3 mb-4 p-3 bg-white/5 rounded-lg">
                <?php if (!empty($user_picture) && filter_var($user_picture, FILTER_VALIDATE_URL)): ?>
                    <img src="<?php echo htmlspecialchars($user_picture); ?>" alt="<?php echo htmlspecialchars($user_name); ?>"
                        class="user-avatar" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                        referrerpolicy="no-referrer">
                    <div class="user-avatar-fallback" style="display: none;">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                <?php else: ?>
                    <div class="user-avatar-fallback">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <div>
                    <p class="font-semibold text-sm"><?php echo htmlspecialchars($user_name); ?></p>
                    <p class="text-xs text-gray-400"><?php echo htmlspecialchars($user_email); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <nav class="flex-1 space-y-3 mt-4">
            <a href="index"
                class="block py-3 <?php echo $current === 'index.php' ? 'text-brand font-semibold' : 'hover:text-brand'; ?> transition duration-300">Beranda</a>
            <a href="products"
                class="block py-3 <?php echo $current === 'products.php' ? 'text-brand font-semibold' : 'hover:text-brand'; ?> transition duration-300">Produk</a>
            <a href="testimoni"
                class="block py-3 <?php echo $current === 'testimoni.php' ? 'text-brand font-semibold' : 'hover:text-brand'; ?> transition duration-300">Testimoni</a>
            <a href="kontak"
                class="block py-3 <?php echo $current === 'kontak.php' ? 'text-brand font-semibold' : 'hover:text-brand'; ?> transition duration-300">Kontak</a>

            <?php if ($is_logged_in): ?>
                <hr class="border-white/10 my-3">
                <a href="profile" class="block py-3 hover:text-brand transition duration-300">Profil</a>
                <a href="my_orders" class="block py-3 hover:text-brand transition duration-300">Pesanan Saya</a>
            <?php endif; ?>
        </nav>

        <div class="mt-6">
            <?php if ($is_logged_in): ?>
                <a href="logout"
                    class="block w-full text-center px-6 py-3 rounded-full font-semibold bg-red-600 hover:bg-red-700 transition duration-300">
                    Keluar
                </a>
            <?php else: ?>
                <a href="login"
                    class="block w-full text-center btn-brand px-6 py-3 rounded-full font-semibold hover:shadow-lg transition duration-300">
                    Masuk
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Overlay -->
<div id="mobileOverlay" class="mobile-overlay" aria-hidden="true"></div>

<style>
    .mobile-menu {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: 80%;
        max-width: 340px;
        transform: translateX(-115%);
        transition: transform 280ms ease, opacity 200ms ease;
        z-index: 60;
        box-shadow: 10px 0 30px rgba(0, 0, 0, 0.5);
        display: flex;
        flex-direction: column;
        opacity: 0;
        pointer-events: none;
    }

    .mobile-menu.open {
        transform: translateX(0);
        opacity: 1;
        pointer-events: auto;
    }

    body.mobile-menu-open {
        overflow: hidden;
    }

    .mobile-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        opacity: 0;
        pointer-events: none;
        transition: opacity 200ms ease;
        z-index: 55;
    }

    .mobile-overlay.show {
        opacity: 1;
        pointer-events: auto;
    }
</style>

<script>
    (function () {
        const btn = document.getElementById('mobileMenuBtn');
        const panel = document.getElementById('mobileMenu');
        const closeBtn = document.getElementById('mobileMenuClose');
        const overlay = document.getElementById('mobileOverlay');

        function openMenu() {
            panel.classList.add('open');
            document.body.classList.add('mobile-menu-open');
            panel.setAttribute('aria-hidden', 'false');
            btn.setAttribute('aria-expanded', 'true');
            if (overlay) overlay.classList.add('show');
            console.log('Menu opened'); // Debug
        }

        function closeMenu() {
            panel.classList.remove('open');
            document.body.classList.remove('mobile-menu-open');
            panel.setAttribute('aria-hidden', 'true');
            btn.setAttribute('aria-expanded', 'false');
            if (overlay) overlay.classList.remove('show');
            console.log('Menu closed'); // Debug
        }

        // Event listeners dengan logging untuk debug
        if (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Button clicked!'); // Debug
                openMenu();
            });

            // Tambahan untuk touch devices
            btn.addEventListener('touchstart', function (e) {
                e.preventDefault();
                console.log('Button touched!'); // Debug
                openMenu();
            }, { passive: false });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function (e) {
                e.preventDefault();
                closeMenu();
            });
        }

        if (overlay) {
            overlay.addEventListener('click', closeMenu);
        }

        document.addEventListener('click', function (e) {
            if (!panel.classList.contains('open')) return;
            if (e.target.closest('#mobileMenu') || e.target.closest('#mobileMenuBtn') || e.target.closest('#mobileOverlay')) return;
            closeMenu();
        });

        panel.querySelectorAll('a').forEach(a => a.addEventListener('click', closeMenu));
    })();
</script>