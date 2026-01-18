<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
$is_logged_in = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kebijakan Privasi - Vision9 Store</title>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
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

        :root {
            --brand-dark: #C2410C;
            --brand-orange: #F7941D;
            --brand-gradient-from: #D97706;
            --brand-gradient-to: #F7941D;
            --brand-mid: #EA580C;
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

        .info-box {
            background: rgba(59, 130, 246, 0.1);
            border-left: 4px solid #3b82f6;
        }

        .success-box {
            background: rgba(16, 185, 129, 0.1);
            border-left: 4px solid #10b981;
        }

        .data-type-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .data-type-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--brand-pink);
            transform: translateY(-4px);
        }

        .icon-box {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--brand-gradient-from) 0%, var(--brand-gradient-to) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white">
    <?php require 'view/navbar.php'; ?>

    <!-- Hero -->
    <section class="pt-32 pb-12 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto text-center">
            <div
                class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gradient-to-r from-[var(--brand-gradient-from)] to-[var(--brand-gradient-to)] mb-6">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                    </path>
                </svg>
            </div>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-4">
                Kebijakan <span class="gradient-text">Privasi</span>
            </h1>
            <p class="text-lg md:text-xl text-gray-300">Komitmen kami dalam melindungi privasi dan data pribadi Anda</p>
            <p class="text-sm text-gray-400 mt-4">Terakhir diperbarui: <?php echo date('d F Y'); ?></p>
        </div>
    </section>

    <!-- Content -->
    <section class="pb-20 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto space-y-6">

            <!-- Intro -->
            <div class="glass-effect rounded-2xl p-6 md:p-8">
                <div class="highlight-box rounded-xl p-6">
                    <p class="text-gray-200 leading-relaxed mb-4">
                        Vision9 Store menghargai privasi Anda dan berkomitmen untuk melindungi informasi pribadi yang
                        Anda percayakan kepada kami. Kebijakan Privasi ini menjelaskan bagaimana kami mengumpulkan,
                        menggunakan, menyimpan, dan melindungi data pribadi Anda.
                    </p>
                    <p class="text-gray-200 leading-relaxed">
                        Dengan menggunakan layanan kami, Anda menyetujui pengumpulan dan penggunaan informasi sesuai
                        dengan kebijakan ini.
                    </p>
                </div>
            </div>

            <!-- 1. Info yang Dikumpulkan -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">1</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Informasi yang Kami Kumpulkan</h2>
                        <p class="text-gray-400">Data yang kami terima dari Anda</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-2 gap-4 mb-6">
                    <div class="data-type-card rounded-xl p-5">
                        <div class="icon-box mb-4">👤</div>
                        <h3 class="font-bold text-lg mb-2" style="color: var(--brand-pink)">Informasi Pribadi</h3>
                        <ul class="text-sm text-gray-300 space-y-1">
                            <li>• Nama lengkap</li>
                            <li>• Email address</li>
                            <li>• Nomor telepon/WhatsApp</li>
                            <li>• Username (opsional)</li>
                        </ul>
                    </div>
                    <div class="data-type-card rounded-xl p-5">
                        <div class="icon-box mb-4">🎮</div>
                        <h3 class="font-bold text-lg mb-2" style="color: var(--brand-pink)">Data Transaksi</h3>
                        <ul class="text-sm text-gray-300 space-y-1">
                            <li>• User ID / Zone ID game</li>
                            <li>• Riwayat pemesanan</li>
                            <li>• Detail transaksi</li>
                            <li>• Metode pembayaran</li>
                        </ul>
                    </div>
                    <div class="data-type-card rounded-xl p-5">
                        <div class="icon-box mb-4">💳</div>
                        <h3 class="font-bold text-lg mb-2" style="color: var(--brand-pink)">Informasi Pembayaran</h3>
                        <ul class="text-sm text-gray-300 space-y-1">
                            <li>• Bukti transfer</li>
                            <li>• Nominal pembayaran</li>
                            <li>• Waktu transaksi</li>
                            <li>• Status pembayaran</li>
                        </ul>
                    </div>
                    <div class="data-type-card rounded-xl p-5">
                        <div class="icon-box mb-4">📊</div>
                        <h3 class="font-bold text-lg mb-2" style="color: var(--brand-pink)">Data Teknis</h3>
                        <ul class="text-sm text-gray-300 space-y-1">
                            <li>• Alamat IP</li>
                            <li>• Browser dan device info</li>
                            <li>• Data cookies</li>
                            <li>• Log aktivitas website</li>
                        </ul>
                    </div>
                </div>
                <div class="info-box rounded-xl p-4">
                    <p class="text-sm text-gray-200"><strong>Catatan:</strong> Kami TIDAK menyimpan informasi sensitif
                        seperti password akun game atau detail kartu kredit Anda.</p>
                </div>
            </div>

            <!-- 2. Penggunaan Info -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">2</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Bagaimana Kami Menggunakan Informasi</h2>
                        <p class="text-gray-400">Tujuan penggunaan data Anda</p>
                    </div>
                </div>
                <div class="text-gray-300">
                    <p class="mb-4">Informasi yang kami kumpulkan digunakan untuk:</p>
                    <ul class="custom-list">
                        <li><strong style="color: var(--brand-pink)">Memproses Pesanan:</strong> Menyelesaikan transaksi
                            top up game</li>
                        <li><strong style="color: var(--brand-pink)">Verifikasi Pembayaran:</strong> Mengonfirmasi
                            pembayaran Anda</li>
                        <li><strong style="color: var(--brand-pink)">Komunikasi:</strong> Mengirim notifikasi status dan
                            promo</li>
                        <li><strong style="color: var(--brand-pink)">Customer Support:</strong> Memberikan bantuan</li>
                        <li><strong style="color: var(--brand-pink)">Keamanan:</strong> Mencegah fraud dan aktivitas
                            mencurigakan</li>
                        <li><strong style="color: var(--brand-pink)">Analisis:</strong> Meningkatkan layanan dan UX</li>
                        <li><strong style="color: var(--brand-pink)">Kepatuhan Hukum:</strong> Memenuhi kewajiban legal
                        </li>
                    </ul>
                </div>
            </div>

            <!-- 3. Keamanan Data -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">3</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Penyimpanan & Keamanan Data</h2>
                        <p class="text-gray-400">Bagaimana kami melindungi informasi Anda</p>
                    </div>
                </div>
                <div class="text-gray-300">
                    <div class="success-box rounded-xl p-5 mb-6">
                        <h3 class="font-bold text-green-300 mb-3 flex items-center gap-2">
                            <span class="text-2xl">🔒</span> Langkah Keamanan Kami:
                        </h3>
                        <ul class="custom-list text-sm">
                            <li>Enkripsi data SSL/TLS untuk transmisi</li>
                            <li>Database dilindungi password kuat dan firewall</li>
                            <li>Akses terbatas hanya admin berwenang</li>
                            <li>Backup rutin untuk mencegah kehilangan data</li>
                            <li>Monitoring 24/7 untuk deteksi aktivitas mencurigakan</li>
                        </ul>
                    </div>
                    <h3 class="font-bold text-xl mb-3">Periode Penyimpanan:</h3>
                    <ul class="custom-list">
                        <li><strong>Data Transaksi:</strong> 2 tahun untuk audit</li>
                        <li><strong>Data Akun:</strong> Selama akun aktif</li>
                        <li><strong>Log Aktivitas:</strong> 6 bulan</li>
                        <li><strong>Data Marketing:</strong> Hingga Anda minta penghapusan</li>
                    </ul>
                </div>
            </div>

            <!-- 4. Berbagi Info -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">4</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Berbagi Informasi</h2>
                        <p class="text-gray-400">Kapan kami membagikan data Anda</p>
                    </div>
                </div>
                <div class="text-gray-300">
                    <p class="mb-4">Kami TIDAK menjual data Anda. Namun, kami dapat membagikan dalam situasi:</p>
                    <div class="space-y-3">
                        <div class="data-type-card rounded-xl p-4">
                            <h3 class="font-bold mb-2">🎯 Penyedia Game</h3>
                            <p class="text-sm">User ID/Zone ID untuk memproses top up</p>
                        </div>
                        <div class="data-type-card rounded-xl p-4">
                            <h3 class="font-bold mb-2">💼 Mitra Pembayaran</h3>
                            <p class="text-sm">Info pembayaran untuk verifikasi transaksi</p>
                        </div>
                        <div class="data-type-card rounded-xl p-4">
                            <h3 class="font-bold mb-2">⚖️ Kewajiban Hukum</h3>
                            <p class="text-sm">Jika diwajibkan pengadilan/pihak berwenang</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Hak Anda -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 content-section">
                <div class="flex items-start gap-4 mb-6">
                    <div class="section-number">5</div>
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold mb-2">Hak Privasi Anda</h2>
                        <p class="text-gray-400">Kontrol atas data pribadi</p>
                    </div>
                </div>
                <div class="text-gray-300">
                    <p class="mb-4">Anda memiliki hak untuk:</p>
                    <div class="grid md:grid-cols-2 gap-3">
                        <div class="glass-effect rounded-xl p-4 border-l-4" style="border-color: var(--brand-pink)">
                            <h3 class="font-bold mb-1">👁️ Akses Data</h3>
                            <p class="text-sm">Minta salinan data Anda</p>
                        </div>
                        <div class="glass-effect rounded-xl p-4 border-l-4" style="border-color: var(--brand-pink)">
                            <h3 class="font-bold mb-1">✏️ Koreksi Data</h3>
                            <p class="text-sm">Perbarui data tidak akurat</p>
                        </div>
                        <div class="glass-effect rounded-xl p-4 border-l-4" style="border-color: var(--brand-pink)">
                            <h3 class="font-bold mb-1">🗑️ Hapus Data</h3>
                            <p class="text-sm">Minta penghapusan data</p>
                        </div>
                        <div class="glass-effect rounded-xl p-4 border-l-4" style="border-color: var(--brand-pink)">
                            <h3 class="font-bold mb-1">🚫 Tolak Marketing</h3>
                            <p class="text-sm">Berhenti terima email promo</p>
                        </div>
                    </div>
                    <div class="highlight-box rounded-xl p-4 mt-6">
                        <p class="text-sm"><strong>Cara Menggunakan:</strong> Email ke <span
                                style="color: var(--brand-pink)">visionstore799@gmail.com</span> subjek "Permintaan Data
                            Privasi"</p>
                    </div>
                </div>
            </div>

            <!-- Hubungi -->
            <div class="glass-effect rounded-2xl p-6 md:p-8 text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-4"
                    style="background: linear-gradient(135deg, var(--brand-gradient-from), var(--brand-gradient-to))">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                        </path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold mb-3">Punya Pertanyaan?</h3>
                <p class="text-gray-400 mb-6">Hubungi kami untuk informasi lebih lanjut tentang privasi Anda</p>
                <div class="grid md:grid-cols-3 gap-4">
                    <div class="glass-effect rounded-xl p-4">
                        <div class="text-2xl mb-2">📧</div>
                        <p class="font-semibold" style="color: var(--brand-pink)">Email</p>
                        <p class="text-sm text-gray-300">visionstore799@gmail.com</p>
                    </div>
                    <div class="glass-effect rounded-xl p-4">
                        <div class="text-2xl mb-2">💬</div>
                        <p class="font-semibold" style="color: var(--brand-pink)">WhatsApp</p>
                        <p class="text-sm text-gray-300">+62 821-9466-7378</p>
                    </div>
                    <div class="glass-effect rounded-xl p-4">
                        <div class="text-2xl mb-2">📱</div>
                        <p class="font-semibold" style="color: var(--brand-pink)">Instagram</p>
                        <p class="text-sm text-gray-300">@vision9store</p>
                    </div>
                </div>
                <a href="index.php"
                    class="inline-block px-8 py-3 rounded-full font-semibold text-white transition duration-300 mt-8"
                    style="background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to)); box-shadow: 0 4px 15px rgba(255,45,110,0.28);">
                    Kembali ke Beranda
                </a>
            </div>

        </div>
    </section>

    <?php require_once 'view/footer.php'; ?>
</body>

</html>