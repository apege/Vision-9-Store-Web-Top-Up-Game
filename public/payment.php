<?php
// public/payment.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

// ============================================
// HANDLE PAYMENT PROOF UPLOAD
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'upload_proof') {
        try {
            $order_id = $_POST['order_id'] ?? 0;
            $note = $_POST['note'] ?? '';

            if (!$order_id) {
                echo json_encode(['success' => false, 'message' => 'Order ID tidak valid']);
                exit;
            }

            // Verify order exists and is pending
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'waiting_payment'");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();

            if (!$order) {
                echo json_encode(['success' => false, 'message' => 'Order tidak ditemukan atau sudah diproses']);
                exit;
            }

            // Handle file upload
            if (!isset($_FILES['proof_image']) || $_FILES['proof_image']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Silakan upload bukti pembayaran']);
                exit;
            }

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

            // Create upload directory if not exists
            $upload_dir = __DIR__ . '/../uploads/payment_proofs/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'proof_' . $order_id . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                echo json_encode(['success' => false, 'message' => 'Gagal mengupload file']);
                exit;
            }

            // Save to database
            $image_path = '../uploads/payment_proofs/' . $filename;
            $stmt = $pdo->prepare("
                INSERT INTO payment_proofs (order_id, image, note, uploaded_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$order_id, $image_path, $note]);

            // Update order status to 'checking'
            $stmt = $pdo->prepare("UPDATE orders SET status = 'checking' WHERE id = ?");
            $stmt->execute([$order_id]);

            echo json_encode([
                'success' => true,
                'message' => 'Bukti pembayaran berhasil diupload! Pesanan Anda sedang diproses.'
            ]);

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

// ============================================
// GET ORDER DATA
// ============================================
$order_id = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

if (!$order_id) {
    header('Location: products.php');
    exit;
}

// Fetch order detail with related data
$stmt = $pdo->prepare("
    SELECT 
        o.*,
        p.name as product_name,
        p.image as product_image,
        pm.name as payment_method,
        pm.type as payment_type,
        pm.account_number,
        pm.account_name,
        pm.image as qr_image
    FROM orders o
    JOIN products p ON o.product_id = p.id
    JOIN payment_methods pm ON o.payment_method_id = pm.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: products.php');
    exit;
}

// Get currency from order
$currency = $order['currency'] ?? 'IDR';

// Check if payment proof already uploaded
$proof_stmt = $pdo->prepare("SELECT * FROM payment_proofs WHERE order_id = ? ORDER BY uploaded_at DESC LIMIT 1");
$proof_stmt->execute([$order_id]);
$payment_proof = $proof_stmt->fetch();

// Fix image paths
$productImageUrl = $order['product_image'];
if ($productImageUrl && !str_starts_with($productImageUrl, 'http')) {
    if (str_starts_with($productImageUrl, '/assets/')) {
        $productImageUrl = '/MLR.gamestore' . $productImageUrl;
    } else if (str_starts_with($productImageUrl, 'assets/')) {
        $productImageUrl = '/MLR.gamestore/' . $productImageUrl;
    }
}
if (!$productImageUrl) {
    $productImageUrl = '/MLR.gamestore/assets/img/default-game.jpg';
}

// Determine payment instruction based on type
$isQRIS = stripos($order['payment_type'], 'qris') !== false;
$isBank = stripos($order['payment_type'], 'bank') !== false ||
    stripos($order['payment_type'], 'transfer') !== false;
$isEwallet = stripos($order['payment_type'], 'e-wallet') !== false ||
    stripos($order['payment_type'], 'ewallet') !== false;

// Format price based on currency
function formatPrice($price, $currency)
{
    if ($currency === 'MYR') {
        return 'RM ' . number_format($price, 2, '.', ',');
    } else {
        return 'Rp ' . number_format($price, 0, ',', '.');
    }
}

// Currency badge class
$currencyBadgeClass = $currency === 'MYR' ? 'price-badge-myr' : 'price-badge-idr';
$currencySymbol = $currency === 'MYR' ? '🇲🇾 MYR' : '🇮🇩 IDR';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Order #<?= htmlspecialchars($order['order_code']) ?> - MLR.GameStore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/x-icon" href="/MLR.gamestore/assets/img/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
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

        .btn-brand:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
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

        .status-pending {
            background: rgba(251, 191, 36, 0.1);
            color: #fbbf24;
        }

        .status-processing {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .status-completed {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }

        .copy-button {
            transition: all 0.3s ease;
        }

        .copy-button:hover {
            background: rgba(255, 45, 110, 0.2);
        }

        .file-upload-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-upload-wrapper input[type=file] {
            font-size: 100px;
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-upload-label:hover {
            border-color: var(--brand-orange);
            background: rgba(247, 148, 29, 0.05);
        }

        .preview-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 1rem;
            margin-top: 1rem;
        }

        .download-qr-btn {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
        }

        .download-qr-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .status-waiting_payment {
            background: rgba(251, 191, 36, 0.1);
            color: #fbbf24;
        }

        .status-checking {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .status-success {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }

        .status-failed {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        /* Currency Badge */
        .price-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            margin-right: 6px;
        }

        .price-badge-idr {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }

        .price-badge-myr {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }

        .currency-info {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        /* Modal animation */
        #modalContent {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        #successModal {
            transition: opacity 0.2s ease;
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white">
    <?php require_once 'view/navbar.php'; ?>

    <div class="container mx-auto px-4 lg:px-8 pt-28 pb-16">
        <!-- Back Button -->
        <a href="index.php" class="inline-flex items-center text-gray-400 hover:text-white mb-6 transition">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            Kembali ke Beranda
        </a>

        <div class="grid lg:grid-cols-3 gap-8">
            <!-- Payment Instructions -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Order Info -->
                <div class="card-gradient rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-2xl font-bold text-white mb-2">Detail Pesanan</h2>
                            <p class="text-gray-400">Kode: <span
                                    class="text-white font-semibold"><?= htmlspecialchars($order['order_code']) ?></span>
                            </p>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <span class="status-badge status-<?= $order['status'] ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                            <span class="currency-info <?= $currencyBadgeClass ?>">
                                <?= $currencySymbol ?>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center space-x-4 p-4 bg-white/5 rounded-xl">
                        <img src="<?= htmlspecialchars($productImageUrl) ?>"
                            alt="<?= htmlspecialchars($order['product_name']) ?>"
                            class="w-16 h-16 rounded-lg object-cover">
                        <div>
                            <h3 class="text-white font-semibold"><?= htmlspecialchars($order['product_name']) ?></h3>
                            <p class="text-gray-400 text-sm">User ID: <?= htmlspecialchars($order['game_id']) ?></p>
                            <?php if ($order['server_id']): ?>
                                <p class="text-gray-400 text-sm">Server: <?= htmlspecialchars($order['server_id']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Payment Method Info -->
                <div class="card-gradient rounded-2xl p-6">
                    <h3 class="text-xl font-bold text-white mb-4">Informasi Pembayaran</h3>

                    <div class="bg-white/5 rounded-xl p-4 mb-4">
                        <p class="text-gray-400 text-sm mb-2">Metode Pembayaran</p>
                        <p class="text-white font-semibold text-lg"><?= htmlspecialchars($order['payment_method']) ?>
                        </p>
                    </div>

                    <?php if ($isQRIS && $order['qr_image']): ?>
                        <!-- QRIS Payment -->
                        <div class="text-center">
                            <p class="text-gray-400 mb-4">Scan QR Code berikut untuk melakukan pembayaran:</p>
                            <div class="inline-block bg-white p-4 rounded-xl">
                                <img src="<?= htmlspecialchars($order['qr_image']) ?>" alt="QR Code"
                                    class="w-64 h-64 mx-auto" id="qrImage">
                            </div>
                            <div class="mt-4">
                                <button onclick="downloadQR()"
                                    class="px-6 py-3 bg-white/10 hover:bg-white/20 rounded-xl text-white font-semibold transition inline-flex items-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    Download QR Code
                                </button>
                            </div>
                        </div>

                    <?php elseif ($isBank || $isEwallet): ?>
                        <!-- Bank/E-Wallet Payment -->
                        <div class="space-y-4">
                            <?php if ($order['account_number']): ?>
                                <div>
                                    <p class="text-gray-400 text-sm mb-2">Nomor Rekening / Nomor E-Wallet</p>
                                    <div class="flex items-center space-x-2">
                                        <div class="flex-1 bg-white/10 rounded-xl px-4 py-3">
                                            <p class="text-white font-mono text-lg" id="accountNumber">
                                                <?= htmlspecialchars($order['account_number']) ?></p>
                                        </div>
                                        <button onclick="copyToClipboard('accountNumber')"
                                            class="copy-button px-4 py-3 bg-white/10 hover:bg-white/20 rounded-xl transition">
                                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z">
                                                </path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($order['account_name']): ?>
                                <div>
                                    <p class="text-gray-400 text-sm mb-2">Atas Nama</p>
                                    <div class="bg-white/10 rounded-xl px-4 py-3">
                                        <p class="text-white font-semibold"><?= htmlspecialchars($order['account_name']) ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="bg-yellow-500/10 border border-yellow-500/20 rounded-xl p-4">
                                <div class="flex items-start space-x-3">
                                    <svg class="w-6 h-6 text-yellow-400 flex-shrink-0 mt-0.5" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                        </path>
                                    </svg>
                                    <div>
                                        <p class="text-yellow-400 font-semibold mb-1">Penting!</p>
                                        <p class="text-yellow-200 text-sm">Transfer sesuai dengan nominal yang tertera.
                                            Jangan lebih atau kurang agar pesanan dapat diproses dengan cepat.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Upload Payment Proof -->
                <?php if ($order['status'] === 'waiting_payment'): ?>
                    <div class="card-gradient rounded-2xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">Upload Bukti Pembayaran</h3>

                        <form id="proofForm" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="upload_proof">
                            <input type="hidden" name="order_id" value="<?= $order_id ?>">

                            <div class="file-upload-wrapper mb-4">
                                <label class="file-upload-label" id="fileLabel">
                                    <div class="text-center">
                                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                                            </path>
                                        </svg>
                                        <p class="text-white font-semibold mb-1">Klik untuk upload</p>
                                        <p class="text-gray-400 text-sm">Format: JPG, JPEG, PNG (Max 5MB)</p>
                                    </div>
                                </label>
                                <input type="file" name="proof_image" id="proofImage"
                                    accept="image/jpeg,image/jpg,image/png" required>
                            </div>

                            <div id="imagePreview" class="hidden">
                                <img id="previewImg" class="preview-image" alt="Preview">
                            </div>

                            <div class="mb-4">
                                <label class="block text-gray-400 text-sm mb-2">Catatan (Opsional)</label>
                                <textarea name="note" rows="3" placeholder="Tambahkan catatan jika diperlukan..."
                                    class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-pink-500 transition"></textarea>
                            </div>

                            <button type="submit" id="submitBtn"
                                class="w-full btn-brand px-6 py-4 rounded-xl font-bold text-lg transition-all">
                                <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                </svg>
                                Upload Bukti Pembayaran
                            </button>
                        </form>
                    </div>
                <?php elseif ($payment_proof): ?>
                    <div class="card-gradient rounded-2xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">Bukti Pembayaran</h3>

                        <div class="bg-green-500/10 border border-green-500/20 rounded-xl p-4 mb-4">
                            <div class="flex items-center space-x-3">
                                <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <div>
                                    <p class="text-green-400 font-semibold">Bukti Pembayaran Telah Diupload</p>
                                    <p class="text-green-200 text-sm">Pesanan Anda sedang diproses oleh admin</p>
                                </div>
                            </div>
                        </div>

                        <div class="text-center">
                            <img src="<?= htmlspecialchars($payment_proof['image']) ?>" alt="Bukti Pembayaran"
                                class="preview-image mx-auto">
                            <p class="text-gray-400 text-sm mt-2">Diupload pada:
                                <?= date('d/m/Y H:i', strtotime($payment_proof['uploaded_at'])) ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="card-gradient rounded-2xl p-6 sticky top-24">
                    <h3 class="text-xl font-bold text-white mb-4">Ringkasan Pembayaran</h3>

                    <div class="space-y-3 mb-6">
                        <div class="flex justify-between items-center text-gray-400">
                            <span>Mata Uang</span>
                            <span class="price-badge <?= $currencyBadgeClass ?>"><?= $currencySymbol ?></span>
                        </div>
                        <div class="flex justify-between text-gray-400">
                            <span>Harga</span>
                            <span class="text-white"><?= formatPrice($order['price'], $currency) ?></span>
                        </div>
                        <div class="flex justify-between text-gray-400">
                            <span>Biaya Admin</span>
                            <span class="text-white"><?= $currency === 'MYR' ? 'RM 0' : 'Rp 0' ?></span>
                        </div>
                        <div class="border-t border-white/10 pt-3 mt-3">
                            <div class="flex justify-between">
                                <span class="text-gray-400 font-semibold">Total</span>
                                <span
                                    class="text-brand font-bold text-2xl"><?= formatPrice($order['price'], $currency) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-blue-500/10 border border-blue-500/20 rounded-xl p-4">
                        <div class="flex items-start space-x-3">
                            <svg class="w-6 h-6 text-blue-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <div>
                                <p class="text-blue-400 font-semibold mb-1">Cara Pembayaran</p>
                                <ol class="text-blue-200 text-sm space-y-1 list-decimal list-inside">
                                    <li>Transfer sesuai nominal</li>
                                    <li><?= $isQRIS ? 'Scan QR Code atau download' : 'Catat nomor rekening' ?></li>
                                    <li>Upload bukti pembayaran</li>
                                    <li>Tunggu konfirmasi admin</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal"
        class="fixed inset-0 bg-black/70 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="card-gradient rounded-2xl p-8 max-w-md w-full mx-auto transform transition-all scale-95 opacity-0"
            id="modalContent">
            <div class="text-center">
                <!-- Success Icon -->
                <div class="w-20 h-20 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-12 h-12 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>

                <!-- Success Message -->
                <h3 class="text-2xl font-bold text-white mb-3">Bukti Pembayaran Terkirim!</h3>
                <p class="text-gray-400 mb-6">Pesanan Anda sedang diproses oleh admin. Kami akan segera memverifikasi
                    pembayaran Anda.</p>

                <!-- Order Code Display -->
                <div class="bg-white/5 rounded-xl p-4 mb-6">
                    <p class="text-gray-400 text-sm mb-1">Kode Pesanan</p>
                    <p class="text-white font-bold text-xl"><?= htmlspecialchars($order['order_code']) ?></p>
                    <div class="mt-2">
                        <span class="price-badge <?= $currencyBadgeClass ?>"><?= $currencySymbol ?></span>
                        <span class="text-brand font-bold"><?= formatPrice($order['price'], $currency) ?></span>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="space-y-3">
                    <a href="my_orders.php?user_id=<?= $order['user_id'] ?>"
                        class="block w-full btn-brand px-6 py-4 rounded-xl font-bold transition-all text-center">
                        <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                            </path>
                        </svg>
                        Lihat Pesanan Saya
                    </a>
                    <a href="index.php"
                        class="block w-full bg-white/10 hover:bg-white/20 px-6 py-4 rounded-xl font-bold transition-all text-white text-center">
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <script>
        // Show success modal function
        function showSuccessModal() {
            const modal = document.getElementById('successModal');
            const modalContent = document.getElementById('modalContent');

            // Show modal
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            // Animate modal
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        // File upload preview
        document.getElementById('proofImage').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('previewImg').src = e.target.result;
                    document.getElementById('imagePreview').classList.remove('hidden');
                    document.getElementById('fileLabel').innerHTML = `
                    <div class="text-center">
                        <svg class="w-8 h-8 text-green-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <p class="text-white font-semibold">${file.name}</p>
                        <p class="text-gray-400 text-sm">Klik untuk ganti gambar</p>
                    </div>
                `;
                }
                reader.readAsDataURL(file);
            }
        });

        // Form submission
        document.getElementById('proofForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            const formData = new FormData(this);

            // Validate file
            const fileInput = document.getElementById('proofImage');
            if (!fileInput.files.length) {
                alert('Silakan pilih file bukti pembayaran!');
                return;
            }

            // Disable button
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
            <svg class="animate-spin w-5 h-5 inline mr-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            Mengupload...
        `;

            // Submit via AJAX
            fetch('payment.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success modal instead of alert
                        showSuccessModal();
                    } else {
                        alert('Error: ' + data.message);
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = `
                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                    </svg>
                    Upload Bukti Pembayaran
                `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan. Silakan coba lagi.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `
                <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                </svg>
                Upload Bukti Pembayaran
            `;
                });
        });

        // Copy to clipboard function
        function copyToClipboard(elementId) {
            const text = document.getElementById(elementId).textContent;
            navigator.clipboard.writeText(text).then(() => {
                alert('Nomor berhasil disalin!');
            }).catch(err => {
                console.error('Gagal menyalin:', err);
            });
        }

        // Download QR Code
        function downloadQR() {
            const qrImage = document.getElementById('qrImage');
            const link = document.createElement('a');
            link.href = qrImage.src;
            link.download = 'qr-code-pembayaran.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>