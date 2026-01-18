<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// Get current admin info
$admin = getCurrentAdmin();

// Handle API Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        switch ($_GET['action']) {
            case 'get':
                $stmt = $pdo->query("SELECT * FROM categories ORDER BY sort_order ASC, created_at DESC");
                $categories = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $categories]);
                break;
                
            case 'create':
                if (!isset($data['name']) || empty(trim($data['name']))) {
                    echo json_encode(['success' => false, 'message' => 'Nama kategori harus diisi']);
                    exit;
                }
                
                $name = trim($data['name']);
                $slug = isset($data['slug']) ? trim($data['slug']) : null;
                
                $checkStmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                $checkStmt->execute([$name]);
                
                if ($checkStmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Kategori dengan nama ini sudah ada']);
                    exit;
                }
                
                // Get next sort order
                $maxOrderStmt = $pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 as next_order FROM categories");
                $nextOrder = $maxOrderStmt->fetchColumn();
                
                $stmt = $pdo->prepare("INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, ?)");
                $stmt->execute([$name, $slug, $nextOrder]);
                
                echo json_encode(['success' => true, 'message' => 'Kategori berhasil ditambahkan', 'id' => $pdo->lastInsertId()]);
                break;
                
            case 'update':
                if (!isset($data['id']) || !isset($data['name']) || empty(trim($data['name']))) {
                    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
                    exit;
                }
                
                $id = (int)$data['id'];
                $name = trim($data['name']);
                $slug = isset($data['slug']) ? trim($data['slug']) : null;
                
                $checkStmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
                $checkStmt->execute([$id]);
                
                if (!$checkStmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Kategori tidak ditemukan']);
                    exit;
                }
                
                $checkNameStmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
                $checkNameStmt->execute([$name, $id]);
                
                if ($checkNameStmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Kategori dengan nama ini sudah ada']);
                    exit;
                }
                
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $id]);
                
                echo json_encode(['success' => true, 'message' => 'Kategori berhasil diupdate']);
                break;
                
            case 'update_order':
                if (!isset($data['items']) || !is_array($data['items'])) {
                    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
                    exit;
                }
                
                try {
                    $pdo->beginTransaction();
                    
                    foreach ($data['items'] as $item) {
                        if (!isset($item['id']) || !isset($item['sort_order'])) {
                            continue;
                        }
                        
                        $stmt = $pdo->prepare("UPDATE categories SET sort_order = ? WHERE id = ?");
                        $stmt->execute([(int)$item['sort_order'], (int)$item['id']]);
                    }
                    
                    $pdo->commit();
                    echo json_encode(['success' => true, 'message' => 'Urutan berhasil diperbarui']);
                } catch (Exception $e) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui urutan: ' . $e->getMessage()]);
                }
                break;
                
            case 'reset_order':
                try {
                    $pdo->beginTransaction();
                    
                    $stmt = $pdo->query("SELECT id FROM categories ORDER BY id ASC");
                    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $order = 1;
                    foreach ($categories as $id) {
                        $updateStmt = $pdo->prepare("UPDATE categories SET sort_order = ? WHERE id = ?");
                        $updateStmt->execute([$order, $id]);
                        $order++;
                    }
                    
                    $pdo->commit();
                    echo json_encode(['success' => true, 'message' => 'Urutan berhasil direset ke default']);
                } catch (Exception $e) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'message' => 'Gagal mereset urutan: ' . $e->getMessage()]);
                }
                break;
                
            case 'delete':
                if (!isset($data['id'])) {
                    echo json_encode(['success' => false, 'message' => 'ID kategori tidak valid']);
                    exit;
                }
                
                $id = (int)$data['id'];
                
                // Check if category exists
                $checkStmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
                $checkStmt->execute([$id]);
                
                if (!$checkStmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Kategori tidak ditemukan']);
                    exit;
                }
                
                // Start transaction
                $pdo->beginTransaction();
                
                try {
                    // First, get all product IDs with this category
                    $getProductsStmt = $pdo->prepare("SELECT id FROM products WHERE category_id = ?");
                    $getProductsStmt->execute([$id]);
                    $productIds = $getProductsStmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $deletedPaymentProofs = 0;
                    $deletedOrders = 0;
                    $deletedProducts = 0;
                    
                    if (!empty($productIds)) {
                        // Get all order IDs for these products
                        $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
                        $getOrdersStmt = $pdo->prepare("SELECT id FROM orders WHERE product_id IN ($placeholders)");
                        $getOrdersStmt->execute($productIds);
                        $orderIds = $getOrdersStmt->fetchAll(PDO::FETCH_COLUMN);
                        
                        // Delete payment proofs for these orders
                        if (!empty($orderIds)) {
                            $orderPlaceholders = str_repeat('?,', count($orderIds) - 1) . '?';
                            $deletePaymentProofsStmt = $pdo->prepare("DELETE FROM payment_proofs WHERE order_id IN ($orderPlaceholders)");
                            $deletePaymentProofsStmt->execute($orderIds);
                            $deletedPaymentProofs = $deletePaymentProofsStmt->rowCount();
                        }
                        
                        // Delete orders for these products
                        $deleteOrdersStmt = $pdo->prepare("DELETE FROM orders WHERE product_id IN ($placeholders)");
                        $deleteOrdersStmt->execute($productIds);
                        $deletedOrders = $deleteOrdersStmt->rowCount();
                    }
                    
                    // Delete all products with this category
                    $deleteProductsStmt = $pdo->prepare("DELETE FROM products WHERE category_id = ?");
                    $deleteProductsStmt->execute([$id]);
                    $deletedProducts = $deleteProductsStmt->rowCount();
                    
                    // Finally delete the category
                    $deleteCategoryStmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                    $deleteCategoryStmt->execute([$id]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    $message = 'Kategori berhasil dihapus';
                    $details = [];
                    if ($deletedProducts > 0) {
                        $details[] = "{$deletedProducts} produk";
                    }
                    if ($deletedOrders > 0) {
                        $details[] = "{$deletedOrders} orders";
                    }
                    if ($deletedPaymentProofs > 0) {
                        $details[] = "{$deletedPaymentProofs} bukti pembayaran";
                    }
                    if (!empty($details)) {
                        $message .= " (beserta " . implode(', ', $details) . ")";
                    }
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => $message,
                        'deleted_products' => $deletedProducts,
                        'deleted_orders' => $deletedOrders,
                        'deleted_payment_proofs' => $deletedPaymentProofs
                    ]);
                } catch (Exception $e) {
                    // Rollback on error
                    $pdo->rollBack();
                    throw $e;
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
        }
    } catch (PDOException $e) {
        error_log('PDO Error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server', 'error' => $e->getMessage()]);
    } catch (Exception $e) {
        error_log('General Error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server', 'error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vision9 Store - Kelola Kategori</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.css">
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

        .icon-option {
            width: 60px;
            height: 60px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .icon-option:hover {
            transform: scale(1.1);
        }

        .icon-option.selected {
            background: rgba(244, 63, 94, 0.2) !important;
            border: 2px solid #f43f5e !important;
        }
        
        /* Drag & Drop Styles */
        .cursor-move {
            cursor: grab;
        }
        
        .cursor-move:active {
            cursor: grabbing;
        }
        
        .sortable-ghost {
            opacity: 0.4;
            background: rgba(59, 130, 246, 0.1) !important;
            border: 2px dashed rgba(59, 130, 246, 0.5) !important;
        }
        
        .sortable-chosen {
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.5) !important;
            transform: rotate(2deg);
            z-index: 100;
        }
        
        .sortable-drag {
            opacity: 1 !important;
        }
        
        .order-badge {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        
        #sortModePanel {
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="min-h-screen">

    <!-- Sidebar -->
    <?php include __DIR__ . '/admin_navbar.php'; ?>

    <!-- Main Content -->
    <main class="main-content lg:ml-64 min-h-screen">
        <!-- Sort Mode Panel -->
        <div id="sortModePanel" class="hidden bg-gradient-to-r from-blue-900/20 to-cyan-900/20 border-b border-blue-800/30 p-4 backdrop-blur-sm">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-cyan-600 rounded-xl flex items-center justify-center">
                        <i class="fas fa-arrows-up-down text-white text-xl"></i>
                    </div>
                    <div>
                        <h4 class="text-white font-bold text-lg">Mode Pengurutan Aktif</h4>
                        <p class="text-blue-300 text-sm">Drag & drop untuk mengatur urutan kategori. Urutan akan tampil di halaman depan.</p>
                    </div>
                </div>
                <div class="flex space-x-3">
                    <button onclick="resetSortOrder()" class="bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white px-5 py-2.5 rounded-lg font-semibold transition-all flex items-center">
                        <i class="fas fa-rotate-left mr-2"></i> Reset
                    </button>
                    <button onclick="saveSortOrder()" class="bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white px-6 py-2.5 rounded-lg font-semibold transition-all flex items-center">
                        <i class="fas fa-save mr-2"></i> Simpan Urutan
                    </button>
                    <button onclick="toggleSortMode()" class="bg-gray-700 hover:bg-gray-600 text-white px-5 py-2.5 rounded-lg font-semibold transition-all flex items-center">
                        <i class="fas fa-times mr-2"></i> Batal
                    </button>
                </div>
            </div>
        </div>

        <!-- Header -->
        <header class="bg-slate-800 bg-opacity-30 backdrop-blur-sm border-b border-slate-700 border-opacity-50 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-white text-2xl font-bold">Kelola Kategori</h2>
                    <p class="text-gray-400 text-sm">Atur kategori game dan aplikasi</p>
                </div>
                <div class="flex space-x-3">
                    <button onclick="toggleSortMode()" id="sortModeBtn" class="bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 text-white px-6 py-3 rounded-xl font-semibold transition-all shadow-lg flex items-center">
                        <i class="fas fa-sort mr-2"></i> Atur Urutan
                    </button>
                    <button onclick="openCategoryModal()" class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-6 py-3 rounded-xl font-semibold transition-all shadow-lg flex items-center">
                        <i class="fas fa-plus mr-2"></i> Tambah Kategori
                    </button>
                </div>
            </div>
        </header>

        <!-- Categories List -->
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="categoriesList"></div>
            
            <!-- Empty State -->
            <div id="emptyState" class="hidden text-center py-20">
                <div class="w-24 h-24 mx-auto mb-6 bg-slate-800 rounded-full flex items-center justify-center">
                    <i class="fas fa-tags text-gray-600 text-4xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-white mb-3">Belum ada kategori</h3>
                <p class="text-gray-400 mb-6">Tambahkan kategori pertama Anda untuk mengatur produk game</p>
                <button onclick="openCategoryModal()" class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-8 py-3 rounded-xl font-semibold transition-all shadow-lg inline-flex items-center">
                    <i class="fas fa-plus mr-2"></i> Tambah Kategori Pertama
                </button>
            </div>
        </div>
    </main>

    <!-- Modal Tambah/Edit Kategori -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-xl font-bold" id="modalTitle">Tambah Kategori</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <form id="categoryForm" class="space-y-4">
                    <input type="hidden" id="categoryId">
                    
                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Nama Kategori <span class="text-red-400">*</span></label>
                        <input type="text" id="categoryName" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" placeholder="Contoh: MOBA, Battle Royale, RPG" required>
                        <p class="text-gray-500 text-xs mt-1">Nama akan ditampilkan di halaman depan</p>
                    </div>

                    <div>
                        <label class="text-gray-400 text-sm mb-3 block">Pilih Icon Kategori</label>
                        <div class="grid grid-cols-5 gap-3 max-h-96 overflow-y-auto p-2 border border-slate-700 rounded-lg" id="iconGrid"></div>
                        <p class="text-gray-500 text-xs mt-1">Icon dari Font Awesome. Klik untuk memilih</p>
                    </div>

                    <div class="flex space-x-3 pt-4 border-t border-slate-700">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-6 py-3 rounded-lg font-semibold transition-all flex items-center justify-center">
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

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
    <script>
        // Icons available
        const icons = [
            'fa-gamepad', 'fa-crosshairs', 'fa-chess', 'fa-dice', 'fa-puzzle-piece',
            'fa-trophy', 'fa-star', 'fa-crown', 'fa-fire', 'fa-bolt',
            'fa-heart', 'fa-rocket', 'fa-ghost', 'fa-dragon', 'fa-skull',
            'fa-shield', 'fa-sword', 'fa-wand-magic', 'fa-baseball', 'fa-football',
            'fa-basketball', 'fa-volleyball', 'fa-table-tennis', 'fa-dumbbell', 'fa-bicycle',
            'fa-car', 'fa-plane', 'fa-ship', 'fa-train', 'fa-motorcycle'
        ];

        // State management
        let categories = [];
        let selectedIcon = 'fa-gamepad';
        let editingId = null;
        let sortMode = false;
        let sortableInstance = null;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadCategories();
        });

        // Load Categories from Database
        async function loadCategories() {
            const grid = document.getElementById('categoriesList');
            const emptyState = document.getElementById('emptyState');
            
            grid.innerHTML = '<div class="col-span-full text-center py-12"><i class="fas fa-spinner fa-spin text-gray-400 text-4xl"></i></div>';
            
            try {
                const response = await fetch('?action=get', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    categories = data.data;
                    
                    if (categories.length === 0) {
                        grid.innerHTML = '';
                        emptyState.classList.remove('hidden');
                        return;
                    }
                    
                    emptyState.classList.add('hidden');
                    renderCategories();
                    
                    // Initialize Sortable if sort mode is active
                    if (sortMode) {
                        initSortable();
                    }
                } else {
                    showNotification(data.message || 'Gagal memuat kategori', 'error');
                    grid.innerHTML = '<div class="col-span-full text-center py-12"><p class="text-red-400">Gagal memuat kategori</p></div>';
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat memuat kategori', 'error');
                grid.innerHTML = '<div class="col-span-full text-center py-12"><p class="text-red-400">Terjadi kesalahan</p></div>';
            }
        }

        // Render categories to DOM
        function renderCategories() {
            const grid = document.getElementById('categoriesList');
            
            grid.innerHTML = categories.map((c, index) => `
                <div class="stat-card rounded-2xl p-6 ${sortMode ? 'cursor-move' : ''}" data-id="${c.id}" data-order="${c.sort_order}">
                    <!-- Header Section -->
                    <div class="mb-6">
                        <div class="flex items-center gap-4 mb-3">
                            ${sortMode ? `
                                <div class="order-badge flex-shrink-0">
                                    ${index + 1}
                                </div>
                            ` : ''}
                            
                            <!-- Icon Box -->
                            <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-amber-600 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg">
                                <i class="fas ${c.slug || 'fa-gamepad'} text-white text-2xl"></i>
                            </div>
                            
                            <!-- Category Info -->
                            <div class="flex-1 min-w-0">
                                <h4 class="text-white font-bold text-xl leading-tight mb-1">${escapeHtml(c.name)}</h4>
                                <p class="text-gray-400 text-sm flex items-center gap-1.5">
                                    <i class="fas ${c.slug || 'fa-gamepad'} text-xs"></i>
                                    <span class="font-mono text-xs">${c.slug || 'fa-gamepad'}</span>
                                </p>
                            </div>
                            
                            ${!sortMode ? `
                                <div class="flex-shrink-0">
                                    <span class="inline-block text-sm px-3 py-1.5 rounded-xl bg-slate-700/80 text-gray-300 font-bold border border-slate-600/50">
                                        #${c.sort_order}
                                    </span>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                    
                    <!-- Action Buttons dengan flex layout yang benar -->
                    <div class="flex gap-2 pt-4 border-t border-slate-700/50">
                        ${sortMode ? `
                            <!-- Sort Mode -->
                            <div class="flex-1 flex items-center justify-center bg-blue-500/10 border border-blue-500/20 rounded-xl py-3">
                                <span class="text-blue-300 text-sm font-semibold">
                                    <i class="fas fa-grip-vertical mr-2"></i>Drag untuk atur
                                </span>
                            </div>
                            <button onclick="deleteCategory(${c.id})" 
                                class="w-24 bg-red-500/10 hover:bg-red-500/20 text-red-400 hover:text-red-300 py-3 rounded-xl transition-all flex items-center justify-center border border-red-500/20 hover:border-red-500/30 font-semibold">
                                <i class="fas fa-trash mr-2"></i>
                                <span class="text-sm">Hapus</span>
                            </button>
                        ` : `
                            <!-- Normal Mode - Semua tombol flex-1 agar sama lebar -->
                            <button onclick="moveCategory(${c.id}, 'up')" 
                                class="flex-1 bg-slate-700/50 hover:bg-slate-600 disabled:opacity-30 disabled:cursor-not-allowed text-gray-300 hover:text-white py-3 rounded-xl transition-all flex flex-col items-center justify-center gap-1 border border-slate-600/50 hover:border-slate-500"
                                ${index === 0 ? 'disabled' : ''}>
                                <i class="fas fa-arrow-up text-sm"></i>
                                <span class="text-xs font-semibold">Naik</span>
                            </button>
                            
                            <button onclick="moveCategory(${c.id}, 'down')" 
                                class="flex-1 bg-slate-700/50 hover:bg-slate-600 disabled:opacity-30 disabled:cursor-not-allowed text-gray-300 hover:text-white py-3 rounded-xl transition-all flex flex-col items-center justify-center gap-1 border border-slate-600/50 hover:border-slate-500"
                                ${index === categories.length - 1 ? 'disabled' : ''}>
                                <i class="fas fa-arrow-down text-sm"></i>
                                <span class="text-xs font-semibold">Turun</span>
                            </button>
                            
                            <button onclick="editCategory(${c.id})" 
                                class="flex-1 bg-slate-700/50 hover:bg-slate-600 text-gray-300 hover:text-white py-3 rounded-xl transition-all flex flex-col items-center justify-center gap-1 border border-slate-600/50 hover:border-slate-500">
                                <i class="fas fa-edit text-sm"></i>
                                <span class="text-xs font-semibold">Edit</span>
                            </button>
                            
                            <button onclick="deleteCategory(${c.id})" 
                                class="flex-1 bg-red-500/10 hover:bg-red-500/20 text-red-400 hover:text-red-300 py-3 rounded-xl transition-all flex flex-col items-center justify-center gap-1 border border-red-500/20 hover:border-red-500/30">
                                <i class="fas fa-trash text-sm"></i>
                                <span class="text-xs font-semibold">Hapus</span>
                            </button>
                        `}
                    </div>
                </div>
            `).join('');
        }

        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Load Icons Grid
        function loadIconsGrid() {
            const grid = document.getElementById('iconGrid');
            grid.innerHTML = icons.map(icon => `
                <div onclick="selectIcon('${icon}')" class="icon-option bg-slate-700 rounded-lg flex items-center justify-center border-2 border-transparent hover:border-slate-500 ${icon === selectedIcon ? 'selected' : ''}" data-icon="${icon}" title="${icon}">
                    <i class="fas ${icon} text-white text-xl"></i>
                </div>
            `).join('');
        }

        // Select Icon
        function selectIcon(icon) {
            selectedIcon = icon;
            document.querySelectorAll('.icon-option').forEach(el => {
                el.classList.remove('selected');
                if (el.dataset.icon === icon) {
                    el.classList.add('selected');
                }
            });
        }

        // Toggle Sort Mode
        function toggleSortMode() {
            sortMode = !sortMode;
            const btn = document.getElementById('sortModeBtn');
            const panel = document.getElementById('sortModePanel');
            
            if (sortMode) {
                // Enter sort mode
                btn.innerHTML = '<i class="fas fa-times mr-2"></i> Keluar Mode Urutan';
                btn.className = 'bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white px-6 py-3 rounded-xl font-semibold transition-all shadow-lg flex items-center';
                panel.classList.remove('hidden');
                
                renderCategories();
                initSortable();
                
                // Scroll to top
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                // Exit sort mode
                btn.innerHTML = '<i class="fas fa-sort mr-2"></i> Atur Urutan';
                btn.className = 'bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 text-white px-6 py-3 rounded-xl font-semibold transition-all shadow-lg flex items-center';
                panel.classList.add('hidden');
                
                // Destroy Sortable
                if (sortableInstance) {
                    sortableInstance.destroy();
                    sortableInstance = null;
                }
                
                // Reload categories to exit sort mode
                loadCategories();
            }
        }

        // Initialize Sortable drag & drop
        function initSortable() {
            const grid = document.getElementById('categoriesList');
            
            // Destroy existing instance
            if (sortableInstance) {
                sortableInstance.destroy();
            }
            
            // Create new instance
            sortableInstance = new Sortable(grid, {
                animation: 150,
                handle: '.cursor-move',
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                dragClass: 'sortable-drag',
                onEnd: function(evt) {
                    // Update order numbers visually
                    updateVisualOrder();
                }
            });
        }

        // Update visual order numbers
        function updateVisualOrder() {
            const items = document.querySelectorAll('#categoriesList > div');
            items.forEach((item, index) => {
                const orderBadge = item.querySelector('.order-badge');
                if (orderBadge) {
                    orderBadge.textContent = index + 1;
                }
            });
        }

        // Save sort order to database
        async function saveSortOrder() {
            const items = document.querySelectorAll('#categoriesList > div');
            const sortData = [];
            
            items.forEach((item, index) => {
                const id = parseInt(item.dataset.id);
                sortData.push({
                    id: id,
                    sort_order: index + 1
                });
            });
            
            try {
                const response = await fetch('?action=update_order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ items: sortData })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Urutan kategori berhasil disimpan!', 'success');
                    
                    // Clear cache di frontend customers
                    try {
                        await fetch('../products?action=clear_cache', {
                            method: 'POST'
                        });
                    } catch (cacheError) {
                        console.log('Cache cleared');
                    }
                    
                    toggleSortMode(); // Exit sort mode
                    loadCategories(); // Reload with new order
                } else {
                    showNotification(data.message || 'Gagal menyimpan urutan', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat menyimpan urutan', 'error');
            }
        }

        // Reset sort order to default
        async function resetSortOrder() {
            if (!confirm('Reset urutan ke default? Urutan akan kembali seperti semula berdasarkan ID kategori.')) {
                return;
            }
            
            try {
                const response = await fetch('?action=reset_order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Urutan berhasil direset ke default!', 'success');
                    loadCategories(); // Reload with new order
                } else {
                    showNotification(data.message || 'Gagal mereset urutan', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat mereset urutan', 'error');
            }
        }

        // Move category up/down (manual buttons)
        async function moveCategory(id, direction) {
            const currentIndex = categories.findIndex(c => c.id == id);
            if (currentIndex === -1) return;
            
            const newIndex = direction === 'up' ? currentIndex - 1 : currentIndex + 1;
            
            // Check bounds
            if (newIndex < 0 || newIndex >= categories.length) {
                return;
            }
            
            // Swap sort_order values
            const tempOrder = categories[currentIndex].sort_order;
            categories[currentIndex].sort_order = categories[newIndex].sort_order;
            categories[newIndex].sort_order = tempOrder;
            
            // Swap array positions
            [categories[currentIndex], categories[newIndex]] = [categories[newIndex], categories[currentIndex]];
            
            // Send update to server
            const sortData = categories.map(c => ({
                id: c.id,
                sort_order: c.sort_order
            }));
            
            try {
                const response = await fetch('?action=update_order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ items: sortData })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('Urutan berhasil diubah!', 'success');
                    renderCategories(); // Re-render UI
                } else {
                    showNotification(data.message || 'Gagal mengubah urutan', 'error');
                    // Reload from server to sync
                    loadCategories();
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat mengubah urutan', 'error');
                loadCategories();
            }
        }

        // Open Modal for create/edit
        function openCategoryModal() {
            editingId = null;
            selectedIcon = 'fa-gamepad';
            document.getElementById('modalTitle').textContent = 'Tambah Kategori';
            document.getElementById('categoryForm').reset();
            document.getElementById('categoryId').value = '';
            loadIconsGrid();
            document.getElementById('categoryModal').classList.add('active');
        }

        // Edit Category
        function editCategory(id) {
            const category = categories.find(c => c.id == id);
            if (!category) {
                console.error('Category not found, ID:', id);
                showNotification('Kategori tidak ditemukan', 'error');
                return;
            }

            editingId = id;
            selectedIcon = category.slug || 'fa-gamepad';
            document.getElementById('modalTitle').textContent = 'Edit Kategori';
            document.getElementById('categoryId').value = id;
            document.getElementById('categoryName').value = category.name;
            loadIconsGrid();
            document.getElementById('categoryModal').classList.add('active');
        }

        // Delete Category
        async function deleteCategory(id) {
            const category = categories.find(c => c.id == id);
            if (!category) {
                showNotification('Kategori tidak ditemukan', 'error');
                return;
            }

            // Enhanced confirmation
            const confirmMessage = `⚠️ PERINGATAN!\n\nAnda akan menghapus kategori "${category.name}".\n\n❌ SEMUA YANG TERKAIT AKAN TERHAPUS:\n- BUKTI PEMBAYARAN\n- ORDERS\n- PRODUK\n- KATEGORI\n\n⚠️ TIDAK BISA DIBATALKAN!\n\nApakah Anda yakin ingin melanjutkan?`;
            
            if (!confirm(confirmMessage)) {
                return;
            }

            // Show loading state
            const deleteBtn = event.target.closest('button');
            const originalHTML = deleteBtn.innerHTML;
            deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            deleteBtn.disabled = true;

            try {
                const response = await fetch('?action=delete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: parseInt(id) })
                });

                const data = await response.json();

                if (data.success) {
                    showNotification(data.message, 'success');
                    loadCategories();
                } else {
                    console.error('Delete failed:', data);
                    showNotification(data.message || 'Gagal menghapus kategori', 'error');
                    // Restore button
                    deleteBtn.innerHTML = originalHTML;
                    deleteBtn.disabled = false;
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat menghapus kategori', 'error');
                // Restore button
                deleteBtn.innerHTML = originalHTML;
                deleteBtn.disabled = false;
            }
        }

        // Form Submit handler
        document.getElementById('categoryForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const name = document.getElementById('categoryName').value.trim();
            
            if (!name) {
                showNotification('Nama kategori harus diisi!', 'error');
                return;
            }

            const formData = {
                name: name,
                slug: selectedIcon
            };

            try {
                let response;
                
                if (editingId) {
                    // Update existing category
                    formData.id = parseInt(editingId);
                    response = await fetch('?action=update', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(formData)
                    });
                } else {
                    // Add new category
                    response = await fetch('?action=create', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(formData)
                    });
                }

                const data = await response.json();

                if (data.success) {
                    showNotification(editingId ? 'Kategori berhasil diupdate!' : 'Kategori berhasil ditambahkan!', 'success');
                    loadCategories();
                    closeModal();
                } else {
                    showNotification(data.message || 'Terjadi kesalahan', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan saat menyimpan kategori', 'error');
            }
        });

        // Close Modal
        function closeModal() {
            document.getElementById('categoryModal').classList.remove('active');
            document.getElementById('categoryForm').reset();
            editingId = null;
        }

        // Show Notification
        function showNotification(message, type = 'success') {
            const bgColor = type === 'success' ? 'bg-emerald-500' : 'bg-red-500';
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            const notification = document.createElement('div');
            notification.className = `fixed top-6 right-6 ${bgColor} text-white px-6 py-4 rounded-lg shadow-lg z-50 transform transition-all duration-300 flex items-center space-x-3`;
            notification.innerHTML = `
                <i class="fas ${icon} text-xl"></i>
                <span class="font-semibold">${escapeHtml(message)}</span>
            `;
            
            // Remove existing notifications
            document.querySelectorAll('.fixed.top-6.right-6').forEach(el => el.remove());
            
            document.body.appendChild(notification);

            // Auto remove after 3 seconds
            setTimeout(() => {
                notification.style.opacity = '0';
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Close modal when clicking outside
        document.getElementById('categoryModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Close modal with ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                if (sortMode) {
                    toggleSortMode();
                }
            }
        });
    </script>

</body>
</html>
