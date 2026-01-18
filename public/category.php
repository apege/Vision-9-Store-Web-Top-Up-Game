<?php
// public/category.php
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

// ============================================
// CATEGORY MODEL
// ============================================
class Category
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function getBySlug($slug)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, slug, created_at 
                FROM categories 
                WHERE slug = ?
            ");
            $stmt->execute([$slug]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Category::getBySlug Error: " . $e->getMessage());
            return null;
        }
    }

    public function getAllActive()
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, name, slug, created_at 
                FROM categories 
                ORDER BY name ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Category::getAllActive Error: " . $e->getMessage());
            return [];
        }
    }
}

// ============================================
// PRODUCT MODEL
// ============================================
class Product
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function getByCategory($categoryId)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    p.id,
                    p.category_id,
                    p.name,
                    p.description,
                    p.image,
                    p.status,
                    p.created_at,
                    c.name as category_name,
                    c.slug as category_slug,
                    (SELECT MIN(price) FROM packages WHERE product_id = p.id) as min_price_idr,
                    (SELECT MIN(price_myr) FROM packages WHERE product_id = p.id) as min_price_myr
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.category_id = ? AND p.status = 'active'
                ORDER BY p.name ASC
            ");
            $stmt->execute([$categoryId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Product::getByCategory Error: " . $e->getMessage());
            return [];
        }
    }
}

// Initialize models
$categoryModel = new Category($pdo);
$productModel = new Product($pdo);

// Get category slug from URL
$categorySlug = $_GET['slug'] ?? '';

if (empty($categorySlug)) {
    header('Location: products.php');
    exit;
}

// Get category details
$category = $categoryModel->getBySlug($categorySlug);

if (!$category) {
    header('Location: products.php');
    exit;
}

// Get all products in this category
$products = $productModel->getByCategory($category['id']);

// Get all categories for sidebar/filter
$allCategories = $categoryModel->getAllActive();

