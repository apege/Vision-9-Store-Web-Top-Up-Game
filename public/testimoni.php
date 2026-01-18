<?php
// public/testimoni.php - Enhanced with Google Name & Proof Image + Responsive Cards + Bilingual
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Deteksi bahasa dari session atau default ke Indonesia
$current_language = $_SESSION['language'] ?? 'indonesia';

// ============================================
// HANDLE AJAX REQUESTS (Backend Logic)
// ============================================
if (isset($_GET['action']) && $_GET['action'] === 'get_testimonials') {
    header('Content-Type: application/json');

    try {
        $filter = $_GET['filter'] ?? 'all';
        $language = $_GET['language'] ?? 'all'; // 'all', 'indonesia', 'malaysia'
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 6;
        $offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;

        // Enhanced query - JOIN dengan country data
        $sql = "
            SELECT 
                t.*,
                o.order_code,
                p.name as product_name,
                u.name as google_name,
                u.email as user_email,
                COALESCE(t.country, 'Indonesia') as country
            FROM testimonials t
            LEFT JOIN orders o ON t.order_id = o.id
            LEFT JOIN products p ON o.product_id = p.id
            LEFT JOIN users u ON t.user_id = u.id
            WHERE 1=1
        ";

        $params = [];

        // Apply rating filter
        if ($filter !== 'all' && is_numeric($filter)) {
            $sql .= " AND t.rating = ?";
            $params[] = (int) $filter;
        }

        // Apply country filter
        if ($language !== 'all') {
            if ($language === 'indonesia') {
                $sql .= " AND (t.country = 'Indonesia' OR t.country IS NULL)";
            } elseif ($language === 'malaysia') {
                $sql .= " AND t.country = 'Malaysia'";
            }
        }

        $sql .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get total count for pagination
        $count_sql = "SELECT COUNT(*) as total FROM testimonials t WHERE 1=1";
        $count_params = [];

        if ($filter !== 'all' && is_numeric($filter)) {
            $count_sql .= " AND t.rating = ?";
            $count_params[] = (int) $filter;
        }

        if ($language !== 'all') {
            if ($language === 'indonesia') {
                $count_sql .= " AND (t.country = 'Indonesia' OR t.country IS NULL)";
            } elseif ($language === 'malaysia') {
                $count_sql .= " AND t.country = 'Malaysia'";
            }
        }

        $count_stmt = $pdo->prepare($count_sql);
        $count_stmt->execute($count_params);
        $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Calculate average rating
        $avg_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM testimonials WHERE 1=1";
        if ($language !== 'all') {
            if ($language === 'indonesia') {
                $avg_sql .= " AND (country = 'Indonesia' OR country IS NULL)";
            } elseif ($language === 'malaysia') {
                $avg_sql .= " AND country = 'Malaysia'";
            }
        }

        $avg_stmt = $pdo->query($avg_sql);
        $stats = $avg_stmt->fetch(PDO::FETCH_ASSOC);

        // Get country stats
        $country_stats_sql = "
            SELECT 
                COALESCE(country, 'Indonesia') as country,
                COUNT(*) as count,
                AVG(rating) as avg_rating
            FROM testimonials 
            WHERE country IN ('Indonesia', 'Malaysia') OR country IS NULL
            GROUP BY COALESCE(country, 'Indonesia')
        ";
        $country_stmt = $pdo->query($country_stats_sql);
        $country_stats = $country_stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format testimonials
        $formatted_testimonials = [];
        foreach ($testimonials as $t) {
            // Parse message - cek apakah JSON (dari admin) atau plain text
            $message_data = null;
            $is_admin_created = false;

            try {
                $decoded = json_decode($t['message'], true);
                if (is_array($decoded) && isset($decoded['user_name']) && isset($decoded['message'])) {
                    $message_data = $decoded;
                    $is_admin_created = $decoded['is_admin_created'] ?? false;
                }
            } catch (Exception $e) {
                // Bukan JSON, gunakan data asli
            }

            // Determine name
            if ($message_data) {
                // Dari admin - gunakan nama custom
                $name = $message_data['user_name'];
            } else {
                // Dari user asli - gunakan Google name
                $name = !empty($t['google_name']) ? $t['google_name'] : 'User ' . $t['id'];
            }

            // Generate initials for avatar
            $name_parts = explode(' ', $name);
            if (count($name_parts) > 1) {
                $initials = strtoupper(substr($name_parts[0], 0, 1) . substr($name_parts[1], 0, 1));
            } else {
                $initials = strtoupper(substr($name, 0, 2));
            }

            // Determine product name
            $product_name = $message_data ? $message_data['product_name'] : ($t['product_name'] ?? 'Unknown Product');

            // Determine message
            $comment = $message_data ? $message_data['message'] : ($t['message'] ?? $t['review'] ?? '');

            // Get country info
            $country = $t['country'] ?? 'Indonesia';
            $country_flag = ($country === 'Malaysia') ? '🇲🇾' : '🇮🇩';

            // Calculate time ago
            $created = strtotime($t['created_at']);
            $now = time();
            $diff = $now - $created;

            if ($diff < 60) {
                $time_ago = 'Baru saja';
            } elseif ($diff < 3600) {
                $time_ago = floor($diff / 60) . ' menit yang lalu';
            } elseif ($diff < 86400) {
                $time_ago = floor($diff / 3600) . ' jam yang lalu';
            } elseif ($diff < 604800) {
                $time_ago = floor($diff / 86400) . ' hari yang lalu';
            } elseif ($diff < 2592000) {
                $time_ago = floor($diff / 604800) . ' minggu yang lalu';
            } else {
                $time_ago = floor($diff / 2592000) . ' bulan yang lalu';
            }

            // Fix proof_image path
            $proof_image_url = null;
            if (!empty($t['proof_image'])) {
                if (str_starts_with($t['proof_image'], '../')) {
                    $proof_image_url = '/' . substr($t['proof_image'], 3);
                } elseif (str_starts_with($t['proof_image'], '/uploads/')) {
                    $proof_image_url = '/vision9' . $t['proof_image'];
                } else {
                    $proof_image_url = $t['proof_image'];
                }
            }

            $formatted_testimonials[] = [
                'id' => $t['id'],
                'name' => $name,
                'game' => $product_name,
                'rating' => (int) $t['rating'],
                'comment' => $comment,
                'date' => $time_ago,
                'verified' => !empty($t['proof_image']) && $t['proof_image'] != '',
                'avatar' => $initials,
                'proof_image' => $proof_image_url,
                'is_admin_created' => $is_admin_created,
                'country' => $country,
                'country_flag' => $country_flag
            ];
        }

        echo json_encode([
            'success' => true,
            'testimonials' => $formatted_testimonials,
            'total' => (int) $total,
            'stats' => [
                'avg_rating' => round($stats['avg_rating'] ?? 0, 1),
                'total_reviews' => (int) ($stats['total_reviews'] ?? 0)
            ],
            'country_stats' => $country_stats
        ]);

    } catch (Exception $e) {
        error_log("Testimonial Error: " . $e->getMessage());

        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

// Handle language change
if (isset($_GET['action']) && $_GET['action'] === 'set_language') {
    $lang = $_GET['lang'] ?? 'indonesia';
    if (in_array($lang, ['indonesia', 'malaysia'])) {
        $_SESSION['language'] = $lang;
        echo json_encode(['success' => true, 'message' => 'Language set to ' . $lang]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid language']);
    }
    exit;
}

// ============================================
// TRANSLATION ARRAYS
// ============================================
$translations = [
    'indonesia' => [
        'title' => 'Testimoni Pelanggan',
        'subtitle' => 'Ribuan gamers sudah percaya dengan layanan kami. Lihat apa kata mereka!',
        'all' => 'Semua',
        'verified' => 'Pembeli Terverifikasi',
        'helpful' => 'Membantu',
        'load_more' => 'Muat Lebih Banyak',
        'from_reviews' => 'Dari {count} ulasan',
        'no_testimonials' => 'Belum ada testimoni untuk filter ini',
        'transactions' => 'Transaksi',
        'satisfaction' => 'Kepuasan',
        'testimonials' => 'Testimoni',
        'indonesia' => 'Indonesia 🇮🇩',
        'malaysia' => 'Malaysia 🇲🇾',
        'filter_by_country' => 'Filter berdasarkan negara'
    ],
    'malaysia' => [
        'title' => 'Ulasan Pelanggan',
        'subtitle' => 'Ribuan pemain telah mempercayai perkhidmatan kami. Lihat apa kata mereka!',
        'all' => 'Semua',
        'verified' => 'Pembeli Disahkan',
        'helpful' => 'Membantu',
        'load_more' => 'Muat Lebih Banyak',
        'from_reviews' => 'Daripada {count} ulasan',
        'no_testimonials' => 'Tiada testimoni untuk penapis ini',
        'transactions' => 'Transaksi',
        'satisfaction' => 'Kepuasan',
        'testimonials' => 'Ulasan',
        'indonesia' => 'Indonesia 🇮🇩',
        'malaysia' => 'Malaysia 🇲🇾',
        'filter_by_country' => 'Tapis mengikut negara'
    ]
];

$current_translation = $translations[$current_language];

// ============================================
// RENDER HTML (Frontend)
// ============================================
?>
<!DOCTYPE html>
<html lang="<?php echo $current_language === 'malaysia' ? 'ms' : 'id'; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testimoni - Vision9 Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');

        * {
            font-family: 'Poppins', sans-serif;
        }

        :root {
            --brand-from: #D97706;
            --brand-mid: #EA580C;
            --brand-to: #F7941D;
            --brand-dark: #C2410C;
        }

        body {
            background: linear-gradient(135deg, #1a1d3f 0%, #0f1123 100%);
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        html {
            overflow-x: hidden;
        }

        * {
            box-sizing: border-box;
        }

        .gradient-text {
            background: linear-gradient(90deg, var(--brand-mid) 0%, var(--brand-to) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card-gradient {
            background: linear-gradient(135deg, rgba(176, 42, 80, 0.08) 0%, rgba(176, 42, 80, 0.03) 100%);
            border: 1px solid rgba(176, 42, 80, 0.18);
            backdrop-filter: blur(10px);
        }

        .star-rating {
            color: #ffd700;
        }

        .testimonial-card {
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
        }

        .testimonial-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(176, 42, 80, 0.18);
        }

        .filter-btn {
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .filter-btn.active {
            background: linear-gradient(90deg, var(--brand-mid) 0%, var(--brand-to) 100%);
            color: white;
        }

        .animate-fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loading-spinner {
            border: 3px solid rgba(176, 42, 80, 0.25);
            border-top: 3px solid var(--brand-mid);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .avatar-gradient {
            background: linear-gradient(135deg, var(--brand-mid) 0%, var(--brand-to) 100%);
        }

        .btn-brand {
            background: linear-gradient(90deg, var(--brand-mid), var(--brand-to));
            color: #fff;
            box-shadow: 0 10px 30px rgba(176, 42, 80, 0.12);
        }

        .text-brand {
            color: var(--brand-mid);
        }

        .hover-text-brand:hover {
            color: var(--brand-to);
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            position: relative;
            max-width: 90%;
            max-height: 90vh;
            animation: scaleIn 0.3s ease;
            padding: 1rem;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0.8);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .modal-content img {
            max-width: 100%;
            max-height: 85vh;
            border-radius: 1rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            object-fit: contain;
        }

        .proof-image-thumb {
            cursor: pointer;
            transition: all 0.3s ease;
            object-fit: cover;
            width: 100%;
            height: auto;
            display: block;
        }

        .proof-image-thumb:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(176, 42, 80, 0.3);
        }

        /* Country Badge */
        .country-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 5px;
        }

        .country-indonesia {
            background: rgba(220, 38, 38, 0.2);
            color: #f87171;
            border: 1px solid rgba(220, 38, 38, 0.3);
        }

        .country-malaysia {
            background: rgba(59, 130, 246, 0.2);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }

        /* Language Toggle */
        .language-toggle {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 25px;
            padding: 5px;
            display: inline-flex;
            gap: 5px;
            margin-bottom: 15px;
        }

        .language-btn {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            background: transparent;
            color: rgba(255, 255, 255, 0.7);
        }

        .language-btn.active {
            background: linear-gradient(90deg, var(--brand-mid) 0%, var(--brand-to) 100%);
            color: white;
        }

        /* Responsive Typography */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem !important;
                line-height: 1.2;
            }

            .hero-subtitle {
                font-size: 1rem !important;
            }

            .filter-container {
                overflow-x: auto;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }

            .filter-container::-webkit-scrollbar {
                display: none;
            }

            .filter-btn {
                font-size: 0.875rem;
                padding: 0.625rem 1rem;
            }

            .stat-number {
                font-size: 2rem !important;
            }
        }

        @media (max-width: 480px) {
            .hero-title {
                font-size: 2rem !important;
            }

            .hero-subtitle {
                font-size: 0.875rem !important;
            }

            .filter-btn {
                font-size: 0.8125rem;
                padding: 0.5rem 0.875rem;
            }

            .stat-number {
                font-size: 1.75rem !important;
            }

            .card-gradient {
                padding: 1rem;
            }
        }

        .testimonial-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .testimonial-comment {
            flex: 1;
            line-height: 1.5;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
            hyphens: auto;
        }

        @media (max-width: 480px) {
            .testimonial-comment {
                -webkit-line-clamp: 3;
                font-size: 0.8125rem;
                line-height: 1.4;
            }
        }

        /* Grid Responsive Enhancement */
        .testimonials-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
        }

        @media (max-width: 480px) {
            .testimonials-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.75rem;
            }
        }

        @media (min-width: 768px) {
            .testimonials-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1024px) {
            .testimonials-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 1280px) {
            .testimonials-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 1536px) {
            .testimonials-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        /* Avatar Responsive */
        .avatar-size {
            flex-shrink: 0;
        }

        @media (max-width: 480px) {
            .avatar-size {
                width: 2.5rem !important;
                height: 2.5rem !important;
                font-size: 0.75rem !important;
            }

            .testimonial-header h3 {
                font-size: 0.9rem;
            }

            .testimonial-header p {
                font-size: 0.75rem;
            }

            .testimonial-header {
                min-width: 0;
                overflow: hidden;
            }
        }

        /* Close button responsive */
        .modal-close {
            font-size: 2.5rem;
            line-height: 1;
            padding: 0.5rem;
            cursor: pointer;
        }

        @media (max-width: 480px) {
            .modal-close {
                font-size: 2rem;
                top: 0.5rem;
                right: 0.5rem;
            }
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white overflow-x-hidden">
    <?php require_once 'view/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="pt-24 sm:pt-28 md:pt-32 pb-12 md:pb-16 px-4 sm:px-6 overflow-hidden">
        <div class="container mx-auto text-center max-w-full">
            <!-- Language Toggle -->
            <div class="flex justify-center mb-6">
                <div class="language-toggle">
                    <button class="language-btn <?php echo $current_language === 'indonesia' ? 'active' : ''; ?>"
                        onclick="setLanguage('indonesia')">
                        <?php echo $current_translation['indonesia']; ?>
                    </button>
                    <button class="language-btn <?php echo $current_language === 'malaysia' ? 'active' : ''; ?>"
                        onclick="setLanguage('malaysia')">
                        <?php echo $current_translation['malaysia']; ?>
                    </button>
                </div>
            </div>

            <h1 class="hero-title text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-bold mb-4 sm:mb-6 break-words">
                <?php echo $current_translation['title']; ?> <span
                    class="gradient-text"><?php echo $current_translation['testimonials']; ?></span>
            </h1>
            <p
                class="hero-subtitle text-base sm:text-lg md:text-xl text-gray-400 max-w-2xl mx-auto mb-6 sm:mb-8 px-4 break-words">
                <?php echo $current_translation['subtitle']; ?>
            </p>

            <!-- Rating Overview -->
            <div
                class="flex flex-col sm:flex-row flex-wrap justify-center items-center gap-4 sm:gap-6 md:gap-8 mb-8 sm:mb-12">
                <div class="card-gradient rounded-2xl p-4 sm:p-6 w-full sm:w-auto">
                    <div class="stat-number text-4xl sm:text-5xl font-bold gradient-text mb-2" id="avgRating">0.0</div>
                    <div class="flex justify-center mb-2 text-lg sm:text-xl" id="avgStars">
                        <i class="fas fa-star star-rating"></i>
                        <i class="fas fa-star star-rating"></i>
                        <i class="fas fa-star star-rating"></i>
                        <i class="fas fa-star star-rating"></i>
                        <i class="fas fa-star star-rating"></i>
                    </div>
                    <p class="text-sm sm:text-base text-gray-400" id="totalReviewsText">Dari <span
                            id="totalReviews">0</span> ulasan</p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:gap-4 w-full sm:w-auto">
                    <div class="card-gradient rounded-xl p-3 sm:p-4">
                        <div class="stat-number text-2xl sm:text-3xl font-bold gradient-text">500K+</div>
                        <p class="text-xs sm:text-sm text-gray-400"><?php echo $current_translation['transactions']; ?>
                        </p>
                    </div>
                    <div class="card-gradient rounded-xl p-3 sm:p-4">
                        <div class="stat-number text-2xl sm:text-3xl font-bold gradient-text">99.8%</div>
                        <p class="text-xs sm:text-sm text-gray-400"><?php echo $current_translation['satisfaction']; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Filter Section -->
    <section class="pb-6 sm:pb-8 px-4 sm:px-6 overflow-hidden">
        <div class="container mx-auto max-w-full">
            <!-- Country Filter -->
            <div class="flex justify-center mb-4">
                <p class="text-sm text-gray-400 mb-2"><?php echo $current_translation['filter_by_country']; ?>:</p>
            </div>
            <div
                class="filter-container flex flex-nowrap sm:flex-wrap justify-center gap-2 sm:gap-4 overflow-x-auto pb-2 sm:pb-0 -mx-4 px-4 sm:mx-0 sm:px-0">
                <button
                    class="filter-btn active px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0"
                    data-filter="all" data-country="all">
                    <?php echo $current_translation['all']; ?>
                </button>
                <button
                    class="filter-btn px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0"
                    data-filter="5" data-country="all">
                    <i class="fas fa-star star-rating"></i> 5
                </button>
                <button
                    class="filter-btn px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0"
                    data-filter="4" data-country="all">
                    <i class="fas fa-star star-rating"></i> 4
                </button>
                <button
                    class="filter-btn px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0"
                    data-filter="3" data-country="all">
                    <i class="fas fa-star star-rating"></i> 3
                </button>
                <button
                    class="filter-btn px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0"
                    data-filter="2" data-country="all">
                    <i class="fas fa-star star-rating"></i> 2
                </button>
                <button
                    class="filter-btn px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0"
                    data-filter="1" data-country="all">
                    <i class="fas fa-star star-rating"></i> 1
                </button>

                <!-- Country Filter Buttons -->
                <div class="ml-2 border-l border-gray-600 pl-2 flex items-center">
                    <button
                        class="filter-btn px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0"
                        data-filter="all" data-country="indonesia">
                        🇮🇩 Indonesia
                    </button>
                    <button
                        class="filter-btn px-4 sm:px-6 py-2 sm:py-3 rounded-full bg-white/5 hover:bg-white/10 flex-shrink-0 ml-2"
                        data-filter="all" data-country="malaysia">
                        🇲🇾 Malaysia
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Grid -->
    <section class="pb-16 sm:pb-20 px-4 sm:px-6 overflow-hidden">
        <div class="container mx-auto max-w-full">
            <div id="loadingSpinner" class="hidden flex justify-center py-12">
                <div class="loading-spinner"></div>
            </div>

            <div id="testimonialsContainer" class="testimonials-grid grid gap-3 sm:gap-4 md:gap-6 max-w-full">
                <!-- Testimonials akan dimuat di sini via AJAX -->
            </div>

            <div class="text-center mt-8 sm:mt-12">
                <button id="loadMoreBtn"
                    class="btn-brand px-6 sm:px-8 py-3 sm:py-4 rounded-full transition font-semibold text-sm sm:text-base">
                    <?php echo $current_translation['load_more']; ?>
                </button>
            </div>
        </div>
    </section>

    <!-- Image Modal -->
    <div id="imageModal" class="modal">
        <span
            class="modal-close absolute top-2 right-2 sm:top-4 sm:right-4 text-white text-3xl sm:text-4xl font-bold cursor-pointer z-10 hover:text-red-500 transition"
            onclick="closeModal()">&times;</span>
        <div class="modal-content">
            <img id="modalImage" src="" alt="Proof Image">
        </div>
    </div>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <script>
        let currentFilter = 'all';
        let currentCountry = 'all';
        let displayedCount = 6;
        let currentLanguage = '<?php echo $current_language; ?>';

        // Generate star rating HTML
        function generateStars(rating) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= rating) {
                    stars += '<i class="fas fa-star star-rating"></i>';
                } else {
                    stars += '<i class="far fa-star text-gray-500"></i>';
                }
            }
            return stars;
        }

        // Get country badge HTML
        function getCountryBadge(country, flag) {
            const badgeClass = country === 'Malaysia' ? 'country-malaysia' : 'country-indonesia';
            return `
                <span class="country-badge ${badgeClass}">
                    ${flag} ${country}
                </span>
            `;
        }

        // Set language
        function setLanguage(lang) {
            fetch(`testimoni.php?action=set_language&lang=${lang}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        currentLanguage = lang;
                        location.reload();
                    }
                });
        }

        // Open image modal
        function openImageModal(imageSrc) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            modal.classList.add('active');
            modalImg.src = imageSrc;
            document.body.style.overflow = 'hidden';
        }

        // Close image modal
        function closeModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside image
        document.getElementById('imageModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Close modal with ESC key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Generate testimonial card HTML (RESPONSIVE)
        function generateTestimonialCard(testimonial) {
            let proofImageHTML = '';
            if (testimonial.verified && testimonial.proof_image) {
                proofImageHTML = `
                    <div class="mt-3 sm:mt-4">
                        <img src="${testimonial.proof_image}" 
                             alt="Bukti Pembelian" 
                             class="w-full h-32 sm:h-40 md:h-48 object-cover rounded-lg sm:rounded-xl proof-image-thumb"
                             onclick="openImageModal('${testimonial.proof_image}')"
                             onerror="this.style.display='none'"
                             loading="lazy">
                    </div>
                `;
            }

            const countryBadge = getCountryBadge(testimonial.country, testimonial.country_flag);
            const verifiedText = currentLanguage === 'malaysia' ? 'Pembeli Disahkan' : 'Pembeli Terverifikasi';
            const helpfulText = currentLanguage === 'malaysia' ? 'Membantu' : 'Membantu';

            return `
                <div class="testimonial-card card-gradient rounded-lg sm:rounded-xl md:rounded-2xl p-3 sm:p-4 md:p-6 animate-fade-in" data-rating="${testimonial.rating}" data-verified="${testimonial.verified}" data-country="${testimonial.country.toLowerCase()}">
                    <div class="testimonial-content">
                        <div class="flex items-start justify-between mb-2 sm:mb-3">
                            <div class="flex items-center space-x-2 min-w-0 flex-1">
                                <div class="avatar-size w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 avatar-gradient rounded-full flex items-center justify-center font-bold text-xs flex-shrink-0">
                                    ${testimonial.avatar}
                                </div>
                                <div class="min-w-0 flex-1 testimonial-header">
                                    <div class="flex items-center">
                                        <h3 class="font-semibold text-xs sm:text-sm truncate">${testimonial.name}</h3>
                                        ${countryBadge}
                                    </div>
                                    <p class="text-xs text-gray-400 truncate">${testimonial.game}</p>
                                </div>
                            </div>
                            ${testimonial.verified ? `<i class="fas fa-check-circle text-green-400 text-sm sm:text-lg flex-shrink-0 ml-1 sm:ml-2" title="${verifiedText}"></i>` : ''}
                        </div>
                        
                        <div class="flex items-center space-x-0.5 sm:space-x-1 mb-2 sm:mb-3 text-xs sm:text-sm">
                            ${generateStars(testimonial.rating)}
                        </div>
                        
                        <p class="testimonial-comment text-gray-300 mb-3 sm:mb-4 leading-relaxed">
                            "${testimonial.comment}"
                        </p>
                        
                        ${proofImageHTML}
                        
                        <div class="flex items-center justify-between text-xs text-gray-500 mt-auto ${testimonial.proof_image ? 'pt-3 sm:pt-4' : ''}">
                            <span class="truncate text-xs">${testimonial.date}</span>
                            <button class="text-brand hover-text-brand transition flex-shrink-0 ml-2 text-xs">
                                <i class="fas fa-thumbs-up mr-0.5 sm:mr-1"></i> <span class="hidden sm:inline">${helpfulText}</span>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }

        // Load testimonials from database via AJAX
        function loadTestimonials(filter = 'all', country = 'all', count = displayedCount) {
            const container = document.getElementById('testimonialsContainer');
            const spinner = document.getElementById('loadingSpinner');
            const totalReviewsEl = document.getElementById('totalReviewsText');

            // Show loading
            spinner.classList.remove('hidden');

            // Fetch from server
            fetch(`testimoni.php?action=get_testimonials&filter=${filter}&language=${country}&limit=${count}&offset=0`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Response:', data);

                    if (data.success) {
                        // Update stats
                        document.getElementById('avgRating').textContent = data.stats.avg_rating || '0.0';
                        document.getElementById('totalReviews').textContent = (data.stats.total_reviews || 0).toLocaleString();

                        // Update total reviews text based on language
                        const fromText = currentLanguage === 'malaysia' ? 'Daripada' : 'Dari';
                        totalReviewsEl.innerHTML = `${fromText} <span id="totalReviews">${(data.stats.total_reviews || 0).toLocaleString()}</span> ulasan`;

                        // Clear container
                        container.innerHTML = '';

                        if (data.testimonials && data.testimonials.length > 0) {
                            // Add testimonials
                            data.testimonials.forEach(testimonial => {
                                container.innerHTML += generateTestimonialCard(testimonial);
                            });
                        } else {
                            const noDataText = currentLanguage === 'malaysia'
                                ? 'Tiada testimoni untuk penapis ini'
                                : 'Belum ada testimoni untuk filter ini';
                            container.innerHTML = `<div class="col-span-full text-center text-gray-400 py-12 text-sm sm:text-base">${noDataText}</div>`;
                        }

                        // Hide load more button if all items are displayed
                        const loadMoreBtn = document.getElementById('loadMoreBtn');
                        if (count >= data.total) {
                            loadMoreBtn.style.display = 'none';
                        } else {
                            loadMoreBtn.style.display = 'inline-block';
                        }
                    } else {
                        const errorText = currentLanguage === 'malaysia'
                            ? 'Ralat'
                            : 'Error';
                        container.innerHTML = `<div class="col-span-full text-center text-red-400 py-12 text-sm sm:text-base px-4">${errorText}: ${data.message || 'Terjadi kesalahan'}</div>`;
                        console.error('API Error:', data);
                    }

                    // Hide loading
                    spinner.classList.add('hidden');
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    const errorText = currentLanguage === 'malaysia'
                        ? 'Berlaku ralat semasa memuat testimoni'
                        : 'Terjadi kesalahan saat memuat testimoni';
                    container.innerHTML = `<div class="col-span-full text-center text-red-400 py-12 text-sm sm:text-base px-4">${errorText}: ${error.message}</div>`;
                    spinner.classList.add('hidden');
                });
        }

        // Filter buttons
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                // Remove active class from all buttons
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));

                // Add active class to clicked button
                this.classList.add('active');

                // Get filter values
                currentFilter = this.dataset.filter;
                currentCountry = this.dataset.country;
                displayedCount = 6;

                // Load filtered testimonials
                loadTestimonials(currentFilter, currentCountry, displayedCount);
            });
        });

        // Load more button
        document.getElementById('loadMoreBtn').addEventListener('click', function () {
            displayedCount += 3;
            loadTestimonials(currentFilter, currentCountry, displayedCount);
        });

        // Initial load
        document.addEventListener('DOMContentLoaded', function () {
            loadTestimonials();
        });
    </script>
</body>

</html>