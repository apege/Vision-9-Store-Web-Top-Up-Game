<?php
// admin/transaksi.php v2
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// Get current admin info
$admin = getCurrentAdmin();

// ================ HANDLE AJAX REQUESTS ================
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    $action = $_GET['action'] ?? '';
    $currency = $_GET['currency'] ?? '';
    $type = $_GET['type'] ?? ''; // 'real' atau 'manual'
    
    // Get all transactions
    if ($action === 'get_all') {
        try {
            $query = "
                SELECT 
                    o.*,
                    CASE 
                        WHEN o.user_id IS NULL THEN 
                            CASE 
                                WHEN o.customer_name IS NOT NULL AND o.customer_name != '' THEN o.customer_name
                                ELSE 'Customer'
                            END
                        ELSE COALESCE(u.name, 'Customer')
                    END as display_customer_name,
                    CASE 
                        WHEN o.user_id IS NULL THEN 
                            COALESCE(o.customer_email, '')
                        ELSE COALESCE(u.email, '')
                    END as display_customer_email,
                    CASE 
                        WHEN o.user_id IS NULL THEN 
                            COALESCE(o.customer_phone, '')
                        ELSE COALESCE(u.phone, '')
                    END as display_customer_phone,
                    p.name as product_name,
                    p.description as product_description,
                    pm.name as payment_method,
                    pp.image as payment_proof,
                    pkg.name as package_name,
                    pkg.amount as package_amount,
                    pkg.description as package_description,
                    pkg.status as package_status,
                    CASE 
                        WHEN o.user_id IS NULL THEN 'manual'
                        ELSE 'real'
                    END as transaction_type
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN products p ON o.product_id = p.id
                LEFT JOIN payment_methods pm ON o.payment_method_id = pm.id
                LEFT JOIN payment_proofs pp ON o.id = pp.order_id
                LEFT JOIN packages pkg ON o.package_id = pkg.id
                WHERE 1=1
            ";
            
            if ($currency) {
                $query .= " AND o.currency = :currency ";
            }
            
            if ($type) {
                if ($type === 'real') {
                    $query .= " AND o.user_id IS NOT NULL ";
                } elseif ($type === 'manual') {
                    $query .= " AND o.user_id IS NULL ";
                }
            }
            
            $query .= " ORDER BY o.created_at DESC";
            
            $stmt = $pdo->prepare($query);
            
            $params = [];
            if ($currency) {
                $params[':currency'] = $currency;
            }
            
            $stmt->execute($params);
            
            $transactions = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $transactions
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => 'Gagal memuat data transaksi: ' . $e->getMessage()
            ]);
        }
        exit;
    }
    
    // Get single transaction
    if ($action === 'get_detail' && isset($_GET['id'])) {
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    o.*,
                    CASE 
                        WHEN o.user_id IS NULL THEN 
                            CASE 
                                WHEN o.customer_name IS NOT NULL AND o.customer_name != '' THEN o.customer_name
                                ELSE 'Customer'
                            END
                        ELSE COALESCE(u.name, 'Customer')
                    END as display_customer_name,
                    CASE 
                        WHEN o.user_id IS NULL THEN 
                            COALESCE(o.customer_email, '')
                        ELSE COALESCE(u.email, '')
                    END as display_customer_email,
                    CASE 
                        WHEN o.user_id IS NULL THEN 
                            COALESCE(o.customer_phone, '')
                        ELSE COALESCE(u.phone, '')
                    END as display_customer_phone,
                    p.name as product_name,
                    p.description as product_description,
                    pm.name as payment_method,
                    pm.image as payment_logo,
                    pp.image as payment_proof,
                    pp.note as payment_note,
                    pp.uploaded_at as payment_uploaded_at,
                    pkg.name as package_name,
                    pkg.amount as package_amount,
                    pkg.description as package_description,
                    pkg.status as package_status,
                    CASE 
                        WHEN o.user_id IS NULL THEN 'manual'
                        ELSE 'real'
                    END as transaction_type
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                LEFT JOIN products p ON o.product_id = p.id
                LEFT JOIN payment_methods pm ON o.payment_method_id = pm.id
                LEFT JOIN payment_proofs pp ON o.id = pp.order_id
                LEFT JOIN packages pkg ON o.package_id = pkg.id
                WHERE o.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $transaction = $stmt->fetch();
            
            if ($transaction) {
                echo json_encode([
                    'success' => true,
                    'data' => $transaction
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Transaksi tidak ditemukan'
                ]);
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => 'Gagal memuat detail transaksi: ' . $e->getMessage()
            ]);
        }
        exit;
    }
}

// ================ HANDLE POST REQUESTS ================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        
        // === CREATE MANUAL TRANSACTION ===
        if ($action === 'create_manual') {
            // Validate required fields
            $required = ['game_id', 'currency', 'status'];
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Field $field tidak boleh kosong");
                }
            }
            
            // Generate unique order code
            $order_code = 'ORD-' . strtoupper(uniqid());
            
            $product_id = $_POST['product_id'] ?? 0;
            $package_id = $_POST['package_id'] ?? 0;
            $price = $_POST['price'] ?? 0;
            $currency = $_POST['currency'] ?? 'IDR';
            $game_input_type = $_POST['game_input_type_selected'] ?? 'dropdown';
            
            // Prepare admin notes
            $adminNotes = 'Transaksi dibuat manual oleh admin: ' . $admin['name'];
            
            // Handle game input type
            if ($game_input_type === 'manual') {
                $game_name_manual = $_POST['game_name_manual'] ?? '';
                $diamond_amount_manual = $_POST['diamond_amount_manual'] ?? '';
                
                if ($game_name_manual && $diamond_amount_manual) {
                    $adminNotes .= " | Game Manual: $game_name_manual - $diamond_amount_manual";
                }
                
                // If no product selected, use first product
                if (!$product_id) {
                    $stmt = $pdo->prepare("SELECT id FROM products WHERE status = 'active' ORDER BY id LIMIT 1");
                    $stmt->execute();
                    $firstProduct = $stmt->fetch();
                    $product_id = $firstProduct['id'] ?? 0;
                }
                
                // Set package_id to 0 for manual game
                $package_id = 0;
                
            } else {
                // Dropdown mode - check package availability
                if ($package_id > 0) {
                    $stmt = $pdo->prepare("SELECT status FROM packages WHERE id = ?");
                    $stmt->execute([$package_id]);
                    $package = $stmt->fetch();
                    
                    if ($package) {
                        // Cek status paket
                        if ($package['status'] === 'unavailable') {
                            // Tanya admin apakah tetap lanjut
                            if (!isset($_POST['force_create']) || $_POST['force_create'] !== '1') {
                                echo json_encode([
                                    'success' => false,
                                    'message' => 'Paket ini sedang tidak tersedia (unavailable).',
                                    'require_confirm' => true,
                                    'package_info' => [
                                        'id' => $package_id,
                                        'status' => 'unavailable'
                                    ]
                                ]);
                                exit;
                            } else {
                                $adminNotes .= ' (PAKET UNAVAILABLE - dibuat dengan paksa)';
                            }
                        }
                        
                        // Get package info for price calculation
                        $stmt = $pdo->prepare("
                            SELECT pkg.id, pkg.name, pkg.amount, pkg.description, pkg.status, 
                                   pkg.price, pkg.price_myr
                            FROM packages pkg
                            WHERE pkg.id = ?
                        ");
                        $stmt->execute([$package_id]);
                        $package = $stmt->fetch();
                        
                        if ($package) {
                            // Calculate price based on currency
                            if ($currency === 'MYR') {
                                $price = $package['price_myr'] ? floatval($package['price_myr']) : floatval($package['price']);
                            } else {
                                $price = intval($package['price']);
                            }
                        }
                    }
                }
            }
            
            // Add failed reason to admin notes if status is failed
            if ($_POST['status'] === 'failed') {
                $failed_reason = $_POST['failed_reason'] ?? '';
                if ($failed_reason) {
                    $adminNotes .= " | Transaksi failed: $failed_reason";
                }
            }
            
            // Insert into orders table
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    order_code, 
                    user_id, 
                    customer_name,
                    customer_email,
                    customer_phone,
                    product_id, 
                    package_id,
                    payment_method_id, 
                    price, 
                    currency, 
                    game_id, 
                    server_id, 
                    status,
                    admin_notes,
                    created_at, 
                    updated_at
                ) VALUES (
                    :order_code, 
                    :user_id, 
                    :customer_name,
                    :customer_email,
                    :customer_phone,
                    :product_id, 
                    :package_id,
                    :payment_method_id,
                    :price, 
                    :currency, 
                    :game_id, 
                    :server_id, 
                    :status,
                    :admin_notes, 
                    NOW(), 
                    NOW()
                )
            ");
            
            $params = [
                ':order_code' => $order_code,
                ':user_id' => NULL,
                ':customer_name' => $_POST['customer_name'] ?? NULL,
                ':customer_email' => $_POST['customer_email'] ?? NULL,
                ':customer_phone' => $_POST['customer_phone'] ?? NULL,
                ':product_id' => $product_id,
                ':package_id' => $package_id > 0 ? $package_id : NULL,
                ':payment_method_id' => NULL, // Payment method optional for manual transactions
                ':price' => $price,
                ':currency' => $currency,
                ':game_id' => $_POST['game_id'],
                ':server_id' => $_POST['server_id'] ?? NULL,
                ':status' => $_POST['status'],
                ':admin_notes' => $adminNotes
            ];
                
            $stmt->execute($params);
            $order_id = $pdo->lastInsertId();
            
            // Get package info for response
            $package_info = null;
            if ($package_id > 0) {
                $stmt = $pdo->prepare("
                    SELECT name, amount, description, status 
                    FROM packages 
                    WHERE id = ?
                ");
                $stmt->execute([$package_id]);
                $package_info = $stmt->fetch();
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Transaksi berhasil dibuat!',
                'order_code' => $order_code,
                'order_id' => $order_id,
                'price' => $price,
                'currency' => $currency,
                'package_info' => $package_info
            ]);
            
            exit;
        }
        
        // === GET PRODUCTS ===
        if ($action === 'get_products_manual') {
            $currency = $_POST['currency'] ?? 'IDR';
            
            $stmt = $pdo->prepare("
                SELECT id, name 
                FROM products 
                WHERE status = 'active'
                ORDER BY name
            ");
            $stmt->execute();
            $products = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $products
            ]);
            exit;
        }
        
        // === GET PACKAGES FOR PRODUCT ===
        if ($action === 'get_packages') {
            $product_id = $_POST['product_id'] ?? 0;
            $currency = $_POST['currency'] ?? 'IDR';
            
            $stmt = $pdo->prepare("
                SELECT id, name, amount, price, price_myr, description, status 
                FROM packages 
                WHERE product_id = ?
                ORDER BY price
            ");
            $stmt->execute([$product_id]);
            $packages = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $packages,
                'currency' => $currency
            ]);
            exit;
        }
        
        // === GET PAYMENT METHODS ===
        if ($action === 'get_payment_methods') {
            $stmt = $pdo->prepare("
                SELECT id, name, type 
                FROM payment_methods 
                WHERE status = 'active' 
                ORDER BY name
            ");
            $stmt->execute();
            $methods = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $methods
            ]);
            exit;
        }
        
        // === ACTION: CONFIRM PAYMENT ===
        if ($action === 'confirm') {
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID transaksi tidak valid');
            }
            
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET status = 'success', updated_at = NOW() 
                WHERE id = ? AND status IN ('pending', 'waiting_payment', 'checking', 'processing')
            ");
            $stmt->execute([$id]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Pembayaran dikonfirmasi'
                ]);
            } else {
                throw new Exception('Gagal mengkonfirmasi pembayaran atau status tidak sesuai');
            }
        }
        
        // === ACTION: REJECT PAYMENT ===
        elseif ($action === 'reject') {
            $id = $_POST['id'] ?? 0;
            $reason = $_POST['reason'] ?? 'Pembayaran tidak valid';
            
            if (!$id) {
                throw new Exception('ID transaksi tidak valid');
            }
            
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET status = 'failed', admin_notes = CONCAT(COALESCE(admin_notes, ''), ' | Pembayaran ditolak: ', ?), updated_at = NOW()
                WHERE id = ? AND status IN ('pending', 'waiting_payment', 'checking', 'processing')
            ");
            $stmt->execute([$reason, $id]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Pembayaran ditolak'
                ]);
            } else {
                throw new Exception('Gagal menolak pembayaran atau status tidak sesuai');
            }
        }
        
        // === ACTION: MARK AS WAITING ===
        elseif ($action === 'mark_waiting') {
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('ID transaksi tidak valid');
            }
            
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET status = 'waiting_payment', updated_at = NOW() 
                WHERE id = ? AND status = 'checking'
            ");
            $stmt->execute([$id]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Status diubah menjadi menunggu bukti'
                ]);
            } else {
                throw new Exception('Gagal mengubah status');
            }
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

