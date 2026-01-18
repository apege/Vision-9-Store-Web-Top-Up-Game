<?php
// Admin/products.php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// Get current admin info
$admin = getCurrentAdmin();

// Image upload function
function uploadImage($file) {
    $uploadDirAbsolute = $_SERVER['DOCUMENT_ROOT'] . '/assets/img/products/';
    $uploadDirRelative = '/assets/img/products/';
    
    if (!file_exists($uploadDirAbsolute)) {
        mkdir($uploadDirAbsolute, 0755, true);
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan. Hanya JPG, PNG, GIF, dan WEBP.'];
    }
    
    if ($file['size'] > 5000000) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 5MB)'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'product_' . time() . '_' . uniqid() . '.' . $extension;
    $filepathAbsolute = $uploadDirAbsolute . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepathAbsolute)) {
        chmod($filepathAbsolute, 0644);
        
        return [
            'success' => true, 
            'path' => $uploadDirRelative . $filename,
            'filename' => $filename
        ];
    }
    
    return ['success' => false, 'message' => 'Gagal upload file. Periksa permission folder.'];
}

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];
    
    // CREATE PRODUCT
    if ($action === 'create') {
        try {
            $category_id = $_POST['category_id'] ?? null;
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $image = '';
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadImage($_FILES['image']);
                if ($uploadResult['success']) {
                    $image = $uploadResult['path'];
                } else {
                    echo json_encode(['success' => false, 'message' => $uploadResult['message']]);
                    exit;
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, image, status) VALUES (?, ?, ?, ?, 'active')");
            $stmt->execute([$category_id, $name, $description, $image]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Game berhasil ditambahkan!',
                'id' => $pdo->lastInsertId()
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // UPDATE PRODUCT
    elseif ($action === 'update') {
        try {
            $product_id = $_POST['product_id'] ?? 0;
            $category_id = $_POST['category_id'] ?? null;
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $current_image = $_POST['current_image'] ?? '';
            
            $image = $current_image;
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = uploadImage($_FILES['image']);
                if ($uploadResult['success']) {
                    $image = $uploadResult['path'];
                    
                    if ($current_image && file_exists(__DIR__ . '/..' . $current_image)) {
                        unlink(__DIR__ . '/..' . $current_image);
                    }
                }
            }
            
            $stmt = $pdo->prepare("UPDATE products SET category_id = ?, name = ?, description = ?, image = ? WHERE id = ?");
            $stmt->execute([$category_id, $name, $description, $image, $product_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Game berhasil diupdate!'
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // DELETE PRODUCT
    elseif ($action === 'delete') {
        try {
            $id = $_GET['id'] ?? 0;
            
            $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Game berhasil dihapus!'
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // GET PACKAGES untuk product tertentu
    elseif ($action === 'get_packages') {
        try {
            $product_id = $_GET['product_id'] ?? 0;
            
            $stmt = $pdo->prepare("SELECT * FROM packages WHERE product_id = ? ORDER BY price ASC");
            $stmt->execute([$product_id]);
            $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'packages' => $packages]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // CREATE PACKAGE - DITAMBAH DESCRIPTION DAN STATUS
    elseif ($action === 'create_package') {
        try {
            $product_id = $_POST['product_id'] ?? 0;
            $name = $_POST['name'] ?? '';
            $amount = $_POST['amount'] ?? '';
            $price = $_POST['price'] ?? 0;
            $price_myr = $_POST['price_myr'] ?? 0;
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? 'available';
            
            $stmt = $pdo->prepare("INSERT INTO packages (product_id, name, amount, price, price_myr, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$product_id, $name, $amount, $price, $price_myr, $description, $status]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Paket berhasil ditambahkan!',
                'id' => $pdo->lastInsertId()
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // UPDATE PACKAGE - DITAMBAH DESCRIPTION DAN STATUS
    elseif ($action === 'update_package') {
        try {
            $package_id = $_POST['package_id'] ?? 0;
            $name = $_POST['name'] ?? '';
            $amount = $_POST['amount'] ?? '';
            $price = $_POST['price'] ?? 0;
            $price_myr = $_POST['price_myr'] ?? 0;
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? 'available';
            
            $stmt = $pdo->prepare("UPDATE packages SET name = ?, amount = ?, price = ?, price_myr = ?, description = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $amount, $price, $price_myr, $description, $status, $package_id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Paket berhasil diupdate!'
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // DELETE PACKAGE
    elseif ($action === 'delete_package') {
        try {
            $id = $_GET['id'] ?? 0;
            
            $stmt = $pdo->prepare("DELETE FROM packages WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Paket berhasil dihapus!'
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // TOGGLE PACKAGE STATUS
    elseif ($action === 'toggle_package_status') {
        try {
            $package_id = $_GET['id'] ?? 0;
            $new_status = $_GET['status'] ?? '';
            
            if (!in_array($new_status, ['available', 'unavailable'])) {
                echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE packages SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $package_id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Status paket berhasil diubah!'
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // SET ALL PACKAGES UNAVAILABLE - FITUR BARU
    elseif ($action === 'set_all_packages_unavailable') {
        try {
            $product_id = $_GET['product_id'] ?? 0;
            
            // Get current available packages count
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM packages WHERE product_id = ? AND status = 'available'");
            $stmt->execute([$product_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $available_count = $result['count'] ?? 0;
            
            if ($available_count === 0) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Tidak ada paket yang tersedia untuk diubah.'
                ]);
                exit;
            }
            
            // Update all packages to unavailable
            $stmt = $pdo->prepare("UPDATE packages SET status = 'unavailable' WHERE product_id = ? AND status = 'available'");
            $stmt->execute([$product_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => "Semua paket ($available_count) berhasil diubah menjadi Not Available!",
                'updated' => $available_count
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    
    // SET ALL PACKAGES AVAILABLE - FITUR BARU
    elseif ($action === 'set_all_packages_available') {
        try {
            $product_id = $_GET['product_id'] ?? 0;
            
            // Get current unavailable packages count
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM packages WHERE product_id = ? AND status = 'unavailable'");
            $stmt->execute([$product_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $unavailable_count = $result['count'] ?? 0;
            
            if ($unavailable_count === 0) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Tidak ada paket yang tidak tersedia untuk diubah.'
                ]);
                exit;
            }
            
            // Update all packages to available
            $stmt = $pdo->prepare("UPDATE packages SET status = 'available' WHERE product_id = ? AND status = 'unavailable'");
            $stmt->execute([$product_id]);
            
            echo json_encode([
                'success' => true, 
                'message' => "Semua paket ($unavailable_count) berhasil diubah menjadi Available!",
                'updated' => $unavailable_count
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

// Fetch all products dengan count packages
$stmt = $pdo->query("SELECT p.*, c.name as category_name,
                     (SELECT COUNT(*) FROM packages WHERE product_id = p.id) as package_count
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     WHERE p.status = 'active'
                     ORDER BY p.created_at DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all categories
$cat_stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vision9 Store - Kelola Game</title>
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
            max-width: 800px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .image-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 12px;
        }

        #imagePreview {
            display: none;
        }

        .currency-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            margin-right: 8px;
        }

        .currency-idr {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }

        .currency-myr {
            background: rgba(59, 130, 246, 0.15);
            color: #3b82f6;
        }
        
        .package-status-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-available {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }
        
        .status-unavailable {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #4b5563;
            transition: .4s;
            border-radius: 34px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: #10b981;
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        .bulk-action-btn {
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }
        
        .bulk-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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
                    <h2 class="text-white text-2xl font-bold">Kelola Game & Products</h2>
                    <p class="text-gray-400 text-sm">Tambah game dan atur paket top up (Multi Currency)</p>
                </div>
                <button onclick="openProductModal()" class="bg-gradient-to-r from-orange-500 to-amber-600 text-white px-6 py-3 rounded-xl font-semibold hover:from-orange-600 hover:to-amber-700 transition-all shadow-lg">
                    <i class="fas fa-plus mr-2"></i> Tambah Game
                </button>
            </div>
        </header>

        <div class="p-6">
            <!-- Search & Filter -->
            <div class="mb-6 flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <input type="text" id="searchGame" placeholder="Cari game..." class="w-full bg-slate-800 bg-opacity-50 text-white px-4 py-3 rounded-xl border border-slate-700 focus:border-orange-500 focus:outline-none" oninput="searchGames()">
                </div>
                <select id="filterCategory" onchange="filterByCategory()" class="bg-slate-800 bg-opacity-50 text-white px-4 py-3 rounded-xl border border-slate-700 focus:border-orange-500 focus:outline-none">
                    <option value="all">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Products Grid -->
            <div class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-6" id="productsList"></div>
        </div>
    </main>

    <!-- Modal Product -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-xl font-bold" id="modalTitle">Tambah Game/Product</h3>
                    <button onclick="closeModal('productModal')" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <form id="productForm" class="space-y-4" enctype="multipart/form-data">
                    <input type="hidden" id="productId" name="product_id">
                    <input type="hidden" id="currentImage" name="current_image">
                    
                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Kategori</label>
                        <select id="categorySelect" name="category_id" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" required>
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Nama Game/Product</label>
                        <input type="text" id="productName" name="name" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" required>
                    </div>
                    
                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Upload Gambar</label>
                        <input type="file" id="productImage" name="image" accept="image/*" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-orange-500 file:text-white hover:file:bg-orange-600 cursor-pointer" onchange="previewImage(event)">
                        <div id="imagePreview" class="mt-3">
                            <img id="previewImg" src="" class="image-preview">
                        </div>
                    </div>
                    
                    <div>
                        <label class="text-gray-400 text-sm mb-2 block">Deskripsi</label>
                        <textarea id="productDesc" name="description" rows="3" class="w-full bg-slate-700 text-white px-4 py-3 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none"></textarea>
                    </div>
                    
                    <div class="flex space-x-3 pt-4">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-orange-500 to-amber-600 text-white px-6 py-3 rounded-lg font-semibold hover:from-orange-600 hover:to-amber-700 transition-all">
                            <i class="fas fa-save mr-2"></i>Simpan
                        </button>
                        <button type="button" onclick="closeModal('productModal')" class="px-6 py-3 bg-slate-700 text-white rounded-lg hover:bg-slate-600 transition-all">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Packages -->
    <div id="packageModal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-xl font-bold" id="packageModalTitle">Kelola Paket Top Up</h3>
                    <button onclick="closeModal('packageModal')" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div class="mb-6 flex justify-between items-center">
                    <div class="flex space-x-2">
                        <button onclick="openAddPackageForm()" class="bg-gradient-to-r from-orange-500 to-amber-600 text-white px-4 py-2 rounded-lg font-semibold hover:from-orange-600 hover:to-amber-700 bulk-action-btn">
                            <i class="fas fa-plus mr-2"></i> Tambah Paket
                        </button>
                        <button onclick="setAllPackagesUnavailable()" class="bg-gradient-to-r from-amber-500 to-orange-600 text-white px-4 py-2 rounded-lg font-semibold hover:from-amber-600 hover:to-orange-700 bulk-action-btn">
                            <i class="fas fa-ban mr-2"></i> Set Semua Not Available
                        </button>
                        <button onclick="setAllPackagesAvailable()" class="bg-gradient-to-r from-emerald-500 to-teal-600 text-white px-4 py-2 rounded-lg font-semibold hover:from-emerald-600 hover:to-teal-700 bulk-action-btn">
                            <i class="fas fa-check mr-2"></i> Set Semua Available
                        </button>
                    </div>
                    <div class="text-sm text-gray-400">
                        <i class="fas fa-info-circle mr-1"></i>
                        Total: <span id="totalPackages">0</span> Paket |
                        <span id="availablePackages">0</span> Available |
                        <span id="unavailablePackages">0</span> Not Available
                    </div>
                </div>

                <!-- Form Add/Edit Package -->
                <div id="packageFormContainer" style="display: none;" class="mb-6 p-4 bg-slate-800 rounded-lg">
                    <form id="packageForm" class="space-y-3">
                        <input type="hidden" id="packageId" name="package_id">
                        <input type="hidden" id="packageProductId" name="product_id">
                        
                        <div>
                            <label class="text-gray-400 text-sm mb-2 block">Nama Paket</label>
                            <input type="text" id="packageName" name="name" placeholder="Contoh: Paket Basic" class="w-full bg-slate-700 text-white px-4 py-2 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" required>
                        </div>
                        
                        <div>
                            <label class="text-gray-400 text-sm mb-2 block">Jumlah Diamond/Item</label>
                            <input type="text" id="packageAmount" name="amount" placeholder="Contoh: 100 Diamond" class="w-full bg-slate-700 text-white px-4 py-2 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" required>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-gray-400 text-sm mb-2 block flex items-center">
                                    <span class="currency-badge currency-idr">IDR</span>
                                    Harga Rupiah
                                </label>
                                <input type="number" id="packagePrice" name="price" placeholder="15000" class="w-full bg-slate-700 text-white px-4 py-2 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none" required>
                            </div>
                            
                            <div>
                                <label class="text-gray-400 text-sm mb-2 block flex items-center">
                                    <span class="currency-badge currency-myr">MYR</span>
                                    Harga Ringgit
                                </label>
                                <input type="number" step="0.01" id="packagePriceMyr" name="price_myr" placeholder="4.50" class="w-full bg-slate-700 text-white px-4 py-2 rounded-lg border border-slate-600 focus:border-blue-500 focus:outline-none" required>
                            </div>
                        </div>
                        
                        <div>
                            <label class="text-gray-400 text-sm mb-2 block">Deskripsi Paket (Opsional)</label>
                            <textarea id="packageDescription" name="description" rows="2" placeholder="Contoh: Paket termurah untuk pemula, dapat 100 Diamond + 10 BP" class="w-full bg-slate-700 text-white px-4 py-2 rounded-lg border border-slate-600 focus:border-orange-500 focus:outline-none"></textarea>
                        </div>
                        
                        <div>
                            <label class="text-gray-400 text-sm mb-2 block flex items-center justify-between">
                                <span>Status Ketersediaan</span>
                                <span id="statusDisplay" class="package-status-badge status-available">Available</span>
                            </label>
                            <div class="flex items-center justify-between bg-slate-900 p-3 rounded-lg">
                                <span class="text-gray-300">Not Available</span>
                                <label class="toggle-switch">
                                    <input type="checkbox" id="packageStatus" name="status" checked value="available">
                                    <span class="toggle-slider"></span>
                                </label>
                                <span class="text-green-300">Tersedia</span>
                            </div>
                        </div>

                        <div class="bg-slate-900 bg-opacity-50 p-3 rounded-lg">
                            <p class="text-xs text-gray-400 mb-2">
                                <i class="fas fa-info-circle mr-1"></i> Tips Konversi Currency:
                            </p>
                            <div class="text-xs text-gray-500 space-y-1">
                                <div>• Rp 15,000 ≈ RM 4.50 (rate: 1 MYR ≈ Rp 3,300)</div>
                                <div>• Rp 50,000 ≈ RM 15.00</div>
                                <div>• Rp 100,000 ≈ RM 30.00</div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-2">
                            <button type="submit" class="flex-1 bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">
                                <i class="fas fa-save mr-1"></i> Simpan Paket
                            </button>
                            <button type="button" onclick="cancelPackageForm()" class="px-4 py-2 bg-slate-700 text-white rounded-lg hover:bg-slate-600">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Packages List -->
                <div id="packagesList" class="space-y-3"></div>
                
                <div class="mt-6">
                    <button onclick="closeModal('packageModal')" class="w-full bg-slate-700 text-white px-6 py-3 rounded-lg hover:bg-slate-600 transition-all">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let allProducts = <?= json_encode($products) ?>;
        let products = [...allProducts];
        let currentProductId = null;

        // Helper function untuk escape HTML
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Helper function untuk mencari product by ID
        function findProductById(id) {
            return products.find(p => p.id == id);
        }

        // Load Products
        function loadProducts() {
            const grid = document.getElementById('productsList');
            
            if (products.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-full text-center py-12">
                        <i class="fas fa-gamepad text-gray-600 text-6xl mb-4"></i>
                        <p class="text-gray-400 text-lg">Belum ada game tersedia</p>
                    </div>
                `;
                return;
            }
            
            grid.innerHTML = products.map(p => {
                let imagePath = p.image || '';
                if (imagePath && !imagePath.startsWith('http')) {
                    if (!imagePath.startsWith('/')) {
                        imagePath = '/' + imagePath;
                    }
                }
                if (!imagePath) {
                    imagePath = '/assets/img/default-game.jpg';
                }
                
                return `
                    <div class="stat-card rounded-2xl overflow-hidden">
                        <img src="${imagePath}" class="w-full h-36 sm:h-40 md:h-48 object-cover" 
                            onerror="this.src='/assets/img/default-game.jpg'">
                        <div class="p-3 sm:p-4">
                            <div class="flex items-start justify-between mb-2 gap-2">
                                <h4 class="text-white font-bold text-base sm:text-lg line-clamp-1">${escapeHtml(p.name)}</h4>
                                <span class="px-2 py-1 rounded-lg text-xs font-semibold bg-orange-500 bg-opacity-10 text-orange-400 whitespace-nowrap">
                                    ${escapeHtml(p.category_name || 'No Category')}
                                </span>
                            </div>
                            <p class="text-gray-400 text-xs sm:text-sm mb-3 line-clamp-2">${escapeHtml(p.description || 'Tidak ada deskripsi')}</p>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <button onclick="managePackages(${p.id}, '${escapeHtml(p.name)}')" class="w-full sm:flex-1 bg-blue-500 bg-opacity-20 text-blue-400 px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold hover:bg-opacity-30 transition-all">
                                    <i class="fas fa-box mr-1"></i> ${p.package_count || 0} Paket
                                </button>
                                <div class="flex gap-2">
                                    <button onclick="editProduct(${p.id})" class="flex-1 sm:flex-none bg-slate-700 text-gray-300 px-3 py-2 rounded-lg hover:bg-slate-600 transition-all text-xs sm:text-sm">
                                        <i class="fas fa-edit mr-1"></i> Edit
                                    </button>
                                    <button onclick="deleteProduct(${p.id})" class="bg-red-500 bg-opacity-20 text-red-400 px-3 py-2 rounded-lg hover:bg-opacity-30 transition-all text-xs sm:text-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Open Product Modal
        function openProductModal() {
            document.getElementById('modalTitle').textContent = 'Tambah Game/Product';
            document.getElementById('productForm').reset();
            document.getElementById('productId').value = '';
            document.getElementById('currentImage').value = '';
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('categorySelect').value = '';
            document.getElementById('productModal').classList.add('active');
        }

        // Edit Product
        function editProduct(id) {
            const product = findProductById(id);
            if (!product) {
                alert('Produk tidak ditemukan!');
                return;
            }
            
            document.getElementById('modalTitle').textContent = 'Edit Game/Product';
            document.getElementById('productId').value = product.id;
            document.getElementById('productName').value = product.name || '';
            document.getElementById('categorySelect').value = product.category_id || '';
            document.getElementById('productDesc').value = product.description || '';
            document.getElementById('currentImage').value = product.image || '';
            
            const imagePreview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            
            if (product.image && product.image.trim() !== '') {
                let imagePath = product.image.trim();
                if (!imagePath.startsWith('http') && !imagePath.startsWith('/')) {
                    imagePath = '/' + imagePath;
                }
                imagePreview.style.display = 'block';
                previewImg.src = imagePath;
                previewImg.onerror = function() {
                    this.src = '/assets/img/default-game.jpg';
                };
            } else {
                imagePreview.style.display = 'none';
                previewImg.src = '';
            }
            
            document.getElementById('productModal').classList.add('active');
        }

        // Delete Product
        function deleteProduct(id) {
            if (confirm('Yakin ingin menghapus game ini? Semua paket juga akan terhapus!')) {
                fetch('products.php?action=delete&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Game berhasil dihapus!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Terjadi kesalahan: ' + error);
                });
            }
        }

        // Preview Image
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').style.display = 'block';
                    document.getElementById('previewImg').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        }

        // Submit Product Form
        document.getElementById('productForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const productId = document.getElementById('productId').value;
            
            const url = productId ? 
                'products.php?action=update' : 
                'products.php?action=create';
            
            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Terjadi kesalahan: ' + error);
            });
        });

        // ========== PACKAGES MANAGEMENT ==========
        
        // Toggle switch handler
        document.getElementById('packageStatus').addEventListener('change', function() {
            const statusDisplay = document.getElementById('statusDisplay');
            if (this.checked) {
                this.value = 'available';
                statusDisplay.textContent = 'Available';
                statusDisplay.className = 'package-status-badge status-available';
            } else {
                this.value = 'unavailable';
                statusDisplay.textContent = 'Not Available';
                statusDisplay.className = 'package-status-badge status-unavailable';
            }
        });

        // Manage Packages
        function managePackages(productId, productName) {
            currentProductId = productId;
            document.getElementById('packageModalTitle').textContent = `Kelola Paket: ${productName}`;
            document.getElementById('packageFormContainer').style.display = 'none';
            document.getElementById('packageProductId').value = productId;
            
            loadPackages(productId);
            document.getElementById('packageModal').classList.add('active');
        }

        // Load Packages with Multi Currency Display
        function loadPackages(productId) {
            fetch(`products.php?action=get_packages&product_id=${productId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const list = document.getElementById('packagesList');
                    
                    // Update statistics
                    const total = data.packages.length;
                    const available = data.packages.filter(p => p.status === 'available').length;
                    const unavailable = total - available;
                    
                    document.getElementById('totalPackages').textContent = total;
                    document.getElementById('availablePackages').textContent = available;
                    document.getElementById('unavailablePackages').textContent = unavailable;
                    
                    if (data.packages.length === 0) {
                        list.innerHTML = `
                            <div class="text-center py-8">
                                <i class="fas fa-box-open text-gray-600 text-4xl mb-3"></i>
                                <p class="text-gray-400">Belum ada paket. Tambahkan paket pertama!</p>
                            </div>
                        `;
                        return;
                    }
                    
                    list.innerHTML = data.packages.map(pkg => {
                        const priceIDR = parseInt(pkg.price || 0);
                        const priceMYR = parseFloat(pkg.price_myr || 0);
                        const isAvailable = pkg.status === 'available';
                        const statusClass = isAvailable ? 'status-available' : 'status-unavailable';
                        const statusText = isAvailable ? 'Available' : 'Not Available';
                        const toggleColor = isAvailable ? 'yellow' : 'emerald';
                        const toggleIcon = isAvailable ? 'times' : 'check';
                        const toggleTitle = isAvailable ? 'Set Not Available' : 'Set Available';
                        
                        return `
                        <div class="bg-slate-800 p-4 rounded-lg hover:bg-slate-700 transition-all ${!isAvailable ? 'opacity-75' : ''}">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex-1">
                                    <div class="flex items-center space-x-3 mb-2">
                                        <span class="px-3 py-1 bg-orange-500 bg-opacity-20 text-orange-400 rounded-lg text-xs font-semibold">
                                            ${escapeHtml(pkg.amount)}
                                        </span>
                                        <h4 class="text-white font-semibold">${escapeHtml(pkg.name)}</h4>
                                        <span class="package-status-badge ${statusClass}">${statusText}</span>
                                    </div>
                                    
                                    ${pkg.description ? `
                                    <div class="mb-2">
                                        <p class="text-gray-300 text-sm">${escapeHtml(pkg.description)}</p>
                                    </div>
                                    ` : ''}
                                    
                                    <div class="space-y-1">
                                        <div class="flex items-center space-x-2">
                                            <span class="currency-badge currency-idr">IDR</span>
                                            <span class="text-emerald-400 font-bold text-base">
                                                Rp ${priceIDR.toLocaleString('id-ID')}
                                            </span>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span class="currency-badge currency-myr">MYR</span>
                                            <span class="text-blue-400 font-bold text-base">
                                                RM ${priceMYR.toFixed(2)}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="togglePackageStatus(${pkg.id}, '${pkg.status}')" class="px-3 py-2" title="${toggleTitle}">
                                        <i class="fas fa-${toggleIcon} text-${toggleColor}-400 hover:text-${toggleColor}-300"></i>
                                    </button>
                                    <button onclick='editPackage(${JSON.stringify(pkg)})' class="text-blue-400 hover:text-blue-300 px-3 py-2" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deletePackage(${pkg.id})" class="text-red-400 hover:text-red-300 px-3 py-2" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `}).join('');
                }
            });
        }

        // Set ALL Packages to Not Available
        function setAllPackagesUnavailable() {
            if (!confirm('Yakin ingin mengubah SEMUA paket dalam game ini menjadi NOT AVAILABLE?\n\nTindakan ini akan mengubah semua paket yang tersedia menjadi tidak tersedia.')) {
                return;
            }
            
            fetch(`products.php?action=set_all_packages_unavailable&product_id=${currentProductId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`Berhasil! ${data.updated} paket diubah menjadi Not Available.`);
                    // Reload packages list
                    loadPackages(currentProductId);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan: ' + error);
            });
        }

        // Set ALL Packages to Available
        function setAllPackagesAvailable() {
            if (!confirm('Yakin ingin mengubah SEMUA paket dalam game ini menjadi AVAILABLE?\n\nTindakan ini akan mengubah semua paket yang tidak tersedia menjadi tersedia.')) {
                return;
            }
            
            fetch(`products.php?action=set_all_packages_available&product_id=${currentProductId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`Berhasil! ${data.updated} paket diubah menjadi Available.`);
                    loadPackages(currentProductId);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan: ' + error);
            });
        }

        // Toggle Package Status
        function togglePackageStatus(packageId, currentStatus) {
            console.log('Toggle status called:', packageId, 'Current status:', currentStatus);
            
            // Determine new status based on current status
            let newStatus;
            let statusText;
            
            if (currentStatus === 'available') {
                newStatus = 'unavailable';
                statusText = 'not available';
            } else {
                newStatus = 'available';
                statusText = 'available';
            }
            
            console.log('New status will be:', newStatus);
            
            if (confirm(`Yakin ingin mengubah status paket menjadi ${statusText}?`)) {
                fetch(`products.php?action=toggle_package_status&id=${packageId}&status=${newStatus}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Status paket berhasil diubah!');
                        // Reload packages
                        loadPackages(currentProductId);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan: ' + error);
                });
            }
        }

        // Open Add Package Form
        function openAddPackageForm() {
            document.getElementById('packageForm').reset();
            document.getElementById('packageId').value = '';
            document.getElementById('packageProductId').value = currentProductId;
            document.getElementById('packageStatus').checked = true;
            document.getElementById('packageStatus').value = 'available';
            document.getElementById('statusDisplay').textContent = 'Available';
            document.getElementById('statusDisplay').className = 'package-status-badge status-available';
            document.getElementById('packageFormContainer').style.display = 'block';
            document.querySelector('#packageForm button[type="submit"]').innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Paket';
        }

        // Edit Package
        function editPackage(pkg) {
            document.getElementById('packageId').value = pkg.id;
            document.getElementById('packageProductId').value = pkg.product_id;
            document.getElementById('packageName').value = pkg.name;
            document.getElementById('packageAmount').value = pkg.amount;
            document.getElementById('packagePrice').value = pkg.price;
            document.getElementById('packagePriceMyr').value = pkg.price_myr || 0;
            document.getElementById('packageDescription').value = pkg.description || '';
            
            // Set status toggle
            const isAvailable = pkg.status === 'available';
            document.getElementById('packageStatus').checked = isAvailable;
            document.getElementById('packageStatus').value = isAvailable ? 'available' : 'unavailable';
            
            const statusDisplay = document.getElementById('statusDisplay');
            statusDisplay.textContent = isAvailable ? 'Available' : 'Not Available';
            statusDisplay.className = isAvailable ? 'package-status-badge status-available' : 'package-status-badge status-unavailable';
            
            document.getElementById('packageFormContainer').style.display = 'block';
            document.querySelector('#packageForm button[type="submit"]').innerHTML = '<i class="fas fa-save mr-1"></i> Update Paket';
        }

        // Cancel Package Form
        function cancelPackageForm() {
            document.getElementById('packageForm').reset();
            document.getElementById('packageFormContainer').style.display = 'none';
        }

        // Submit Package Form
        document.getElementById('packageForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const packageId = document.getElementById('packageId').value;
            
            const url = packageId ? 
                'products.php?action=update_package' : 
                'products.php?action=create_package';
            
            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    cancelPackageForm();
                    loadPackages(currentProductId);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Terjadi kesalahan: ' + error);
            });
        });

        // Delete Package
        function deletePackage(id) {
            if (confirm('Yakin ingin menghapus paket ini?')) {
                fetch('products.php?action=delete_package&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Paket berhasil dihapus!');
                        loadPackages(currentProductId);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Terjadi kesalahan: ' + error);
                });
            }
        }

        // Search Games
        function searchGames() {
            const query = document.getElementById('searchGame').value.toLowerCase();
            products = allProducts.filter(p => 
                p.name.toLowerCase().includes(query) ||
                (p.category_name && p.category_name.toLowerCase().includes(query))
            );
            loadProducts();
        }

        // Filter by Category
        function filterByCategory() {
            const categoryId = document.getElementById('filterCategory').value;
            
            if (categoryId === 'all') {
                products = [...allProducts];
            } else {
                products = allProducts.filter(p => p.category_id == categoryId);
            }
            
            loadProducts();
        }

        // Close Modal
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Initialize
        loadProducts();
        
        console.log('Products loaded:', products);
    </script>

</body>
</html>
