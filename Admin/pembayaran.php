<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// Get current admin info
$admin = getCurrentAdmin();

// Default icon mapping
$defaultIcons = [
    'bank' => [
        'BCA' => '/assets/img/bank/bca.png',
        'BRI' => '/assets/img/bank/bri.png',
        'Mandiri' => '/assets/img/bank/mandiri.png',
        'BNI' => '/assets/img/bank/bni.png',
        'BSI' => '/assets/img/bank/bsi.png',
        'SeaBank' => '/assets/img/bank/seabank.png'
    ],
    'ewallet' => [
        'DANA' => '/assets/img/ewallet/dana.png',
        'GoPay' => '/assets/img/ewallet/gopay.png',
        'OVO' => '/assets/img/ewallet/ovo.png',
        'ShopeePay' => '/assets/img/ewallet/shopeepay.png',
        'LinkAja' => '/assets/img/ewallet/linkaja.png'
    ],
    'qris' => [
        'QRIS' => '/assets/img/qris/qris.png'
    ]
];

// Function to get icon for payment method
function getPaymentIcon($name, $type, $customIcon = null) {
    global $defaultIcons;
    
    if ($customIcon) {
        return $customIcon;
    }
    
    // Check if we have default icon for this name
    if (isset($defaultIcons[$type])) {
        foreach ($defaultIcons[$type] as $key => $icon) {
            if (stripos($name, $key) !== false) {
                return $icon;
            }
        }
    }
    
    // Return generic icon based on type
    switch($type) {
        case 'bank': return '/assets/img/bank/bank.png';
        case 'ewallet': return '/assets/img/ewallet/ewallet.png';
        case 'qris': return '/assets/img/qris/qris-code.png';
        default: return '/assets/img/placeholder.jpg';
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'add':
                $name = $_POST['name'];
                $type = $_POST['type'];
                $account_name = $_POST['owner'] ?? null;
                $account_number = $_POST['number'] ?? null;
                $group = $_POST['group'] ?? null;
                $icon = $_POST['icon'] ?? null;
                $image = null;
                
                // Jika tipe qris, set group_name menjadi null
                if ($type === 'qris') {
                    $group = null;
                }
                
                // Jika icon kosong, gunakan default berdasarkan nama
                if (!$icon || $icon === '') {
                    $icon = getPaymentIcon($name, $type);
                }
                
                // Handle image upload
                if (isset($_FILES['qris']) && $_FILES['qris']['error'] === 0) {
                    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/payments/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp', 'image/svg+xml'];
                    if (!in_array($_FILES['qris']['type'], $allowed_types)) {
                        throw new Exception('Format file tidak valid. Gunakan JPG, PNG, GIF, WEBP, atau SVG.');
                    }
                    
                    if ($_FILES['qris']['size'] > 5000000) {
                        throw new Exception('Ukuran file terlalu besar (max 5MB)');
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['qris']['name'], PATHINFO_EXTENSION));
                    $file_name = 'payment_' . uniqid() . '_' . time() . '.' . $file_extension;
                    $file_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['qris']['tmp_name'], $file_path)) {
                        chmod($file_path, 0644);
                        $image = '/uploads/payments/' . $file_name;
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO payment_methods (name, type, account_name, account_number, image, icon, group_name, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
                $stmt->execute([$name, $type, $account_name, $account_number, $image, $icon, $group]);
                
                echo json_encode(['success' => true, 'message' => 'Metode pembayaran berhasil ditambahkan!']);
                exit;
                
            case 'update':
                $id = $_POST['id'];
                $name = $_POST['name'];
                $type = $_POST['type'];
                $account_name = $_POST['owner'] ?? null;
                $account_number = $_POST['number'] ?? null;
                $group = $_POST['group'] ?? null;
                $icon = $_POST['icon'] ?? null;
                
                // Jika tipe qris, set group_name menjadi null
                if ($type === 'qris') {
                    $group = null;
                }
                
                // Jika icon kosong, gunakan default berdasarkan nama
                if (!$icon || $icon === '') {
                    $icon = getPaymentIcon($name, $type);
                }
                
                // Get current data
                $stmt = $pdo->prepare("SELECT image, icon FROM payment_methods WHERE id = ?");
                $stmt->execute([$id]);
                $current = $stmt->fetch();
                $image = $current['image'];
                
                // Handle image upload
                if (isset($_FILES['qris']) && $_FILES['qris']['error'] === 0) {
                    $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/payments/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp', 'image/svg+xml'];
                    if (!in_array($_FILES['qris']['type'], $allowed_types)) {
                        throw new Exception('Format file tidak valid. Gunakan JPG, PNG, GIF, WEBP, atau SVG.');
                    }
                    
                    if ($_FILES['qris']['size'] > 5000000) {
                        throw new Exception('Ukuran file terlalu besar (max 5MB)');
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['qris']['name'], PATHINFO_EXTENSION));
                    $file_name = 'payment_' . uniqid() . '_' . time() . '.' . $file_extension;
                    $file_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['qris']['tmp_name'], $file_path)) {
                        chmod($file_path, 0644);
                        
                        // Delete old image
                        if ($current['image']) {
                            $old_file = $_SERVER['DOCUMENT_ROOT'] . $current['image'];
                            if (file_exists($old_file)) {
                                unlink($old_file);
                            }
                        }
                        
                        $image = '/uploads/payments/' . $file_name;
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE payment_methods SET name = ?, type = ?, account_name = ?, account_number = ?, image = ?, icon = ?, group_name = ? WHERE id = ?");
                $stmt->execute([$name, $type, $account_name, $account_number, $image, $icon, $group, $id]);
                
                echo json_encode(['success' => true, 'message' => 'Metode pembayaran berhasil diupdate!']);
                exit;
                
            case 'delete':
                $id = $_POST['id'];
                $force = isset($_POST['force']) && $_POST['force'] === 'true';
                
                // Cek apakah payment method ini pernah digunakan di order
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE payment_method_id = ?");
                $stmt->execute([$id]);
                $result = $stmt->fetch();
                
                if ($result['count'] > 0 && !$force) {
                    // Jika sudah pernah dipakai, JANGAN HAPUS! Soft delete aja
                    $stmt = $pdo->prepare("UPDATE payment_methods SET status = 'inactive' WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Metode pembayaran dinonaktifkan. Data tidak dihapus karena masih ada di riwayat transaksi (' . $result['count'] . ' transaksi).'
                    ]);
                } else {
                    // Force delete atau belum pernah dipakai
                    $stmt = $pdo->prepare("SELECT image FROM payment_methods WHERE id = ?");
                    $stmt->execute([$id]);
                    $payment = $stmt->fetch();
                    
                    // Jika force delete, set payment_method_id jadi NULL di orders
                    if ($force && $result['count'] > 0) {
                        $stmt = $pdo->prepare("UPDATE orders SET payment_method_id = NULL WHERE payment_method_id = ?");
                        $stmt->execute([$id]);
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    // Delete image file
                    if ($payment['image']) {
                        $file_path = $_SERVER['DOCUMENT_ROOT'] . $payment['image'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                    
                    $message = $force ? 
                        'Metode pembayaran berhasil dihapus PERMANENT! (' . $result['count'] . ' order direset)' :
                        'Metode pembayaran berhasil dihapus permanent!';
                    
                    echo json_encode(['success' => true, 'message' => $message]);
                }
                exit;
                
            case 'get_groups':
                // Get unique groups for dropdown
                $stmt = $pdo->prepare("SELECT DISTINCT group_name FROM payment_methods WHERE group_name IS NOT NULL AND group_name != '' AND status = 'active' ORDER BY group_name");
                $stmt->execute();
                $groups = $stmt->fetchAll(PDO::FETCH_COLUMN);
                echo json_encode(['success' => true, 'groups' => $groups]);
                exit;
                
            case 'get_icons':
                // Get list of available icons
                $icons = [
                    'bank' => [
                        ['name' => 'BCA', 'icon' => '/assets/img/bank/bca.png'],
                        ['name' => 'BRI', 'icon' => '/assets/img/bank/bri.png'],
                        ['name' => 'Mandiri', 'icon' => '/assets/img/bank/mandiri.png'],
                        ['name' => 'BNI', 'icon' => '/assets/img/bank/bni.png'],
                        ['name' => 'BSI', 'icon' => '/assets/img/bank/bsi.png'],
                        ['name' => 'SeaBank', 'icon' => '/assets/img/bank/seabank.png'],
                        ['name' => 'Bank Lain', 'icon' => '/assets/img/bank/bank.png']
                    ],
                    'ewallet' => [
                        ['name' => 'DANA', 'icon' => '/assets/img/ewallet/dana.png'],
                        ['name' => 'GoPay', 'icon' => '/assets/img/ewallet/gopay.png'],
                        ['name' => 'OVO', 'icon' => '/assets/img/ewallet/ovo.png'],
                        ['name' => 'ShopeePay', 'icon' => '/assets/img/ewallet/shopeepay.png'],
                        ['name' => 'LinkAja', 'icon' => '/assets/img/ewallet/linkaja.png'],
                        ['name' => 'E-Wallet Lain', 'icon' => '/assets/img/ewallet/ewallet.png']
                    ],
                    'qris' => [
                        ['name' => 'QRIS', 'icon' => '/assets/img/qris/qris.png'],
                        ['name' => 'QRIS Custom', 'icon' => '/assets/img/qris/qris-code.png']
                    ]
                ];
                
                echo json_encode(['success' => true, 'icons' => $icons]);
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Fetch all payment methods
try {
    // Cek apakah kolom icon sudah ada
    $check_column = $pdo->query("SHOW COLUMNS FROM payment_methods LIKE 'icon'");
    
    if ($check_column->rowCount() == 0) {
        // Kolom belum ada, tambahkan dengan ALTER TABLE
        $pdo->exec("ALTER TABLE payment_methods ADD COLUMN icon VARCHAR(255) DEFAULT NULL AFTER image");
    }
    
    $stmt = $pdo->query("SELECT 
        pm.*,
        COUNT(o.id) as usage_count
        FROM payment_methods pm
        LEFT JOIN orders o ON pm.id = o.payment_method_id
        GROUP BY pm.id
        ORDER BY 
            CASE 
                WHEN pm.group_name IS NULL OR pm.group_name = '' THEN 1
                ELSE 0 
            END,
            pm.group_name,
            pm.type,
            pm.name
    ");
    $paymentMethods = $stmt->fetchAll();
    
    // Group payment methods by group name
    $groupedPayments = [];
    foreach ($paymentMethods as $payment) {
        $group = $payment['group_name'] ?: 'Lainnya';
        if (!isset($groupedPayments[$group])) {
            $groupedPayments[$group] = [];
        }
        $groupedPayments[$group][] = $payment;
    }
    
} catch (PDOException $e) {
    $paymentMethods = [];
    $groupedPayments = [];
    error_log($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vision9 Store - Metode Pembayaran</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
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
        
        .sidebar {
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .nav-item {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-item:hover {
            background: rgba(244, 63, 94, 0.1);
            border-left: 3px solid #f43f5e;
        }

        .nav-item.active {
            background: linear-gradient(90deg, rgba(244, 63, 94, 0.15) 0%, transparent 100%);
            border-left: 3px solid #f43f5e;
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

        .stat-card.inactive {
            opacity: 0.6;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .group-card {
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(244, 63, 94, 0.3);
            backdrop-filter: blur(10px);
        }

        .main-content {
            background: #0f172a;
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

        .image-preview {
            width: 100%;
            height: 200px;
            object-fit: contain;
            border-radius: 12px;
            background: white;
        }
        
        .group-badge {
            background: linear-gradient(90deg, rgba(244, 63, 94, 0.1) 0%, rgba(244, 63, 94, 0.05) 100%);
            border: 1px solid rgba(244, 63, 94, 0.2);
        }
        
        .type-badge {
            background: rgba(96, 165, 250, 0.1);
            border: 1px solid rgba(96, 165, 250, 0.2);
        }
        
        .no-data-card {
            background: rgba(30, 41, 59, 0.5);
            border: 2px dashed rgba(244, 63, 94, 0.3);
        }
        
        .icon-option {
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .icon-option:hover {
            transform: scale(1.05);
            border-color: rgba(244, 63, 94, 0.5);
        }
        
        .icon-option.selected {
            border-color: #f43f5e;
            transform: scale(1.05);
            box-shadow: 0 0 20px rgba(244, 63, 94, 0.3);
        }
        
        .payment-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: contain;
            background: white;
            padding: 4px;
        }
        
        .logo-placeholder {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f43f5e, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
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
                    <h2 class="text-white text-2xl font-bold">Metode Pembayaran</h2>
                    <p class="text-gray-400 text-sm">Kelola QRIS, rekening bank, dan e-wallet</p>
                </div>
                <div class="flex space-x-3">
                    <button onclick="openPaymentModal()" class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-6 py-3 rounded-xl font-semibold transition-all shadow-lg">
                        <i class="fas fa-plus mr-2"></i> Tambah Metode
                    </button>
                </div>
            </div>
        </header>

        <div class="p-6">
            <div id="paymentsContainer">
                <!-- Grouped payments will be loaded here -->
            </div>
        </div>
    </main>

    <!-- Modal Add/Edit Payment -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-xl font-bold" id="modalTitle">Tambah Metode Pembayaran</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <form id="paymentForm" class="space-y-4" enctype="multipart/form-data">
                    <input type="hidden" id="paymentId" name="id">
                    <input type="hidden" id="formAction" name="action" value="add">
                    <input type="hidden" id="paymentIcon" name="icon" value="">
                    
                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Nama Metode <span class="text-red-500">*</span></label>
                        <input type="text" id="paymentName" name="name" placeholder="Contoh: DANA, BCA, Mandiri" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" required>
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Tipe <span class="text-red-500">*</span></label>
                        <select id="paymentType" name="type" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" required onchange="toggleGroupField();loadIcons()">
                            <option value="">Pilih Tipe</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="ewallet">E-Wallet</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    
                    <!-- Icon Selection -->
                    <div id="iconContainer" class="hidden">
                        <label class="text-gray-400 text-sm mb-2 block">Pilih Logo <span class="text-gray-500">(Opsional)</span></label>
                        <div id="iconGrid" class="grid grid-cols-4 gap-3 mb-3 max-h-60 overflow-y-auto p-2">
                            <!-- Icons will be loaded here -->
                        </div>
                        <p class="text-gray-500 text-xs">*Kosongkan untuk menggunakan logo default berdasarkan nama</p>
                    </div>
                    
                    <div id="groupContainer">
                        <label class="text-gray-400 text-sm mb-2 block">Grup/Kelompok <span class="text-gray-500">(Opsional)</span></label>
                        <div class="flex space-x-2 mb-2">
                            <input type="text" id="paymentGroup" name="group" placeholder="Contoh: Bank, E-Wallet, QRIS" class="flex-1 bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none">
                            <button type="button" onclick="getExistingGroups()" class="bg-slate-600 hover:bg-slate-500 text-white px-4 py-3 rounded-lg">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                        <div id="groupSuggestions" class="hidden space-y-1 max-h-32 overflow-y-auto p-2 bg-slate-800 rounded-lg"></div>
                        <p class="text-gray-500 text-xs mt-2">*Untuk mengelompokkan: BCA, BRI → grup "Bank" | GoPay, OVO → grup "E-Wallet" | QRIS tidak memerlukan grup</p>
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Nomor Rekening/HP <span class="text-gray-500">(Opsional)</span></label>
                        <input type="text" id="paymentNumber" name="number" placeholder="Contoh: 1234567890 (kosongkan jika tidak ada)" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Atas Nama <span class="text-gray-500">(Opsional)</span></label>
                        <input type="text" id="paymentOwner" name="owner" placeholder="Contoh: Vision9 Store (kosongkan jika tidak ada)" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none">
                    </div>

                    <div id="qrisContainer">
                        <label class="text-gray-400 text-sm mb-2 block">Upload QRIS (Opsional)</label>
                        <input type="file" id="paymentQris" name="qris" accept="image/*" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-orange-500 file:text-white file:cursor-pointer hover:file:bg-orange-600">
                        <p class="text-gray-500 text-xs mt-2">*Upload gambar QRIS jika tipe pembayaran adalah QRIS atau E-Wallet (max 5MB)</p>
                    </div>

                    <div id="imagePreviewContainer" class="hidden">
                        <label class="text-gray-400 text-sm mb-2 block">Preview QRIS</label>
                        <img id="imagePreview" class="image-preview border border-slate-700">
                    </div>

                    <div class="flex space-x-3 pt-4">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-6 py-3 rounded-lg font-semibold transition-all">
                            <i class="fas fa-save mr-2"></i> Simpan
                        </button>
                        <button type="button" onclick="closeModal()" class="px-6 py-3 bg-slate-700 hover:bg-slate-600 text-white rounded-lg transition-all">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Load payment methods from PHP
        let groupedPayments = <?php echo json_encode($groupedPayments); ?>;
        let editingId = null;
        let existingGroups = [];

        // Function to display payment icon
        function displayPaymentIcon(payment) {
            if (payment.icon) {
                return `<img src="${payment.icon}" alt="${payment.name}" class="payment-icon" onerror="this.src='/assets/img/placeholder.jpg'">`;
            } else {
                // Generate icon based on type
                let iconClass = 'fa-credit-card';
                let gradient = 'from-orange-500 to-amber-600';
                
                switch(payment.type) {
                    case 'bank':
                        iconClass = 'fa-university';
                        gradient = 'from-blue-500 to-cyan-500';
                        break;
                    case 'ewallet':
                        iconClass = 'fa-wallet';
                        gradient = 'from-emerald-500 to-green-500';
                        break;
                    case 'qris':
                        iconClass = 'fa-qrcode';
                        gradient = 'from-violet-500 to-purple-600';
                        break;
                }
                
                return `<div class="logo-placeholder bg-gradient-to-br ${gradient}">
                    <i class="fas ${iconClass}"></i>
                </div>`;
            }
        }

        // Toggle group field based on payment type
        function toggleGroupField() {
            const type = document.getElementById('paymentType').value;
            const groupContainer = document.getElementById('groupContainer');
            const groupInput = document.getElementById('paymentGroup');
            
            if (type === 'qris') {
                groupContainer.classList.add('hidden');
                groupInput.value = ''; // Clear group input for QRIS
            } else {
                groupContainer.classList.remove('hidden');
            }
        }

        // Get existing groups for suggestions
        function getExistingGroups() {
            const formData = new FormData();
            formData.append('action', 'get_groups');

            fetch('pembayaran.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    existingGroups = data.groups;
                    showGroupSuggestions();
                }
            })
            .catch(error => {
                console.error('Error loading groups:', error);
            });
        }

        // Show group suggestions
        function showGroupSuggestions() {
            const suggestionsDiv = document.getElementById('groupSuggestions');
            suggestionsDiv.innerHTML = '';
            
            if (existingGroups.length === 0) {
                suggestionsDiv.innerHTML = '<p class="text-gray-500 text-sm p-2">Belum ada grup</p>';
            } else {
                existingGroups.forEach(group => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left bg-slate-700 hover:bg-slate-600 text-gray-300 hover:text-white px-3 py-2 rounded text-sm transition-all';
                    btn.textContent = group;
                    btn.onclick = () => {
                        document.getElementById('paymentGroup').value = group;
                        suggestionsDiv.classList.add('hidden');
                    };
                    suggestionsDiv.appendChild(btn);
                });
            }
            
            suggestionsDiv.classList.remove('hidden');
        }

        // Load icons based on type
        function loadIcons() {
            const type = document.getElementById('paymentType').value;
            const iconContainer = document.getElementById('iconContainer');
            const iconGrid = document.getElementById('iconGrid');
            
            if (!type) {
                iconContainer.classList.add('hidden');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'get_icons');

            fetch('pembayaran.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.icons[type]) {
                    iconGrid.innerHTML = '';
                    
                    // Add default "no icon" option
                    const noIconBtn = document.createElement('button');
                    noIconBtn.type = 'button';
                    noIconBtn.className = 'icon-option p-3 bg-slate-800 rounded-lg flex flex-col items-center justify-center';
                    noIconBtn.onclick = () => selectIcon('');
                    noIconBtn.innerHTML = `
                        <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-amber-600 rounded-lg flex items-center justify-center mb-2">
                            <i class="fas fa-credit-card text-white text-xl"></i>
                        </div>
                        <span class="text-gray-400 text-xs text-center">Default</span>
                    `;
                    iconGrid.appendChild(noIconBtn);
                    
                    // Add available icons
                    data.icons[type].forEach(icon => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'icon-option p-3 bg-slate-800 rounded-lg flex flex-col items-center justify-center';
                        btn.onclick = () => selectIcon(icon.icon);
                        btn.innerHTML = `
                            <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center mb-2 overflow-hidden p-1">
                                <img src="${icon.icon}" alt="${icon.name}" class="w-10 h-10 object-contain" 
                                     onerror="this.src='/assets/img/placeholder.jpg'">
                            </div>
                            <span class="text-gray-400 text-xs text-center">${icon.name}</span>
                        `;
                        iconGrid.appendChild(btn);
                    });
                    
                    iconContainer.classList.remove('hidden');
                } else {
                    iconContainer.classList.add('hidden');
                }
            })
            .catch(error => {
                console.error('Error loading icons:', error);
                iconContainer.classList.add('hidden');
            });
        }

        // Select icon
        function selectIcon(iconPath) {
            const iconInput = document.getElementById('paymentIcon');
            const iconOptions = document.querySelectorAll('.icon-option');
            
            // Remove selected class from all
            iconOptions.forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked
            event.currentTarget.classList.add('selected');
            
            // Set value
            iconInput.value = iconPath;
        }

        // Load payments to display
        function loadPayments() {
            const container = document.getElementById('paymentsContainer');
            
            if (Object.keys(groupedPayments).length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12 no-data-card rounded-2xl p-8">
                        <div class="w-20 h-20 bg-gradient-to-br from-orange-500 to-amber-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-credit-card text-white text-3xl"></i>
                        </div>
                        <h3 class="text-white text-xl font-bold mb-2">Belum ada metode pembayaran</h3>
                        <p class="text-gray-400 mb-6">Tambahkan metode pembayaran untuk memulai</p>
                        <button onclick="openPaymentModal()" class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-6 py-3 rounded-lg font-semibold transition-all shadow-lg">
                            <i class="fas fa-plus mr-2"></i> Tambah Metode
                        </button>
                    </div>
                `;
                return;
            }
            
            let html = '';
            
            Object.keys(groupedPayments).forEach(group => {
                const payments = groupedPayments[group];
                const isUngrouped = group === 'Lainnya';
                
                html += `
                    <div class="mb-8">
                        ${!isUngrouped ? `
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-3">
                                    <div class="group-badge px-4 py-2 rounded-lg">
                                        <h3 class="text-white font-bold text-lg">
                                            <i class="fas fa-folder mr-2 text-orange-400"></i>
                                            ${group}
                                        </h3>
                                    </div>
                                    <span class="text-gray-400 text-sm">
                                        ${payments.length} metode
                                    </span>
                                </div>
                            </div>
                        ` : `
                            <h3 class="text-white font-bold text-lg mb-4">
                                <i class="fas fa-asterisk mr-2 text-gray-400"></i>
                                ${group}
                            </h3>
                        `}
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
                            ${payments.map(p => {
                                const typeConfig = {
                                    bank: { 
                                        class: 'bg-blue-500 bg-opacity-10 text-blue-400', 
                                        icon: 'fa-university', 
                                        text: 'Bank Transfer',
                                        gradient: 'from-blue-500 to-cyan-500'
                                    },
                                    ewallet: { 
                                        class: 'bg-emerald-500 bg-opacity-10 text-emerald-400', 
                                        icon: 'fa-wallet', 
                                        text: 'E-Wallet',
                                        gradient: 'from-emerald-500 to-green-500'
                                    },
                                    qris: { 
                                        class: 'bg-violet-500 bg-opacity-10 text-violet-400', 
                                        icon: 'fa-qrcode', 
                                        text: 'QRIS',
                                        gradient: 'from-violet-500 to-purple-600'
                                    }
                                };
                                const config = typeConfig[p.type] || typeConfig.bank;
                                const isInactive = p.status === 'inactive';
                                
                                // Check if account info exists
                                const hasAccountNumber = p.account_number && p.account_number.trim() !== '';
                                const hasAccountName = p.account_name && p.account_name.trim() !== '';

                                return `
                                    <div class="stat-card rounded-2xl p-6 ${isInactive ? 'inactive' : ''}">
                                        ${isInactive ? `
                                            <div class="mb-3 bg-red-500 bg-opacity-20 border border-red-500 text-red-400 px-3 py-2 rounded-lg text-xs font-semibold">
                                                <i class="fas fa-ban mr-1"></i> Nonaktif
                                            </div>
                                        ` : ''}
                                        
                                        <div class="flex items-center justify-between mb-4">
                                            <div class="flex items-center space-x-3">
                                                <div>
                                                    ${p.icon ? `
                                                        <img src="${p.icon}" alt="${p.name}" class="payment-icon">
                                                    ` : `
                                                        <div class="logo-placeholder bg-gradient-to-br ${config.gradient}">
                                                            <i class="fas ${config.icon}"></i>
                                                        </div>
                                                    `}
                                                </div>
                                                <div>
                                                    <h4 class="text-white font-bold text-lg">${p.name}</h4>
                                                    <div class="flex items-center space-x-2 mt-1">
                                                        <span class="px-2 py-1 rounded-lg text-xs font-semibold ${config.class}">
                                                            ${config.text}
                                                        </span>
                                                        ${!isUngrouped && p.group_name ? `
                                                            <span class="type-badge px-2 py-1 rounded-lg text-xs text-gray-400">
                                                                ${p.group_name}
                                                            </span>
                                                        ` : ''}
                                                    </div>
                                                </div>
                                            </div>
                                            ${p.usage_count > 0 ? `
                                                <span class="bg-blue-500 bg-opacity-20 text-blue-400 text-xs px-2 py-1 rounded-lg" title="${p.usage_count} transaksi">
                                                    <i class="fas fa-receipt mr-1"></i> ${p.usage_count}
                                                </span>
                                            ` : ''}
                                        </div>
                                        
                                        ${p.image ? `
                                            <div class="mb-4 bg-white rounded-lg p-3">
                                                <img src="${p.image}" class="w-full h-48 object-contain rounded-lg" 
                                                     onerror="this.src='/assets/img/placeholder.jpg'">
                                            </div>
                                        ` : ''}
                                        
                                        <div class="space-y-3 mb-4">
                                            ${hasAccountNumber ? `
                                                <div class="bg-slate-800 bg-opacity-50 p-3 rounded-lg">
                                                    <p class="text-gray-400 text-xs mb-1">Nomor Rekening/HP</p>
                                                    <p class="text-white font-mono font-semibold text-lg">${p.account_number}</p>
                                                </div>
                                            ` : ''}
                                            ${hasAccountName ? `
                                                <div class="bg-slate-800 bg-opacity-50 p-3 rounded-lg">
                                                    <p class="text-gray-400 text-xs mb-1">Atas Nama</p>
                                                    <p class="text-white font-semibold">${p.account_name}</p>
                                                </div>
                                            ` : ''}
                                            
                                            ${!hasAccountNumber && !hasAccountName ? `
                                                <div class="bg-slate-800 bg-opacity-50 p-3 rounded-lg">
                                                    <p class="text-gray-400 text-xs mb-1">Informasi</p>
                                                    <p class="text-orange-400 font-semibold">Hanya nama metode</p>
                                                </div>
                                            ` : ''}
                                        </div>
                                        
                                        <div class="flex space-x-2">
                                            <button onclick="editPayment(${p.id})" class="flex-1 bg-slate-700 hover:bg-slate-600 text-gray-300 hover:text-white px-4 py-2 rounded-lg transition-all font-semibold">
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </button>
                                            <button onclick="deletePayment(${p.id}, ${p.usage_count || 0})" class="bg-red-500 bg-opacity-20 hover:bg-opacity-30 text-red-400 hover:text-red-300 px-4 py-2 rounded-lg transition-all">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                `;
                            }).join('')}
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }

        // Open Modal
        function openPaymentModal() {
            editingId = null;
            document.getElementById('modalTitle').textContent = 'Tambah Metode Pembayaran';
            document.getElementById('paymentForm').reset();
            document.getElementById('formAction').value = 'add';
            document.getElementById('paymentIcon').value = '';
            document.getElementById('imagePreviewContainer').classList.add('hidden');
            document.getElementById('paymentModal').classList.add('active');
            toggleGroupField();
            // Load icons for default type
            loadIcons();
            // Hide suggestions if visible
            document.getElementById('groupSuggestions').classList.add('hidden');
            
            // Clear selected icons
            const iconOptions = document.querySelectorAll('.icon-option');
            iconOptions.forEach(option => {
                option.classList.remove('selected');
            });
        }

        // Edit Payment
        function editPayment(id) {
            let payment = null;
            
            // Search for payment in all groups
            for (const group in groupedPayments) {
                const found = groupedPayments[group].find(p => p.id == id);
                if (found) {
                    payment = found;
                    break;
                }
            }
            
            if (!payment) {
                showNotification('Data payment method tidak ditemukan!', 'error');
                return;
            }

            editingId = id;
            document.getElementById('modalTitle').textContent = 'Edit Metode Pembayaran';
            document.getElementById('paymentId').value = payment.id;
            document.getElementById('formAction').value = 'update';
            document.getElementById('paymentName').value = payment.name;
            document.getElementById('paymentType').value = payment.type;
            document.getElementById('paymentNumber').value = payment.account_number || '';
            document.getElementById('paymentOwner').value = payment.account_name || '';
            document.getElementById('paymentGroup').value = payment.group_name || '';
            document.getElementById('paymentIcon').value = payment.icon || '';

            // Show existing image if available
            if (payment.image) {
                document.getElementById('imagePreview').src = payment.image;
                document.getElementById('imagePreviewContainer').classList.remove('hidden');
            } else {
                document.getElementById('imagePreviewContainer').classList.add('hidden');
            }

            toggleGroupField();
            // Load icons for this type
            loadIcons();
            
            // Set selected icon after loading
            setTimeout(() => {
                if (payment.icon) {
                    const iconOptions = document.querySelectorAll('.icon-option');
                    iconOptions.forEach(option => {
                        const img = option.querySelector('img');
                        if (img && img.src.includes(payment.icon.split('/').pop())) {
                            option.classList.add('selected');
                        }
                    });
                }
            }, 500);
            
            document.getElementById('paymentModal').classList.add('active');
            // Hide suggestions if visible
            document.getElementById('groupSuggestions').classList.add('hidden');
        }

        // Delete Payment
        function deletePayment(id, usageCount) {
            const message = usageCount > 0 
                ? `Metode pembayaran ini sudah digunakan di ${usageCount} transaksi.\n\nTidak bisa dihapus permanent, hanya bisa dinonaktifkan.\n\nLanjutkan nonaktifkan?`
                : 'Apakah Anda yakin ingin menghapus metode pembayaran ini?\n\nData akan dihapus permanent.';
            
            if (confirm(message)) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);

                fetch('pembayaran.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    showNotification('Terjadi kesalahan: ' + error, 'error');
                });
            }
        }

        // Close Modal
        function closeModal() {
            document.getElementById('paymentModal').classList.remove('active');
            editingId = null;
            // Hide suggestions if visible
            document.getElementById('groupSuggestions').classList.add('hidden');
        }

        // Preview Image
        document.getElementById('paymentQris').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 5000000) {
                    showNotification('Ukuran file terlalu besar (max 5MB)', 'error');
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').src = e.target.result;
                    document.getElementById('imagePreviewContainer').classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            }
        });

        // Submit Form
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const name = document.getElementById('paymentName').value.trim();
            const type = document.getElementById('paymentType').value;
            
            // Validasi wajib
            if (!name) {
                showNotification('Nama metode pembayaran wajib diisi!', 'error');
                return;
            }
            
            if (!type) {
                showNotification('Tipe pembayaran wajib dipilih!', 'error');
                return;
            }

            const formData = new FormData(this);

            fetch('pembayaran.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                showNotification('Terjadi kesalahan: ' + error, 'error');
            });
        });

        // Show Notification
        function showNotification(message, type = 'success') {
            const bgColor = type === 'success' ? 'from-emerald-500 to-green-500' : 'from-red-500 to-rose-500';
            const notification = document.createElement('div');
            notification.className = `fixed top-6 right-6 bg-gradient-to-r ${bgColor} text-white px-6 py-4 rounded-xl shadow-lg z-[9999] max-w-md`;
            notification.innerHTML = `
                <div class="flex items-start space-x-3">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} text-xl mt-0.5"></i>
                    <span class="font-semibold text-sm">${message}</span>
                </div>
            `;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.remove();
            }, 4000);
        }

        // Initialize
        loadPayments();
    </script>

</body>
</html>