// Get user's preferred currency from session or default to IDR
$preferredCurrency = $_SESSION['currency'] ?? 'IDR';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['name']); ?> - Vision9 Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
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

        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(255, 45, 110, 0.3);
            border-color: rgba(255, 45, 110, 0.5);
        }

        .shimmer {
            position: relative;
            overflow: hidden;
        }

        .shimmer::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            100% {
                left: 100%;
            }
        }

        :root {
            --brand-dark: #C2410C;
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
            color: var(--brand-pink);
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
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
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

        .category-chip {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.7);
        }

        .category-chip:hover {
            border-color: var(--brand-pink);
            color: white;
        }

        .category-chip.active {
            background: linear-gradient(135deg, var(--brand-gradient-from) 0%, var(--brand-gradient-to) 100%);
            color: white;
            border-color: transparent;
            box-shadow: 0 4px 15px rgba(255, 45, 110, 0.35);
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white">
    <?php require_once 'view/navbar.php'; ?>

    <!-- Main Content -->
    <div class="container mx-auto px-4 lg:px-8 pt-28 pb-16">
        <!-- Breadcrumb -->
        <div class="mb-8">
            <nav class="flex items-center space-x-2 text-sm">
                <a href="index.php" class="text-gray-400 hover:text-white transition">Home</a>
                <span class="text-gray-600">›</span>
                <a href="products.php" class="text-gray-400 hover:text-white transition">Produk</a>
                <span class="text-gray-600">›</span>
                <span class="text-white"><?php echo htmlspecialchars($category['name']); ?></span>
            </nav>
        </div>

        <!-- Header Section -->
        <div class="mb-12">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div>
                    <h1 class="text-4xl md:text-5xl font-bold text-white mb-3">
                        <?php echo htmlspecialchars($category['name']); ?>
                    </h1>
                    <p class="text-gray-400 text-lg">
                        Temukan <?php echo count($products); ?> game terbaik di kategori ini
                    </p>
                </div>

                <!-- Currency Switcher -->
                <div class="currency-switcher">
                    <button class="currency-btn <?php echo $preferredCurrency === 'IDR' ? 'active' : ''; ?>"
                        onclick="switchCurrency('IDR')">
                        🇮🇩 IDR
                    </button>
                    <button class="currency-btn <?php echo $preferredCurrency === 'MYR' ? 'active' : ''; ?>"
                        onclick="switchCurrency('MYR')">
                        🇲🇾 MYR
                    </button>
                </div>
            </div>
        </div>

        <!-- Category Filter -->
        <div class="mb-8">
            <div class="flex items-center gap-3 overflow-x-auto pb-4">
                <a href="products.php" class="category-chip whitespace-nowrap">
                    Semua Kategori
                </a>
                <?php foreach ($allCategories as $cat): ?>
                    <a href="category.php?slug=<?php echo htmlspecialchars($cat['slug']); ?>"
                        class="category-chip whitespace-nowrap <?php echo $cat['slug'] === $categorySlug ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Products Grid -->
        <?php if (empty($products)): ?>
            <div class="text-center py-20">
                <div class="text-6xl mb-4">🎮</div>
                <h3 class="text-2xl font-bold text-white mb-2">Belum ada produk</h3>
                <p class="text-gray-400 mb-6">Produk untuk kategori ini sedang dalam proses penambahan</p>
                <a href="products.php" class="btn-brand px-6 py-3 rounded-lg font-semibold inline-block transition">
                    Lihat Produk Lainnya
                </a>
            </div>
        <?php else: ?>
            <div id="productsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <!-- Products will be loaded here via JavaScript -->
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <script>
        const productsData = <?php echo json_encode($products); ?>;
        let currentCurrency = '<?php echo $preferredCurrency; ?>';
        const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;

        document.addEventListener('DOMContentLoaded', function () {
            loadProducts();
        });

        function switchCurrency(currency) {
            currentCurrency = currency;

            // Update UI buttons
            document.querySelectorAll('.currency-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Save to session via AJAX
            fetch('category.php?action=set_currency', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ currency: currency })
            });

            // Reload products with new currency
            loadProducts();
        }

        function formatPrice(product) {
            if (currentCurrency === 'MYR') {
                const price = parseFloat(product.min_price_myr || 0);
                if (price === 0) return '<span class="text-gray-500">Harga belum diset</span>';
                return `<span class="price-badge price-badge-myr">MYR</span>RM ${price.toFixed(2)}`;
            } else {
                const price = parseInt(product.min_price_idr || 0);
                if (price === 0) return '<span class="text-gray-500">Harga belum diset</span>';
                return `<span class="price-badge price-badge-idr">IDR</span>Rp ${price.toLocaleString('id-ID')}`;
            }
        }

        function loadProducts() {
            const grid = document.getElementById('productsGrid');
            if (!grid) return;

            grid.innerHTML = productsData.map(product => createProductCard(product)).join('');
        }

        function createProductCard(product) {
            let imageUrl = product.image;

            if (imageUrl && !imageUrl.startsWith('http')) {
                // Hapus /public kalo ada
                imageUrl = imageUrl.replace('/public', '');

                // Pastikan path dimulai dengan /
                if (!imageUrl.startsWith('/')) {
                    imageUrl = '/' + imageUrl;
                }

                // JANGAN tambahin /public karena assets ada di root public_html
                // imageUrl udah jadi: /assets/img/products/xxx.jpg
            } else if (!imageUrl) {
                imageUrl = 'https://via.placeholder.com/400x300?text=' + encodeURIComponent(product.name);
            }

            const priceText = formatPrice(product);

            if (isLoggedIn) {
                return `
                    <a href="product-detail.php?id=${product.id}" class="block">
                        <div class="card-gradient rounded-2xl overflow-hidden card-hover cursor-pointer shimmer h-full">
                            <div class="relative">
                                <img src="${imageUrl}" alt="${product.name}" class="w-full h-48 object-cover" onerror="this.src='https://via.placeholder.com/400x300?text=${encodeURIComponent(product.name)}'">
                            </div>
                            <div class="p-5">
                                <h3 class="text-white font-bold text-xl mb-2">${product.name}</h3>
                                <p class="text-gray-400 text-sm mb-4 line-clamp-2">${product.description || 'Top up game terpercaya'}</p>
                                <div class="flex items-center justify-between">
                                    <span class="text-brand font-semibold text-sm">Mulai dari ${priceText}</span>
                                    <button class="btn-brand px-4 py-2 rounded-lg text-sm font-semibold transition">
                                        Top Up
                                    </button>
                                </div>
                            </div>
                        </div>
                    </a>
                `;
            } else {
                return `
                    <div onclick="handleProductClick(${product.id})" class="block cursor-pointer">
                        <div class="card-gradient rounded-2xl overflow-hidden card-hover shimmer h-full">
                            <div class="relative">
                                <img src="${imageUrl}" alt="${product.name}" class="w-full h-48 object-cover" onerror="this.src='https://via.placeholder.com/400x300?text=${encodeURIComponent(product.name)}'">
                            </div>
                            <div class="p-5">
                                <h3 class="text-white font-bold text-xl mb-2">${product.name}</h3>
                                <p class="text-gray-400 text-sm mb-4 line-clamp-2">${product.description || 'Top up game terpercaya'}</p>
                                <div class="flex items-center justify-between">
                                    <span class="text-brand font-semibold text-sm">Mulai dari ${priceText}</span>
                                    <button class="btn-brand px-4 py-2 rounded-lg text-sm font-semibold transition">
                                        Top Up
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }
        }

        function handleProductClick(productId) {
            if (confirm('Anda harus login terlebih dahulu untuk melakukan pemesanan.\n\nLogin sekarang?')) {
                sessionStorage.setItem('intended_product', productId);
                window.location.href = 'login.php';
            }
        }
    </script>
</body>

</html>