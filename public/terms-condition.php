<?php
// Load config
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Get user data for navbar
$is_logged_in = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Syarat & Ketentuan - Vision9 Store</title>
    <link rel="icon" type="image/x-icon"
        href="<?php echo function_exists('build_asset_url') ? build_asset_url('/assets/img/favicon.ico') : (defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/assets/img/favicon.ico' : '/assets/img/favicon.ico'); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #0a0e27 0%, #1a1f3a 50%, #2a1f3d 100%);
            position: relative;
        }

        .gradient-bg::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 103, 103, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }

        /* Brand colors */
        :root {
            --brand-dark: #C2410C;
            --brand-orange: #F7941D;
            --brand-gradient-from: #D97706;
            --brand-gradient-to: #F7941D;
            --brand-mid: #b02a50;
        }

        .gradient-text {
            background: linear-gradient(135deg, var(--brand-gradient-from) 0%, var(--brand-mid) 50%, var(--brand-gradient-to) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .text-brand {
            color: var(--brand-pink);
        }

        .section-number {
            background: linear-gradient(135deg, var(--brand-gradient-from) 0%, var(--brand-gradient-to) 100%);
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
        }

        .content-section {
            transition: all 0.3s ease;
        }

        .content-section:hover {
            transform: translateX(8px);
        }

        .highlight-box {
            background: linear-gradient(135deg, rgba(122, 11, 47, 0.2) 0%, rgba(255, 45, 110, 0.2) 100%);
            border-left: 4px solid var(--brand-pink);
        }

        ul.custom-list {
            list-style: none;
            padding-left: 0;
        }

        ul.custom-list li {
            padding-left: 28px;
            position: relative;
            margin-bottom: 12px;
        }

        ul.custom-list li::before {
            content: "→";
            position: absolute;
            left: 0;
            color: var(--brand-pink);
            font-weight: bold;
            font-size: 18px;
        }

        .warning-box {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid #ef4444;
        }

        .info-box {
            background: rgba(59, 130, 246, 0.1);
            border-left: 4px solid #3b82f6;
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white">

    <?php require 'view/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="pt-32 pb-12 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto text-center">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-4">
                Syarat & <span class="gradient-text">Ketentuan</span>
            </h1>
            <p class="text-lg md:text-xl text-gray-300">
                Harap baca dengan seksama sebelum melakukan transaksi
            </p>
            <p class="text-sm text-gray-400 mt-4">
                Terakhir diperbarui: <?php echo date('d F Y'); ?>
            </p>
        </div>
    </section>

    <!-- Content Section -->
    <section class="pb-20 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Introduction -->
            <div class="glass-effect rounded-2xl p-6 md:p-8">
                <div class="highlight-box rounded-xl p-6 mb-6">
                    <p class="text-gray-200 leading-relaxed">
                        Dengan menggunakan layanan Vision9 Store, Anda dianggap telah membaca, memahami, dan menyetujui
                        semua syarat dan ketentuan yang berlaku. Jika Anda tidak setuju dengan syarat dan ketentuan ini,
                        mohon untuk tidak menggunakan layanan kami.
                    </p>
                </div>
            </div>

            <!-- 1. Ketentuan Umum -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">1</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Ketentuan Umum</h2>
                        <p class="text-gray-400">Aturan dasar penggunaan layanan</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <ul class="custom-list">
                        <li>Vision9 Store adalah platform penyedia layanan top up diamond, coins, dan item game legal
                        </li>
                        <li>Layanan kami bersifat manual dan diproses oleh admin dalam waktu kerja normal</li>
                        <li>Kami berhak menolak transaksi yang mencurigakan tanpa memberikan alasan</li>
                        <li>Harga dapat berubah sewaktu-waktu tanpa pemberitahuan terlebih dahulu</li>
                        <li>Pengguna bertanggung jawab penuh atas keakuratan data yang diberikan</li>
                    </ul>
                </div>
            </div>

            <!-- 2. Proses Pemesanan -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">2</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Proses Pemesanan</h2>
                        <p class="text-gray-400">Cara melakukan pemesanan dengan benar</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <ul class="custom-list">
                        <li>Pilih produk game yang diinginkan</li>
                        <li>Masukkan User ID / Zone ID dengan benar dan lengkap</li>
                        <li>Pilih nominal/paket yang diinginkan</li>
                        <li>Pilih metode pembayaran yang tersedia</li>
                        <li>Lakukan pembayaran sesuai nominal yang tertera</li>
                        <li>Upload bukti pembayaran melalui sistem atau kirim ke admin</li>
                        <li>Tunggu konfirmasi dan proses dari admin kami</li>
                    </ul>

                    <div class="info-box rounded-xl p-4 mt-6">
                        <p class="font-semibold text-blue-300 mb-2">💡 Tips Penting:</p>
                        <p class="text-sm">Pastikan semua data yang dimasukkan sudah benar sebelum melakukan pembayaran.
                            Kesalahan input data bukan tanggung jawab kami.</p>
                    </div>
                </div>
            </div>

            <!-- 3. Pembayaran Manual -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">3</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Pembayaran Manual</h2>
                        <p class="text-gray-400">Ketentuan sistem pembayaran</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <ul class="custom-list">
                        <li>Semua pembayaran dilakukan secara manual melalui transfer bank atau e-wallet</li>
                        <li>Pembayaran harus dilakukan sesuai dengan nominal yang tertera (hingga 3 digit terakhir)</li>
                        <li>Bukti transfer wajib dikirimkan untuk verifikasi pembayaran</li>
                        <li>Pesanan akan dibatalkan otomatis jika tidak ada pembayaran dalam 24 jam</li>
                        <li>Pembayaran yang sudah masuk tidak dapat dibatalkan atau dikembalikan</li>
                    </ul>

                    <div class="warning-box rounded-xl p-4 mt-6">
                        <p class="font-semibold text-red-300 mb-2">⚠️ Perhatian:</p>
                        <p class="text-sm">Jangan transfer ke rekening selain yang tertera di sistem. Waspadai penipuan
                            mengatasnamakan Vision9 Store!</p>
                    </div>
                </div>
            </div>

            <!-- 4. Proses Admin -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">4</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Waktu Proses</h2>
                        <p class="text-gray-400">Estimasi waktu penyelesaian pesanan</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <p class="mb-4">Pesanan akan diproses oleh admin dengan estimasi waktu sebagai berikut:</p>
                    <ul class="custom-list">
                        <li><strong class="text-brand">Jam Kerja Normal (08.00 - 22.00 WIB):</strong> 5 menit - 2 jam
                        </li>
                        <li><strong class="text-brand">Di Luar Jam Kerja:</strong> Maksimal 24 jam</li>
                        <li><strong class="text-brand">Hari Libur/Weekend:</strong> Bisa lebih lama dari biasanya</li>
                        <li><strong class="text-brand">Kendala Server Game:</strong> Disesuaikan dengan kondisi server
                        </li>
                    </ul>

                    <div class="highlight-box rounded-xl p-4 mt-6">
                        <p class="text-sm">
                            <strong>Catatan:</strong> Waktu proses dapat bervariasi tergantung antrian pesanan dan
                            ketersediaan admin. Kami selalu berusaha memberikan layanan secepat mungkin.
                        </p>
                    </div>
                </div>
            </div>

            <!-- 5. Kebijakan Refund -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">5</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Kebijakan Pengembalian Dana</h2>
                        <p class="text-gray-400">Ketentuan refund dan pembatalan</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <p class="mb-4"><strong>Pengembalian dana (refund) HANYA dapat dilakukan dalam kondisi
                            berikut:</strong></p>
                    <ul class="custom-list">
                        <li>Pesanan tidak dapat diproses karena kesalahan dari pihak kami</li>
                        <li>Terjadi double payment dari customer</li>
                        <li>Produk yang dipesan tidak tersedia/habis stok permanen</li>
                        <li>Server game maintenance dalam waktu yang lama</li>
                    </ul>

                    <div class="warning-box rounded-xl p-4 mt-6">
                        <p class="font-semibold text-red-300 mb-3">❌ Refund TIDAK dapat dilakukan jika:</p>
                        <ul class="text-sm space-y-2">
                            <li>• Kesalahan input User ID/Zone ID dari customer</li>
                            <li>• Customer berubah pikiran setelah membayar</li>
                            <li>• Pesanan sudah diproses dan masuk ke akun game</li>
                            <li>• Customer memberikan data yang salah</li>
                            <li>• Akun game customer di-banned oleh pihak developer game</li>
                        </ul>
                    </div>

                    <p class="mt-4 text-sm italic">Proses refund membutuhkan waktu 3-7 hari kerja setelah pengajuan
                        disetujui.</p>
                </div>
            </div>

            <!-- 6. Tanggung Jawab Customer -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">6</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Tanggung Jawab Pembeli</h2>
                        <p class="text-gray-400">Kewajiban yang harus dipenuhi customer</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <ul class="custom-list">
                        <li>Memastikan data User ID/Zone ID yang diinput sudah benar</li>
                        <li>Melakukan pembayaran sesuai nominal yang tertera</li>
                        <li>Menyimpan bukti transfer sebagai bukti transaksi</li>
                        <li>Tidak menyalahgunakan layanan untuk tujuan ilegal</li>
                        <li>Bersikap sopan dan profesional saat berkomunikasi dengan admin</li>
                        <li>Tidak melakukan spam atau paksaan untuk mempercepat proses</li>
                        <li>Memahami bahwa proses manual membutuhkan waktu</li>
                    </ul>
                </div>
            </div>

            <!-- 7. Larangan -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">7</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Hal yang Dilarang</h2>
                        <p class="text-gray-400">Tindakan yang tidak diperbolehkan</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <div class="warning-box rounded-xl p-4">
                        <p class="font-semibold text-red-300 mb-3">Customer DILARANG untuk:</p>
                        <ul class="custom-list">
                            <li>Melakukan penipuan atau kecurangan dalam transaksi</li>
                            <li>Menggunakan data orang lain tanpa izin</li>
                            <li>Melakukan chargeback setelah pesanan diproses</li>
                            <li>Menyebarkan informasi palsu tentang layanan kami</li>
                            <li>Mengancam atau memeras admin/customer service</li>
                            <li>Menyalahgunakan promo atau sistem untuk keuntungan pribadi yang tidak wajar</li>
                        </ul>
                        <p class="text-sm mt-4 text-red-200">Pelanggaran akan mengakibatkan akun di-banned permanen dan
                            dilaporkan ke pihak berwajib jika diperlukan.</p>
                    </div>
                </div>
            </div>

            <!-- 8. Privasi & Keamanan -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">8</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Privasi & Keamanan Data</h2>
                        <p class="text-gray-400">Perlindungan informasi pribadi Anda</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <ul class="custom-list">
                        <li>Kami menjaga kerahasiaan data pribadi dan transaksi customer</li>
                        <li>Data customer tidak akan dibagikan kepada pihak ketiga</li>
                        <li>Informasi transaksi hanya digunakan untuk keperluan pemrosesan pesanan</li>
                        <li>Kami menggunakan sistem keamanan untuk melindungi data</li>
                        <li>Customer bertanggung jawab menjaga keamanan akun mereka sendiri</li>
                    </ul>
                </div>
            </div>

            <!-- 9. Perubahan Syarat & Ketentuan -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">9</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Perubahan Ketentuan</h2>
                        <p class="text-gray-400">Pembaruan syarat dan ketentuan</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <p>Vision9 Store berhak untuk mengubah, menambah, atau mengurangi syarat dan ketentuan ini
                        sewaktu-waktu tanpa pemberitahuan terlebih dahulu.</p>
                    <p>Perubahan akan berlaku segera setelah dipublikasikan di website. Customer disarankan untuk
                        memeriksa halaman ini secara berkala.</p>
                    <p class="text-sm italic text-gray-400">Dengan melanjutkan penggunaan layanan setelah ada perubahan,
                        Anda dianggap menyetujui perubahan tersebut.</p>
                </div>
            </div>

            <!-- 10. Hubungi Kami -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">10</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Hubungi Kami</h2>
                        <p class="text-gray-400">Butuh bantuan atau ada pertanyaan?</p>
                    </div>
                </div>
                <div class="space-y-4 text-gray-300">
                    <p>Jika Anda memiliki pertanyaan tentang syarat dan ketentuan ini, silakan hubungi kami melalui:</p>
                    <div class="grid md:grid-cols-3 gap-4 mt-6">
                        <div class="glass-effect rounded-xl p-4 text-center">
                            <div class="text-3xl mb-2">📧</div>
                            <p class="font-semibold text-brand mb-1">Email</p>
                            <p class="text-sm">visionstore799@gmail.com</p>
                        </div>
                        <div class="glass-effect rounded-xl p-4 text-center">
                            <div class="text-3xl mb-2">💬</div>
                            <p class="font-semibold text-brand mb-1">WhatsApp</p>
                            <p class="text-sm">+62 821-9466-7378</p>
                        </div>
                        <div class="glass-effect rounded-xl p-4 text-center">
                            <div class="text-3xl mb-2">📱</div>
                            <p class="font-semibold text-brand mb-1">Instagram</p>
                            <p class="text-sm">@vision9store</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Agreement Box -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 text-center">
                <div
                    class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gradient-to-r from-[var(--brand-gradient-from)] to-[var(--brand-gradient-to)] mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold mb-3">Dengan menggunakan layanan kami, Anda menyetujui semua syarat dan
                    ketentuan di atas</h3>
                <p class="text-gray-400 mb-6">Terima kasih telah mempercayai Vision9 Store!</p>
                <a href="index.php"
                    class="inline-block px-8 py-3 rounded-full font-semibold text-white transition duration-300"
                    style="background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to)); box-shadow: 0 4px 15px rgba(255,45,110,0.28);">
                    Kembali ke Beranda
                </a>
            </div>

        </div>
    </section>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

</body>

</html>