// Load data for page
try {
    // Get products
    $stmt = $pdo->prepare("SELECT id, name FROM products WHERE status = 'active' ORDER BY name");
    $stmt->execute();
    $products = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log($e->getMessage());
    $products = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vision9 Store - Transaksi</title>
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
            min-height: 100vh;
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

        .main-content {
            background: #0f172a;
        }

        .table-card {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            overflow: hidden;
        }

        .transaction-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .transaction-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(244, 63, 94, 0.15);
            border-color: rgba(244, 63, 94, 0.3);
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
            border-radius: 16px;
            max-width: 800px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            border: 1px solid rgba(255, 255, 255, 0.1);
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
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .currency-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .currency-tab {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .currency-tab:hover {
            background: rgba(244, 63, 94, 0.1);
            color: #f43f5e;
        }
        
        .currency-tab.active {
            background: rgba(244, 63, 94, 0.2);
            border-color: rgba(244, 63, 94, 0.4);
            color: #f43f5e;
            font-weight: 600;
        }
        
        .form-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .form-label {
            color: #94a3b8;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 6px;
            display: block;
        }

        .form-input, .form-select, .form-textarea {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 10px 14px;
            border-radius: 8px;
            width: 100%;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: #f43f5e;
            box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.2);
            background: rgba(255, 255, 255, 0.08);
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        
        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        .status-waiting {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        .status-checking {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
            border: 1px solid rgba(139, 92, 246, 0.2);
        }
        
        .status-processing {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        
        .status-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .status-completed {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        
        .status-cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        .status-failed {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .package-card {
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .package-card:hover {
            border-color: rgba(244, 63, 94, 0.3);
            background: rgba(244, 63, 94, 0.05);
        }
        
        .package-card.selected {
            border-color: #f43f5e;
            background: rgba(244, 63, 94, 0.1);
        }
        
        .package-description {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 4px;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .package-status-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 10px;
            padding: 4px 8px;
            border-radius: 6px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .package-available {
            background: rgba(34, 197, 94, 0.2);
            color: #22c55e;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        
        .package-unavailable {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .transaction-type-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .type-tab {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .type-tab:hover {
            background: rgba(244, 63, 94, 0.1);
            color: #f43f5e;
        }
        
        .type-tab.active {
            background: rgba(244, 63, 94, 0.2);
            border-color: rgba(244, 63, 94, 0.4);
            color: #f43f5e;
            font-weight: 600;
        }
        
        .type-badge {
            font-size: 9px;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 600;
            margin-left: 6px;
            white-space: nowrap;
        }
        
        .type-real {
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .type-manual {
            background: rgba(168, 85, 247, 0.2);
            color: #a855f7;
            border: 1px solid rgba(168, 85, 247, 0.3);
        }
        
        .table-cell {
            padding: 10px 8px !important;
            vertical-align: middle !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
        }
        
        .table-cell:first-child {
            padding-left: 16px !important;
        }
        
        .table-cell:last-child {
            padding-right: 16px !important;
        }
        
        .truncate-text {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
            max-width: 100%;
        }
        
        .table-header {
            padding: 12px 8px !important;
            font-size: 11px !important;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: rgba(255, 255, 255, 0.02);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: white;
        }
        
        .table-header:first-child {
            padding-left: 16px !important;
            border-top-left-radius: 12px;
        }
        
        .table-header:last-child {
            padding-right: 16px !important;
            border-top-right-radius: 12px;
        }
        
        /* Confirmation Modal */
        .confirmation-modal {
            max-width: 500px !important;
        }
        
        .confirmation-content {
            text-align: center;
            padding: 30px;
        }
        
        .confirmation-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .confirmation-text {
            color: #94a3b8;
            margin-bottom: 25px;
            line-height: 1.5;
            font-size: 14px;
        }
        
        .confirmation-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        
        .confirmation-button {
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .confirmation-cancel {
            background: rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .confirmation-cancel:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .confirmation-confirm {
            background: linear-gradient(135deg, #f43f5e 0%, #ec4899 100%);
            color: white;
            border: none;
        }
        
        .confirmation-confirm:hover {
            background: linear-gradient(135deg, #e11d48 0%, #db2777 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(244, 63, 94, 0.3);
        }
        
        .package-warning {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }
        
        .package-warning i {
            color: #ef4444;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .package-warning p {
            color: #ef4444;
            margin: 0;
            flex: 1;
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .mobile-cards {
                display: block;
            }
            
            .desktop-table {
                display: none;
            }
        }
        
        @media (min-width: 769px) {
            .mobile-cards {
                display: none;
            }
            
            .desktop-table {
                display: block;
            }
        }
        
        .action-button {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            white-space: nowrap;
        }
        
        .action-button.process {
            background: rgba(244, 63, 94, 0.1);
            color: #f43f5e;
            border: 1px solid rgba(244, 63, 94, 0.2);
        }
        
        .action-button.process:hover {
            background: rgba(244, 63, 94, 0.2);
            color: #f43f5e;
        }
        
        .action-button.view {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        
        .action-button.view:hover {
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
        }
        
        /* Custom Classes */
        .hidden {
            display: none !important;
        }
        
        .border-opacity-10 {
            border-opacity: 0.1;
        }
        
        .bg-opacity-10 {
            background-opacity: 0.1;
        }
        
        .text-opacity-80 {
            opacity: 0.8;
        }
    </style>
</head>
<body class="min-h-screen">

    <!-- Sidebar -->
    <?php include __DIR__ . '/admin_navbar.php'; ?>

    <!-- Main Content -->
    <main class="main-content lg:ml-64 min-h-screen">
        <!-- Header -->
        <header class="bg-slate-800 bg-opacity-30 backdrop-blur-sm border-b border-slate-700 border-opacity-50 p-4 md:p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="text-white text-xl md:text-2xl font-bold mb-1">Kelola Transaksi</h2>
                    <p class="text-gray-400 text-sm">Cek dan approve pembayaran customer</p>
                </div>
                <div class="flex gap-3">
                    <button onclick="showCreateTransactionModal()" 
                            class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-all shadow-lg hover:shadow-xl whitespace-nowrap">
                        <i class="fas fa-plus-circle mr-2"></i> Buat Transaksi Manual
                    </button>
                </div>
            </div>
        </header>

        <div class="p-4 md:p-6">
            <!-- Currency Tabs -->
            <div class="mb-4">
                <div class="currency-tabs">
                    <button class="currency-tab active" data-currency="" onclick="switchCurrency('')">
                        <i class="fas fa-globe mr-2"></i> Semua Mata Uang
                    </button>
                    <button class="currency-tab" data-currency="IDR" onclick="switchCurrency('IDR')">
                        <i class="fas fa-money-bill-wave mr-2"></i> IDR (Rupiah)
                    </button>
                    <button class="currency-tab" data-currency="MYR" onclick="switchCurrency('MYR')">
                        <i class="fas fa-money-check-alt mr-2"></i> MYR (Ringgit)
                    </button>
                </div>
            </div>
            
            <!-- Transaction Type Tabs -->
            <div class="mb-6">
                <div class="transaction-type-tabs">
                    <button class="type-tab active" data-type="" onclick="switchTransactionType('')">
                        <i class="fas fa-list mr-2"></i> Semua Transaksi
                    </button>
                    <button class="type-tab" data-type="real" onclick="switchTransactionType('real')">
                        <i class="fas fa-user-check mr-2"></i> Transaksi Real
                        <span class="type-badge type-real">Customer</span>
                    </button>
                    <button class="type-tab" data-type="manual" onclick="switchTransactionType('manual')">
                        <i class="fas fa-user-cog mr-2"></i> Transaksi Manual
                        <span class="type-badge type-manual">Admin</span>
                    </button>
                </div>
            </div>
            
            <div class="table-card">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-4 md:p-6 border-b border-slate-700">
                    <div>
                        <h3 class="text-white text-lg md:text-xl font-bold mb-1">
                            <span id="transactionTypeTitle">Semua Transaksi</span> 
                            <span id="currencyTitle">- Semua Mata Uang</span>
                        </h3>
                        <p id="transactionCount" class="text-gray-400 text-sm">Loading...</p>
                    </div>
                    <select id="filterStatus" onchange="filterTransactions()" class="bg-slate-700 text-white px-4 py-2 rounded-lg border border-slate-600 text-sm w-full md:w-auto">
                        <option value="all">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="waiting_payment">Menunggu Pembayaran</option>
                        <option value="checking">Pengecekan</option>
                        <option value="processing">Processing</option>
                        <option value="success">Sukses</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="failed">Ditolak/Gagal</option>
                    </select>
                </div>

                <!-- Desktop Table View -->
                <div class="desktop-table">
                    <table class="w-full">
                        <thead>
                            <tr>
                                <th class="table-header text-left">Order ID</th>
                                <th class="table-header text-left">Customer</th>
                                <th class="table-header text-left">Product & Paket</th>
                                <th class="table-header text-left">ID Akun</th>
                                <th class="table-header text-left">Total</th>
                                <th class="table-header text-left">Metode</th>
                                <th class="table-header text-left">Status</th>
                                <th class="table-header text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="transactionsList">
                            <tr>
                                <td colspan="8" class="table-cell text-center py-8">
                                    <div class="loading mx-auto"></div>
                                    <p class="text-gray-400 mt-3">Loading data...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="mobile-cards" id="transactionsCards">
                    <div class="text-center py-8">
                        <div class="loading mx-auto"></div>
                        <p class="text-gray-400 mt-3">Loading data...</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Detail Transaksi -->
    <div id="transactionModal" class="modal">
        <div class="modal-content">
            <div class="p-4 md:p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-lg md:text-xl font-bold">Detail Transaksi</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-4 md:p-6" id="transactionDetail"></div>
        </div>
    </div>

    <!-- Modal Buat Transaksi Manual -->
    <div id="createTransactionModal" class="modal">
        <div class="modal-content">
            <div class="p-4 md:p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-lg md:text-xl font-bold">Buat Transaksi Manual</h3>
                    <button onclick="closeCreateModal()" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-4 md:p-6">
                <div class="form-card">
                    <form id="manualTransactionForm">
                        <!-- Game Information Section -->
                        <div class="mb-8">
                            <h3 class="text-white text-lg font-bold mb-4 pb-3 border-b border-slate-700">
                                <i class="fas fa-gamepad mr-2 text-orange-400"></i> Informasi Game
                            </h3>
                            
                            <!-- Pilihan Game: Dropdown atau Manual -->
                            <div class="mb-6">
                                <label class="form-label">Pilih Tipe Input Game <span class="text-red-400">*</span></label>
                                <div class="flex gap-3 mb-4">
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="game_input_type" value="dropdown" checked 
                                               onchange="toggleGameInputType()">
                                        <span class="text-white">Pilih dari Daftar Game</span>
                                    </label>
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="game_input_type" value="manual"
                                               onchange="toggleGameInputType()">
                                        <span class="text-white">Input Manual</span>
                                    </label>
                                </div>
                                
                                <!-- Dropdown Game -->
                                <div id="gameDropdownSection">
                                    <label class="form-label">Pilih Produk Game <span class="text-red-400">*</span></label>
                                    <select name="product_id" class="form-select" required 
                                            onchange="loadPackages()" id="productSelect">
                                        <option value="">-- Pilih Produk --</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Input Manual Game -->
                                <div id="gameManualSection" class="hidden">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="form-label">Nama Game <span class="text-red-400">*</span></label>
                                            <input type="text" name="game_name_manual" class="form-input" 
                                                   placeholder="Contoh: Mobile Legends" maxlength="100">
                                        </div>
                                        <div>
                                            <label class="form-label">Jumlah Diamond/Item <span class="text-red-400">*</span></label>
                                            <input type="text" name="diamond_amount_manual" class="form-input" 
                                                   placeholder="Contoh: 100 Diamond" maxlength="50">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="form-label">ID Akun / Username <span class="text-red-400">*</span></label>
                                    <input type="text" name="game_id" class="form-input" 
                                           placeholder="Masukkan ID akun atau username" required
                                           maxlength="100">
                                </div>
                                
                                <div>
                                    <label class="form-label">Server ID (Opsional)</label>
                                    <input type="text" name="server_id" class="form-input" 
                                           placeholder="Masukkan server ID jika ada"
                                           maxlength="50">
                                </div>
                            </div>
                            
                            <!-- Harga Manual (jika paket tidak dipilih) -->
                            <div id="manualPriceSection" class="hidden mt-4">
                                <label class="form-label">Harga Manual <span class="text-red-400">*</span></label>
                                <div class="flex items-center gap-3">
                                    <input type="text" name="price_manual" class="form-input flex-1" 
                                           placeholder="Masukkan harga" maxlength="20">
                                    <select name="currency_manual" class="form-select w-32">
                                        <option value="IDR">IDR</option>
                                        <option value="MYR">MYR</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Product & Package Section -->
                        <div class="mb-8" id="packageSection">
                            <h3 class="text-white text-lg font-bold mb-4 pb-3 border-b border-slate-700">
                                <i class="fas fa-boxes mr-2 text-orange-400"></i> Paket & Harga
                            </h3>
                            
                            <!-- Currency Selection -->
                            <div class="mb-6">
                                <label class="form-label mb-3">Pilih Mata Uang <span class="text-red-400">*</span></label>
                                <div class="flex gap-3">
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="currency" value="IDR" checked 
                                               onchange="loadPackages()">
                                        <span class="text-white">IDR (Rupiah)</span>
                                    </label>
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="radio" name="currency" value="MYR" 
                                               onchange="loadPackages()">
                                        <span class="text-white">MYR (Ringgit)</span>
                                    </label>
                                </div>
                            </div>
                            
                            <!-- Packages akan ditampilkan di sini -->
                            <div id="packagesContainer">
                                <div class="text-center py-8 text-gray-400">
                                    <i class="fas fa-box-open text-3xl mb-3 opacity-50"></i>
                                    <p>Pilih produk terlebih dahulu</p>
                                    <p class="text-sm mt-1 opacity-70">Paket akan ditampilkan setelah memilih produk</p>
                                </div>
                            </div>
                            
                            <!-- Hidden input untuk package_id -->
                            <input type="hidden" name="package_id" id="selectedPackageId">
                            <input type="hidden" name="price" id="selectedPrice">
                            <input type="hidden" name="force_create" id="forceCreate" value="0">
                            <input type="hidden" name="game_input_type_selected" id="gameInputTypeSelected" value="dropdown">
                        </div>
                        
                        <!-- Customer Information Section -->
                        <div class="mb-8">
                            <h3 class="text-white text-lg font-bold mb-4 pb-3 border-b border-slate-700">
                                <i class="fas fa-user-circle mr-2 text-orange-400"></i> Informasi Customer (Opsional)
                            </h3>
                            
                            <div class="mb-4">
                                <p class="text-gray-400 text-sm mb-3">
                                    <i class="fas fa-info-circle text-blue-400 mr-1"></i>
                                    Informasi customer bersifat opsional untuk transaksi manual.
                                </p>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="form-label">Nama Customer <span class="text-gray-500">(Opsional)</span></label>
                                    <input type="text" name="customer_name" class="form-input" 
                                           placeholder="Masukkan nama customer jika ada"
                                           maxlength="100">
                                </div>
                                
                                <div>
                                    <label class="form-label">Email Customer <span class="text-gray-500">(Opsional)</span></label>
                                    <input type="email" name="customer_email" class="form-input" 
                                           placeholder="customer@example.com (jika ada)"
                                           maxlength="100">
                                </div>
                                
                                <div>
                                    <label class="form-label">Nomor Telepon <span class="text-gray-500">(Opsional)</span></label>
                                    <input type="tel" name="customer_phone" class="form-input" 
                                           placeholder="081234567890 (jika ada)"
                                           maxlength="20">
                                </div>
                                
                                <div>
                                    <label class="form-label">Status Transaksi <span class="text-red-400">*</span></label>
                                    <select name="status" class="form-select" required onchange="checkFailedStatus()" id="statusSelect">
                                        <option value="pending">⏳ Pending</option>
                                        <option value="waiting_payment">💳 Menunggu Pembayaran</option>
                                        <option value="checking">🔍 Pengecekan</option>
                                        <option value="processing">⚙️ Processing</option>
                                        <option value="success" selected>✅ Sukses</option>
                                        <option value="completed">🏁 Completed</option>
                                        <option value="cancelled">❌ Cancelled</option>
                                        <option value="failed">🚫 Failed</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Field reason untuk failed status -->
                            <div id="failedReasonSection" class="hidden mt-4">
                                <label class="form-label">Alasan Failed <span class="text-red-400">*</span></label>
                                <input type="text" name="failed_reason" class="form-input" 
                                       placeholder="Masukkan alasan transaksi failed"
                                       maxlength="200">
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="flex justify-end space-x-3 pt-4 border-t border-slate-700">
                            <button type="button" onclick="closeCreateModal()" 
                                    class="px-6 py-3 bg-slate-700 hover:bg-slate-600 text-white rounded-lg font-semibold transition-colors text-sm">
                                <i class="fas fa-times mr-2"></i> Batal
                            </button>
                            <button type="submit" 
                                    class="px-6 py-3 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white rounded-lg font-semibold transition-all shadow-lg hover:shadow-xl text-sm">
                                <i class="fas fa-plus-circle mr-2"></i> Buat Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal for Unavailable Package -->
    <div id="confirmationModal" class="modal">
        <div class="modal-content confirmation-modal">
            <div class="confirmation-content">
                <div class="confirmation-icon text-yellow-400">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="text-white text-xl font-bold mb-3">Paket Tidak Tersedia</h3>
                <div class="confirmation-text">
                    <p>Paket yang Anda pilih sedang dalam status <span class="font-bold text-red-400">"NOT AVAILABLE"</span>.</p>
                    <p class="mt-2">Apakah Anda yakin ingin membuat transaksi dengan paket ini?</p>
                </div>
                <div class="confirmation-buttons">
                    <button onclick="cancelTransaction()" class="confirmation-button confirmation-cancel">
                        <i class="fas fa-times mr-2"></i> Batal
                    </button>
                    <button onclick="forceCreateTransaction()" class="confirmation-button confirmation-confirm">
                        <i class="fas fa-check mr-2"></i> Buat Transaksi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content max-w-md">
            <div class="p-8 text-center">
                <div class="w-20 h-20 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-circle text-green-400 text-4xl"></i>
                </div>
                
                <h3 class="text-white text-2xl font-bold mb-2" id="successTitle">Transaksi Berhasil!</h3>
                <p class="text-gray-400 mb-4" id="successMessage">Transaksi telah berhasil dibuat</p>
                
                <div class="bg-slate-800 rounded-xl p-4 mb-6">
                    <p class="text-orange-400 font-mono font-bold text-lg" id="successOrderCode"></p>
                    <p class="text-gray-400 text-sm mt-1">Kode Order</p>
                    <div id="packageDetails" class="mt-3"></div>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-3">
                    <button onclick="createAnother()" 
                            class="flex-1 bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 text-white px-6 py-3 rounded-lg font-semibold transition-all text-sm">
                        <i class="fas fa-plus mr-2"></i> Buat Lagi
                    </button>
                    <button onclick="closeSuccessModal()" 
                            class="flex-1 bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-600 hover:to-green-600 text-white px-6 py-3 rounded-lg font-semibold transition-all text-sm">
                        <i class="fas fa-check mr-2"></i> Oke
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    let allTransactions = [];
    let filteredTransactions = [];
    let currentCurrency = '';
    let currentTransactionType = '';
    let currentOrderId = null;
    let selectedPackageId = null;
    let selectedPrice = 0;
    let selectedCurrency = 'IDR';
    let selectedPackageData = null;
    let pendingFormData = null;

    // Format number functions
    function formatDisplayNumber(amount, currency) {
        if (currency === 'MYR') {
            return parseFloat(amount).toLocaleString('en-MY', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        } else {
            const idrAmount = parseInt(amount);
            if (idrAmount >= 1000000) {
                return (idrAmount / 1000000).toFixed(1) + 'jt';
            } else if (idrAmount >= 1000) {
                return (idrAmount / 1000).toFixed(0) + 'k';
            } else {
                return idrAmount.toLocaleString('id-ID');
            }
        }
    }

    function formatCurrency(amount, currency) {
        if (currency === 'MYR') {
            return 'RM ' + parseFloat(amount).toLocaleString('en-MY', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        } else {
            return 'Rp ' + parseInt(amount).toLocaleString('id-ID');
        }
    }

    // Status Badge Function
    function getStatusBadge(status) {
        switch(status) {
            case 'pending':
                return `<span class="status-badge status-pending">
                    <i class="fas fa-clock text-[10px]"></i> Pending
                </span>`;
            case 'waiting_payment':
                return `<span class="status-badge status-waiting">
                    <i class="fas fa-clock text-[10px]"></i> Menunggu
                </span>`;
            case 'checking':
                return `<span class="status-badge status-checking">
                    <i class="fas fa-search text-[10px]"></i> Perlu Dicek
                </span>`;
            case 'processing':
                return `<span class="status-badge status-processing">
                    <i class="fas fa-cog text-[10px]"></i> Processing
                </span>`;
            case 'success':
                return `<span class="status-badge status-success">
                    <i class="fas fa-check text-[10px]"></i> Sukses
                </span>`;
            case 'completed':
                return `<span class="status-badge status-completed">
                    <i class="fas fa-flag-checkered text-[10px]"></i> Completed
                </span>`;
            case 'cancelled':
                return `<span class="status-badge status-cancelled">
                    <i class="fas fa-ban text-[10px]"></i> Cancelled
                </span>`;
            case 'failed':
                return `<span class="status-badge status-failed">
                    <i class="fas fa-times text-[10px]"></i> Ditolak
                </span>`;
            default:
                return `<span class="status-badge">${status}</span>`;
        }
    }

    // Transaction Type Badge
    function getTransactionTypeBadge(type) {
        if (type === 'real') {
            return `<span class="type-badge type-real">
                <i class="fas fa-user-check mr-1"></i> Customer
            </span>`;
        } else {
            return `<span class="type-badge type-manual">
                <i class="fas fa-user-cog mr-1"></i> Admin
            </span>`;
        }
    }

    // Package Status Badge
    function getPackageStatusBadge(status) {
        if (status === 'available') {
            return `<span class="package-status-badge package-available">
                <i class="fas fa-check-circle mr-1"></i> Available
            </span>`;
        } else {
            return `<span class="package-status-badge package-unavailable">
                <i class="fas fa-times-circle mr-1"></i> Not Available
            </span>`;
        }
    }

    // Switch Currency
    function switchCurrency(currency) {
        currentCurrency = currency;
        
        document.querySelectorAll('.currency-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelector(`[data-currency="${currency}"]`).classList.add('active');
        
        const titleMap = {
            '': 'Semua Mata Uang',
            'IDR': 'IDR (Rupiah)',
            'MYR': 'MYR (Ringgit)'
        };
        document.getElementById('currencyTitle').textContent = `- ${titleMap[currency]}`;
        
        loadTransactions();
    }

    // Switch Transaction Type
    function switchTransactionType(type) {
        currentTransactionType = type;
        
        document.querySelectorAll('.type-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelector(`[data-type="${type}"]`).classList.add('active');
        
        const titleMap = {
            '': 'Semua Transaksi',
            'real': 'Transaksi Real',
            'manual': 'Transaksi Manual'
        };
        document.getElementById('transactionTypeTitle').textContent = titleMap[type];
        
        loadTransactions();
    }

    // Load Transactions
    async function loadTransactions() {
        try {
            let url = '?ajax=1&action=get_all';
            
            const params = [];
            if (currentCurrency) {
                params.push(`currency=${currentCurrency}`);
            }
            if (currentTransactionType) {
                params.push(`type=${currentTransactionType}`);
            }
            
            if (params.length > 0) {
                url += '&' + params.join('&');
            }
                
            const response = await fetch(url);
            const data = await response.json();
            
            if (data.success) {
                allTransactions = data.data;
                filteredTransactions = [...allTransactions];
                renderTransactions();
                
                // Update count
                const typeText = currentTransactionType === 'real' ? 'Transaksi Real' :
                                currentTransactionType === 'manual' ? 'Transaksi Manual' : 'Transaksi';
                const currencyText = currentCurrency === 'MYR' ? ' (MYR)' :
                                   currentCurrency === 'IDR' ? ' (IDR)' : '';
                
                document.getElementById('transactionCount').textContent = 
                    `${allTransactions.length} ${typeText} ditemukan${currencyText}`;
            } else {
                showError('Gagal memuat data transaksi: ' + data.message);
            }
        } catch (error) {
            console.error('Error loading transactions:', error);
            showError('Terjadi kesalahan saat memuat data');
        }
    }

    // Render Transactions - Desktop Table
    function renderTransactions() {
        const tbody = document.getElementById('transactionsList');
        const cardsContainer = document.getElementById('transactionsCards');
        
        if (filteredTransactions.length === 0) {
            const emptyContent = `
                <tr>
                    <td colspan="8" class="table-cell text-center py-8">
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-inbox text-4xl mb-3 opacity-50"></i>
                            <p>Tidak ada transaksi</p>
                            <p class="text-sm mt-1 opacity-70">
                                ${currentTransactionType ? `Tidak ditemukan transaksi ${currentTransactionType === 'real' ? 'real' : 'manual'}` : ''}
                                ${currentCurrency ? `${currentTransactionType ? ' dengan ' : ''}mata uang ${currentCurrency}` : ''}
                            </p>
                        </div>
                    </td>
                </tr>
            `;
            tbody.innerHTML = emptyContent;
            cardsContainer.innerHTML = `
                <div class="text-center py-8 text-gray-400">
                    <i class="fas fa-inbox text-4xl mb-3 opacity-50"></i>
                    <p>Tidak ada transaksi</p>
                </div>
            `;
            return;
        }

        // Desktop Table - Fixed Width Columns
        tbody.innerHTML = filteredTransactions.map(t => {
            const currencySymbol = t.currency === 'MYR' ? 'RM' : 'Rp';
            const priceFormatted = t.currency === 'MYR' 
                ? formatDisplayNumber(t.price, 'MYR')
                : formatDisplayNumber(t.price, 'IDR');
            
            const canApprove = (t.status === 'pending' || t.status === 'waiting_payment' || t.status === 'checking' || t.status === 'processing');
            
            const currencyBadge = t.currency === 'MYR' 
                ? `<span class="ml-1 text-[9px] bg-blue-500/20 text-blue-400 px-1 py-0.5 rounded">MYR</span>`
                : `<span class="ml-1 text-[9px] bg-green-500/20 text-green-400 px-1 py-0.5 rounded">IDR</span>`;
            
            // Info paket dengan status
            let packageInfo = '';
            if (t.package_name) {
                const packageStatus = t.package_status === 'available' ? 
                    '<span class="text-[9px] text-green-400 ml-1">✓</span>' : 
                    '<span class="text-[9px] text-red-400 ml-1">✗</span>';
                
                packageInfo = `
                    <div class="mt-1">
                        <p class="text-xs text-gray-400 truncate-text" title="${t.package_name}">
                            <span class="font-medium">${t.package_name}</span> ${packageStatus}
                        </p>
                    </div>
                `;
            }
            
            // Truncate teks yang panjang
            const customerName = t.display_customer_name ? (t.display_customer_name.length > 15 ? t.display_customer_name.substring(0, 15) + '...' : t.display_customer_name) : '-';
            const customerEmail = t.display_customer_email ? (t.display_customer_email.length > 20 ? t.display_customer_email.substring(0, 20) + '...' : t.display_customer_email) : '-';
            const gameId = t.game_id ? (t.game_id.length > 12 ? t.game_id.substring(0, 12) + '...' : t.game_id) : '-';
            const paymentMethod = t.payment_method ? (t.payment_method.length > 12 ? t.payment_method.substring(0, 12) + '...' : t.payment_method) : '-';
            const productName = t.product_name ? (t.product_name.length > 15 ? t.product_name.substring(0, 15) + '...' : t.product_name) : '-';
            
            return `
                <tr class="hover:bg-slate-800 hover:bg-opacity-30 transition-all">
                    <!-- Order ID -->
                    <td class="table-cell">
                        <div class="flex flex-col">
                            <div class="flex items-center mb-1">
                                <span class="text-orange-400 font-mono font-bold text-xs truncate-text" title="${t.order_code}">
                                    ${t.order_code}
                                </span>
                                ${currencyBadge}
                            </div>
                            ${getTransactionTypeBadge(t.transaction_type)}
                        </div>
                    </td>
                    
                    <!-- Customer -->
                    <td class="table-cell">
                        <p class="text-white font-semibold text-xs mb-0.5 truncate-text" title="${t.display_customer_name || '-'}">
                            ${customerName}
                        </p>
                        <p class="text-gray-400 text-[10px] truncate-text" title="${t.display_customer_email || '-'}">
                            ${customerEmail}
                        </p>
                    </td>
                    
                    <!-- Product & Paket -->
                    <td class="table-cell">
                        <p class="text-white text-xs truncate-text mb-1" title="${t.product_name || '-'}">
                            ${productName}
                        </p>
                        ${packageInfo}
                    </td>
                    
                    <!-- ID Akun -->
                    <td class="table-cell">
                        <span class="text-gray-300 text-xs truncate-text block" title="${t.game_id || '-'}">
                            ${gameId}
                        </span>
                    </td>
                    
                    <!-- Total -->
                    <td class="table-cell">
                        <span class="text-white font-bold text-xs truncate-text block" title="${currencySymbol} ${priceFormatted}">
                            ${currencySymbol} ${priceFormatted}
                        </span>
                    </td>
                    
                    <!-- Metode -->
                    <td class="table-cell">
                        <span class="text-gray-300 text-xs truncate-text block" title="${t.payment_method || '-'}">
                            ${paymentMethod}
                        </span>
                    </td>
                    
                    <!-- Status -->
                    <td class="table-cell">
                        <div class="inline-block">
                            ${getStatusBadge(t.status)}
                        </div>
                    </td>
                    
                    <!-- Aksi -->
                    <td class="table-cell text-center">
                        ${canApprove ? `
                            <button onclick="viewTransaction(${t.id})" 
                                    class="action-button process"
                                    title="Proses Transaksi">
                                <i class="fas fa-eye text-xs"></i>
                                <span class="text-xs">Proses</span>
                            </button>
                        ` : `
                            <button onclick="viewTransaction(${t.id})" 
                                    class="action-button view"
                                    title="Lihat Detail">
                                <i class="fas fa-eye text-xs"></i>
                            </button>
                        `}
                    </td>
                </tr>
            `;
        }).join('');

        // Mobile Cards
        cardsContainer.innerHTML = filteredTransactions.map(t => {
            const currencySymbol = t.currency === 'MYR' ? 'RM' : 'Rp';
            const priceFormatted = t.currency === 'MYR' 
                ? formatDisplayNumber(t.price, 'MYR')
                : formatDisplayNumber(t.price, 'IDR');
                
            const canApprove = (t.status === 'pending' || t.status === 'waiting_payment' || t.status === 'checking' || t.status === 'processing');
            
            const currencyBadgeMobile = t.currency === 'MYR' 
                ? `<span class="bg-blue-500/20 text-blue-400 text-[10px] px-2 py-0.5 rounded-full font-medium">MYR</span>`
                : `<span class="bg-green-500/20 text-green-400 text-[10px] px-2 py-0.5 rounded-full font-medium">IDR</span>`;
            
            // Info paket mobile
            let packageInfoMobile = '';
            if (t.package_name) {
                const packageStatusBadge = t.package_status === 'available' ? 
                    '<span class="text-[10px] text-green-400 ml-1">✓ Available</span>' : 
                    '<span class="text-[10px] text-red-400 ml-1">✗ Not Available</span>';
                
                packageInfoMobile = `
                    <div class="mt-2 bg-slate-800/50 rounded-lg p-2">
                        <p class="text-xs text-gray-300 font-medium mb-1">Paket:</p>
                        <p class="text-sm text-white truncate">${t.package_name}</p>
                        <div class="mt-1">${packageStatusBadge}</div>
                    </div>
                `;
            }
            
            return `
                <div class="transaction-card">
                    <!-- Header -->
                    <div class="flex items-center justify-between mb-3 pb-3 border-b border-slate-700 border-opacity-50">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center mb-1">
                                <p class="text-orange-400 font-mono font-bold text-sm truncate">${t.order_code}</p>
                                ${currencyBadgeMobile}
                                ${getTransactionTypeBadge(t.transaction_type)}
                            </div>
                            <p class="text-white font-semibold text-sm truncate">${t.display_customer_name || '-'}</p>
                            <p class="text-gray-400 text-xs truncate">${t.display_customer_email || '-'}</p>
                        </div>
                        ${getStatusBadge(t.status)}
                    </div>
                    
                    <!-- Product Info -->
                    <div class="mb-3">
                        <div class="flex items-center space-x-2 mb-2">
                            <i class="fas fa-gamepad text-purple-400 text-sm"></i>
                            <p class="text-white font-semibold text-sm truncate">${t.product_name || '-'}</p>
                        </div>
                        ${packageInfoMobile}
                    </div>
                    
                    <!-- Details Grid -->
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <!-- ID Akun -->
                        <div class="bg-slate-800 bg-opacity-50 rounded-lg p-3">
                            <div class="flex items-center space-x-1.5 mb-1.5">
                                <i class="fas fa-id-card text-blue-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">ID Akun</p>
                            </div>
                            <p class="text-white text-sm font-semibold truncate">${t.game_id || '-'}</p>
                        </div>
                        
                        <!-- Total -->
                        <div class="bg-slate-800 bg-opacity-50 rounded-lg p-3">
                            <div class="flex items-center space-x-1.5 mb-1.5">
                                <i class="fas fa-wallet text-emerald-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">Total</p>
                            </div>
                            <p class="text-white text-sm font-bold truncate">${currencySymbol} ${priceFormatted}</p>
                        </div>
                        
                        <!-- Metode -->
                        <div class="bg-slate-800 bg-opacity-50 rounded-lg p-3">
                            <div class="flex items-center space-x-1.5 mb-1.5">
                                <i class="fas fa-credit-card text-amber-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">Metode</p>
                            </div>
                            <p class="text-white text-xs font-semibold truncate">${t.payment_method || '-'}</p>
                        </div>
                    </div>
                    
                    <!-- Action Button -->
                    <button onclick="viewTransaction(${t.id})" 
                            class="w-full ${canApprove ? 'bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700' : 'bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600'} text-white px-4 py-3 rounded-lg text-sm font-bold transition-all shadow-lg hover:shadow-xl flex items-center justify-center">
                        <i class="fas fa-eye mr-2"></i> 
                        ${canApprove ? 'Proses Transaksi' : 'Lihat Detail'}
                    </button>
                </div>
            `;
        }).join('');
    }

    // Filter Transactions
    function filterTransactions() {
        const status = document.getElementById('filterStatus').value;
        filteredTransactions = status === 'all' ? [...allTransactions] : allTransactions.filter(t => t.status === status);
        renderTransactions();
    }

    // Fix Image Path
    function fixImagePath(path) {
        if (!path) return '';
        path = path.trim();
        
        if (path.startsWith('http://') || path.startsWith('https://')) {
            return path;
        }
        
        if (path.startsWith('../uploads/')) {
            path = path.substring(3);
        } else if (path.startsWith('./uploads/')) {
            path = path.substring(2);
        }
        
        if (!path.startsWith('/')) {
            path = '/' + path;
        }
        
        return path;
    }

    // Toggle game input type
    function toggleGameInputType() {
        const gameInputType = document.querySelector('input[name="game_input_type"]:checked').value;
        const gameDropdown = document.getElementById('gameDropdownSection');
        const gameManual = document.getElementById('gameManualSection');
        const packageSection = document.getElementById('packageSection');
        const manualPriceSection = document.getElementById('manualPriceSection');
        
        document.getElementById('gameInputTypeSelected').value = gameInputType;
        
        if (gameInputType === 'dropdown') {
            gameDropdown.classList.remove('hidden');
            gameManual.classList.add('hidden');
            packageSection.classList.remove('hidden');
            manualPriceSection.classList.add('hidden');
            
            // Reset manual inputs
            document.querySelector('input[name="game_name_manual"]').value = '';
            document.querySelector('input[name="diamond_amount_manual"]').value = '';
            document.querySelector('input[name="price_manual"]').value = '';
        } else {
            gameDropdown.classList.add('hidden');
            gameManual.classList.remove('hidden');
            packageSection.classList.add('hidden');
            manualPriceSection.classList.remove('hidden');
            
            // Reset dropdown selections
            document.getElementById('productSelect').value = '';
            document.getElementById('selectedPackageId').value = '';
            document.getElementById('selectedPrice').value = '';
            selectedPackageId = null;
            selectedPrice = 0;
            selectedPackageData = null;
            
            // Clear packages container
            document.getElementById('packagesContainer').innerHTML = `
                <div class="text-center py-8 text-gray-400">
                    <i class="fas fa-box-open text-3xl mb-3 opacity-50"></i>
                    <p>Mode input manual aktif</p>
                    <p class="text-sm mt-1 opacity-70">Masukkan detail game dan harga secara manual</p>
                </div>
            `;
        }
    }

    // Check failed status
    function checkFailedStatus() {
        const status = document.getElementById('statusSelect').value;
        const failedReasonSection = document.getElementById('failedReasonSection');
        
        if (status === 'failed') {
            failedReasonSection.classList.remove('hidden');
            document.querySelector('input[name="failed_reason"]').required = true;
        } else {
            failedReasonSection.classList.add('hidden');
            document.querySelector('input[name="failed_reason"]').required = false;
            document.querySelector('input[name="failed_reason"]').value = '';
        }
    }

    // View Transaction Detail
    async function viewTransaction(id) {
        try {
            const response = await fetch(`?ajax=1&action=get_detail&id=${id}`);
            const data = await response.json();
            
            if (data.success) {
                const trx = data.data;
                const detail = document.getElementById('transactionDetail');
                
                // Determine if it's manual transaction
                const isManual = trx.transaction_type === 'manual';
                
                // Gunakan template sederhana untuk semua transaksi
                detail.innerHTML = createTransactionDetail(trx, isManual);
                
                document.getElementById('transactionModal').classList.add('active');
            } else {
                alert('Gagal memuat detail: ' + data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat memuat detail');
        }
    }

    // Create Transaction Detail Template - COMPACT MODERN VERSION
    function createTransactionDetail(trx, isManual) {
        const proofImage = fixImagePath(trx.payment_proof);
        const hasProof = proofImage && proofImage.trim() !== '';
        const canApprove = (trx.status === 'pending' || trx.status === 'waiting_payment' || trx.status === 'checking' || trx.status === 'processing');
        const currencySymbol = trx.currency === 'MYR' ? 'RM' : 'Rp';
        
        // Currency badge untuk modal
        const currencyBadge = trx.currency === 'MYR' 
            ? `<span class="bg-blue-500/20 text-blue-400 text-xs px-2.5 py-1 rounded font-medium">MYR</span>`
            : `<span class="bg-green-500/20 text-green-400 text-xs px-2.5 py-1 rounded font-medium">IDR</span>`;
        
        // Gunakan nama display yang sudah dihitung di PHP
        const customerName = trx.display_customer_name || '-';
        const customerEmail = trx.display_customer_email || '-';
        const customerPhone = trx.display_customer_phone || '-';
        
        // Cari alasan failed (jika ada)
        let failedReason = '';
        if (trx.status === 'failed') {
            if (trx.admin_notes) {
                if (trx.admin_notes.includes('Transaksi failed:')) {
                    const match = trx.admin_notes.match(/Transaksi failed: (.+?)(\||$)/);
                    if (match) {
                        failedReason = match[1].trim();
                    }
                } else if (trx.admin_notes.includes('Pembayaran ditolak:')) {
                    const match = trx.admin_notes.match(/Pembayaran ditolak: (.+?)(\||$)/);
                    if (match) {
                        failedReason = match[1].trim();
                    }
                }
            }
            
            if (!failedReason) {
                failedReason = 'Transaksi ditolak oleh sistem';
            }
        }
        
        // Success/Failed status display
        let statusDisplay = '';
        if (!canApprove) {
            if (trx.status === 'success' || trx.status === 'completed') {
                statusDisplay = `
                    <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-xl p-6 text-center">
                        <div class="flex flex-col items-center justify-center space-y-2">
                            <div class="w-14 h-14 bg-emerald-500/20 rounded-full flex items-center justify-center">
                                <i class="fas fa-check-circle text-emerald-400 text-2xl"></i>
                            </div>
                            <p class="text-emerald-400 font-bold text-base">
                                Transaksi Ini Sudah Sukses
                            </p>
                            <p class="text-emerald-300/80 text-sm">
                                Pembayaran telah dikonfirmasi dan diproses
                            </p>
                        </div>
                    </div>
                `;
            } else if (trx.status === 'failed' || trx.status === 'cancelled') {
                statusDisplay = `
                    <div class="bg-red-500/10 border border-red-500/30 rounded-xl p-6 text-center">
                        <div class="flex flex-col items-center justify-center space-y-2">
                            <div class="w-14 h-14 bg-red-500/20 rounded-full flex items-center justify-center">
                                <i class="fas fa-times-circle text-red-400 text-2xl"></i>
                            </div>
                            <p class="text-red-400 font-bold text-base">
                                Transaksi Ini Ditolak/Gagal
                            </p>
                            <p class="text-red-300/80 text-sm">
                                Pembayaran tidak valid atau ditolak
                            </p>
                        </div>
                    </div>
                `;
            }
        }
        
        return `
            <div class="space-y-5">
                <!-- Compact Header -->
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-2">
                            <h4 class="text-white text-base font-bold">Detail Transaksi</h4>
                            ${currencyBadge}
                        </div>
                        <p class="text-orange-400 font-mono font-bold text-sm">${trx.order_code}</p>
                    </div>
                    ${getStatusBadge(trx.status)}
                </div>
                
                <!-- Failed Reason Alert -->
                ${trx.status === 'failed' && failedReason ? `
                    <div class="bg-red-500/10 border border-red-500/30 rounded-lg p-3">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-exclamation-triangle text-red-400 text-sm mt-0.5"></i>
                            <div class="flex-1">
                                <p class="text-red-400 font-semibold text-sm">Transaksi Failed</p>
                                <p class="text-red-300/90 text-xs mt-0.5">Alasan: ${failedReason}</p>
                            </div>
                        </div>
                    </div>
                ` : ''}
                
                <!-- Compact Info Grid -->
                <div class="grid grid-cols-2 gap-3">
                    <!-- Tanggal -->
                    <div>
                        <div class="flex items-center gap-1.5 mb-1.5">
                            <i class="fas fa-calendar text-blue-400 text-xs"></i>
                            <p class="text-gray-400 text-xs font-medium">Tanggal</p>
                        </div>
                        <p class="text-white font-semibold text-sm">${trx.created_at}</p>
                    </div>
                    
                    <!-- Customer -->
                    <div>
                        <div class="flex items-center gap-1.5 mb-1.5">
                            <i class="fas fa-user text-emerald-400 text-xs"></i>
                            <p class="text-gray-400 text-xs font-medium">Customer</p>
                        </div>
                        <p class="text-white font-semibold text-sm truncate">${customerName}</p>
                        ${customerEmail && customerEmail !== '-' ? `<p class="text-gray-400 text-xs truncate">${customerEmail}</p>` : ''}
                        ${customerPhone && customerPhone !== '-' ? `<p class="text-gray-400 text-xs">${customerPhone}</p>` : ''}
                    </div>
                </div>
                
                <!-- Product Section -->
                <div>
                    <div class="flex items-center gap-1.5 mb-2">
                        <i class="fas fa-gamepad text-purple-400 text-xs"></i>
                        <p class="text-gray-400 text-xs font-medium">Product</p>
                    </div>
                    <p class="text-white font-semibold text-sm">${trx.product_name || '-'}</p>
                    ${trx.package_name ? `
                        <div class="mt-2 bg-slate-800/50 rounded-lg p-2.5">
                            <div class="flex items-center justify-between mb-1">
                                <p class="text-gray-300 text-xs font-medium">${trx.package_name}</p>
                                ${trx.package_status === 'available' ? 
                                    '<span class="text-[10px] text-green-400">✓ Available</span>' : 
                                    '<span class="text-[10px] text-red-400">✗ Not Available</span>'
                                }
                            </div>
                            ${trx.package_amount ? `<p class="text-gray-400 text-xs">${trx.package_amount}</p>` : ''}
                        </div>
                    ` : ''}
                </div>
                
                <!-- Game Info Grid -->
                <div class="grid grid-cols-2 gap-3">
                    <!-- ID Akun -->
                    <div>
                        <div class="flex items-center gap-1.5 mb-1.5">
                            <i class="fas fa-id-card text-blue-400 text-xs"></i>
                            <p class="text-gray-400 text-xs font-medium">ID Akun</p>
                        </div>
                        <p class="text-white font-semibold text-sm break-all">${trx.game_id || '-'}</p>
                    </div>
                    
                    <!-- Server ID -->
                    ${trx.server_id ? `
                        <div>
                            <div class="flex items-center gap-1.5 mb-1.5">
                                <i class="fas fa-server text-cyan-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">Server ID</p>
                            </div>
                            <p class="text-white font-semibold text-sm">${trx.server_id}</p>
                        </div>
                    ` : ''}
                </div>
                
                <!-- Payment Method -->
                ${trx.payment_method ? `
                    <div>
                        <div class="flex items-center gap-1.5 mb-1.5">
                            <i class="fas fa-credit-card text-amber-400 text-xs"></i>
                            <p class="text-gray-400 text-xs font-medium">Metode Pembayaran</p>
                        </div>
                        <p class="text-white font-semibold text-sm">${trx.payment_method}</p>
                    </div>
                ` : ''}
                
                <!-- Total Payment -->
                <div class="bg-gradient-to-r from-emerald-500/10 to-green-500/10 border border-emerald-500/20 rounded-xl p-4">
                    <div class="flex items-center gap-1.5 mb-2">
                        <i class="fas fa-wallet text-emerald-400 text-sm"></i>
                        <p class="text-gray-300 text-xs font-medium">Total Pembayaran</p>
                    </div>
                    <p class="text-white font-bold text-2xl">
                        ${currencySymbol} ${formatDisplayNumber(trx.price, trx.currency)}
                    </p>
                </div>
                
                <!-- Payment Proof or WhatsApp Notice -->
                ${!isManual && hasProof ? `
                    <div>
                        <div class="flex items-center gap-1.5 mb-2">
                            <i class="fas fa-image text-blue-400 text-xs"></i>
                            <p class="text-gray-400 text-xs font-medium">Bukti Transfer</p>
                        </div>
                        <img src="${proofImage}" class="proof-image border border-slate-700 bg-slate-800" 
                             onerror="this.src='https://via.placeholder.com/400x600/1e293b/f43f5e?text=Gambar+Tidak+Tersedia'"
                             alt="Bukti Transfer">
                        ${trx.payment_note ? `<p class="text-gray-400 text-xs mt-2 italic">Catatan: ${trx.payment_note}</p>` : ''}
                    </div>
                ` : !isManual && (trx.status === 'waiting_payment' || trx.status === 'checking') ? `
                    <div class="bg-amber-500/10 border border-amber-500/20 rounded-lg p-3">
                        <p class="text-amber-400 text-xs flex items-center gap-2">
                            <i class="fas fa-exclamation-circle"></i>
                            Customer akan mengirim bukti pembayaran via WhatsApp
                        </p>
                    </div>
                ` : ''}
                
                <!-- Action Buttons atau Status Display -->
                ${canApprove ? `
                    <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        <button onclick="confirmPayment(${trx.id})" 
                            class="flex-1 bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-600 hover:to-green-600 text-white px-5 py-2.5 rounded-lg font-semibold transition-all shadow-lg hover:shadow-xl text-sm">
                            <i class="fas fa-check mr-2"></i> Konfirmasi
                        </button>
                        
                        ${trx.status === 'checking' && hasProof ? `
                            <button onclick="markAsWaiting(${trx.id})" 
                                class="bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 text-white px-5 py-2.5 rounded-lg font-semibold transition-all text-sm">
                                <i class="fas fa-clock mr-2"></i> Tunda
                            </button>
                        ` : ''}
                        
                        <button onclick="rejectPayment(${trx.id})" 
                            class="flex-1 bg-gradient-to-r from-red-500 to-rose-500 hover:from-red-600 hover:to-rose-600 text-white px-5 py-2.5 rounded-lg font-semibold transition-all shadow-lg hover:shadow-xl text-sm">
                            <i class="fas fa-times mr-2"></i> Tolak
                        </button>
                    </div>
                ` : statusDisplay}
            </div>
        `;
    }

    // Create Package Info Component
    function createPackageInfo(trx) {
        const packageStatusBadge = trx.package_status === 'available' 
            ? `<span class="ml-2 px-2 py-1 bg-green-500/20 text-green-400 text-xs rounded-full font-medium">
                <i class="fas fa-check-circle mr-1"></i>Available
               </span>`
            : `<span class="ml-2 px-2 py-1 bg-red-500/20 text-red-400 text-xs rounded-full font-medium">
                <i class="fas fa-times-circle mr-1"></i>Not Available
               </span>`;
        
        return `
            <div class="bg-purple-500/10 border border-purple-500/20 rounded-xl p-4 mb-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-2">
                        <i class="fas fa-box text-purple-400"></i>
                        <p class="text-white font-semibold">Detail Paket</p>
                    </div>
                    ${packageStatusBadge}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-gray-400 text-sm">Nama Paket</p>
                        <p class="text-white font-bold">${trx.package_name}</p>
                    </div>
                    <div>
                        <p class="text-gray-400 text-sm">Isi Paket</p>
                        <p class="text-white font-bold">${trx.package_amount || '-'}</p>
                    </div>
                </div>
                ${trx.package_description ? `
                    <div class="mt-3">
                        <p class="text-gray-400 text-sm mb-1">Deskripsi</p>
                        <p class="text-gray-300 text-sm">${trx.package_description}</p>
                    </div>
                ` : ''}
            </div>
        `;
    }

    // Confirm Payment
    async function confirmPayment(id) {
        if (!confirm('Konfirmasi pembayaran sudah diterima via WhatsApp?')) return;
        
        try {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'confirm');
            formData.append('id', id);
            
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('✅ Pembayaran dikonfirmasi! Status diupdate.');
                closeModal();
                loadTransactions();
            } else {
                alert('Gagal: ' + data.message);
            }
        } catch (error) {
            console.error('Error confirming payment:', error);
            alert('Terjadi kesalahan');
        }
    }

    // Reject Payment
    async function rejectPayment(id) {
        const reason = prompt('Alasan penolakan:');
        if (!reason) return;
        
        try {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'reject');
            formData.append('id', id);
            formData.append('reason', reason);
            
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('❌ Pembayaran ditolak.');
                closeModal();
                loadTransactions();
            } else {
                alert('Gagal: ' + data.message);
            }
        } catch (error) {
            console.error('Error rejecting payment:', error);
            alert('Terjadi kesalahan');
        }
    }

    // Mark as Waiting
    async function markAsWaiting(id) {
        if (!confirm('Ubah status menjadi menunggu bukti via WhatsApp?')) return;
        
        try {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'mark_waiting');
            formData.append('id', id);
            
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert('Status diubah menjadi menunggu bukti');
                closeModal();
                loadTransactions();
            } else {
                alert('Gagal: ' + data.message);
            }
        } catch (error) {
            console.error('Error marking as waiting:', error);
            alert('Terjadi kesalahan');
        }
    }

    // ================ FUNGSI UNTUK BUAT TRANSAKSI MANUAL ================

    // Show create transaction modal
    function showCreateTransactionModal() {
        document.getElementById('createTransactionModal').classList.add('active');
        
        // Reset form
        document.getElementById('manualTransactionForm').reset();
        document.getElementById('packagesContainer').innerHTML = `
            <div class="text-center py-8 text-gray-400">
                <i class="fas fa-box-open text-3xl mb-3 opacity-50"></i>
                <p>Pilih produk terlebih dahulu</p>
                <p class="text-sm mt-1 opacity-70">Paket akan ditampilkan setelah memilih produk</p>
            </div>
        `;
        document.getElementById('selectedPackageId').value = '';
        document.getElementById('selectedPrice').value = '';
        document.getElementById('forceCreate').value = '0';
        document.getElementById('gameInputTypeSelected').value = 'dropdown';
        
        // Reset sections
        document.getElementById('gameDropdownSection').classList.remove('hidden');
        document.getElementById('gameManualSection').classList.add('hidden');
        document.getElementById('packageSection').classList.remove('hidden');
        document.getElementById('manualPriceSection').classList.add('hidden');
        document.getElementById('failedReasonSection').classList.add('hidden');
        
        selectedPackageId = null;
        selectedPrice = 0;
        selectedCurrency = 'IDR';
        selectedPackageData = null;
        pendingFormData = null;
        
        // Set default radio buttons
        document.querySelector('input[name="game_input_type"][value="dropdown"]').checked = true;
        document.querySelector('input[name="currency"][value="IDR"]').checked = true;
        document.querySelector('select[name="status"]').value = 'success';
    }

    // Close create modal
    function closeCreateModal() {
        document.getElementById('createTransactionModal').classList.remove('active');
        document.getElementById('manualTransactionForm').reset();
        document.getElementById('packagesContainer').innerHTML = `
            <div class="text-center py-8 text-gray-400">
                <i class="fas fa-box-open text-3xl mb-3 opacity-50"></i>
                <p>Pilih produk terlebih dahulu</p>
                <p class="text-sm mt-1 opacity-70">Paket akan ditampilkan setelah memilih produk</p>
            </div>
        `;
        document.getElementById('selectedPackageId').value = '';
        document.getElementById('selectedPrice').value = '';
        document.getElementById('forceCreate').value = '0';
        document.getElementById('gameInputTypeSelected').value = 'dropdown';
        
        // Reset sections
        document.getElementById('gameDropdownSection').classList.remove('hidden');
        document.getElementById('gameManualSection').classList.add('hidden');
        document.getElementById('packageSection').classList.remove('hidden');
        document.getElementById('manualPriceSection').classList.add('hidden');
        document.getElementById('failedReasonSection').classList.add('hidden');
        
        selectedPackageId = null;
        selectedPrice = 0;
        selectedPackageData = null;
        pendingFormData = null;
    }

    // Load packages for selected product
    async function loadPackages() {
        const productId = document.getElementById('productSelect').value;
        const currency = document.querySelector('input[name="currency"]:checked').value;
        selectedCurrency = currency;
        
        if (!productId) {
            document.getElementById('packagesContainer').innerHTML = `
                <div class="text-center py-8 text-gray-400">
                    <i class="fas fa-box-open text-3xl mb-3 opacity-50"></i>
                    <p>Pilih produk terlebih dahulu</p>
                    <p class="text-sm mt-1 opacity-70">Paket akan ditampilkan setelah memilih produk</p>
                </div>
            `;
            document.getElementById('selectedPackageId').value = '';
            document.getElementById('selectedPrice').value = '';
            selectedPackageId = null;
            selectedPrice = 0;
            selectedPackageData = null;
            return;
        }
        
        document.getElementById('packagesContainer').innerHTML = '<div class="text-center py-4"><div class="loading mx-auto"></div><p class="text-gray-400 mt-2">Loading packages...</p></div>';
        
        try {
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('action', 'get_packages');
            formData.append('product_id', productId);
            formData.append('currency', currency);
            
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success && data.data.length > 0) {
                let packagesHTML = '<label class="form-label">Pilih Paket <span class="text-red-400">*</span></label>';
                
                data.data.forEach(pkg => {
                    // Tentukan harga berdasarkan currency
                    let price = 0;
                    if (currency === 'MYR') {
                        price = pkg.price_myr ? parseFloat(pkg.price_myr) : parseFloat(pkg.price);
                    } else {
                        price = parseInt(pkg.price);
                    }
                    
                    const priceFormatted = currency === 'MYR' 
                        ? `RM ${price.toLocaleString('en-MY', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`
                        : `Rp ${price.toLocaleString('id-ID')}`;
                    
                    // Store package data in data attribute
                    const pkgData = {
                        id: pkg.id,
                        name: pkg.name,
                        amount: pkg.amount,
                        description: pkg.description || '',
                        status: pkg.status || 'available',
                        price: price
                    };
                    
                    // Escape untuk onclick HTML attribute dengan benar
                    const pkgDataStr = JSON.stringify(pkgData)
                        .replace(/\\/g, '\\\\')
                        .replace(/`/g, '\\`');
                    
                    packagesHTML += `
                        <div class="package-card ${pkg.status === 'unavailable' ? 'opacity-75' : ''}" 
                             onclick='selectPackage(\`${pkgDataStr}\`)' 
                             id="package-${pkg.id}">
                            ${getPackageStatusBadge(pkg.status)}
                            <div class="flex justify-between items-start">
                                <div class="flex-1 mr-3">
                                    <div class="flex items-center gap-2 mb-1">
                                        <p class="text-white font-semibold text-sm">${pkg.name}</p>
                                        ${pkg.status === 'unavailable' ? `
                                            <span class="text-red-400 text-xs bg-red-500/10 px-2 py-0.5 rounded">Not Available</span>
                                        ` : ''}
                                    </div>
                                    <p class="text-gray-300 text-sm">${pkg.amount}</p>
                                    ${pkg.description ? `
                                        <p class="package-description">${pkg.description}</p>
                                    ` : ''}
                                </div>
                                <div class="text-right">
                                    <p class="text-orange-400 font-bold text-lg">${priceFormatted}</p>
                                    <p class="text-gray-400 text-xs">${currency}</p>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                document.getElementById('packagesContainer').innerHTML = packagesHTML;
                
                // Reset selection
                document.getElementById('selectedPackageId').value = '';
                document.getElementById('selectedPrice').value = '';
                selectedPackageId = null;
                selectedPrice = 0;
                selectedPackageData = null;
                
                // Remove any existing selected package info
                const existingInfo = document.getElementById('selectedPackageInfo');
                if (existingInfo) {
                    existingInfo.remove();
                }
                
            } else {
                document.getElementById('packagesContainer').innerHTML = `
                    <div class="bg-amber-500/10 border border-amber-500/20 rounded-lg p-4 text-center">
                        <i class="fas fa-exclamation-triangle text-amber-400 text-xl mb-2"></i>
                        <p class="text-amber-400">Tidak ada paket tersedia untuk produk ini</p>
                        <p class="text-gray-400 text-sm mt-1">Silakan hubungi developer untuk menambahkan paket</p>
                    </div>
                `;
                document.getElementById('selectedPackageId').value = '';
                document.getElementById('selectedPrice').value = '';
                selectedPackageId = null;
                selectedPrice = 0;
                selectedPackageData = null;
            }
            
        } catch (error) {
            console.error('Error loading packages:', error);
            document.getElementById('packagesContainer').innerHTML = `
                <div class="bg-red-500/10 border border-red-500/20 rounded-lg p-4 text-center">
                    <i class="fas fa-times-circle text-red-400 text-xl mb-2"></i>
                    <p class="text-red-400">Error loading packages</p>
                </div>
            `;
        }
    }

    // Select package
    function selectPackage(packageDataStr) {
        try {
            const packageData = JSON.parse(packageDataStr);
            
            // Remove selected class from all packages
            document.querySelectorAll('.package-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked package
            const packageElement = document.getElementById(`package-${packageData.id}`);
            if (packageElement) {
                packageElement.classList.add('selected');
                
                // Scroll ke elemen yang dipilih
                packageElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            // Set selected values
            selectedPackageId = packageData.id;
            selectedPrice = packageData.price;
            selectedPackageData = packageData;
            
            document.getElementById('selectedPackageId').value = packageData.id;
            document.getElementById('selectedPrice').value = packageData.price;
            
            // Show selected package info
            showSelectedPackageInfo(packageData);
            
        } catch (error) {
            console.error('Error selecting package:', error);
            alert('Terjadi kesalahan saat memilih paket');
        }
    }
    
    function showSelectedPackageInfo(packageData) {
        const existingInfo = document.getElementById('selectedPackageInfo');
        if (existingInfo) {
            existingInfo.remove();
        }
        
        const currency = selectedCurrency === 'MYR' ? 'RM' : 'Rp';
        
        const infoHTML = `
            <div id="selectedPackageInfo" class="mt-4 ${packageData.status === 'available' ? 'bg-purple-500/10 border border-purple-500/30' : 'bg-red-500/10 border border-red-500/30'} rounded-xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-check-circle ${packageData.status === 'available' ? 'text-green-400' : 'text-red-400'}"></i>
                        <p class="text-white font-semibold">Paket Terpilih</p>
                    </div>
                    ${getPackageStatusBadge(packageData.status)}
                </div>
                
                ${packageData.status === 'unavailable' ? `
                    <div class="package-warning mb-3">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p><strong>Perhatian:</strong> Paket ini sedang dalam status NOT AVAILABLE. Transaksi tetap bisa dibuat jika diperlukan.</p>
                    </div>
                ` : ''}
                
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-gray-400">Nama Paket</p>
                        <p class="text-white font-semibold">${packageData.name}</p>
                    </div>
                    <div>
                        <p class="text-gray-400">Status</p>
                        <p class="${packageData.status === 'available' ? 'text-green-400 font-bold' : 'text-red-400 font-bold'}">
                            ${packageData.status === 'available' ? '✅ Available' : '❌ Unavailable'}
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-400">Isi Paket</p>
                        <p class="text-white font-semibold">${packageData.amount}</p>
                    </div>
                    <div>
                        <p class="text-gray-400">Harga Total</p>
                        <p class="text-orange-400 font-bold">${currency} ${packageData.price.toLocaleString()}</p>
                    </div>
                </div>
                
                ${packageData.description ? `
                    <div class="mt-3 pt-3 border-t ${packageData.status === 'available' ? 'border-purple-500/20' : 'border-red-500/20'}">
                        <p class="text-gray-400 text-sm mb-1">Deskripsi</p>
                        <p class="text-gray-300 text-sm">${packageData.description}</p>
                    </div>
                ` : ''}
            </div>
        `;
        
        document.getElementById('packagesContainer').insertAdjacentHTML('beforeend', infoHTML);
    }

    // Handle manual transaction form submission
    document.getElementById('manualTransactionForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Validasi input game
        const gameInputType = document.getElementById('gameInputTypeSelected').value;
        
        if (gameInputType === 'dropdown') {
            // Mode dropdown - validasi paket
            if (!selectedPackageId || selectedPrice <= 0) {
                alert('❌ Silakan pilih paket terlebih dahulu');
                return;
            }
            
            if (!selectedPackageData) {
                alert('❌ Data paket tidak lengkap. Silakan pilih ulang paket.');
                return;
            }
            
            // Jika paket unavailable, tampilkan konfirmasi
            if (selectedPackageData.status === 'unavailable' && document.getElementById('forceCreate').value === '0') {
                // Simpan form data untuk nanti
                pendingFormData = new FormData(this);
                
                // Tampilkan modal konfirmasi
                document.getElementById('confirmationModal').classList.add('active');
                return;
            }
        } else {
            // Mode manual - validasi input manual
            const gameName = document.querySelector('input[name="game_name_manual"]').value;
            const diamondAmount = document.querySelector('input[name="diamond_amount_manual"]').value;
            const priceManual = document.querySelector('input[name="price_manual"]').value;
            
            if (!gameName || !diamondAmount || !priceManual) {
                alert('❌ Silakan lengkapi semua field untuk game manual');
                return;
            }
            
            if (isNaN(priceManual) || parseFloat(priceManual) <= 0) {
                alert('❌ Harga harus berupa angka yang valid dan lebih dari 0');
                return;
            }
        }
        
        // Validasi game ID
        const gameId = document.querySelector('input[name="game_id"]').value;
        if (!gameId) {
            alert('❌ ID Akun tidak boleh kosong');
            return;
        }
        
        // Validasi status failed
        const status = document.querySelector('select[name="status"]').value;
        if (status === 'failed') {
            const failedReason = document.querySelector('input[name="failed_reason"]').value;
            if (!failedReason) {
                alert('❌ Silakan isi alasan untuk status failed');
                return;
            }
        }
        
        // Lanjutkan dengan proses pembuatan transaksi
        await processManualTransaction();
    });

    // Process manual transaction
    async function processManualTransaction() {
        const submitBtn = document.querySelector('#manualTransactionForm button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<div class="loading mx-auto"></div> Membuat...';
        submitBtn.disabled = true;
        
        try {
            let formData;
            if (pendingFormData) {
                formData = pendingFormData;
            } else {
                formData = new FormData(document.getElementById('manualTransactionForm'));
            }
            
            formData.append('ajax', '1');
            formData.append('action', 'create_manual');
            
            // Cek tipe input game
            const gameInputType = formData.get('game_input_type_selected');
            
            if (gameInputType === 'dropdown') {
                // Mode dropdown - pakai package
                formData.append('package_id', selectedPackageId);
                formData.append('price', selectedPrice);
                formData.append('currency', selectedCurrency);
            } else {
                // Mode manual - pakai input manual
                const priceManual = formData.get('price_manual');
                const currencyManual = formData.get('currency_manual');
                
                formData.append('price', priceManual);
                formData.append('currency', currencyManual);
                formData.append('package_id', 0); // 0 untuk menandakan paket manual
            }
            
            formData.append('force_create', document.getElementById('forceCreate').value);
            
            // Tambahkan failed reason ke admin_notes jika status failed
            const status = formData.get('status');
            if (status === 'failed') {
                const failedReason = formData.get('failed_reason');
                if (failedReason) {
                    let currentNotes = formData.get('admin_notes') || '';
                    currentNotes += (currentNotes ? ' ' : '') + `Transaksi failed: ${failedReason}`;
                    formData.set('admin_notes', currentNotes);
                }
            }
            
            const response = await fetch('', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update success modal dengan info paket
                let successMessage = `
                    <div class="text-center">
                        <p class="text-orange-400 font-mono font-bold text-lg">${data.order_code}</p>
                        <p class="text-gray-400 text-sm mt-1">Kode Order</p>
                    </div>
                `;
                
                // Tambahkan detail paket
                let packageDetails = '';
                if (data.package_info) {
                    const packageStatus = data.package_info.status === 'available' ? 
                        '<span class="text-green-400 text-xs">✓ Available</span>' : 
                        '<span class="text-red-400 text-xs">✗ Not Available</span>';
                    
                    packageDetails = `
                        <div class="mt-3 pt-3 border-t border-slate-700">
                            <p class="text-sm text-gray-300 mb-1">
                                <i class="fas fa-box mr-2"></i>${data.package_info.name}
                                ${packageStatus}
                            </p>
                            <p class="text-xs text-gray-400">${data.package_info.amount}</p>
                            ${data.package_info.description ? `<p class="text-xs text-gray-500 mt-1">${data.package_info.description}</p>` : ''}
                        </div>
                    `;
                } else if (formData.get('game_input_type_selected') === 'manual') {
                    const gameName = formData.get('game_name_manual');
                    const diamondAmount = formData.get('diamond_amount_manual');
                    packageDetails = `
                        <div class="mt-3 pt-3 border-t border-slate-700">
                            <p class="text-sm text-gray-300 mb-1">
                                <i class="fas fa-gamepad mr-2"></i>${gameName}
                            </p>
                            <p class="text-xs text-gray-400">${diamondAmount}</p>
                        </div>
                    `;
                }
                
                document.getElementById('packageDetails').innerHTML = packageDetails;
                document.getElementById('successOrderCode').innerHTML = successMessage;
                
                // Set judul dan pesan berdasarkan status paket
                if (selectedPackageData && selectedPackageData.status === 'unavailable') {
                    document.getElementById('successTitle').textContent = 'Transaksi Dibuat (Paket Not Available)';
                    document.getElementById('successMessage').textContent = 'Transaksi dibuat dengan paket yang tidak tersedia';
                } else if (status === 'failed') {
                    document.getElementById('successTitle').textContent = 'Transaksi Failed Dibuat';
                    document.getElementById('successMessage').textContent = 'Transaksi dengan status failed telah dibuat';
                } else {
                    document.getElementById('successTitle').textContent = 'Transaksi Berhasil!';
                    document.getElementById('successMessage').textContent = 'Transaksi telah berhasil dibuat';
                }
                
                document.getElementById('successModal').classList.add('active');
                currentOrderId = data.order_id;
                
                // Reset form
                showCreateTransactionModal();
                loadTransactions();
                document.getElementById('confirmationModal').classList.remove('active');
                
            } else {
                if (data.require_confirm) {
                    // Tampilkan modal konfirmasi
                    pendingFormData = new FormData(document.getElementById('manualTransactionForm'));
                    document.getElementById('confirmationModal').classList.add('active');
                } else {
                    alert('❌ Error: ' + data.message);
                }
            }
            
        } catch (error) {
            console.error('Error:', error);
            alert('❌ Terjadi kesalahan saat membuat transaksi');
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    }

    // Confirmation modal functions
    function cancelTransaction() {
        document.getElementById('confirmationModal').classList.remove('active');
        pendingFormData = null;
    }

    function forceCreateTransaction() {
        document.getElementById('forceCreate').value = '1';
        document.getElementById('confirmationModal').classList.remove('active');
        processManualTransaction();
    }

    // Success modal functions
    function createAnother() {
        document.getElementById('successModal').classList.remove('active');
        showCreateTransactionModal();
    }

    function closeSuccessModal() {
        document.getElementById('successModal').classList.remove('active');
    }

    // ================ FUNGSI UMUM ================

    // Close Modal
    function closeModal() {
        document.getElementById('transactionModal').classList.remove('active');
    }

    // Close modals when clicking outside
    const modals = ['transactionModal', 'createTransactionModal', 'confirmationModal', 'successModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    if (modalId === 'transactionModal') closeModal();
                    if (modalId === 'createTransactionModal') closeCreateModal();
                    if (modalId === 'confirmationModal') cancelTransaction();
                    if (modalId === 'successModal') closeSuccessModal();
                }
            });
        }
    });

    // Show Error
    function showError(message) {
        const tbody = document.getElementById('transactionsList');
        const cardsContainer = document.getElementById('transactionsCards');
        const errorContent = `
            <tr>
                <td colspan="8" class="table-cell text-center py-8">
                    <div class="text-center py-8 text-red-400">
                        <i class="fas fa-exclamation-triangle text-4xl mb-3"></i>
                        <p>${message}</p>
                    </div>
                </td>
            </tr>
        `;
        tbody.innerHTML = errorContent;
        cardsContainer.innerHTML = `
            <div class="text-center py-8 text-red-400">
                <i class="fas fa-exclamation-triangle text-4xl mb-3"></i>
                <p>${message}</p>
            </div>
        `;
    }

    // Initialize
    loadTransactions();
    
    // Auto refresh every 30 seconds
    setInterval(loadTransactions, 30000);
    </script>
</body>
</html>
