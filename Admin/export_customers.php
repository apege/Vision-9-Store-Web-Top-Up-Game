<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// Check if user is admin
$admin = getCurrentAdmin();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=customers_export_'.date('Y-m-d_His').'.csv');
header('Pragma: no-cache');
header('Expires: 0');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 support
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Write CSV headers
fputcsv($output, [
    'ID',
    'Nama',
    'Email',
    'Nomor Telepon',
    'Total Transaksi',
    'Total Belanja (Rp)',
    'Tanggal Bergabung',
    'Transaksi Terakhir',
    'Game Favorit'
]);

// Fetch customers data
$query = "
    SELECT 
        u.id,
        u.name,
        u.email,
        u.phone,
        0 as transactions,
        0 as total_spent,
        u.created_at as join_date,
        NULL as last_transaction,
        'Belum ada' as favorite_game
    FROM users u
    WHERE u.role = 'customer'
    ORDER BY u.created_at DESC
";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    
    // Write data rows
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['email'],
            $row['phone'] ?: '-',
            $row['transactions'],
            number_format($row['total_spent'], 0, ',', '.'),
            date('Y-m-d H:i:s', strtotime($row['join_date'])),
            $row['last_transaction'] ? date('Y-m-d H:i:s', strtotime($row['last_transaction'])) : '-',
            $row['favorite_game']
        ]);
    }
    
} catch (PDOException $e) {
    // If error, write error message to CSV
    fputcsv($output, ['Error', $e->getMessage()]);
}

fclose($output);
exit;
?>