<?php
// public/index.php
// Load config yang akan auto-start session
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// ============================================
// HANDLE AJAX REQUEST FOR CURRENCY SWITCH
// ============================================
if (isset($_GET['action']) && $_GET['action'] === 'set_currency') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (isset($data['currency']) && in_array($data['currency'], ['IDR', 'MYR'])) {
        $_SESSION['currency'] = $data['currency'];
        echo json_encode(['success' => true, 'currency' => $data['currency']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid currency']);
    }
    exit;
}

// Ambil data user untuk conditional rendering
$is_logged_in = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';

// Get user's preferred currency from session or default to IDR
$preferredCurrency = $_SESSION['currency'] ?? 'IDR';

// Fetch popular products from database (limit 10)
try {
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.name,
            p.description,
            p.image,
            p.category_id,
            c.name as category_name,
            MIN(pkg.price) as min_price_idr,
            MIN(pkg.price_myr) as min_price_myr
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN packages pkg ON p.id = pkg.product_id
        WHERE p.status = 'active'
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $popular_products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching popular products: " . $e->getMessage());
    $popular_products = [];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vision9 Store - Top Up Game Termurah & Tercepat</title>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { 
            font-family: 'Poppins', sans-serif; 
        }
        
        .gradient-bg { 
            background: linear-gradient(135deg, #0a0e27 0%, #1a1f3a 50%, #2a1f3d 100%);
            position: relative;
        }
        
        .gradient-bg::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 80%, rgba(255, 103, 103, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }
        
        /* Brand colors */
        :root {
            --brand-dark: #C2410C;
            --brand-orange: #F7941D;
            --brand-gradient-from: #D97706;
            --brand-gradient-to: #F7941D;
            --brand-mid: #EA580C;
        }

        .gradient-text { 
            background: linear-gradient(135deg, var(--brand-gradient-from) 0%, var(--brand-mid) 50%, var(--brand-gradient-to) 100%); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
        }
        
        .glass-effect { 
            background: rgba(255, 255, 255, 0.03); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255, 255, 255, 0.08); 
        }
        
        .hover-scale { 
            transition: transform 0.3s ease, box-shadow 0.3s ease; 
        }
        
        .hover-scale:hover { 
            transform: translateY(-8px); 
            box-shadow: 0 20px 40px rgba(255,45,110,0.22); 
        }
        
        .animate-float { 
            animation: float 3s ease-in-out infinite; 
        }
        
        @keyframes float { 
            0%, 100% { transform: translateY(0px); } 
            50% { transform: translateY(-20px); } 
        }
        
        .game-card { 
            transition: all 0.3s ease; 
        }
        
        .game-card:hover { 
            transform: scale(1.05); 
            box-shadow: 0 15px 30px rgba(255, 45, 110, 0.3); 
            border-color: rgba(255, 45, 110, 0.5);
        }
        
        .btn-primary, .btn-brand {
            background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
            box-shadow: 0 4px 15px rgba(255,45,110,0.28);
            color: white;
            transition: all 0.3s ease;
        }

        .btn-primary:hover, .btn-brand:hover {
            box-shadow: 0 8px 28px rgba(255,45,110,0.34);
            transform: translateY(-2px);
        }

        .bg-brand { background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to)); }
        .bg-brand-diag { background: linear-gradient(135deg, var(--brand-gradient-from) 0%, var(--brand-mid) 50%, var(--brand-gradient-to) 100%); }
        .text-brand { color: var(--brand-orange); }

        /* Currency Switcher - Responsive */
        .currency-switcher {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 4px;
            display: inline-flex;
            gap: 4px;
        }

        .currency-btn {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            background: transparent;
            color: rgba(255, 255, 255, 0.6);
            white-space: nowrap;
        }

        .currency-btn.active {
            background: linear-gradient(135deg, var(--brand-gradient-from) 0%, var(--brand-gradient-to) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 45, 110, 0.35);
        }

        .currency-btn:hover:not(.active) {
            color: white;
            background: rgba(255, 255, 255, 0.05);
        }

        .price-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: 600;
            margin-right: 3px;
        }

        .price-badge-idr {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }

        .price-badge-myr {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }

        /* Responsive Text Sizes */
        @media (max-width: 640px) {
            .currency-btn {
                padding: 6px 10px;
                font-size: 12px;
            }
            
            .animate-float {
                animation: none; /* Disable animation on mobile for performance */
            }
        }

        /* Line Clamp Utility */
        .line-clamp-1 {
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
        }

        .line-clamp-2 {
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        /* Stats Grid Responsive */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
            gap: 1.5rem;
        }

        @media (min-width: 768px) {
            .stats-grid {
                display: flex;
                gap: 2rem;
            }
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white overflow-x-hidden">
    
    <?php require 'view/navbar.php'; ?>

    <!-- Hero Section - Improved Responsive -->
    <section id="home" class="pt-24 sm:pt-28 md:pt-32 pb-12 sm:pb-16 md:pb-20 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <div class="grid lg:grid-cols-2 gap-8 md:gap-12 lg:gap-16 items-center">
                
                <!-- Hero Text Content -->
                <div class="space-y-4 sm:space-y-6 lg:space-y-8 text-center lg:text-left">
                    <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl xl:text-7xl font-bold leading-tight">
                        Top Up Game 
                        <span class="gradient-text block mt-2">Tercepat & Termurah</span>
                    </h1>
                    
                    <p class="text-base sm:text-lg md:text-xl text-gray-200 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        Proses otomatis dalam hitungan detik. Harga terjangkau, pelayanan 24/7. Ribuan gamers sudah percaya!
                    </p>
                    
                    <!-- Currency Switcher -->
                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3">
                        <span class="text-sm text-gray-400">Pilih Region:</span>
                        <div class="currency-switcher">
                            <button class="currency-btn <?php echo $preferredCurrency === 'IDR' ? 'active' : ''; ?>" onclick="switchCurrency('IDR')">
                                🇮🇩 IDR
                            </button>
                            <button class="currency-btn <?php echo $preferredCurrency === 'MYR' ? 'active' : ''; ?>" onclick="switchCurrency('MYR')">
                                🇲🇾 MYR
                            </button>
                        </div>
                    </div>
                    
                    <!-- CTA Buttons -->
                    <div class="flex flex-col sm:flex-row flex-wrap gap-3 sm:gap-4 justify-center lg:justify-start">
                        <button onclick="document.getElementById('products').scrollIntoView({behavior:'smooth'})" class="btn-brand px-6 sm:px-8 py-3 sm:py-4 rounded-full font-semibold text-sm sm:text-base md:text-lg transition duration-300">
                            Mulai Top Up
                        </button>
                        <a href="products" class="glass-effect px-6 sm:px-8 py-3 sm:py-4 rounded-full font-semibold text-sm sm:text-base md:text-lg hover:bg-white/10 transition duration-300 inline-block text-center">
                            Lihat Semua Produk
                        </a>
                    </div>
                    
                    <!-- Stats - Responsive Grid -->
                    <div class="stats-grid pt-4 sm:pt-6 justify-center lg:justify-start">
                        <div class="text-center lg:text-left">
                            <div class="text-xl sm:text-2xl md:text-3xl font-bold gradient-text">500K+</div>
                            <div class="text-xs sm:text-sm text-gray-300 mt-1">Transaksi Sukses</div>
                        </div>
                        <div class="text-center lg:text-left">
                            <div class="text-xl sm:text-2xl md:text-3xl font-bold gradient-text">50+</div>
                            <div class="text-xs sm:text-sm text-gray-300 mt-1">Game Populer</div>
                        </div>
                        <div class="text-center lg:text-left">
                            <div class="text-xl sm:text-2xl md:text-3xl font-bold gradient-text">24/7</div>
                            <div class="text-xs sm:text-sm text-gray-300 mt-1">Support</div>
                        </div>
                    </div>
                </div>
                
                <!-- Hero Image -->
                <div class="relative animate-float order-first lg:order-last mt-8 lg:mt-0">
                    <div class="glass-effect rounded-2xl sm:rounded-3xl p-4 sm:p-6 md:p-8 shadow-2xl">
                        <img src="/assets/img/banner.png" alt="Gaming" class="rounded-xl sm:rounded-2xl w-full">
                    </div>
                </div>
                
            </div>
        </div>
    </section>

    <!-- Products Section - Improved Responsive -->
    <section id="products" class="py-12 sm:py-16 md:py-20 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            
            <!-- Section Header -->
            <div class="text-center mb-8 sm:mb-12 md:mb-16">
                <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold mb-2 sm:mb-3 md:mb-4">Game Populer</h2>
                <p class="text-sm sm:text-base md:text-xl text-gray-300">Pilih game favorit kamu dan top up sekarang!</p>
            </div>
            
            <!-- Game Grid - Fully Responsive -->
            <div id="productsGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-4 md:gap-6">
                <!-- Products will be loaded here by JavaScript -->
            </div>

            <!-- View All Button -->
            <?php if (!empty($popular_products)): ?>
                <div class="text-center mt-6 sm:mt-8 md:mt-12">
                    <a href="products" class="btn-brand px-6 sm:px-8 py-3 sm:py-4 rounded-full font-semibold text-sm sm:text-base md:text-lg transition duration-300 inline-block">
                        Lihat Semua Game →
                    </a>
                </div>
            <?php endif; ?>
            
        </div>
    </section>

    <!-- Features Section - Improved Responsive -->
    <section id="features" class="py-12 sm:py-16 md:py-20 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            
            <!-- Section Header -->
            <div class="text-center mb-8 sm:mb-12 md:mb-16">
                <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold mb-2 sm:mb-3 md:mb-4">Kenapa Pilih Kami?</h2>
                <p class="text-sm sm:text-base md:text-xl text-gray-300">Keunggulan yang membuat kami berbeda</p>
            </div>
            
            <!-- Features Grid -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 md:gap-8">
                
                <!-- Feature 1: Super Fast -->
                <div class="glass-effect rounded-xl sm:rounded-2xl p-6 sm:p-8 hover-scale cursor-pointer">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-brand rounded-xl sm:rounded-2xl flex items-center justify-center mb-4 sm:mb-6">
                        <svg class="w-6 h-6 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg sm:text-xl md:text-2xl font-bold mb-2 sm:mb-4">Proses Super Cepat</h3>
                    <p class="text-sm sm:text-base text-gray-300">Transaksi otomatis dalam hitungan detik. Tidak perlu menunggu lama!</p>
                </div>
                
                <!-- Feature 2: Cheapest Price -->
                <div class="glass-effect rounded-xl sm:rounded-2xl p-6 sm:p-8 hover-scale cursor-pointer">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-brand rounded-xl sm:rounded-2xl flex items-center justify-center mb-4 sm:mb-6">
                        <svg class="w-6 h-6 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg sm:text-xl md:text-2xl font-bold mb-2 sm:mb-4">Harga Termurah</h3>
                    <p class="text-sm sm:text-base text-gray-300">Dapatkan harga terbaik dengan berbagai promo dan diskon menarik setiap hari!</p>
                </div>
                
                <!-- Feature 3: 100% Safe -->
                <div class="glass-effect rounded-xl sm:rounded-2xl p-6 sm:p-8 hover-scale cursor-pointer sm:col-span-2 lg:col-span-1">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-brand rounded-xl sm:rounded-2xl flex items-center justify-center mb-4 sm:mb-6">
                        <svg class="w-6 h-6 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg sm:text-xl md:text-2xl font-bold mb-2 sm:mb-4">100% Aman</h3>
                    <p class="text-sm sm:text-base text-gray-300">Keamanan data terjamin. Transaksi dijamin aman dan terpercaya!</p>
                </div>
                
            </div>
        </div>
    </section>

    <!-- Contact Section - Improved Responsive -->
    <section id="contact" class="py-12 sm:py-16 md:py-20 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto text-center">
            
            <!-- Section Header -->
            <h2 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold mb-2 sm:mb-3 md:mb-4">Hubungi Kami</h2>
            <p class="text-sm sm:text-base md:text-xl text-gray-300 mb-6 sm:mb-8 md:mb-12">Ada pertanyaan? Tim kami siap membantu Anda 24/7</p>
            
            <!-- Contact Cards -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                
                <!-- Email -->
                <div class="glass-effect rounded-xl sm:rounded-2xl p-5 sm:p-6">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-brand rounded-full flex items-center justify-center mx-auto mb-3 sm:mb-4">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold mb-2 text-sm sm:text-base">Email</h3>
                    <p class="text-gray-300 text-xs sm:text-sm break-all">visionstore799@gmail.com</p>
                </div>
                
                <!-- WhatsApp -->
                <div class="glass-effect rounded-xl sm:rounded-2xl p-5 sm:p-6">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-brand rounded-full flex items-center justify-center mx-auto mb-3 sm:mb-4">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold mb-2 text-sm sm:text-base">WhatsApp</h3>
                    <p class="text-gray-300 text-xs sm:text-sm">+62 821-9466-7378</p>
                </div>
                
                <!-- Instagram -->
                <div class="glass-effect rounded-xl sm:rounded-2xl p-5 sm:p-6 sm:col-span-2 lg:col-span-1">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-brand rounded-full flex items-center justify-center mx-auto mb-3 sm:mb-4">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold mb-2 text-sm sm:text-base">Instagram</h3>
                    <p class="text-gray-300 text-xs sm:text-sm">@vision9store</p>
                </div>
                
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <!-- JavaScript -->
    <script>
        // Products data from PHP
        const productsData = <?php echo json_encode($popular_products); ?>;
        let currentCurrency = '<?php echo $preferredCurrency; ?>';

        // Load products on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
        });

        // Switch currency
        function switchCurrency(currency) {
            currentCurrency = currency;
            
            // Update UI buttons
            document.querySelectorAll('.currency-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Save to session via AJAX
            fetch('index?action=set_currency', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({currency: currency})
            });
            
            // Reload products with new currency
            loadProducts();
        }

        // Format price based on currency
        function formatPrice(product) {
            if (currentCurrency === 'MYR') {
                const price = parseFloat(product.min_price_myr || 0);
                if (price === 0) return '<span class="text-gray-500 text-xs">Harga belum diset</span>';
                return `<span class="price-badge price-badge-myr">MYR</span>RM ${price.toFixed(2)}`;
            } else {
                const price = parseInt(product.min_price_idr || 0);
                if (price === 0) return '<span class="text-gray-500 text-xs">Hubungi CS</span>';
                return `<span class="price-badge price-badge-idr">IDR</span>Rp ${price.toLocaleString('id-ID')}`;
            }
        }

        // Load products
        function loadProducts() {
        const grid = document.getElementById('productsGrid');
        
        // Check if user is logged in (dari PHP)
        const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
        
        if (productsData.length === 0) {
            grid.innerHTML = `
                <div class="col-span-full text-center py-12">
                    <p class="text-gray-400 text-base sm:text-lg">Belum ada produk tersedia</p>
                </div>
            `;
            return;
        }
    
        grid.innerHTML = productsData.map(product => {
            // Fix image path untuk hosting
            let imageUrl = product.image;
            if (imageUrl) {
                if (imageUrl.startsWith('/assets/')) {
                    imageUrl = imageUrl; // sudah benar
                } else if (imageUrl.startsWith('assets/')) {
                    imageUrl = '/' + imageUrl;
                } else if (!imageUrl.startsWith('http')) {
                    // Jika path lain, pastikan dimulai dengan /
                    imageUrl = imageUrl.startsWith('/') ? imageUrl : '/' + imageUrl;
                }
            } else {
                imageUrl = 'https://via.placeholder.com/300x200?text=' + encodeURIComponent(product.name);
            }
    
            const priceText = formatPrice(product);

                // Jika belum login, pakai onclick dengan confirm, jika sudah login pakai href biasa
                if (isLoggedIn) {
                    // User sudah login - langsung ke product detail
                    return `
                        <a href="product-detail?id=${product.id}" class="block">
                            <div class="glass-effect rounded-xl sm:rounded-2xl overflow-hidden game-card cursor-pointer h-full">
                                <img src="${imageUrl}" 
                                    alt="${product.name}" 
                                    class="w-full h-32 sm:h-36 md:h-40 object-cover"
                                    onerror="this.src='https://via.placeholder.com/300x200?text=${encodeURIComponent(product.name)}'">
                                <div class="p-3 sm:p-4">
                                    <h3 class="font-bold mb-2 text-xs sm:text-sm md:text-base line-clamp-1">${product.name}</h3>
                                    <p class="text-xs sm:text-sm text-brand font-semibold mb-1">${priceText}</p>
                                    ${product.category_name ? `<p class="text-xs text-gray-400 line-clamp-1">${product.category_name}</p>` : ''}
                                </div>
                            </div>
                        </a>
                    `;
                } else {
                    // User belum login - tanya dulu sebelum redirect ke login
                    return `
                        <div onclick="handleProductClick(${product.id})" class="block cursor-pointer">
                            <div class="glass-effect rounded-xl sm:rounded-2xl overflow-hidden game-card h-full">
                                <img src="${imageUrl}" 
                                    alt="${product.name}" 
                                    class="w-full h-32 sm:h-36 md:h-40 object-cover"
                                    onerror="this.src='https://via.placeholder.com/300x200?text=${encodeURIComponent(product.name)}'">
                                <div class="p-3 sm:p-4">
                                    <h3 class="font-bold mb-2 text-xs sm:text-sm md:text-base line-clamp-1">${product.name}</h3>
                                    <p class="text-xs sm:text-sm text-brand font-semibold mb-1">${priceText}</p>
                                    ${product.category_name ? `<p class="text-xs text-gray-400 line-clamp-1">${product.category_name}</p>` : ''}
                                </div>
                            </div>
                        </div>
                    `;
                }
            }).join('');
        }

        // Handle product click untuk user yang belum login
        function handleProductClick(productId) {
            // Tampilkan konfirmasi dengan styling yang bagus
            if (confirm('Anda harus login terlebih dahulu untuk melakukan pemesanan.\n\nLogin sekarang?')) {
                // Simpan product ID ke session storage (opsional, untuk UX yang lebih baik)
                sessionStorage.setItem('intended_product', productId);
                
                // Redirect ke login
                window.location.href = 'login';
            }
        }

        // Mobile Menu Toggle (jika diperlukan oleh navbar)
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');

        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('open');
                document.body.classList.toggle('mobile-menu-open');
            });
            
            // Close mobile menu when clicking a link
            const mobileLinks = mobileMenu.querySelectorAll('a');
            mobileLinks.forEach(link => {
                link.addEventListener('click', () => {
                    mobileMenu.classList.remove('open');
                    document.body.classList.remove('mobile-menu-open');
                });
            });
        }
    </script>

</body>
</html>