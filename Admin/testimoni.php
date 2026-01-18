<?php
    // Admin/testimoni.php
    require_once __DIR__ . '/../config/auth.php';
    require_once __DIR__ . '/../config/database.php';

    // Get current admin info
    $admin = getCurrentAdmin();

    // Handle file upload
    function uploadTestimonialImage($file) {
        $targetDir = __DIR__ . "/../uploads/testimonials/";
        
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        
        $fileExtension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($fileExtension, $allowedTypes)) {
            throw new Exception("Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP.");
        }
        
        if ($file["size"] > 5000000) {
            throw new Exception("Ukuran file terlalu besar. Maksimal 5MB.");
        }
        
        $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
        $targetFile = $targetDir . $fileName;
        
        if (move_uploaded_file($file["tmp_name"], $targetFile)) {
            return 'uploads/testimonials/' . $fileName; // PATH UNTUK HOSTING
        } else {
            throw new Exception("Gagal mengupload file.");
        }
    }

    // Handle AJAX requests
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        
        $action = $_GET['action'] ?? '';
        
        // Get all testimonials
        if ($action === 'get_all') {
            try {
                $filter = $_GET['filter'] ?? 'all';
                $countryFilter = $_GET['country'] ?? 'all';
                $search = $_GET['search'] ?? '';
                
                $query = "SELECT 
                    t.*, 
                    u.name as actual_user_name, 
                    u.email as user_email,
                    o.order_code, 
                    p.name as actual_product_name,
                    CASE 
                        WHEN t.is_admin_created = 1 AND JSON_VALID(t.message) 
                        THEN JSON_UNQUOTE(JSON_EXTRACT(t.message, '$.user_name'))
                        ELSE u.name 
                    END as display_user_name,
                    CASE 
                        WHEN t.is_admin_created = 1 AND JSON_VALID(t.message) 
                        THEN JSON_UNQUOTE(JSON_EXTRACT(t.message, '$.product_name'))
                        ELSE p.name 
                    END as display_product_name,
                    CASE 
                        WHEN t.is_admin_created = 1 AND JSON_VALID(t.message) 
                        THEN JSON_UNQUOTE(JSON_EXTRACT(t.message, '$.message'))
                        ELSE t.message 
                    END as display_message,
                    COALESCE(t.country, 'Indonesia') as display_country
                FROM testimonials t
                LEFT JOIN users u ON t.user_id = u.id
                LEFT JOIN orders o ON t.order_id = o.id
                LEFT JOIN products p ON o.product_id = p.id
                WHERE 1=1";
                
                $params = [];
                
                if ($filter !== 'all') {
                    $query .= " AND t.rating = ?";
                    $params[] = (int)$filter;
                }
                
                if ($countryFilter !== 'all') {
                    $query .= " AND (t.country = ? OR (t.country IS NULL AND ? = 'Indonesia'))";
                    $params[] = $countryFilter;
                    $params[] = $countryFilter;
                }
                
                if ($search) {
                    $searchTerm = '%' . $search . '%';
                    $query .= " AND (
                        u.name LIKE ? OR 
                        t.message LIKE ? OR 
                        p.name LIKE ? OR
                        (JSON_VALID(t.message) AND JSON_EXTRACT(t.message, '$.user_name') LIKE ?) OR
                        (JSON_VALID(t.message) AND JSON_EXTRACT(t.message, '$.product_name') LIKE ?) OR
                        (JSON_VALID(t.message) AND JSON_EXTRACT(t.message, '$.message') LIKE ?) OR
                        t.country LIKE ?
                    )";
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                }
                
                $query .= " ORDER BY t.created_at DESC";
                
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $testimonials = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'data' => $testimonials
                ]);
            } catch (PDOException $e) {
                error_log($e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Gagal memuat data testimoni'
                ]);
            }
            exit;
        }
        
        // Get stats with country breakdown
        if ($action === 'get_stats') {
            try {
                $totalQuery = "SELECT COUNT(*) as total FROM testimonials";
                $totalStmt = $pdo->query($totalQuery);
                $total = $totalStmt->fetch()['total'];
                
                $avgQuery = "SELECT AVG(rating) as avg_rating FROM testimonials";
                $avgStmt = $pdo->query($avgQuery);
                $avgRating = round($avgStmt->fetch()['avg_rating'], 1);
                
                $ratingCounts = [];
                for ($i = 5; $i >= 1; $i--) {
                    $query = "SELECT COUNT(*) as count FROM testimonials WHERE rating = $i";
                    $stmt = $pdo->query($query);
                    $ratingCounts[$i] = $stmt->fetch()['count'];
                }
                
                // Get country stats
                $countryQuery = "SELECT 
                    COALESCE(country, 'Indonesia') as country,
                    COUNT(*) as count,
                    AVG(rating) as avg_rating
                FROM testimonials 
                GROUP BY COALESCE(country, 'Indonesia')
                ORDER BY count DESC";
                
                $countryStmt = $pdo->query($countryQuery);
                $countryStats = $countryStmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'total' => $total,
                        'avg_rating' => $avgRating,
                        'rating_counts' => $ratingCounts,
                        'country_stats' => $countryStats
                    ]
                ]);
            } catch (PDOException $e) {
                error_log($e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Gagal memuat statistik'
                ]);
            }
            exit;
        }
        
        // Get all products for dropdown
        if ($action === 'get_products') {
            try {
                // Ambil semua produk aktif dari database
                $query = "SELECT id, name FROM products WHERE status = 'active' ORDER BY name ASC";
                $stmt = $pdo->query($query);
                $products = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'data' => $products
                ]);
            } catch (PDOException $e) {
                error_log($e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Gagal memuat daftar produk'
                ]);
            }
            exit;
        }
    }

    // Handle POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        
        try {
            $action = $_POST['action'] ?? '';
            
            // Add new testimonial
            if ($action === 'add') {
                $userName = trim($_POST['user_name'] ?? '');
                $productId = (int)($_POST['product_id'] ?? 0);
                $productName = trim($_POST['product_name'] ?? '');
                $rating = (int)($_POST['rating'] ?? 5);
                $message = trim($_POST['message'] ?? '');
                $country = trim($_POST['country'] ?? 'Indonesia');
                $proofImage = '';
                
                // Validasi lebih ketat
                if (empty($userName) || strlen($userName) < 2) {
                    throw new Exception('Nama customer minimal 2 karakter');
                }
                
                // Jika memilih dari dropdown produk
                if ($productId > 0) {
                    // Ambil nama produk dari database
                    $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ? AND status = 'active'");
                    $stmt->execute([$productId]);
                    $product = $stmt->fetch();
                    
                    if (!$product) {
                        throw new Exception('Produk tidak ditemukan atau tidak aktif');
                    }
                    
                    $productName = $product['name'];
                } 
                // Jika input manual
                else if (empty($productName)) {
                    throw new Exception('Nama produk wajib diisi atau pilih dari daftar');
                }
                
                if (empty($message) || strlen($message) < 10) {
                    throw new Exception('Pesan testimoni minimal 10 karakter');
                }
                
                if ($rating < 1 || $rating > 5) {
                    throw new Exception('Rating harus antara 1-5');
                }
                
                if (empty($country)) {
                    $country = 'Indonesia';
                }
                
                // Handle image upload
                if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
                    $proofImage = uploadTestimonialImage($_FILES['proof_image']);
                }
                
                // Cek atau buat user khusus admin
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'system.testimonial@vision9store.com'");
                $stmt->execute();
                $adminUser = $stmt->fetch();
                
                if (!$adminUser) {
                    $dummyPassword = password_hash(uniqid('system_', true), PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        INSERT INTO users (name, email, password, role, created_at) 
                        VALUES ('System Testimonial', 'system.testimonial@vision9store.com', ?, 'customer', NOW())
                    ");
                    $stmt->execute([$dummyPassword]);
                    $userId = $pdo->lastInsertId();
                } else {
                    $userId = $adminUser['id'];
                }
                
                // Simpan data lengkap di message JSON
                $displayMessage = json_encode([
                    'user_name' => htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'),
                    'product_name' => htmlspecialchars($productName, ENT_QUOTES, 'UTF-8'),
                    'message' => htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
                    'country' => htmlspecialchars($country, ENT_QUOTES, 'UTF-8'),
                    'is_admin_created' => true,
                    'admin_added_at' => date('Y-m-d H:i:s')
                ], JSON_UNESCAPED_UNICODE);
                
                // Insert testimonial DENGAN country
                $stmt = $pdo->prepare("
                    INSERT INTO testimonials (user_id, order_id, message, rating, proof_image, is_admin_created, country, created_at)
                    VALUES (?, NULL, ?, ?, ?, 1, ?, NOW())
                ");
                $stmt->execute([$userId, $displayMessage, $rating, $proofImage, $country]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Testimoni berhasil ditambahkan'
                ]);
            }
            
            // Delete testimonial
            elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                
                if (!$id) {
                    throw new Exception('ID tidak valid');
                }
                
                // Get image path first
                $stmt = $pdo->prepare("SELECT proof_image FROM testimonials WHERE id = ?");
                $stmt->execute([$id]);
                $testimonial = $stmt->fetch();
                
                // Delete from database
                $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
                $stmt->execute([$id]);
                
                // Delete image file if exists
                if ($testimonial && $testimonial['proof_image']) {
                    $filePath = __DIR__ . '/../' . $testimonial['proof_image'];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Testimoni berhasil dihapus'
                ]);
            }
            
            else {
                throw new Exception('Action tidak valid');
            }
            
        } catch (Exception $e) {
            error_log($e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Testimoni - Vision9 Store</title>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        .testimonial-card {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .testimonial-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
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
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .star-rating {
            display: flex;
            gap: 4px;
        }

        .star {
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
        }

        .star.active,
        .star:hover {
            color: #fbbf24;
        }

        .image-preview {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 12px;
            margin-top: 12px;
        }

        .filter-btn {
            transition: all 0.3s ease;
        }

        .filter-btn.active {
            background: linear-gradient(90deg, #f43f5e 0%, #ec4899 100%);
        }

        .country-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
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
        
        .country-other {
            background: rgba(139, 92, 246, 0.2);
            color: #a78bfa;
            border: 1px solid rgba(139, 92, 246, 0.3);
        }
        
        .tab-button {
            transition: all 0.3s ease;
        }
        
        .tab-button.active {
            background: #334155;
            border-bottom: 2px solid #f43f5e;
        }
    </style>
</head>
<body class="min-h-screen">

    <!-- Sidebar -->
    <?php include __DIR__ . '/admin_navbar.php'; ?>

    <!-- Main Content -->
    <main class="main-content lg:ml-64 min-h-screen">
        <header class="bg-slate-800 bg-opacity-30 backdrop-blur-sm border-b border-slate-700 border-opacity-50 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-white text-2xl font-bold mb-1">Kelola Testimoni</h2>
                    <p class="text-gray-400 text-sm">Kelola testimoni pelanggan dan upload testimoni custom</p>
                </div>
                <button onclick="openAddModal()" class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-6 py-3 rounded-xl font-semibold transition-all shadow-lg">
                    <i class="fas fa-plus mr-2"></i> Tambah Testimoni
                </button>
            </div>
        </header>

        <div class="p-6">
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="stat-card rounded-2xl p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center">
                            <i class="fas fa-comment-dots text-white text-xl"></i>
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mb-1">Total Testimoni</p>
                    <h3 id="statTotal" class="text-white text-3xl font-bold mb-1">
                        <span class="loading"></span>
                    </h3>
                    <p class="text-gray-500 text-xs">Semua testimoni</p>
                </div>

                <div class="stat-card rounded-2xl p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-xl flex items-center justify-center">
                            <i class="fas fa-star text-white text-xl"></i>
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mb-1">Rating Rata-rata</p>
                    <h3 id="statAvgRating" class="text-white text-3xl font-bold mb-1">
                        <span class="loading"></span>
                    </h3>
                    <p class="text-gray-500 text-xs">Dari semua testimoni</p>
                </div>

                <div class="stat-card rounded-2xl p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-green-500 rounded-xl flex items-center justify-center">
                            <i class="fas fa-flag text-white text-xl"></i>
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mb-1">Testimoni Indonesia</p>
                    <h3 id="statIndonesia" class="text-white text-3xl font-bold mb-1">
                        <span class="loading"></span>
                    </h3>
                    <p class="text-gray-500 text-xs">
                        <span id="indonesiaAvgRating">Rating: <span class="loading"></span></span>
                    </p>
                </div>

                <div class="stat-card rounded-2xl p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-orange-600 to-amber-700 rounded-xl flex items-center justify-center">
                            <i class="fas fa-flag text-white text-xl"></i>
                        </div>
                    </div>
                    <p class="text-gray-400 text-sm mb-1">Testimoni Malaysia</p>
                    <h3 id="statMalaysia" class="text-white text-3xl font-bold mb-1">
                        <span class="loading"></span>
                    </h3>
                    
                    <p class="text-gray-500 text-xs">
                        <span id="malaysiaAvgRating">Rating: <span class="loading"></span></span>
                    </p>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap items-center gap-3 mb-6">
                <button onclick="filterTestimonials('all', 'all')" class="filter-btn active px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="all" data-country="all">
                    Semua
                </button>
                
                <!-- Filter Rating -->
                <button onclick="filterTestimonials('5', 'all')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="5" data-country="all">
                    ⭐ 5 Bintang
                </button>
                <button onclick="filterTestimonials('4', 'all')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="4" data-country="all">
                    ⭐ 4 Bintang
                </button>
                <button onclick="filterTestimonials('3', 'all')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="3" data-country="all">
                    ⭐ 3 Bintang
                </button>
                <button onclick="filterTestimonials('2', 'all')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="2" data-country="all">
                    ⭐ 2 Bintang
                </button>
                <button onclick="filterTestimonials('1', 'all')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="1" data-country="all">
                    ⭐ 1 Bintang
                </button>
                
                <!-- Filter Negara -->
                <div class="ml-3 border-l border-slate-700 pl-3">
                    <button onclick="filterTestimonials('all', 'Indonesia')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="all" data-country="Indonesia">
                        🇮🇩 Indonesia
                    </button>
                    <button onclick="filterTestimonials('all', 'Malaysia')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="all" data-country="Malaysia">
                        🇲🇾 Malaysia
                    </button>
                    <button onclick="filterTestimonials('all', 'Singapore')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="all" data-country="Singapore">
                        🇸🇬 Singapore
                    </button>
                    <button onclick="filterTestimonials('all', 'Brunei')" class="filter-btn px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold" data-filter="all" data-country="Brunei">
                        🇧🇳 Brunei
                    </button>
                </div>
                
                <div class="ml-auto">
                    <input type="text" id="searchInput" placeholder="Cari testimoni..." class="px-4 py-2 bg-slate-800 text-white rounded-lg border border-slate-700 focus:border-orange-500 focus:outline-none" onkeyup="searchTestimonials()">
                </div>
            </div>

            <!-- Testimonials Grid -->
            <div id="testimonialsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="col-span-full text-center py-8">
                    <div class="loading mx-auto"></div>
                    <p class="text-gray-400 mt-3">Loading data...</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Add Testimonial -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-xl font-bold">Tambah Testimoni Baru</h3>
                    <button onclick="closeAddModal()" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <form id="addTestimonialForm" class="p-6" enctype="multipart/form-data">
                <div class="space-y-4">
                    <div>
                        <label class="text-gray-400 text-sm block mb-2">Nama Customer</label>
                        <input type="text" name="user_name" required minlength="2" class="w-full px-4 py-3 bg-slate-800 text-white rounded-lg border border-slate-700 focus:border-orange-500 focus:outline-none" placeholder="Contoh: John Doe">
                        <p class="text-gray-500 text-xs mt-1">Minimal 2 karakter</p>
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm block mb-2">Negara Asal</label>
                        <select name="country" required class="w-full px-4 py-3 bg-slate-800 text-white rounded-lg border border-slate-700 focus:border-orange-500 focus:outline-none">
                            <option value="Indonesia">🇮🇩 Indonesia</option>
                            <option value="Malaysia">🇲🇾 Malaysia</option>
                            <option value="Singapore">🇸🇬 Singapore</option>
                            <option value="Brunei">🇧🇳 Brunei</option>
                            <option value="Thailand">🇹🇭 Thailand</option>
                            <option value="Vietnam">🇻🇳 Vietnam</option>
                            <option value="Philippines">🇵🇭 Philippines</option>
                        </select>
                    </div>

                    <!-- Pilihan Input Game -->
                    <div>
                        <label class="text-gray-400 text-sm block mb-2">Nama Game/Produk</label>
                        
                        <!-- Tabs untuk pilihan input -->
                        <div class="flex mb-3 border-b border-slate-700">
                            <button type="button" id="tabSelect" class="tab-button active px-4 py-2 text-white text-sm font-medium" onclick="switchProductTab('select')">
                                <i class="fas fa-list mr-2"></i> Pilih Game
                            </button>
                            <button type="button" id="tabManual" class="tab-button px-4 py-2 text-gray-400 text-sm font-medium" onclick="switchProductTab('manual')">
                                <i class="fas fa-edit mr-2"></i> Input Manual
                            </button>
                        </div>
                        
                        <!-- Dropdown pilih game -->
                        <div id="productSelectSection" class="space-y-3">
                            <div>
                                <label class="text-gray-400 text-sm block mb-2">Pilih Game dari Daftar:</label>
                                <select name="product_id" id="productSelect" class="w-full px-4 py-3 bg-slate-800 text-white rounded-lg border border-slate-700 focus:border-orange-500 focus:outline-none">
                                    <option value="0">-- Loading daftar game --</option>
                                </select>
                                <p class="text-gray-500 text-xs mt-1">Pilih game yang sudah tersedia di sistem</p>
                            </div>
                            
                            <div class="text-center text-gray-400 text-sm">
                                <div class="inline-flex items-center">
                                    <i class="fas fa-arrow-down mr-2"></i>
                                    <span>ATAU</span>
                                    <i class="fas fa-arrow-down ml-2"></i>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Input manual nama game -->
                        <div id="productManualSection" class="hidden">
                            <label class="text-gray-400 text-sm block mb-2">Tulis Nama Game:</label>
                            <input type="text" name="product_name" id="productManualInput" class="w-full px-4 py-3 bg-slate-800 text-white rounded-lg border border-slate-700 focus:border-orange-500 focus:outline-none" placeholder="Contoh: Mobile Legends, Free Fire, etc">
                            <p class="text-gray-500 text-xs mt-1">Tulis nama game jika tidak ada di daftar</p>
                        </div>
                        
                        <!-- Hidden input untuk menyimpan pilihan -->
                        <input type="hidden" id="currentProductTab" value="select">
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm block mb-2">Rating</label>
                        <div class="star-rating" id="addRatingStars">
                            <i class="fas fa-star star text-2xl" data-rating="1"></i>
                            <i class="fas fa-star star text-2xl" data-rating="2"></i>
                            <i class="fas fa-star star text-2xl" data-rating="3"></i>
                            <i class="fas fa-star star text-2xl" data-rating="4"></i>
                            <i class="fas fa-star star text-2xl" data-rating="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="addRatingInput" value="5">
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm block mb-2">Pesan Testimoni</label>
                        <textarea name="message" required minlength="10" rows="4" class="w-full px-4 py-3 bg-slate-800 text-white rounded-lg border border-slate-700 focus:border-orange-500 focus:outline-none" placeholder="Tulis testimoni..."></textarea>
                        <p class="text-gray-500 text-xs mt-1">Minimal 10 karakter</p>
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm block mb-2">Upload Gambar (Opsional)</label>
                        <input type="file" name="proof_image" accept="image/*" class="w-full px-4 py-3 bg-slate-800 text-white rounded-lg border border-slate-700 focus:border-orange-500 focus:outline-none file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-orange-500 file:text-white file:cursor-pointer" onchange="previewImage(this)">
                        <div id="imagePreview"></div>
                    </div>

                    <button type="submit" class="w-full bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-6 py-3 rounded-lg font-semibold transition-all">
                        <i class="fas fa-save mr-2"></i> Simpan Testimoni
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    let currentFilter = 'all';
    let currentCountry = 'all';
    let currentSearch = '';
    let allProducts = []; // Untuk menyimpan daftar produk

    // Load daftar produk dari database
    async function loadProducts() {
        try {
            const response = await fetch('?ajax=1&action=get_products');
            const data = await response.json();
            
            if (data.success) {
                allProducts = data.data;
                updateProductDropdown();
            }
        } catch (error) {
            console.error('Error loading products:', error);
        }
    }
    
    // Update dropdown produk
    function updateProductDropdown() {
        const select = document.getElementById('productSelect');
        
        if (allProducts.length > 0) {
            select.innerHTML = '<option value="0">-- Pilih Game dari Daftar --</option>';
            
            allProducts.forEach(product => {
                const option = document.createElement('option');
                option.value = product.id;
                option.textContent = product.name;
                select.appendChild(option);
            });
            
            // Tambah opsi untuk input manual
            const manualOption = document.createElement('option');
            manualOption.value = "manual";
            manualOption.textContent = "➕ Tulis Nama Game Baru";
            select.appendChild(manualOption);
        }
    }
    
    // Switch antara pilih game dan input manual
    function switchProductTab(tab) {
        const tabSelect = document.getElementById('tabSelect');
        const tabManual = document.getElementById('tabManual');
        const selectSection = document.getElementById('productSelectSection');
        const manualSection = document.getElementById('productManualSection');
        const productSelect = document.getElementById('productSelect');
        const productManualInput = document.getElementById('productManualInput');
        
        if (tab === 'select') {
            tabSelect.classList.add('active');
            tabSelect.classList.remove('text-gray-400');
            tabSelect.classList.add('text-white');
            
            tabManual.classList.remove('active');
            tabManual.classList.remove('text-white');
            tabManual.classList.add('text-gray-400');
            
            selectSection.classList.remove('hidden');
            manualSection.classList.add('hidden');
            
            // Reset manual input
            productManualInput.value = '';
            productSelect.disabled = false;
            
            document.getElementById('currentProductTab').value = 'select';
        } else {
            tabManual.classList.add('active');
            tabManual.classList.remove('text-gray-400');
            tabManual.classList.add('text-white');
            
            tabSelect.classList.remove('active');
            tabSelect.classList.remove('text-white');
            tabSelect.classList.add('text-gray-400');
            
            manualSection.classList.remove('hidden');
            selectSection.classList.add('hidden');
            
            // Reset select
            productSelect.value = '0';
            productSelect.disabled = true;
            
            document.getElementById('currentProductTab').value = 'manual';
        }
    }

    // Fix Image Path
    function fixImagePath(path) {
        if (!path) return '';
        path = path.trim();
        
        // Hilangkan semua awalan yang tidak perlu
        if (path.startsWith('../uploads/')) {
            return path.substring(3); // hasil: uploads/testimonials/file.jpg
        }
        
        if (path.startsWith('./uploads/')) {
            return path.substring(2); // hasil: uploads/testimonials/file.jpg
        }
        
        const fixes = [
            { from: 'http://localhost/uploads/testimonials/', to: '/uploads/testimonials/' },
            { from: '/uploads/testimonials/', to: '/uploads/testimonials/' },
            { from: 'uploads/testimonials/', to: '/uploads/testimonials/' }
        ];
        
        for (const fix of fixes) {
            if (path.includes(fix.from)) {
                return path.replace(fix.from, fix.to);
            }
        }
        
        // Pastikan path dimulai dengan slash
        if (!path.startsWith('/') && !path.startsWith('http')) {
            if (path.startsWith('uploads/')) {
                path = '/' + path;
            } else {
                path = '/uploads/testimonials/' + path;
            }
        }
        
        return path;
    }

    // Get country badge class
    function getCountryBadge(country) {
        country = country || 'Indonesia';
        
        const badgeClasses = {
            'Indonesia': 'country-indonesia',
            'Malaysia': 'country-malaysia',
            'Singapore': 'country-other',
            'Brunei': 'country-other',
            'Thailand': 'country-other',
            'Vietnam': 'country-other',
            'Philippines': 'country-other'
        };
        
        const flagEmojis = {
            'Indonesia': '🇮🇩',
            'Malaysia': '🇲🇾',
            'Singapore': '🇸🇬',
            'Brunei': '🇧🇳',
            'Thailand': '🇹🇭',
            'Vietnam': '🇻🇳',
            'Philippines': '🇵🇭'
        };
        
        const badgeClass = badgeClasses[country] || 'country-other';
        const flagEmoji = flagEmojis[country] || '🌍';
        
        return `
            <span class="country-badge ${badgeClass}">
                ${flagEmoji} ${country}
            </span>
        `;
    }

    // Load Stats
    async function loadStats() {
        try {
            const response = await fetch('?ajax=1&action=get_stats');
            const data = await response.json();
            
            if (data.success) {
                // CLEAR DULU SEMUA LOADING
                document.getElementById('statTotal').innerHTML = '';
                document.getElementById('statAvgRating').innerHTML = '';
                document.getElementById('statIndonesia').innerHTML = '';
                document.getElementById('indonesiaAvgRating').innerHTML = '';
                document.getElementById('statMalaysia').innerHTML = '';
                document.getElementById('malaysiaAvgRating').innerHTML = '';
                
                // Total stats
                document.getElementById('statTotal').textContent = data.data.total;
                document.getElementById('statAvgRating').innerHTML = `${data.data.avg_rating} <i class="fas fa-star text-amber-400 text-xl ml-1"></i>`;
                
                // Country stats
                let indonesiaCount = 0;
                let malaysiaCount = 0;
                let indonesiaAvg = 0;
                let malaysiaAvg = 0;
                
                if (data.data.country_stats) {
                    data.data.country_stats.forEach(stat => {
                        if (stat.country === 'Indonesia') {
                            indonesiaCount = stat.count;
                            indonesiaAvg = parseFloat(stat.avg_rating).toFixed(1);
                        } else if (stat.country === 'Malaysia') {
                            malaysiaCount = stat.count;
                            malaysiaAvg = parseFloat(stat.avg_rating).toFixed(1);
                        }
                    });
                }
                
                document.getElementById('statIndonesia').textContent = indonesiaCount;
                document.getElementById('indonesiaAvgRating').textContent = indonesiaAvg > 0 ? 
                    `⭐ ${indonesiaAvg} avg` : 'Belum ada data';
                    
                document.getElementById('statMalaysia').textContent = malaysiaCount;
                document.getElementById('malaysiaAvgRating').textContent = malaysiaAvg > 0 ? 
                    `⭐ ${malaysiaAvg} avg` : 'Belum ada data';
            }
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }

    // Load Testimonials
    async function loadTestimonials() {
        try {
            const response = await fetch(`?ajax=1&action=get_all&filter=${currentFilter}&country=${currentCountry}&search=${encodeURIComponent(currentSearch)}`);
            const data = await response.json();
            
            const grid = document.getElementById('testimonialsGrid');
            
            if (data.success && data.data.length > 0) {
                grid.innerHTML = data.data.map(t => {
                    // Gunakan display data dari query
                    const displayData = {
                        user_name: t.display_user_name || 'Customer',
                        product_name: t.display_product_name || 'Product',
                        message: t.display_message || t.message,
                        is_admin_created: t.is_admin_created || false,
                        country: t.display_country || 'Indonesia'
                    };
                    
                    const stars = '⭐'.repeat(t.rating);
                    const image = fixImagePath(t.proof_image);
                    const isAdminCreated = displayData.is_admin_created ? 
                        '<span class="text-xs bg-orange-500 bg-opacity-20 text-orange-400 px-2 py-1 rounded">Admin</span>' : '';
                    
                    const countryBadge = getCountryBadge(displayData.country);
                    
                    return `
                        <div class="testimonial-card rounded-2xl p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div>
                                    <h4 class="text-white font-bold flex items-center mb-1">
                                        ${displayData.user_name}
                                        ${isAdminCreated}
                                    </h4>
                                    <div class="flex items-center">
                                        <p class="text-gray-400 text-sm">${displayData.product_name}</p>
                                        ${countryBadge}
                                    </div>
                                </div>
                                <button onclick="deleteTestimonial(${t.id})" class="text-red-400 hover:text-red-300">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            
                            <div class="mb-3">
                                <span class="text-amber-400 text-lg">${stars}</span>
                            </div>
                            
                            <p class="text-gray-300 text-sm mb-4">"${displayData.message}"</p>
                            
                            ${image ? `
                                <img src="${image}" class="w-full h-40 object-cover rounded-lg mb-3" 
                                     onerror="this.style.display='none'"
                                     alt="Proof">
                            ` : ''}
                            
                            <p class="text-gray-500 text-xs">${new Date(t.created_at).toLocaleDateString('id-ID')}</p>
                        </div>
                    `;
                }).join('');
            } else {
                grid.innerHTML = `
                    <div class="col-span-full text-center py-12">
                        <i class="fas fa-comment-slash text-5xl text-gray-600 mb-4"></i>
                        <p class="text-gray-400">Tidak ada testimoni ditemukan</p>
                        <p class="text-gray-500 text-sm mt-2">Filter: ${getCurrentFilterText()}</p>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error loading testimonials:', error);
        }
    }

    // Get current filter text for display
    function getCurrentFilterText() {
        let text = '';
        
        if (currentFilter !== 'all') {
            text += `${currentFilter} Bintang`;
        }
        
        if (currentCountry !== 'all') {
            if (text) text += ' • ';
            text += currentCountry;
        }
        
        return text || 'Semua Testimoni';
    }

    // Filter Testimonials
    function filterTestimonials(filter, country = 'all') {
        currentFilter = filter;
        currentCountry = country;
        
        // Update active buttons - REMOVE ALL FIRST
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Then add active to matching button
        document.querySelectorAll('.filter-btn').forEach(btn => {
            const btnFilter = btn.dataset.filter;
            const btnCountry = btn.dataset.country;
            
            if (btnFilter === filter && btnCountry === country) {
                btn.classList.add('active');
            }
        });
        
        loadTestimonials();
    }

    // Search Testimonials
    function searchTestimonials() {
        currentSearch = document.getElementById('searchInput').value;
        loadTestimonials();
    }

    // Open Add Modal
    function openAddModal() {
        document.getElementById('addModal').classList.add('active');
        initStarRating();
        
        // Reset form ke default
        switchProductTab('select');
    }

    // Close Add Modal
    function closeAddModal() {
        document.getElementById('addModal').classList.remove('active');
        document.getElementById('addTestimonialForm').reset();
        document.getElementById('imagePreview').innerHTML = '';
        
        // Reset country to Indonesia
        const countrySelect = document.querySelector('select[name="country"]');
        if (countrySelect) countrySelect.value = 'Indonesia';
        
        // Reset ke tab select
        switchProductTab('select');
    }

    // Init Star Rating
    function initStarRating() {
        const stars = document.querySelectorAll('#addRatingStars .star');
        const input = document.getElementById('addRatingInput');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.dataset.rating;
                input.value = rating;
                
                stars.forEach(s => {
                    s.classList.remove('active');
                    if (s.dataset.rating <= rating) {
                        s.classList.add('active');
                    }
                });
            });
        });
        
        // Set default 5 stars
        stars.forEach(s => s.classList.add('active'));
    }

    // Preview Image
    function previewImage(input) {
        const preview = document.getElementById('imagePreview');
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" class="image-preview">`;
            };
            
            reader.readAsDataURL(input.files[0]);
        } else {
            preview.innerHTML = '';
        }
    }

    // Submit Add Testimonial
    document.getElementById('addTestimonialForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('ajax', '1');
        formData.append('action', 'add');
        
        // Validasi product
        const productTab = document.getElementById('currentProductTab').value;
        const productSelect = document.getElementById('productSelect');
        const productManualInput = document.getElementById('productManualInput');
        
        // Jika memilih dari dropdown
        if (productTab === 'select') {
            if (productSelect.value === '0') {
                alert('Silakan pilih game dari daftar atau pilih "Tulis Nama Game Baru"');
                return;
            }
            
            // Jika user memilih "Tulis Nama Game Baru"
            if (productSelect.value === 'manual') {
                if (!productManualInput.value.trim()) {
                    alert('Silakan tulis nama game');
                    productManualInput.focus();
                    return;
                }
                // Tambahkan nama game manual ke form
                formData.append('product_name', productManualInput.value.trim());
                formData.append('product_id', 0);
            } else {
                formData.append('product_id', productSelect.value);
                formData.append('product_name', '');
            }
        } 
        // Jika input manual
        else {
            if (!productManualInput.value.trim()) {
                alert('Silakan tulis nama game');
                productManualInput.focus();
                return;
            }
            formData.append('product_name', productManualInput.value.trim());
            formData.append('product_id', 0);
        }
        
        // Validasi client-side lainnya
        const userName = formData.get('user_name');
        const message = formData.get('message');
        const country = formData.get('country');
        
        if (userName.length < 2) {
            alert('Nama customer minimal 2 karakter');
            return;
        }
        
        if (message.length < 10) {
            alert('Pesan testimoni minimal 10 karakter');
            return;
        }
        
        if (!country) {
            alert('Pilih negara asal customer');
            return;
        }
        
        try {
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('✅ ' + data.message);
                closeAddModal();
                loadStats();
                loadTestimonials();
            } else {
                alert('❌ ' + data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan');
        }
    });

    // Delete Testimonial
    async function deleteTestimonial(id) {
        if (!confirm('Yakin ingin menghapus testimoni ini?')) return;
        
        try {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'delete');
            formData.append('id', id);
            
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('✅ ' + data.message);
                loadStats();
                loadTestimonials();
            } else {
                alert('❌ ' + data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan');
        }
    }

    // Initialize
    loadProducts(); // Load daftar produk
    loadStats();
    loadTestimonials();
    
    // Event listener untuk dropdown produk
    document.getElementById('productSelect').addEventListener('change', function() {
        if (this.value === 'manual') {
            switchProductTab('manual');
            document.getElementById('productManualInput').focus();
        }
    });
    
    // Auto refresh every 30 seconds
    setInterval(() => {
        loadStats();
        loadTestimonials();
    }, 30000);
    </script>
</body>
</html>
