<?php
// public/my_orders.php - Updated with AUTO COUNTRY based on currency
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

// ============================================
// HANDLE SUBMIT REVIEW (Backend Logic) - UPDATED
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    header('Content-Type: application/json');

    try {
        $order_id = $_POST['order_id'] ?? 0;
        $rating = $_POST['rating'] ?? 0;
        $message = $_POST['message'] ?? '';

        // Validate
        if (!$order_id || !$rating || $rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
            exit;
        }

        // Check if order exists and is success
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'success'");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order tidak ditemukan atau belum selesai']);
            exit;
        }

        // Check if already reviewed
        $stmt = $pdo->prepare("SELECT id FROM testimonials WHERE order_id = ?");
        $stmt->execute([$order_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Order ini sudah direview']);
            exit;
        }

        // ============================================
        // DETERMINE COUNTRY BASED ON CURRENCY (NEW)
        // ============================================
        $currency = $order['currency'] ?? 'IDR';
        $country = ($currency === 'MYR') ? 'Malaysia' : 'Indonesia';
        // ============================================

        // Handle proof image upload if exists
        $proof_image = null;
        if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['proof_image'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($file['type'], $allowed_types)) {
                echo json_encode(['success' => false, 'message' => 'Format file harus JPG, JPEG, atau PNG']);
                exit;
            }

            if ($file['size'] > $max_size) {
                echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 5MB']);
                exit;
            }

            // Create upload directory
            $upload_dir = __DIR__ . '/../uploads/testimonials/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'proof_' . $order_id . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $proof_image = '../uploads/testimonials/' . $filename;
            }
        }

        // ============================================
        // INSERT REVIEW WITH AUTO COUNTRY (UPDATED)
        // ============================================
        $stmt = $pdo->prepare("
            INSERT INTO testimonials (user_id, order_id, message, rating, proof_image, country, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $order['user_id'],
            $order_id,
            $message,
            $rating,
            $proof_image,
            $country  // NEW: Auto insert country based on currency
        ]);
        // ============================================

        echo json_encode([
            'success' => true,
            'message' => 'Terima kasih atas review Anda!',
            'country' => $country // Optional: Return country for debug
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================
// GET USER ORDERS (Frontend Data)
// ============================================
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id && isset($_GET['user_id'])) {
    $user_id = (int) $_GET['user_id'];
}

// Fetch user's orders
$orders = [];
if ($user_id) {
    $stmt = $pdo->prepare("
        SELECT 
            o.*,
            p.name as product_name,
            p.image as product_image,
            pm.name as payment_method,
            pp.image as payment_proof_image,
            pp.uploaded_at as proof_uploaded_at
        FROM orders o
        LEFT JOIN products p ON o.product_id = p.id
        LEFT JOIN payment_methods pm ON o.payment_method_id = pm.id
        LEFT JOIN payment_proofs pp ON o.id = pp.order_id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
}

// Status configuration
$status_config = [
    'waiting_payment' => [
        'label' => 'Menunggu Pembayaran',
        'color' => 'yellow',
        'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'
    ],
    'checking' => [
        'label' => 'Sedang Dicek',
        'color' => 'blue',
        'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'
    ],
    'success' => [
        'label' => 'Berhasil',
        'color' => 'green',
        'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'
    ],
    'failed' => [
        'label' => 'Gagal',
        'color' => 'red',
        'icon' => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'
    ]
];

function formatPrice($price, $currency)
{
    if ($currency === 'MYR') {
        return 'RM ' . number_format($price, 2, '.', ',');
    } else {
        return 'Rp ' . number_format($price, 0, ',', '.');
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Vision9 Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #0a0e27 0%, #1a1f3a 50%, #2a1f3d 100%);
        }

        .card-gradient {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0.02) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        :root {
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

        .glass-effect {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .status-yellow {
            background: rgba(251, 191, 36, 0.1);
            color: #fbbf24;
        }

        .status-blue {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .status-green {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }

        .status-red {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        #reviewModalContent {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        #reviewModal {
            transition: opacity 0.2s ease;
        }

        .file-upload-box {
            position: relative;
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: 1rem;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-upload-box:hover {
            border-color: var(--brand-orange);
            background: rgba(247, 148, 29, 0.05);
        }

        .file-upload-box input[type="file"] {
            display: none;
        }

        .star-btn {
            background: none;
            border: none;
            padding: 0.25rem;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .star-btn:hover {
            transform: scale(1.1);
        }

        .price-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        .price-badge-idr {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }

        .price-badge-myr {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }

        /* Country indicator in modal */
        .country-indicator {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        .country-indonesia-modal {
            background: rgba(220, 38, 38, 0.15);
            color: #f87171;
            border: 1px solid rgba(220, 38, 38, 0.3);
        }

        .country-malaysia-modal {
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white">
    <?php require_once 'view/navbar.php'; ?>

    <div class="container mx-auto px-4 lg:px-8 pt-28 pb-16">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-white mb-2">Pesanan Saya</h1>
            <p class="text-gray-400">Pantau status pesanan Anda di sini</p>
        </div>

        <?php if (empty($orders)): ?>
            <!-- Empty State -->
            <div class="card-gradient rounded-2xl p-12 text-center">
                <svg class="w-24 h-24 text-gray-500 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
                <h3 class="text-xl font-bold text-white mb-2">Belum Ada Pesanan</h3>
                <p class="text-gray-400 mb-6">Anda belum memiliki pesanan. Yuk mulai belanja!</p>
                <a href="index.php" class="inline-block btn-brand px-8 py-3 rounded-xl font-bold transition-all">
                    Mulai Belanja
                </a>
            </div>
        <?php else: ?>
            <!-- Orders List -->
            <div class="space-y-4">
                <?php
                foreach ($orders as $order):
                    $status = $status_config[$order['status']] ?? $status_config['waiting_payment'];

                    $currency = $order['currency'] ?? 'IDR';
                    $currencyBadgeClass = $currency === 'MYR' ? 'price-badge-myr' : 'price-badge-idr';
                    $currencySymbol = $currency === 'MYR' ? '🇲🇾 MYR' : '🇮🇩 IDR';
                    $country = $currency === 'MYR' ? 'Malaysia' : 'Indonesia';
                    $countryBadgeClass = $currency === 'MYR' ? 'country-malaysia-modal' : 'country-indonesia-modal';

                    // Path gambar produk
                    $productImageUrl = $order['product_image'] ?? '';

                    // Jika path tidak absolut (tidak diawali http)
                    if ($productImageUrl && !str_starts_with($productImageUrl, 'http')) {
                        // pastikan selalu dari root
                        $productImageUrl = '/' . ltrim($productImageUrl, '/');
                    }

                    // Default jika kosong
                    if (!$productImageUrl) {
                        $productImageUrl = '/assets/img/default-game.jpg';
                    }
                    ?>

                    <div class="card-gradient rounded-2xl p-6 hover:border-pink-500/30 transition">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="flex-shrink-0">
                                    <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="<?= $status['icon'] ?>"></path>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-gray-400 text-sm">Kode Pesanan</p>
                                    <p class="text-white font-bold text-lg"><?= htmlspecialchars($order['order_code']) ?></p>
                                    <div class="flex items-center mt-1">
                                        <span class="price-badge <?= $currencyBadgeClass ?>"><?= $currencySymbol ?></span>
                                        <span class="country-indicator <?= $countryBadgeClass ?> ml-2"><?= $country ?></span>
                                    </div>
                                </div>
                            </div>
                            <span class="status-badge status-<?= $status['color'] ?>">
                                <?= $status['label'] ?>
                            </span>
                        </div>

                        <div class="grid md:grid-cols-2 gap-6">
                            <!-- Product Info -->
                            <div class="flex items-center space-x-4 p-4 bg-white/5 rounded-xl">
                                <img src="<?= htmlspecialchars($productImageUrl) ?>"
                                    alt="<?= htmlspecialchars($order['product_name']) ?>"
                                    class="w-20 h-20 rounded-lg object-cover">
                                <div class="flex-1">
                                    <h3 class="text-white font-semibold mb-1"><?= htmlspecialchars($order['product_name']) ?>
                                    </h3>
                                    <p class="text-gray-400 text-sm">User ID: <?= htmlspecialchars($order['game_id']) ?></p>
                                    <?php if ($order['server_id']): ?>
                                        <p class="text-gray-400 text-sm">Server: <?= htmlspecialchars($order['server_id']) ?></p>
                                    <?php endif; ?>
                                    <div class="mt-2">
                                        <span
                                            class="text-brand font-bold text-lg"><?= formatPrice($order['price'], $currency) ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Order Details -->
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-400 text-sm">Metode Pembayaran</span>
                                    <span
                                        class="text-white font-semibold"><?= htmlspecialchars($order['payment_method']) ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-400 text-sm">Tanggal Order</span>
                                    <span class="text-white"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                                </div>
                                <?php if ($order['proof_uploaded_at']): ?>
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-400 text-sm">Bukti Upload</span>
                                        <span class="text-green-400">✅ Sudah diupload</span>
                                    </div>
                                <?php endif; ?>

                                <!-- Action Buttons -->
                                <div class="flex gap-2 mt-4">
                                    <?php if ($order['status'] === 'success'): ?>
                                        <?php
                                        $review_check = $pdo->prepare("SELECT id FROM testimonials WHERE order_id = ?");
                                        $review_check->execute([$order['id']]);
                                        $has_review = $review_check->fetch();
                                        ?>
                                        <?php if (!$has_review): ?>
                                            <button
                                                onclick="openReviewModal(<?= $order['id'] ?>, '<?= htmlspecialchars($order['product_name'], ENT_QUOTES) ?>', '<?= $country ?>', '<?= $currency ?>')"
                                                class="flex-1 btn-brand px-4 py-3 rounded-xl font-semibold text-center transition-all">
                                                <i class="fas fa-star mr-2"></i>Beri Rating
                                                (<?= $currency === 'MYR' ? '🇲🇾' : '🇮🇩' ?>)
                                            </button>
                                        <?php else: ?>
                                            <div
                                                class="flex-1 bg-green-500/20 border border-green-500/30 px-4 py-3 rounded-xl font-semibold text-center text-green-400">
                                                <i class="fas fa-check-circle mr-2"></i>Sudah Direview
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php require_once 'view/footer.php'; ?>

    <!-- Review Modal -->
    <div id="reviewModal"
        class="fixed inset-0 bg-black/70 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="card-gradient rounded-2xl p-6 max-w-md w-full mx-auto transform transition-all scale-95 opacity-0"
            id="reviewModalContent" style="max-height: 90vh; overflow-y: auto;">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-white">Beri Rating & Review</h3>
                <button onclick="closeReviewModal()" class="text-gray-400 hover:text-white transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>

            <form id="reviewForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="submit_review">
                <input type="hidden" name="order_id" id="reviewOrderId">
                <input type="hidden" name="currency" id="reviewCurrency">

                <div class="bg-white/5 rounded-xl p-3 mb-4">
                    <p class="text-gray-400 text-xs mb-1">Produk</p>
                    <div class="flex items-center justify-between">
                        <p class="text-white font-semibold text-sm" id="reviewProductName"></p>
                        <span id="countryBadge" class="country-indicator"></span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-400 text-sm mb-2">Rating Anda</label>
                    <div class="flex gap-2 justify-center">
                        <input type="hidden" name="rating" id="ratingValue" required>
                        <button type="button" class="star-btn text-3xl text-gray-600 hover:text-yellow-400 transition"
                            data-rating="1">
                            <i class="far fa-star"></i>
                        </button>
                        <button type="button" class="star-btn text-3xl text-gray-600 hover:text-yellow-400 transition"
                            data-rating="2">
                            <i class="far fa-star"></i>
                        </button>
                        <button type="button" class="star-btn text-3xl text-gray-600 hover:text-yellow-400 transition"
                            data-rating="3">
                            <i class="far fa-star"></i>
                        </button>
                        <button type="button" class="star-btn text-3xl text-gray-600 hover:text-yellow-400 transition"
                            data-rating="4">
                            <i class="far fa-star"></i>
                        </button>
                        <button type="button" class="star-btn text-3xl text-gray-600 hover:text-yellow-400 transition"
                            data-rating="5">
                            <i class="far fa-star"></i>
                        </button>
                    </div>
                    <p id="ratingText" class="text-center text-gray-400 text-xs mt-2">Pilih rating Anda</p>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-400 text-sm mb-2">Ulasan Anda</label>
                    <textarea name="message" rows="3" required placeholder="Ceritakan pengalaman Anda..."
                        class="w-full bg-white/5 border border-white/10 rounded-xl px-3 py-2 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-pink-500 transition"></textarea>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-400 text-sm mb-2">Upload Bukti Diamond (Opsional)</label>
                    <input type="file" name="proof_image" id="proofImageInput" accept="image/jpeg,image/jpg,image/png"
                        style="display: none;">
                    <div class="file-upload-box" id="fileUploadBox">
                        <div id="uploadPlaceholder">
                            <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                                </path>
                            </svg>
                            <p class="text-white font-semibold text-sm mb-1">Klik untuk upload</p>
                            <p class="text-gray-400 text-xs">JPG, PNG (Max 5MB)</p>
                        </div>
                    </div>
                    <div id="proofPreview" class="hidden mt-3">
                        <img id="proofPreviewImg" class="w-full rounded-xl max-h-48 object-cover" alt="Preview">
                        <button type="button" onclick="clearImage()"
                            class="mt-2 text-sm text-red-400 hover:text-red-300">
                            <i class="fas fa-times mr-1"></i> Hapus Gambar
                        </button>
                    </div>
                </div>

                <div class="mb-4 p-3 bg-blue-500/10 border border-blue-500/20 rounded-xl">
                    <p class="text-xs text-blue-400">
                        <i class="fas fa-info-circle mr-1"></i>
                        Review Anda akan otomatis dikategorikan ke <span id="countryInfo"></span> berdasarkan mata uang
                        pembayaran.
                    </p>
                </div>

                <button type="submit" id="submitReviewBtn"
                    class="w-full btn-brand px-6 py-3 rounded-xl font-bold transition-all">
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Kirim Review
                </button>
            </form>
        </div>
    </div>

    <script>
        // Function to open review modal with auto country detection
        function openReviewModal(orderId, productName, country, currency) {
            document.getElementById('reviewOrderId').value = orderId;
            document.getElementById('reviewProductName').textContent = productName;
            document.getElementById('reviewCurrency').value = currency;

            // Set country badge
            const countryBadge = document.getElementById('countryBadge');
            const countryInfo = document.getElementById('countryInfo');

            if (currency === 'MYR') {
                // Malaysia
                countryBadge.className = 'country-indicator country-malaysia-modal';
                countryBadge.innerHTML = '🇲🇾 Malaysia';
                countryInfo.innerHTML = '<strong class="text-blue-400">Malaysia 🇲🇾</strong>';
            } else {
                // Indonesia
                countryBadge.className = 'country-indicator country-indonesia-modal';
                countryBadge.innerHTML = '🇮🇩 Indonesia';
                countryInfo.innerHTML = '<strong class="text-red-400">Indonesia 🇮🇩</strong>';
            }

            const modal = document.getElementById('reviewModal');
            const modalContent = document.getElementById('reviewModalContent');

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeReviewModal() {
            const modal = document.getElementById('reviewModal');
            const modalContent = document.getElementById('reviewModalContent');

            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');

            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.getElementById('reviewForm').reset();
                resetStars();
                clearImage();
            }, 300);
        }

        const starButtons = document.querySelectorAll('.star-btn');
        const ratingTexts = ['', 'Sangat Buruk', 'Buruk', 'Cukup', 'Bagus', 'Sangat Bagus'];

        starButtons.forEach(button => {
            button.addEventListener('click', function () {
                const rating = parseInt(this.dataset.rating);
                document.getElementById('ratingValue').value = rating;
                document.getElementById('ratingText').textContent = ratingTexts[rating];

                starButtons.forEach((btn, index) => {
                    const icon = btn.querySelector('i');
                    if (index < rating) {
                        icon.classList.remove('far', 'text-gray-600');
                        icon.classList.add('fas', 'text-yellow-400');
                    } else {
                        icon.classList.remove('fas', 'text-yellow-400');
                        icon.classList.add('far', 'text-gray-600');
                    }
                });
            });
        });

        function resetStars() {
            document.getElementById('ratingValue').value = '';
            document.getElementById('ratingText').textContent = 'Pilih rating Anda';
            starButtons.forEach(btn => {
                const icon = btn.querySelector('i');
                icon.classList.remove('fas', 'text-yellow-400');
                icon.classList.add('far', 'text-gray-600');
            });
        }

        document.getElementById('fileUploadBox').addEventListener('click', function (e) {
            if (!e.target.closest('button')) {
                document.getElementById('proofImageInput').click();
            }
        });

        document.getElementById('proofImageInput').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file harus JPG, JPEG, atau PNG');
                    this.value = '';
                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    alert('Ukuran file maksimal 5MB');
                    this.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('proofPreviewImg').src = e.target.result;
                    document.getElementById('proofPreview').classList.remove('hidden');
                    document.getElementById('uploadPlaceholder').innerHTML = `
                <svg class="w-8 h-8 text-green-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-white font-semibold text-sm mb-1">${file.name}</p>
                <p class="text-gray-400 text-xs">Klik untuk ganti gambar</p>
            `;
                }
                reader.readAsDataURL(file);
            }
        });

        function clearImage() {
            document.getElementById('proofImageInput').value = '';
            document.getElementById('proofPreview').classList.add('hidden');
            document.getElementById('uploadPlaceholder').innerHTML = `
        <svg class="w-8 h-8 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
        </svg>
        <p class="text-white font-semibold text-sm mb-1">Klik untuk upload</p>
        <p class="text-gray-400 text-xs">JPG, PNG (Max 5MB)</p>
    `;
        }

        document.getElementById('reviewForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const rating = document.getElementById('ratingValue').value;
            if (!rating) {
                alert('Silakan pilih rating terlebih dahulu!');
                return;
            }

            const currency = document.getElementById('reviewCurrency').value;
            const countryName = currency === 'MYR' ? 'Malaysia' : 'Indonesia';
            const countryFlag = currency === 'MYR' ? '🇲🇾' : '🇮🇩';

            const confirmMessage = `Review Anda akan dikategorikan ke ${countryName} ${countryFlag} (berdasarkan mata uang ${currency}). Lanjutkan?`;

            if (!confirm(confirmMessage)) {
                return;
            }

            const submitBtn = document.getElementById('submitReviewBtn');
            const formData = new FormData(this);

            submitBtn.disabled = true;
            submitBtn.innerHTML = `
        <svg class="animate-spin w-5 h-5 inline mr-2" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        Mengirim...
    `;

            fetch('my_orders.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const successMsg = `✅ Terima kasih atas review Anda!\n\nReview telah berhasil dikirim dan dikategorikan ke ${data.country || countryName}.`;
                        alert(successMsg);
                        closeReviewModal();
                        window.location.reload();
                    } else {
                        alert('❌ Error: ' + data.message);
                    }
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `
            <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            Kirim Review
        `;
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan. Silakan coba lagi.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `
            <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            Kirim Review
        `;
                });
        });

        document.getElementById('reviewModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeReviewModal();
            }
        });
    </script>
</body>

</html>