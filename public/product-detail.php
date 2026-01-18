<?php
// public/product-detail.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

// ============================================
// NOMOR WHATSAPP ADMIN - GANTI DENGAN NOMOR ADMIN ANDA
// ============================================
define('ADMIN_WHATSAPP', '6282194667378'); // Format: 62xxx tanpa +

// ============================================
// HANDLE API REQUESTS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'create_order') {
        try {
            // Generate unique order code
            $order_code = 'ORD-' . strtoupper(uniqid());

            $product_id = $_POST['product_id'] ?? 0;
            $package_id = $_POST['package_id'] ?? 0;
            $game_id = $_POST['game_id'] ?? '';
            $server_id = $_POST['server_id'] ?? '';
            $whatsapp = $_POST['whatsapp'] ?? '';
            $payment_method_id = $_POST['payment_method_id'] ?? 0;
            $price = $_POST['price'] ?? 0;
            $currency = $_POST['currency'] ?? 'IDR';
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

            // Get additional data for WhatsApp message
            $product_name = $_POST['product_name'] ?? '';
            $package_name = $_POST['package_name'] ?? '';
            $package_amount = $_POST['package_amount'] ?? '';
            $payment_method_name = $_POST['payment_method_name'] ?? '';

            // Validation
            if (!$product_id || !$package_id || !$game_id || !$whatsapp || !$payment_method_id || !$price) {
                echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
                exit;
            }

            // Insert order - CHANGED STATUS TO 'checking'
            $stmt = $pdo->prepare("
                INSERT INTO orders (order_code, user_id, product_id, game_id, server_id, payment_method_id, price, currency, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'checking')
            ");

            $stmt->execute([
                $order_code,
                $user_id,
                $product_id,
                $game_id,
                $server_id,
                $payment_method_id,
                $price,
                $currency
            ]);

            $order_id = $pdo->lastInsertId();

            // Update user WhatsApp if provided
            if ($whatsapp && $user_id) {
                $updateStmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
                $updateStmt->execute([$whatsapp, $user_id]);
            }

            // Format price for WhatsApp
            $formatted_price = $currency === 'MYR'
                ? 'RM ' . number_format($price, 2)
                : 'Rp ' . number_format($price, 0, ',', '.');

            // Create WhatsApp message to ADMIN
            $wa_message = "*PESANAN BARU - Vision9 Store*\n\n";
            $wa_message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $wa_message .= "*DETAIL PESANAN*\n";
            $wa_message .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
            $wa_message .= "*Produk:* " . $product_name . "\n";
            $wa_message .= "*Paket:* " . $package_name . " (" . $package_amount . ")\n";
            $wa_message .= "*ID Akun/Username Akun:* " . $game_id . ($server_id ? " (" . $server_id . ")" : "") . "\n";
            $wa_message .= "*Pembayaran:* " . $payment_method_name . "\n";
            $wa_message .= "*Total:* " . $formatted_price . "\n\n";
            $wa_message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $wa_message .= "*Nomor Pembeli:* " . $whatsapp . "\n";
            $wa_message .= "*Kode Order:* `" . $order_code . "`\n";
            $wa_message .= "━━━━━━━━━━━━━━━━━━━━━\n\n";
            $wa_message .= "Halo Admin! Saya ingin melakukan pembelian dengan detail di atas.\n\n";
            $wa_message .= "Mohon informasi untuk langkah pembayaran selanjutnya. Terima kasih! 🙏";

            // Encode message for URL
            $wa_message_encoded = urlencode($wa_message);

            // Create WhatsApp URL to ADMIN
            $wa_url = "https://wa.me/" . ADMIN_WHATSAPP . "?text=" . $wa_message_encoded;

            echo json_encode([
                'success' => true,
                'message' => 'Order berhasil dibuat!',
                'order_id' => $order_id,
                'order_code' => $order_code,
                'whatsapp_url' => $wa_url
            ]);

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

// ============================================
// GET PRODUCT DATA
// ============================================
$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$product_id) {
    header('Location: products.php');
    exit;
}

// Get user's preferred currency from session or default to IDR
$preferredCurrency = $_SESSION['currency'] ?? 'IDR';

// Fetch product detail
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

// Fetch packages for this product
$pkg_stmt = $pdo->prepare("
    SELECT * FROM packages 
    WHERE product_id = ? 
    ORDER BY price ASC
");
$pkg_stmt->execute([$product_id]);
$packages = $pkg_stmt->fetchAll();

// Fetch ALL payment methods for JavaScript filtering
$payment_stmt = $pdo->query("
    SELECT pm.*, 
           CASE 
               WHEN pm.group_name IS NOT NULL AND pm.group_name != '' THEN pm.group_name
               WHEN pm.type = 'bank' THEN 'Bank'
               WHEN pm.type = 'ewallet' THEN 'E-Wallet'
               WHEN pm.type = 'qris' THEN 'QRIS'
               ELSE 'Lainnya'
           END as display_group,
           
           -- Get icon URL
           CASE 
               WHEN pm.icon IS NOT NULL AND pm.icon != '' THEN 
                   CASE 
                       WHEN pm.icon LIKE 'http%' THEN pm.icon
                       WHEN pm.icon LIKE '/assets/%' THEN CONCAT('" . BASE_URL . "', pm.icon)
                       ELSE CONCAT('" . BASE_URL . "/assets/img/', 
                           CASE pm.type
                               WHEN 'bank' THEN 'bank/'
                               WHEN 'ewallet' THEN 'ewallet/'
                               WHEN 'qris' THEN 'qris/'
                               ELSE ''
                           END, 
                           pm.icon)
                   END
               ELSE NULL
           END as icon_url
           
    FROM payment_methods pm 
    WHERE pm.status = 'active' 
    ORDER BY 
        CASE 
            WHEN pm.group_name IS NOT NULL AND pm.group_name != '' THEN 1
            WHEN pm.type = 'bank' THEN 2
            WHEN pm.type = 'ewallet' THEN 3
            WHEN pm.type = 'qris' THEN 4
            ELSE 5
        END,
        pm.group_name,
        pm.name
");
$all_payment_methods = $payment_stmt->fetchAll();

// Filter payment methods based on currency
if ($preferredCurrency === 'MYR') {
    // Only show QRIS for Ringgit
    $payment_methods = array_filter($all_payment_methods, function ($pm) {
        return $pm['type'] === 'qris';
    });
} else {
    // Show all for IDR
    $payment_methods = $all_payment_methods;
}

// Group payment methods by group name
$grouped_payments = [];
foreach ($payment_methods as $payment) {
    $group = $payment['display_group'];
    if (!isset($grouped_payments[$group])) {
        $grouped_payments[$group] = [];
    }
    $grouped_payments[$group][] = $payment;
}

// Get user phone if logged in
$user_phone = '';
if (isset($_SESSION['user_id'])) {
    $user_stmt = $pdo->prepare("SELECT phone FROM users WHERE id = ?");
    $user_stmt->execute([$_SESSION['user_id']]);
    $user_data = $user_stmt->fetch();
    $user_phone = $user_data['phone'] ?? '';
}

// ============================================
// FIX IMAGE PATH - IMPROVED VERSION
// ============================================
$imageUrl = $product['image'];
$defaultImage = BASE_URL . '/assets/img/default-game.jpg';

if ($imageUrl) {
    if (preg_match('/^https?:\/\//', $imageUrl)) {
        // Keep as is
    } else if (strpos($imageUrl, '/assets/') === 0) {
        $imageUrl = BASE_URL . $imageUrl;
    } else if (strpos($imageUrl, 'assets/') === 0) {
        $imageUrl = BASE_URL . '/' . $imageUrl;
    } else if (strpos($imageUrl, '/') === false) {
        $imageUrl = BASE_URL . '/assets/img/products/' . $imageUrl;
    } else if (strpos($imageUrl, '/') === 0) {
        $imageUrl = BASE_URL . $imageUrl;
    } else {
        $imageUrl = BASE_URL . '/' . $imageUrl;
    }
} else {
    $imageUrl = $defaultImage;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - Vision9 Store</title>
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

        .btn-brand:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .text-brand {
            color: var(--brand-orange);
        }

        .package-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .package-card:hover {
            transform: translateY(-4px);
            border-color: var(--brand-orange) !important;
        }

        .package-card.selected {
            border-color: var(--brand-orange) !important;
            background: rgba(247, 148, 29, 0.1) !important;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .product-image {
            width: 100%;
            height: 16rem;
            object-fit: cover;
            object-position: center;
        }

        .product-image-error {
            width: 100%;
            height: 16rem;
            object-fit: contain;
            background: rgba(255, 255, 255, 0.05);
            padding: 2rem;
        }

        .currency-switcher {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 4px;
            display: inline-flex;
            gap: 4px;
        }

        .currency-btn {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            background: transparent;
            color: rgba(255, 255, 255, 0.6);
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
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
            margin-right: 4px;
        }

        .price-badge-idr {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }

        .price-badge-myr {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }

        .instructions-box {
            background: linear-gradient(135deg, rgba(255, 165, 0, 0.1) 0%, rgba(255, 140, 0, 0.05) 100%);
            border: 1px solid rgba(255, 165, 0, 0.3);
            border-radius: 16px;
            padding: 20px;
        }

        .instructions-box h4 {
            color: #ffa500;
            font-weight: 700;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .instructions-list {
            color: #e0e0e0;
            line-height: 1.8;
        }

        .instructions-list li {
            margin-bottom: 8px;
            padding-left: 8px;
        }

        .contact-info {
            background: rgba(255, 255, 255, 0.05);
            padding: 12px;
            border-radius: 8px;
            margin-top: 12px;
        }

        .contact-info p {
            margin: 4px 0;
            font-size: 14px;
        }

        .contact-info strong {
            color: #ffa500;
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-content {
            background: linear-gradient(135deg, #1a1f3a 0%, #2a1f3d 100%);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 32px;
            max-width: 500px;
            width: 90%;
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 24px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: successPulse 1s ease-in-out;
        }

        @keyframes successPulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .order-code-box {
            background: rgba(255, 255, 255, 0.05);
            border: 2px dashed rgba(255, 45, 110, 0.5);
            border-radius: 12px;
            padding: 16px;
            margin: 20px 0;
            text-align: center;
        }

        .order-code {
            font-family: 'Courier New', monospace;
            font-size: 20px;
            font-weight: 700;
            color: var(--brand-pink);
            letter-spacing: 2px;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid rgba(255, 255, 255, 0.2);
            color: white;
            transition: all 0.3s;
        }

        .btn-outline:hover {
            border-color: var(--brand-pink);
            background: rgba(255, 45, 110, 0.1);
        }

        .btn-whatsapp {
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
        }

        .btn-whatsapp:hover {
            box-shadow: 0 8px 25px rgba(37, 211, 102, 0.4);
        }

        /* Group Dropdown Styles */
        .payment-group {
            margin-bottom: 15px;
        }

        .group-header {
            background: rgba(255, 45, 110, 0.1);
            border: 1px solid rgba(255, 45, 110, 0.2);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s;
        }

        .group-header:hover {
            background: rgba(255, 45, 110, 0.15);
        }

        .group-header h4 {
            color: var(--brand-pink);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .group-header i {
            font-size: 18px;
        }

        .group-arrow {
            transition: transform 0.3s;
        }

        .group-arrow.rotate {
            transform: rotate(180deg);
        }

        .payment-options {
            display: none;
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            margin-top: 5px;
            padding: 12px;
            animation: slideDown 0.3s ease-out;
        }

        .payment-options.show {
            display: block;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .payment-option {
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
            margin-bottom: 8px;
        }

        .payment-option:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .payment-option.selected {
            background: rgba(255, 45, 110, 0.15);
            border-color: var(--brand-pink);
        }

        .payment-option:last-child {
            margin-bottom: 0;
        }

        .payment-option-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .payment-icon {
            width: 36px;
            height: 36px;
            background: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            padding: 4px;
            overflow: hidden;
        }

        .payment-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 4px;
        }

        .payment-info {
            flex: 1;
        }

        .payment-name {
            font-weight: 500;
            color: white;
            font-size: 14px;
        }

        .payment-details {
            font-size: 12px;
            color: #aaa;
            margin-top: 2px;
        }

        .selected-payment-display {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 16px;
            margin-top: 15px;
            display: none;
        }

        .selected-payment-display.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .selected-payment-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .selected-payment-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            padding: 4px;
            overflow: hidden;
        }

        .selected-payment-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 6px;
        }

        .selected-payment-name {
            font-weight: 600;
            color: white;
            font-size: 16px;
        }

        .selected-payment-details {
            padding-left: 52px;
        }

        .selected-payment-number {
            color: #aaa;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .selected-payment-owner {
            color: #888;
            font-size: 13px;
        }

        .no-payments {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 14px;
        }

        /* Currency Warning */
        .currency-warning {
            background: rgba(255, 165, 0, 0.1);
            border: 1px solid rgba(255, 165, 0, 0.3);
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .currency-warning i {
            color: #ffa500;
            font-size: 18px;
        }

        .currency-warning p {
            color: #ffa500;
            font-size: 14px;
            margin: 0;
        }

        /* Payment Logo Styles */
        .logo-placeholder {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--brand-gradient-from), var(--brand-gradient-to));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }

        .bank-logo {
            background: linear-gradient(135deg, #0066B3, #0088FF);
        }

        .ewallet-logo {
            background: linear-gradient(135deg, #00B894, #00D8A7);
        }

        .qris-logo {
            background: linear-gradient(135deg, #6C5CE7, #A29BFE);
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white">
    <?php require_once 'view/navbar.php'; ?>

    <div class="container mx-auto px-4 lg:px-8 pt-28 pb-16">
        <a href="products.php" class="inline-flex items-center text-gray-400 hover:text-white mb-6 transition">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            Kembali ke Daftar Game
        </a>

        <div class="grid lg:grid-cols-3 gap-8">
            <!-- Product Info -->
            <div class="lg:col-span-1">
                <div class="card-gradient rounded-2xl overflow-hidden sticky top-24">
                    <img src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($product['name']) ?>"
                        class="product-image"
                        onerror="this.src='<?= $defaultImage ?>'; this.classList.remove('product-image'); this.classList.add('product-image-error');">
                    <div class="p-6">
                        <div class="mb-3">
                            <span class="px-3 py-1 bg-pink-500/10 text-pink-400 rounded-full text-xs font-semibold">
                                <?= htmlspecialchars($product['category_name']) ?>
                            </span>
                        </div>
                        <h1 class="text-2xl font-bold text-white mb-3"><?= htmlspecialchars($product['name']) ?></h1>
                        <p class="text-gray-400 text-sm mb-4">
                            <?= htmlspecialchars($product['description'] ?: 'Top up game terpercaya dan tercepat') ?>
                        </p>

                        <div class="pt-4 border-t border-white/10">
                            <p class="text-xs text-gray-400 mb-2">Pilih Region:</p>
                            <div class="currency-switcher">
                                <button type="button"
                                    class="currency-btn <?php echo $preferredCurrency === 'IDR' ? 'active' : ''; ?>"
                                    onclick="switchCurrency('IDR')">
                                    🇮🇩 IDR
                                </button>
                                <button type="button"
                                    class="currency-btn <?php echo $preferredCurrency === 'MYR' ? 'active' : ''; ?>"
                                    onclick="switchCurrency('MYR')">
                                    🇲🇾 MYR
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Form -->
            <div class="lg:col-span-2">
                <form id="orderForm" class="space-y-6">
                    <input type="hidden" name="action" value="create_order">
                    <input type="hidden" name="product_id" value="<?= $product_id ?>">
                    <input type="hidden" name="product_name" value="<?= htmlspecialchars($product['name']) ?>">
                    <input type="hidden" id="selectedPackageId" name="package_id">
                    <input type="hidden" id="packageName" name="package_name">
                    <input type="hidden" id="packageAmount" name="package_amount">
                    <input type="hidden" id="selectedPaymentId" name="payment_method_id">
                    <input type="hidden" id="paymentName" name="payment_method_name">
                    <input type="hidden" id="selectedPaymentType" name="payment_type">
                    <input type="hidden" id="selectedPaymentAccountNumber" name="payment_account_number">
                    <input type="hidden" id="selectedPaymentAccountName" name="payment_account_name">
                    <input type="hidden" id="selectedPrice" name="price">
                    <input type="hidden" id="selectedCurrency" name="currency" value="<?= $preferredCurrency ?>">

                    <!-- Step 1: Pilih Paket -->
                    <div class="card-gradient rounded-2xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">
                            <span
                                class="inline-flex items-center justify-center w-8 h-8 bg-pink-500/20 text-pink-400 rounded-full mr-2">1</span>
                            Pilih Paket
                        </h3>

                        <?php if (empty($packages)): ?>
                            <div class="text-center py-8">
                                <p class="text-gray-400">Belum ada paket tersedia untuk game ini</p>
                            </div>
                        <?php else: ?>
                            <div id="packagesContainer" class="grid md:grid-cols-2 gap-4">
                                <!-- Packages will be loaded by JavaScript -->
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Step 2: Data Akun -->
                    <div class="card-gradient rounded-2xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">
                            <span
                                class="inline-flex items-center justify-center w-8 h-8 bg-pink-500/20 text-pink-400 rounded-full mr-2">2</span>
                            Masukkan Data Akun
                        </h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-gray-400 text-sm mb-2">Masukkan ID Akun/Username Akun <span
                                        class="text-red-400">*</span></label>
                                <input type="text" id="gameId" name="game_id" placeholder="Masukkan User ID / Akun ID"
                                    class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-pink-500 transition"
                                    required>
                            </div>
                            <div>
                                <label class="block text-gray-400 text-sm mb-2">Server ID / Zone ID (Opsional)</label>
                                <input type="text" id="serverId" name="server_id"
                                    placeholder="Masukkan Server ID (jika ada)"
                                    class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-pink-500 transition">
                            </div>
                            <div>
                                <label class="block text-gray-400 text-sm mb-2">
                                    Masukkan Nomor WhatsApp Kamu <span class="text-red-400">*</span>
                                    <span id="phoneFormat" class="text-gray-500 text-xs ml-2">
                                        <?= $preferredCurrency === 'MYR' ? 'Format: +60xxx-xxxx-xxxx' : 'Format: 08xx-xxxx-xxxx (tanpa +62)' ?>
                                    </span>
                                </label>
                                <input type="tel" id="whatsapp" name="whatsapp"
                                    placeholder="<?= $preferredCurrency === 'MYR' ? 'Contoh: +60123456789' : 'Contoh: 08521234567' ?>"
                                    value="<?= htmlspecialchars($user_phone) ?>"
                                    class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-pink-500 transition"
                                    required>
                                <p class="text-gray-500 text-xs mt-1">
                                    <span id="phoneExample">
                                        <?= $preferredCurrency === 'MYR' ? 'Contoh: +60123456789' : 'Contoh: 08521234567 (tanpa +62)' ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Pilih Pembayaran -->
                    <div class="card-gradient rounded-2xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">
                            <span
                                class="inline-flex items-center justify-center w-8 h-8 bg-pink-500/20 text-pink-400 rounded-full mr-2">3</span>
                            Pilih Metode Pembayaran
                        </h3>

                        <!-- Currency Warning -->
                        <div id="currencyWarning" class="currency-warning"
                            style="display: <?php echo $preferredCurrency === 'MYR' ? 'flex' : 'none'; ?>;">
                            <i class="fas fa-exclamation-circle"></i>
                            <p>Untuk pembayaran dalam Ringgit (MYR), hanya metode QRIS yang tersedia.</p>
                        </div>

                        <div id="paymentMethodsContainer">
                            <!-- Payment methods will be loaded by JavaScript -->
                        </div>

                        <!-- Selected Payment Display -->
                        <div class="selected-payment-display" id="selectedPaymentDisplay">
                            <div class="selected-payment-header">
                                <div class="selected-payment-icon" id="selectedPaymentIcon">💳</div>
                                <div class="selected-payment-name" id="selectedPaymentText">Belum dipilih</div>
                            </div>
                            <div class="selected-payment-details">
                                <div class="selected-payment-number" id="selectedPaymentNumber"></div>
                                <div class="selected-payment-owner" id="selectedPaymentOwner"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Cara Pembelian -->
                    <div class="instructions-box">
                        <h4>
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            Layanan Aktif 24 Jam
                        </h4>
                        <ul class="instructions-list">
                            <li>✓ Pilih Paket & Metode Pembayaran</li>
                            <li>✓ Klik Beli Sekarang</li>
                            <li>✓ Chat Admin via WhatsApp untuk Konfirmasi</li>
                            <li>✓ Lakukan Pembayaran Sesuai Instruksi Admin</li>
                            <li>✓ Diamond Akan Masuk Otomatis Setelah Pembayaran</li>
                        </ul>
                        <div class="contact-info">
                            <p><strong>📞 CS Admin: 0821-9466-7378 (24 Jam)</strong></p>
                            <p><strong>📸 Instagram: @vision9store</strong></p>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="card-gradient rounded-2xl p-6">
                        <h3 class="text-xl font-bold text-white mb-4">Ringkasan Pesanan</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between text-gray-400">
                                <span>Produk</span>
                                <span class="text-white"><?= htmlspecialchars($product['name']) ?></span>
                            </div>
                            <div class="flex justify-between text-gray-400">
                                <span>Paket</span>
                                <span class="text-white" id="summaryPackage">-</span>
                            </div>
                            <div class="flex justify-between text-gray-400">
                                <span>Metode Pembayaran</span>
                                <span class="text-white" id="summaryPayment">-</span>
                            </div>
                            <div class="border-t border-white/10 pt-3 mt-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-400">Total Pembayaran</span>
                                    <span class="text-brand font-bold text-2xl" id="summaryTotal">-</span>
                                </div>
                            </div>
                        </div>

                        <button type="submit" id="submitBtn"
                            class="w-full btn-brand px-6 py-4 rounded-xl font-bold text-lg mt-6 transition-all">
                            💬 Chat Admin via WhatsApp
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal-overlay">
        <div class="modal-content">
            <div class="success-icon">
                <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>

            <h2 class="text-2xl font-bold text-center text-white mb-2">Pesanan Berhasil Dibuat!</h2>
            <p class="text-gray-400 text-center mb-4">Silakan lanjutkan ke WhatsApp untuk konfirmasi pembayaran</p>

            <div class="order-code-box">
                <p class="text-gray-400 text-sm mb-1">Nomor Pesanan Anda:</p>
                <p class="order-code" id="modalOrderCode">-</p>
            </div>

            <p class="text-gray-300 text-sm text-center mb-6">
                Klik tombol di bawah untuk chat dengan admin dan lanjutkan pembayaran
            </p>

            <div class="space-y-3">
                <button id="sendWhatsAppBtn"
                    class="w-full btn-whatsapp px-6 py-4 rounded-xl font-bold text-white transition-all flex items-center justify-center gap-2">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                        <path
                            d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.890-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                    </svg>
                    Chat Admin Sekarang
                </button>

                <button onclick="closeModalAndRedirect()"
                    class="w-full btn-outline px-6 py-4 rounded-xl font-semibold transition-all">
                    Kembali ke Beranda
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        const packagesData = <?php echo json_encode($packages); ?>;
        const allPaymentMethods = <?php echo json_encode($all_payment_methods); ?>;
        const baseUrl = '<?php echo BASE_URL; ?>';
        let currentCurrency = '<?php echo $preferredCurrency; ?>';
        let selectedPackage = null;
        let selectedPayment = null;
        let whatsappUrl = '';

        document.addEventListener('DOMContentLoaded', function () {
            loadPackages();
            refreshPaymentMethods();
            updateWhatsAppFormat();
        });

        function toggleGroup(groupName) {
            const optionsDiv = document.getElementById('options-' + groupName);
            const arrow = document.querySelector('#options-' + groupName).previousElementSibling.querySelector('.group-arrow');

            if (optionsDiv.classList.contains('show')) {
                optionsDiv.classList.remove('show');
                arrow.classList.remove('rotate');
            } else {
                // Close all other groups
                document.querySelectorAll('.payment-options').forEach(div => {
                    div.classList.remove('show');
                });
                document.querySelectorAll('.group-arrow').forEach(arr => {
                    arr.classList.remove('rotate');
                });

                // Open selected group
                optionsDiv.classList.add('show');
                arrow.classList.add('rotate');
            }
        }

        function selectPaymentOption(element) {
            // Remove selected class from all payment options
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });

            // Add selected class to clicked element
            element.classList.add('selected');

            const paymentId = element.dataset.paymentId;
            const paymentName = element.dataset.paymentName;
            const paymentType = element.dataset.paymentType;
            const accountNumber = element.dataset.accountNumber;
            const accountName = element.dataset.accountName;
            const icon = element.dataset.icon;

            // Get full payment data to find icon path
            const payment = allPaymentMethods.find(p => p.id == paymentId);

            // Update selected payment display dengan logo
            const selectedIconDiv = document.getElementById('selectedPaymentIcon');

            if (payment && payment.icon_url) {
                // Use icon_url from database
                selectedIconDiv.innerHTML = `<img src="${escapeHtml(payment.icon_url)}" alt="${escapeHtml(paymentName)}" class="w-full h-full object-contain">`;
            } else if (icon && icon !== '') {
                // Use icon from data attribute
                selectedIconDiv.innerHTML = `<img src="${escapeHtml(icon)}" alt="${escapeHtml(paymentName)}" class="w-full h-full object-contain">`;
            } else {
                // Fallback to emoji based on type
                selectedIconDiv.innerHTML = getPaymentIcon(paymentType);
            }

            // Update other payment info
            document.getElementById('selectedPaymentText').textContent = paymentName;

            if (accountNumber) {
                document.getElementById('selectedPaymentNumber').textContent = `Nomor: ${accountNumber}`;
                document.getElementById('selectedPaymentNumber').style.display = 'block';
            } else {
                document.getElementById('selectedPaymentNumber').style.display = 'none';
            }

            if (accountName) {
                document.getElementById('selectedPaymentOwner').textContent = `Atas Nama: ${accountName}`;
                document.getElementById('selectedPaymentOwner').style.display = 'block';
            } else {
                document.getElementById('selectedPaymentOwner').style.display = 'none';
            }

            // Show selected payment display
            document.getElementById('selectedPaymentDisplay').classList.add('show');

            // Store payment data
            selectedPayment = {
                id: paymentId,
                name: paymentName,
                type: paymentType,
                accountNumber: accountNumber,
                accountName: accountName
            };

            document.getElementById('selectedPaymentId').value = selectedPayment.id;
            document.getElementById('paymentName').value = selectedPayment.name;
            document.getElementById('selectedPaymentType').value = selectedPayment.type;
            document.getElementById('selectedPaymentAccountNumber').value = selectedPayment.accountNumber;
            document.getElementById('selectedPaymentAccountName').value = selectedPayment.accountName;

            updateSummary();
        }

        function switchCurrency(currency) {
            currentCurrency = currency;

            document.querySelectorAll('.currency-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            document.getElementById('selectedCurrency').value = currency;

            // Update session currency via AJAX
            fetch('products.php?action=set_currency', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ currency: currency })
            });

            // Reset selections
            selectedPackage = null;
            selectedPayment = null;

            document.getElementById('selectedPackageId').value = '';
            document.getElementById('selectedPrice').value = '';

            // Update WhatsApp format
            updateWhatsAppFormat();

            // Clear WhatsApp input
            document.getElementById('whatsapp').value = '';

            // Show/hide currency warning
            const warningDiv = document.getElementById('currencyWarning');
            if (currency === 'MYR') {
                warningDiv.style.display = 'flex';
            } else {
                warningDiv.style.display = 'none';
            }

            // Reload packages and payment methods
            loadPackages();
            refreshPaymentMethods();
            updateSummary();
        }

        function updateWhatsAppFormat() {
            const whatsappInput = document.getElementById('whatsapp');
            const phoneFormat = document.getElementById('phoneFormat');
            const phoneExample = document.getElementById('phoneExample');

            if (currentCurrency === 'MYR') {
                whatsappInput.placeholder = 'Contoh: +60123456789';
                phoneFormat.textContent = 'Format: +60xxx-xxxx-xxxx';
                phoneExample.textContent = 'Contoh: +60123456789';
            } else {
                whatsappInput.placeholder = 'Contoh: 08521234567';
                phoneFormat.textContent = 'Format: 08xx-xxxx-xxxx (tanpa +62)';
                phoneExample.textContent = 'Contoh: 08521234567 (tanpa +62)';
            }
        }

        function formatPrice(priceIDR, priceMYR) {
            if (currentCurrency === 'MYR') {
                const price = parseFloat(priceMYR || 0);
                if (price === 0) return '<span class="text-gray-500 text-sm">Harga belum diset</span>';
                return `<span class="price-badge price-badge-myr">MYR</span>RM ${price.toFixed(2)}`;
            } else {
                const price = parseInt(priceIDR || 0);
                if (price === 0) return '<span class="text-gray-500 text-sm">Harga belum diset</span>';
                return `<span class="price-badge price-badge-idr">IDR</span>Rp ${price.toLocaleString('id-ID')}`;
            }
        }

        function getCurrentPrice(pkg) {
            if (currentCurrency === 'MYR') {
                return parseFloat(pkg.price_myr || 0);
            } else {
                return parseInt(pkg.price || 0);
            }
        }

        function loadPackages() {
            const container = document.getElementById('packagesContainer');
            if (!container) return;

            container.innerHTML = packagesData.map(pkg => {
                const price = getCurrentPrice(pkg);
                const priceHTML = formatPrice(pkg.price, pkg.price_myr);

                return `
                    <div class="package-card bg-white/5 border border-white/10 rounded-xl p-4" 
                         data-package-id="${pkg.id}"
                         data-package-name="${escapeHtml(pkg.name)}"
                         data-package-amount="${escapeHtml(pkg.amount)}"
                         data-package-price-idr="${pkg.price}"
                         data-package-price-myr="${pkg.price_myr || 0}"
                         onclick="selectPackage(this)">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h4 class="text-white font-bold">${escapeHtml(pkg.name)}</h4>
                                <p class="text-gray-300 text-base font-semibold">${escapeHtml(pkg.amount)}</p>
                            </div>
                            <div class="w-5 h-5 border-2 border-white/30 rounded-full package-radio"></div>
                        </div>
                        <p class="text-brand font-bold text-lg">${priceHTML}</p>
                    </div>
                `;
            }).join('');
        }

        function selectPackage(element) {
            document.querySelectorAll('.package-card').forEach(card => {
                card.classList.remove('selected');
                card.querySelector('.package-radio').style.background = '';
            });

            element.classList.add('selected');
            element.querySelector('.package-radio').style.background = 'var(--brand-pink)';

            const priceIDR = parseInt(element.dataset.packagePriceIdr);
            const priceMYR = parseFloat(element.dataset.packagePriceMyr);
            const currentPrice = currentCurrency === 'MYR' ? priceMYR : priceIDR;

            selectedPackage = {
                id: element.dataset.packageId,
                name: element.dataset.packageName,
                amount: element.dataset.packageAmount,
                price: currentPrice,
                priceIDR: priceIDR,
                priceMYR: priceMYR
            };

            document.getElementById('selectedPackageId').value = selectedPackage.id;
            document.getElementById('packageName').value = selectedPackage.name;
            document.getElementById('packageAmount').value = selectedPackage.amount;
            document.getElementById('selectedPrice').value = selectedPackage.price;

            updateSummary();
        }

        function refreshPaymentMethods() {
            let filteredPayments;

            if (currentCurrency === 'MYR') {
                // Only show QRIS for Ringgit
                filteredPayments = allPaymentMethods.filter(payment => payment.type === 'qris');
            } else {
                // Show all for IDR
                filteredPayments = allPaymentMethods;
            }

            updatePaymentMethodsDisplay(filteredPayments);
        }

        function updatePaymentMethodsDisplay(payments) {
            const container = document.getElementById('paymentMethodsContainer');

            // Reset selected payment
            selectedPayment = null;
            document.getElementById('selectedPaymentDisplay').classList.remove('show');
            document.getElementById('selectedPaymentId').value = '';
            document.getElementById('paymentName').value = '';

            if (payments.length === 0) {
                container.innerHTML = `
                    <div class="no-payments">
                        <p>Tidak ada metode pembayaran tersedia untuk mata uang ${currentCurrency === 'MYR' ? 'Ringgit (MYR)' : 'Rupiah (IDR)'}</p>
                    </div>
                `;
                return;
            }

            // Group payments
            const grouped = {};
            payments.forEach(payment => {
                const group = payment.display_group;
                if (!grouped[group]) {
                    grouped[group] = [];
                }
                grouped[group].push(payment);
            });

            // Build HTML
            let html = '';

            for (const [groupName, groupPayments] of Object.entries(grouped)) {
                if (groupPayments.length > 0) {
                    html += `
                        <div class="payment-group">
                            <div class="group-header" onclick="toggleGroup('${escapeHtml(groupName)}')">
                                <h4>
                                    ${getGroupIcon(groupName)}
                                    ${escapeHtml(groupName)}
                                </h4>
                                <svg class="group-arrow w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            
                            <div class="payment-options" id="options-${escapeHtml(groupName)}">
                                ${groupPayments.map(payment => {
                        // Get icon URL
                        let iconUrl = payment.icon_url;
                        let fallbackIcon = getPaymentIcon(payment.type);

                        // If no icon_url, try to generate one
                        if (!iconUrl && payment.icon) {
                            // Try to determine folder based on type
                            let folder = '';
                            switch (payment.type) {
                                case 'bank': folder = 'bank/'; break;
                                case 'ewallet': folder = 'ewallet/'; break;
                                case 'qris': folder = 'qris/'; break;
                            }
                            iconUrl = baseUrl + '/assets/img/' + folder + payment.icon;
                        }

                        return `
                                        <div class="payment-option" 
                                             data-payment-id="${payment.id}"
                                             data-payment-name="${escapeHtml(payment.name)}"
                                             data-payment-type="${escapeHtml(payment.type)}"
                                             data-account-number="${escapeHtml(payment.account_number || '')}"
                                             data-account-name="${escapeHtml(payment.account_name || '')}"
                                             data-icon="${iconUrl || ''}"
                                             onclick="selectPaymentOption(this)">
                                            <div class="payment-option-content">
                                                <div class="payment-icon">
                                                    ${getPaymentIconHtml(payment)}
                                                </div>
                                                <div class="payment-info">
                                                    <div class="payment-name">${escapeHtml(payment.name)}</div>
                                                    <div class="payment-details">
                                                        ${escapeHtml(payment.type)}
                                                        ${payment.account_number ? ` • ${escapeHtml(payment.account_number)}` : ''}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    `;
                    }).join('')}
                            </div>
                        </div>
                    `;
                }
            }

            container.innerHTML = html;
            updateSummary();
        }

        function getGroupIcon(groupName) {
            const groupLower = groupName.toLowerCase();

            if (groupLower.includes('bank')) return '<i class="fas fa-university"></i>';
            if (groupLower.includes('wallet') || groupLower.includes('ewallet')) return '<i class="fas fa-wallet"></i>';
            if (groupLower.includes('qris')) return '<i class="fas fa-qrcode"></i>';
            return '<i class="fas fa-credit-card"></i>';
        }

        function getPaymentIcon(type) {
            switch (type) {
                case 'bank': return '🏦';
                case 'ewallet': return '📱';
                case 'qris': return '🔳';
                default: return '💳';
            }
        }

        function getPaymentIconHtml(payment) {
            // Prioritize icon_url from database
            if (payment.icon_url) {
                return `<img src="${escapeHtml(payment.icon_url)}" 
                             alt="${escapeHtml(payment.name)}" 
                             class="w-full h-full object-contain"
                             onerror="this.parentElement.innerHTML = '${getPaymentIcon(payment.type)}'">`;
            }

            // If icon field exists, try to load it
            if (payment.icon) {
                let iconUrl = payment.icon;

                // Check if icon has full path
                if (!iconUrl.startsWith('http') && !iconUrl.startsWith('/assets/')) {
                    // Determine folder based on type
                    let folder = '';
                    switch (payment.type) {
                        case 'bank': folder = 'bank/'; break;
                        case 'ewallet': folder = 'ewallet/'; break;
                        case 'qris': folder = 'qris/'; break;
                    }
                    iconUrl = baseUrl + '/assets/img/' + folder + iconUrl;
                } else if (iconUrl.startsWith('/') && !iconUrl.startsWith('http')) {
                    // Relative path, add baseUrl
                    iconUrl = baseUrl + iconUrl;
                }

                return `<img src="${escapeHtml(iconUrl)}" 
                             alt="${escapeHtml(payment.name)}" 
                             class="w-full h-full object-contain"
                             onerror="this.parentElement.innerHTML = '${getPaymentIcon(payment.type)}'">`;
            }

            // Try to guess icon based on payment name
            const guessedIcon = guessIconFromName(payment.name, payment.type);
            if (guessedIcon) {
                const iconUrl = baseUrl + guessedIcon;
                return `<img src="${escapeHtml(iconUrl)}" 
                             alt="${escapeHtml(payment.name)}" 
                             class="w-full h-full object-contain"
                             onerror="this.parentElement.innerHTML = '${getPaymentIcon(payment.type)}'">`;
            }

            // Fallback to emoji
            return getPaymentIcon(payment.type);
        }

        function guessIconFromName(name, type) {
            const nameLower = name.toLowerCase();

            if (type === 'bank') {
                if (nameLower.includes('bca')) return '/assets/img/bank/bca.png';
                if (nameLower.includes('bri')) return '/assets/img/bank/bri.png';
                if (nameLower.includes('mandiri')) return '/assets/img/bank/mandiri.png';
                if (nameLower.includes('bni')) return '/assets/img/bank/bni.png';
                if (nameLower.includes('bsi') || nameLower.includes('syariah')) return '/assets/img/bank/bsi.png';
                if (nameLower.includes('cimb')) return '/assets/img/bank/cimb.png';
                return '/assets/img/bank/bank.png';
            }

            if (type === 'ewallet') {
                if (nameLower.includes('dana')) return '/assets/img/ewallet/dana.png';
                if (nameLower.includes('gopay')) return '/assets/img/ewallet/gopay.png';
                if (nameLower.includes('ovo')) return '/assets/img/ewallet/ovo.png';
                if (nameLower.includes('shopee')) return '/assets/img/ewallet/shopeepay.png';
                if (nameLower.includes('linkaja') || nameLower.includes('link aja')) return '/assets/img/ewallet/linkaja.png';
                return '/assets/img/ewallet/ewallet.png';
            }

            if (type === 'qris') {
                return '/assets/img/qris/qris.png';
            }

            return null;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function updateSummary() {
            if (selectedPackage) {
                document.getElementById('summaryPackage').textContent =
                    `${selectedPackage.name} (${selectedPackage.amount})`;

                const priceHTML = formatPrice(selectedPackage.priceIDR, selectedPackage.priceMYR);
                document.getElementById('summaryTotal').innerHTML = priceHTML;
            } else {
                document.getElementById('summaryPackage').textContent = '-';
                document.getElementById('summaryTotal').textContent = '-';
            }

            if (selectedPayment) {
                document.getElementById('summaryPayment').textContent = selectedPayment.name;
            } else {
                document.getElementById('summaryPayment').textContent = '-';
            }
        }

        function formatPhoneNumber(phone) {
            // Hapus semua karakter non-digit kecuali +
            let cleaned = phone.replace(/[^\d+]/g, '');

            if (currentCurrency === 'MYR') {
                // Format Malaysia: +60xxxxxxxxx
                // Jika dimulai dengan 0, ubah ke +60
                if (cleaned.startsWith('0')) {
                    return '+60' + cleaned.substring(1);
                }
                // Jika dimulai dengan 60 tapi tanpa +, tambahkan +
                else if (cleaned.startsWith('60') && !cleaned.startsWith('+')) {
                    return '+' + cleaned;
                }
                // Jika sudah +60, biarkan
                else if (cleaned.startsWith('+60')) {
                    return cleaned;
                }
                // Jika tidak ada prefix, tambahkan +60
                else {
                    return '+60' + cleaned;
                }
            } else {
                // Format Indonesia: 08xxxxxxxxx (tanpa +62)
                // Jika dimulai dengan +62, ubah ke 0
                if (cleaned.startsWith('+62')) {
                    return '0' + cleaned.substring(3);
                }
                // Jika dimulai dengan 62, ubah ke 0
                else if (cleaned.startsWith('62')) {
                    return '0' + cleaned.substring(2);
                }
                // Jika sudah 08xx, biarkan
                else if (cleaned.startsWith('08')) {
                    return cleaned;
                }
                // Jika dimulai dengan 0 lain (misal 01), biarkan
                else if (cleaned.startsWith('0')) {
                    return cleaned;
                }
                // Tambahkan 0 di depan jika hanya angka
                else if (/^\d+$/.test(cleaned)) {
                    return '0' + cleaned;
                }
            }

            return phone; // Return as-is jika tidak sesuai format
        }

        function validatePhoneNumber(phone) {
            if (currentCurrency === 'MYR') {
                // Validasi nomor Malaysia
                // Format: +60[1-9]xxxxxxxx (9-10 digit setelah +60)
                const malaysiaRegex = /^\+60[1-9][0-9]{8,9}$/;

                if (!malaysiaRegex.test(phone)) {
                    // Coba format tanpa +
                    const malaysiaRegex2 = /^60[1-9][0-9]{8,9}$/;
                    if (malaysiaRegex2.test(phone)) {
                        return '+' + phone; // Tambahkan + jika lupa
                    }
                    return false;
                }
                return phone;
            } else {
                // Validasi nomor Indonesia
                // Format: 08[1-9]xxxxxxxx (9-12 digit setelah 08)
                const indonesiaRegex = /^08[1-9][0-9]{7,10}$/;

                if (!indonesiaRegex.test(phone)) {
                    // Cek apakah format +62
                    if (phone.startsWith('+62')) {
                        const cleaned = phone.substring(3);
                        if (/^[1-9][0-9]{8,11}$/.test(cleaned)) {
                            return '0' + cleaned; // Konversi ke 0
                        }
                    }
                    // Cek apakah format 62
                    else if (phone.startsWith('62')) {
                        const cleaned = phone.substring(2);
                        if (/^[1-9][0-9]{8,11}$/.test(cleaned)) {
                            return '0' + cleaned; // Konversi ke 0
                        }
                    }
                    return false;
                }
                return phone;
            }
        }

        // Auto-format saat user mengetik
        document.getElementById('whatsapp').addEventListener('input', function (e) {
            let value = e.target.value;

            if (currentCurrency === 'MYR') {
                // Auto-format untuk Malaysia
                // Hanya izinkan angka dan +
                value = value.replace(/[^\d+]/g, '');

                // Pastikan hanya ada satu +
                if ((value.match(/\+/g) || []).length > 1) {
                    value = value.replace(/\+/g, '');
                    value = '+' + value;
                }

                e.target.value = value;
            } else {
                // Auto-format untuk Indonesia (hanya angka)
                value = value.replace(/\D/g, '');
                e.target.value = value;
            }
        });

        document.getElementById('orderForm').addEventListener('submit', function (e) {
            e.preventDefault();

            if (!selectedPackage) {
                alert('Pilih paket terlebih dahulu!');
                return;
            }

            const gameId = document.getElementById('gameId').value.trim();
            if (!gameId) {
                alert('Masukkan User ID/Akun ID!');
                return;
            }

            const whatsappInput = document.getElementById('whatsapp');
            let whatsapp = whatsappInput.value.trim();

            if (!whatsapp) {
                alert('Masukkan Nomor WhatsApp!');
                return;
            }

            // Validasi format nomor
            const validatedPhone = validatePhoneNumber(whatsapp);
            if (!validatedPhone) {
                if (currentCurrency === 'MYR') {
                    alert('Format nomor WhatsApp Malaysia salah!\n\nFormat yang benar:\n+60123456789\natau\n60123456789\n\nContoh: +60123456789\n\nPastikan:\n1. Diawali dengan +60 atau 60\n2. Diikuti 9-10 digit angka\n3. Digit pertama setelah 60 bukan 0');
                } else {
                    alert('Format nomor WhatsApp Indonesia salah!\n\nFormat yang benar:\n08521234567\natau\n08123456789\n\nContoh: 08521234567\n\nPastikan:\n1. Diawali dengan 08\n2. Diikuti 8-11 digit angka\n3. Digit ketiga bukan 0');
                }
                whatsappInput.focus();
                return;
            }

            // Format nomor untuk ditampilkan di WhatsApp message
            whatsappInput.value = validatedPhone;

            if (!selectedPayment) {
                alert('Pilih metode pembayaran!');
                return;
            }

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<svg class="animate-spin h-5 w-5 mx-auto" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

            const formData = new FormData(this);

            fetch('product-detail.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Store WhatsApp URL
                        whatsappUrl = data.whatsapp_url;

                        // Show success modal
                        document.getElementById('modalOrderCode').textContent = data.order_code;
                        document.getElementById('successModal').classList.add('active');

                        // Setup WhatsApp button - langsung buka WhatsApp
                        document.getElementById('sendWhatsAppBtn').onclick = function () {
                            window.open(whatsappUrl, '_blank');
                            // Optional: tutup modal setelah buka WhatsApp
                            setTimeout(() => {
                                document.getElementById('successModal').classList.remove('active');
                                window.location.href = 'index.php';
                            }, 1000);
                        };
                    } else {
                        alert('Error: ' + data.message);
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '💬 Chat Admin via WhatsApp';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan. Silakan coba lagi.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '💬 Chat Admin via WhatsApp';
                });
        });

        function closeModalAndRedirect() {
            document.getElementById('successModal').classList.remove('active');
            window.location.href = 'index.php';
        }

        // Close modal when clicking outside
        document.getElementById('successModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeModalAndRedirect();
            }
        });
    </script>
</body>

</html>