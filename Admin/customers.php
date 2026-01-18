<?php
    require_once __DIR__ . '/../config/auth.php';
    require_once __DIR__ . '/../config/database.php';

    // Get current admin info
    $admin = getCurrentAdmin();

    // Fetch customers data from database
    function getCustomersData($pdo) {
        $query = "
            SELECT 
                u.id,
                u.name,
                u.email,
                u.phone,
                u.created_at as join_date,
                COUNT(o.id) as transactions,
                COALESCE(SUM(CASE WHEN o.status = 'success' THEN o.price ELSE 0 END), 0) as total_spent,
                MAX(o.created_at) as last_transaction,
                (
                    SELECT p.name 
                    FROM orders o2 
                    JOIN products p ON o2.product_id = p.id 
                    WHERE o2.user_id = u.id AND o2.status = 'success'
                    GROUP BY p.id 
                    ORDER BY COUNT(*) DESC 
                    LIMIT 1
                ) as favorite_game
            FROM users u
            LEFT JOIN orders o ON u.id = o.user_id
            WHERE u.role = 'customer'
            GROUP BY u.id, u.name, u.email, u.phone, u.created_at
            ORDER BY u.created_at DESC
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Get statistics WITH real data
    function getCustomerStats($pdo) {
        // Total customers
        $totalQuery = "SELECT COUNT(*) as total FROM users WHERE role = 'customer'";
        $totalStmt = $pdo->prepare($totalQuery);
        $totalStmt->execute();
        $totalCustomers = $totalStmt->fetch()['total'];

        // Active customers (yang pernah transaksi dalam 30 hari terakhir)
        $activeQuery = "
            SELECT COUNT(DISTINCT u.id) as active 
            FROM users u
            JOIN orders o ON u.id = o.user_id
            WHERE u.role = 'customer' 
            AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND o.status = 'success'
        ";
        $activeStmt = $pdo->prepare($activeQuery);
        $activeStmt->execute();
        $activeCustomers = $activeStmt->fetch()['active'];

        // Total transactions (success)
        $transQuery = "
            SELECT COUNT(*) as total 
            FROM orders 
            WHERE status = 'success'
        ";
        $transStmt = $pdo->prepare($transQuery);
        $transStmt->execute();
        $totalTransactions = $transStmt->fetch()['total'];

        // Average orders per customer
        $avgQuery = "
            SELECT AVG(order_count) as avg_orders
            FROM (
                SELECT COUNT(*) as order_count
                FROM orders
                WHERE status = 'success'
                GROUP BY user_id
            ) as subquery
        ";
        $avgStmt = $pdo->prepare($avgQuery);
        $avgStmt->execute();
        $avgOrders = round($avgStmt->fetch()['avg_orders'] ?? 0, 1);

        return [
            'total_customers' => $totalCustomers,
            'active_customers' => $activeCustomers,
            'total_transactions' => $totalTransactions,
            'avg_orders' => $avgOrders
        ];
    }

    $customers = getCustomersData($pdo);
    $stats = getCustomerStats($pdo);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vision9 Store - Customers</title>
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

        .main-content {
            background: #0f172a;
        }

        .table-card {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.05);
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
            max-width: 900px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .search-box {
            background: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .search-box:focus {
            border-color: rgba(244, 63, 94, 0.5);
            box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.1);
        }

        /* Customer Card for Mobile */
        .customer-card {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .customer-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(244, 63, 94, 0.15);
            border-color: rgba(244, 63, 94, 0.3);
        }

        /* Hide table on mobile, show on desktop */
        @media (max-width: 768px) {
            .desktop-table {
                display: none;
            }
            .mobile-cards {
                display: block;
            }
        }

        @media (min-width: 769px) {
            .desktop-table {
                display: block;
            }
            .mobile-cards {
                display: none;
            }
        }

        /* Better scrollbar */
        .modal-content::-webkit-scrollbar {
            width: 8px;
        }

        .modal-content::-webkit-scrollbar-track {
            background: #0f172a;
        }

        .modal-content::-webkit-scrollbar-thumb {
            background: #f43f5e;
            border-radius: 4px;
        }
    </style>
</head>
<body class="min-h-screen">

    <!-- Sidebar -->
    <?php include __DIR__ . '/admin_navbar.php'; ?>

    <!-- Main Content -->
    <main class="main-content lg:ml-64 min-h-screen">
        <header class="bg-slate-800 bg-opacity-30 backdrop-blur-sm border-b border-slate-700 border-opacity-50 p-4 md:p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                <div>
                    <h2 class="text-white text-xl md:text-2xl font-bold mb-1">Data Customers</h2>
                    <p class="text-gray-400 text-sm">Daftar customer yang terdaftar via Google</p>
                </div>
                <button onclick="exportCustomers()" class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-4 md:px-6 py-2 md:py-3 rounded-xl font-semibold transition-all shadow-lg text-sm md:text-base">
                    <i class="fas fa-download mr-2"></i> Export Data
                </button>
            </div>
        </header>

        <div class="p-4 md:p-6">
            <!-- Stats Overview -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-6 mb-6 md:mb-8">
                <div class="stat-card rounded-xl md:rounded-2xl p-4 md:p-6">
                    <div class="flex items-start justify-between mb-3 md:mb-4">
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-lg md:rounded-xl flex items-center justify-center">
                            <i class="fas fa-users text-white text-base md:text-xl"></i>
                        </div>
                        <span class="bg-green-500 bg-opacity-10 text-green-400 px-2 py-1 rounded-lg text-xs font-semibold hidden md:inline">Total</span>
                    </div>
                    <p class="text-gray-400 text-xs md:text-sm mb-1">Total Customers</p>
                    <h3 class="text-white text-2xl md:text-3xl font-bold mb-1"><?= $stats['total_customers'] ?></h3>
                    <p class="text-gray-500 text-xs hidden md:block">Registered users</p>
                </div>

                <div class="stat-card rounded-xl md:rounded-2xl p-4 md:p-6">
                    <div class="flex items-start justify-between mb-3 md:mb-4">
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-gradient-to-br from-emerald-500 to-green-500 rounded-lg md:rounded-xl flex items-center justify-center">
                            <i class="fas fa-user-check text-white text-base md:text-xl"></i>
                        </div>
                        <span class="bg-emerald-500 bg-opacity-10 text-emerald-400 px-2 py-1 rounded-lg text-xs font-semibold hidden md:inline">Active</span>
                    </div>
                    <p class="text-gray-400 text-xs md:text-sm mb-1">Active</p>
                    <h3 class="text-white text-2xl md:text-3xl font-bold mb-1"><?= $stats['active_customers'] ?></h3>
                    <p class="text-gray-500 text-xs hidden md:block">Last 30 days</p>
                </div>

                <div class="stat-card rounded-xl md:rounded-2xl p-4 md:p-6">
                    <div class="flex items-start justify-between mb-3 md:mb-4">
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-gradient-to-br from-violet-500 to-purple-500 rounded-lg md:rounded-xl flex items-center justify-center">
                            <i class="fas fa-shopping-cart text-white text-base md:text-xl"></i>
                        </div>
                        <span class="bg-violet-500 bg-opacity-10 text-violet-400 px-2 py-1 rounded-lg text-xs font-semibold hidden md:inline">Total</span>
                    </div>
                    <p class="text-gray-400 text-xs md:text-sm mb-1">Transactions</p>
                    <h3 class="text-white text-2xl md:text-3xl font-bold mb-1"><?= $stats['total_transactions'] ?></h3>
                    <p class="text-gray-500 text-xs hidden md:block">All customers</p>
                </div>

                <div class="stat-card rounded-xl md:rounded-2xl p-4 md:p-6">
                    <div class="flex items-start justify-between mb-3 md:mb-4">
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-lg md:rounded-xl flex items-center justify-center">
                            <i class="fas fa-chart-line text-white text-base md:text-xl"></i>
                        </div>
                        <span class="bg-amber-500 bg-opacity-10 text-amber-400 px-2 py-1 rounded-lg text-xs font-semibold hidden md:inline">Avg</span>
                    </div>
                    <p class="text-gray-400 text-xs md:text-sm mb-1">Avg Orders</p>
                    <h3 class="text-white text-2xl md:text-3xl font-bold mb-1"><?= $stats['avg_orders'] ?></h3>
                    <p class="text-gray-500 text-xs hidden md:block">Per customer</p>
                </div>
            </div>

            <!-- Customers Table -->
            <div class="table-card rounded-xl md:rounded-2xl p-4 md:p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4 md:mb-6">
                    <h3 class="text-white text-lg md:text-xl font-bold">Daftar Customers</h3>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 md:gap-4">
                        <div class="relative flex-1 sm:flex-none">
                            <input 
                                type="text" 
                                id="searchInput" 
                                placeholder="Cari customer..." 
                                class="search-box text-white px-4 py-2 pl-10 rounded-lg outline-none w-full sm:w-64"
                                onkeyup="searchCustomers()"
                            >
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <select id="filterSort" onchange="sortCustomers()" class="bg-slate-700 text-white px-4 py-2 rounded-lg border border-slate-600 text-sm md:text-base">
                            <option value="name">Nama (A-Z)</option>
                            <option value="transactions">Transaksi Terbanyak</option>
                            <option value="recent">Terbaru</option>
                            <option value="oldest">Terlama</option>
                        </select>
                    </div>
                </div>

                <!-- Desktop Table View -->
                <div class="desktop-table overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-slate-700">
                                <th class="text-left text-gray-400 font-semibold text-xs uppercase py-4 px-4">Customer</th>
                                <th class="text-left text-gray-400 font-semibold text-xs uppercase py-4 px-4">Email</th>
                                <th class="text-left text-gray-400 font-semibold text-xs uppercase py-4 px-4">Phone</th>
                                <th class="text-left text-gray-400 font-semibold text-xs uppercase py-4 px-4">Total Transaksi</th>
                                <th class="text-left text-gray-400 font-semibold text-xs uppercase py-4 px-4">Total Belanja</th>
                                <th class="text-left text-gray-400 font-semibold text-xs uppercase py-4 px-4">Join Date</th>
                                <th class="text-left text-gray-400 font-semibold text-xs uppercase py-4 px-4">Action</th>
                            </tr>
                        </thead>
                        <tbody id="customersList"></tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="mobile-cards" id="customersCards"></div>

                <!-- Pagination -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-6 border-t border-slate-700">
                    <p class="text-gray-400 text-xs md:text-sm text-center sm:text-left">
                        Menampilkan <span id="showingStart">1</span> - <span id="showingEnd">10</span> dari <span id="totalCustomers">0</span> customers
                    </p>
                    <div class="flex items-center space-x-2">
                        <button onclick="previousPage()" class="px-3 md:px-4 py-2 bg-slate-700 text-white rounded-lg hover:bg-slate-600 transition-all text-sm">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <span class="text-white font-semibold px-3 md:px-4 text-sm md:text-base">Page <span id="currentPage">1</span></span>
                        <button onclick="nextPage()" class="px-3 md:px-4 py-2 bg-slate-700 text-white rounded-lg hover:bg-slate-600 transition-all text-sm">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Customer Detail -->
    <div id="customerModal" class="modal">
        <div class="modal-content">
            <div class="p-4 md:p-6 border-b border-slate-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-white text-lg md:text-xl font-bold">Detail Customer</h3>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-white">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-4 md:p-6" id="customerDetail"></div>
        </div>
    </div>

    <script>
        let customers = <?= json_encode(array_map(function($customer) {
            return [
                'id' => (int)$customer['id'],
                'name' => $customer['name'],
                'email' => $customer['email'],
                'phone' => $customer['phone'] ?: '-',
                'transactions' => (int)$customer['transactions'],
                'totalSpent' => (float)$customer['total_spent'],
                'join_date' => date('Y-m-d', strtotime($customer['join_date'])),
                'lastTransaction' => $customer['last_transaction'] ? date('Y-m-d', strtotime($customer['last_transaction'])) : null,
                'favoriteGame' => $customer['favorite_game'] ?: 'Belum ada'
            ];
        }, $customers)) ?>;

        let currentPage = 1;
        let itemsPerPage = 10;
        let filteredCustomers = [...customers];

        function loadCustomers() {
            const tbody = document.getElementById('customersList');
            const cardsContainer = document.getElementById('customersCards');
            const start = (currentPage - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            const paginatedCustomers = filteredCustomers.slice(start, end);

            if (paginatedCustomers.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="py-8 text-center text-gray-400">
                            <i class="fas fa-users text-4xl mb-3 block"></i>
                            Tidak ada data customer
                        </td>
                    </tr>
                `;
                cardsContainer.innerHTML = `
                    <div class="py-8 text-center text-gray-400">
                        <i class="fas fa-users text-4xl mb-3"></i>
                        <p>Tidak ada data customer</p>
                    </div>
                `;
                return;
            }

            // Desktop Table
            tbody.innerHTML = paginatedCustomers.map(c => `
                <tr class="border-b border-slate-700 hover:bg-slate-800 hover:bg-opacity-30 transition-all">
                    <td class="py-4 px-4">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-orange-500 to-amber-600 rounded-full flex items-center justify-center">
                                <span class="text-white font-bold">${c.name.charAt(0).toUpperCase()}</span>
                            </div>
                            <span class="text-white font-medium">${c.name}</span>
                        </div>
                    </td>
                    <td class="py-4 px-4 text-gray-300">${c.email}</td>
                    <td class="py-4 px-4 text-gray-300">${c.phone}</td>
                    <td class="py-4 px-4">
                        <span class="bg-blue-500 bg-opacity-10 text-blue-400 px-3 py-1 rounded-full text-xs font-semibold">
                            ${c.transactions} transaksi
                        </span>
                    </td>
                    <td class="py-4 px-4 text-white font-semibold">Rp ${Math.round(c.totalSpent).toLocaleString('id-ID')}</td>
                    <td class="py-4 px-4 text-gray-400">${c.join_date}</td>
                    <td class="py-4 px-4">
                        <button onclick="viewCustomer(${c.id})" class="bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-all">
                            <i class="fas fa-eye mr-1"></i> Detail
                        </button>
                    </td>
                </tr>
            `).join('');

            // Mobile Cards
            cardsContainer.innerHTML = paginatedCustomers.map(c => `
                <div class="customer-card">
                    <!-- Header -->
                    <div class="flex items-center justify-between mb-3 pb-3 border-b border-slate-700 border-opacity-50">
                        <div class="flex items-center space-x-3 flex-1 min-w-0">
                            <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-amber-600 rounded-full flex items-center justify-center flex-shrink-0 shadow-lg">
                                <span class="text-white font-bold text-lg">${c.name.charAt(0).toUpperCase()}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-white font-bold text-base mb-0.5 truncate">${c.name}</h4>
                                <p class="text-gray-400 text-xs truncate">${c.email}</p>
                            </div>
                        </div>
                        <div class="flex-shrink-0 ml-2">
                            <span class="bg-gradient-to-r from-blue-500 to-cyan-500 text-white px-3 py-1.5 rounded-lg text-xs font-bold shadow-md">
                                ${c.transactions}x
                            </span>
                        </div>
                    </div>
                    
                    <!-- Info Grid -->
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div class="bg-slate-800 bg-opacity-50 rounded-lg p-2.5">
                            <div class="flex items-center space-x-1.5 mb-1">
                                <i class="fas fa-phone text-emerald-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">Phone</p>
                            </div>
                            <p class="text-white text-sm font-semibold truncate">${c.phone}</p>
                        </div>
                        <div class="bg-slate-800 bg-opacity-50 rounded-lg p-2.5">
                            <div class="flex items-center space-x-1.5 mb-1">
                                <i class="fas fa-wallet text-amber-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">Total</p>
                            </div>
                            <p class="text-white text-sm font-bold truncate">Rp ${Math.round(c.totalSpent).toLocaleString('id-ID')}</p>
                        </div>
                        <div class="bg-slate-800 bg-opacity-50 rounded-lg p-2.5">
                            <div class="flex items-center space-x-1.5 mb-1">
                                <i class="fas fa-calendar text-blue-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">Join Date</p>
                            </div>
                            <p class="text-white text-xs font-semibold">${c.join_date}</p>
                        </div>
                        <div class="bg-slate-800 bg-opacity-50 rounded-lg p-2.5">
                            <div class="flex items-center space-x-1.5 mb-1">
                                <i class="fas fa-gamepad text-purple-400 text-xs"></i>
                                <p class="text-gray-400 text-xs font-medium">Favorit</p>
                            </div>
                            <p class="text-white text-xs font-semibold truncate" title="${c.favoriteGame}">${c.favoriteGame}</p>
                        </div>
                    </div>
                    
                    <!-- Button -->
                    <button onclick="viewCustomer(${c.id})" class="w-full bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white px-4 py-2.5 rounded-lg text-sm font-bold transition-all shadow-lg hover:shadow-xl">
                        <i class="fas fa-eye mr-2"></i> Lihat Detail
                    </button>
                </div>
            `).join('');

            document.getElementById('showingStart').textContent = filteredCustomers.length > 0 ? start + 1 : 0;
            document.getElementById('showingEnd').textContent = Math.min(end, filteredCustomers.length);
            document.getElementById('totalCustomers').textContent = filteredCustomers.length;
            document.getElementById('currentPage').textContent = currentPage;
        }

        function searchCustomers() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            filteredCustomers = customers.filter(c => 
                c.name.toLowerCase().includes(query) || 
                c.email.toLowerCase().includes(query) ||
                c.phone.includes(query)
            );
            currentPage = 1;
            loadCustomers();
        }

        function sortCustomers() {
            const sortBy = document.getElementById('filterSort').value;
            
            switch(sortBy) {
                case 'name':
                    filteredCustomers.sort((a, b) => a.name.localeCompare(b.name));
                    break;
                case 'transactions':
                    filteredCustomers.sort((a, b) => b.transactions - a.transactions);
                    break;
                case 'recent':
                    filteredCustomers.sort((a, b) => new Date(b.join_date) - new Date(a.join_date));
                    break;
                case 'oldest':
                    filteredCustomers.sort((a, b) => new Date(a.join_date) - new Date(b.join_date));
                    break;
            }
            
            currentPage = 1;
            loadCustomers();
        }

        function previousPage() {
            if (currentPage > 1) {
                currentPage--;
                loadCustomers();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        function nextPage() {
            const maxPage = Math.ceil(filteredCustomers.length / itemsPerPage);
            if (currentPage < maxPage) {
                currentPage++;
                loadCustomers();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        function viewCustomer(id) {
            const customer = customers.find(c => c.id === id);
            const detail = document.getElementById('customerDetail');
            
            detail.innerHTML = `
                <div class="space-y-6">
                    <div class="flex items-center space-x-4 pb-6 border-b border-slate-700">
                        <div class="w-16 h-16 md:w-20 md:h-20 bg-gradient-to-br from-orange-500 to-amber-600 rounded-full flex items-center justify-center flex-shrink-0 shadow-lg">
                            <span class="text-white font-bold text-2xl md:text-3xl">${customer.name.charAt(0).toUpperCase()}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="text-white text-lg md:text-2xl font-bold truncate">${customer.name}</h4>
                            <p class="text-gray-400 text-sm truncate">${customer.email}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 md:gap-6">
                        <div class="stat-card rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <div class="w-8 h-8 bg-blue-500 bg-opacity-20 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-shopping-cart text-blue-400 text-sm"></i>
                                </div>
                                <p class="text-gray-400 text-xs md:text-sm font-medium">Total Transaksi</p>
                            </div>
                            <p class="text-white text-xl md:text-2xl font-bold">${customer.transactions}</p>
                        </div>
                        <div class="stat-card rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <div class="w-8 h-8 bg-emerald-500 bg-opacity-20 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-wallet text-emerald-400 text-sm"></i>
                                </div>
                                <p class="text-gray-400 text-xs md:text-sm font-medium">Total Belanja</p>
                            </div>
                            <p class="text-white text-xl md:text-2xl font-bold">Rp ${Math.round(customer.totalSpent).toLocaleString('id-ID')}</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="bg-slate-800 bg-opacity-50 rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="fas fa-phone text-emerald-400"></i>
                                <p class="text-gray-400 text-sm font-medium">Nomor Telepon</p>
                            </div>
                            <p class="text-white font-semibold">${customer.phone}</p>
                        </div>
                        <div class="bg-slate-800 bg-opacity-50 rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="fas fa-calendar-plus text-blue-400"></i>
                                <p class="text-gray-400 text-sm font-medium">Join Date</p>
                            </div>
                            <p class="text-white font-semibold">${customer.join_date}</p>
                        </div>
                        <div class="bg-slate-800 bg-opacity-50 rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="fas fa-history text-purple-400"></i>
                                <p class="text-gray-400 text-sm font-medium">Transaksi Terakhir</p>
                            </div>
                            <p class="text-white font-semibold">${customer.lastTransaction || 'Belum ada transaksi'}</p>
                        </div>
                        <div class="bg-slate-800 bg-opacity-50 rounded-xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <i class="fas fa-gamepad text-orange-400"></i>
                                <p class="text-gray-400 text-sm font-medium">Game Favorit</p>
                            </div>
                            <p class="text-white font-semibold">${customer.favoriteGame}</p>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-slate-700">
                        <a href="transaksi.php?user_id=${customer.id}" class="block w-full bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 text-white px-6 py-3 rounded-lg font-semibold transition-all text-center shadow-lg hover:shadow-xl">
                            <i class="fas fa-history mr-2"></i> Lihat Riwayat Transaksi
                        </a>
                    </div>
                </div>
            `;
            
            document.getElementById('customerModal').classList.add('active');
        }

        function exportCustomers() {
            window.location.href = 'export_customers.php';
        }

        function closeModal() {
            document.getElementById('customerModal').classList.remove('active');
        }

        // Close modal when clicking outside
        document.getElementById('customerModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Initialize
        loadCustomers();
    </script>
</body>
</html>
