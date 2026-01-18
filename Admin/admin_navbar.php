<?php
// admin_navbar.php - Include this in all admin pages (styles + navbar)
if (!isset($admin)) {
    require_once __DIR__ . '/../config/auth.php';
    $admin = getCurrentAdmin();
}

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    * {
        font-family: 'Plus Jakarta Sans', sans-serif;
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background: linear-gradient(180deg, #0f172a 0%, #1e1b4b 100%);
    }

    .sidebar {
        background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
        border-right: 1px solid rgba(255, 255, 255, 0.05);
    }

    .nav-item {
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .nav-item:hover {
        background: rgba(249, 115, 22, 0.1);
        border-left: 3px solid #f97316;
    }

    .nav-item.active {
        background: linear-gradient(90deg, rgba(249, 115, 22, 0.15) 0%, transparent 100%);
        border-left: 3px solid #f97316;
    }

    .stat-card {
        background: #1e293b;
        border: 1px solid rgba(255, 255, 255, 0.05);
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    }

    .main-content {
        background: #0f172a;
    }

    .table-card {
        background: #1e293b;
        border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.7);
        backdrop-filter: blur(5px);
    }

    .modal.active {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: #1e293b;
        border-radius: 20px;
        max-width: 800px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
    }

    .proof-image {
        max-width: 100%;
        max-height: 400px;
        object-fit: contain;
        border-radius: 12px;
    }

    .loading {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 3px solid rgba(255, 255, 255, .3);
        border-radius: 50%;
        border-top-color: #fff;
        animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }

    /* Mobile responsive adjustments */
    @media (max-width: 1023px) {
        #mobileMenuBtn {
            display: block;
        }

        .main-content {
            margin-left: 0 !important;
        }
    }

    @media (min-width: 1024px) {
        #mobileMenuBtn {
            display: none;
        }
    }
</style>

<!-- Mobile Menu Button -->
<button id="mobileMenuBtn"
    class="lg:hidden fixed top-4 left-4 z-[60] bg-gradient-to-br from-orange-500 to-amber-600 text-white p-3 rounded-xl shadow-lg">
    <i class="fas fa-bars text-xl"></i>
</button>

<!-- Overlay for mobile -->
<div id="mobileOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden lg:hidden"></div>

<!-- Sidebar -->
<aside id="sidebar"
    class="sidebar fixed left-0 top-0 h-full w-64 p-6 z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out">
    <!-- Close button for mobile -->
    <button id="closeSidebarBtn" class="lg:hidden absolute top-4 right-4 text-gray-400 hover:text-white">
        <i class="fas fa-times text-2xl"></i>
    </button>

    <!-- Logo -->
    <div class="flex items-center space-x-3 mb-10 mt-2 lg:mt-0">
        <div
            class="w-12 h-12 bg-gradient-to-br from-orange-500 to-amber-600 rounded-xl flex items-center justify-center shadow-lg">
            <img src="/assets/img/vision.png" alt="Vision9 Store" class="w-8 h-8">
        </div>
        <div>
            <h1 class="text-white font-bold text-lg">Vision9 Store</h1>
            <p class="text-gray-400 text-xs">Admin Panel</p>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="space-y-2">
        <a href="index.php"
            class="nav-item <?= $current_page === 'index.php' ? 'active' : '' ?> flex items-center space-x-3 px-4 py-3 rounded-lg <?= $current_page === 'index.php' ? 'text-white' : 'text-gray-400 hover:text-white' ?>">
            <i class="fas fa-home w-5"></i>
            <span>Dashboard</span>
        </a>
        <a href="transaksi.php"
            class="nav-item <?= $current_page === 'transaksi.php' ? 'active' : '' ?> flex items-center space-x-3 px-4 py-3 rounded-lg <?= $current_page === 'transaksi.php' ? 'text-white' : 'text-gray-400 hover:text-white' ?>">
            <i class="fas fa-exchange-alt w-5"></i>
            <span>Transaksi</span>
        </a>
        <a href="products.php"
            class="nav-item <?= $current_page === 'products.php' ? 'active' : '' ?> flex items-center space-x-3 px-4 py-3 rounded-lg <?= $current_page === 'products.php' ? 'text-white' : 'text-gray-400 hover:text-white' ?>">
            <i class="fas fa-gamepad w-5"></i>
            <span>Kelola Game</span>
        </a>
        <a href="kategori.php"
            class="nav-item <?= $current_page === 'kategori.php' ? 'active' : '' ?> flex items-center space-x-3 px-4 py-3 rounded-lg <?= $current_page === 'kategori.php' ? 'text-white' : 'text-gray-400 hover:text-white' ?>">
            <i class="fas fa-tags w-5"></i>
            <span>Kategori</span>
        </a>
        <a href="pembayaran.php"
            class="nav-item <?= $current_page === 'pembayaran.php' ? 'active' : '' ?> flex items-center space-x-3 px-4 py-3 rounded-lg <?= $current_page === 'pembayaran.php' ? 'text-white' : 'text-gray-400 hover:text-white' ?>">
            <i class="fas fa-credit-card w-5"></i>
            <span>Metode Pembayaran</span>
        </a>
        <a href="customers.php"
            class="nav-item <?= $current_page === 'customers.php' ? 'active' : '' ?> flex items-center space-x-3 px-4 py-3 rounded-lg <?= $current_page === 'customers.php' ? 'text-white' : 'text-gray-400 hover:text-white' ?>">
            <i class="fas fa-users w-5"></i>
            <span>Customers</span>
        </a>
        <a href="testimoni.php"
            class="nav-item <?= $current_page === 'testimoni.php' ? 'active' : '' ?> flex items-center space-x-3 px-4 py-3 rounded-lg <?= $current_page === 'testimoni.php' ? 'text-white' : 'text-gray-400 hover:text-white' ?>">
            <i class="fas fa-users w-5"></i>
            <span>Testimoni</span>
        </a>
    </nav>

    <!-- Admin Profile & Logout -->
    <div class="absolute bottom-6 left-6 right-6">
        <div class="bg-slate-800 bg-opacity-50 rounded-lg overflow-hidden">
            <div class="flex items-center space-x-3 p-3">
                <div
                    class="w-10 h-10 bg-gradient-to-br from-orange-500 to-amber-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <span class="text-white font-bold text-sm"><?= strtoupper(substr($admin['name'], 0, 1)) ?></span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-white text-sm font-semibold truncate"><?= htmlspecialchars($admin['name']) ?></p>
                    <p class="text-gray-400 text-xs truncate"><?= htmlspecialchars($admin['email']) ?></p>
                </div>
            </div>
            <a href="logout.php"
                class="block w-full bg-orange-600 hover:bg-orange-700 text-white text-center py-2 text-sm font-semibold transition-colors">
                <i class="fas fa-sign-out-alt mr-2"></i>Logout
            </a>
        </div>
    </div>
</aside>

<script>
    // Mobile menu functionality
    document.addEventListener('DOMContentLoaded', function () {
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const closeSidebarBtn = document.getElementById('closeSidebarBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.style.overflow = '';
        }

        mobileMenuBtn?.addEventListener('click', openSidebar);
        closeSidebarBtn?.addEventListener('click', closeSidebar);
        overlay?.addEventListener('click', closeSidebar);

        // Close sidebar when clicking a nav link on mobile
        const navLinks = sidebar.querySelectorAll('.nav-item');
        navLinks.forEach(link => {
            link.addEventListener('click', function () {
                if (window.innerWidth < 1024) {
                    closeSidebar();
                }
            });
        });

        // Handle resize
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024) {
                closeSidebar();
            }
        });
    });
</script>