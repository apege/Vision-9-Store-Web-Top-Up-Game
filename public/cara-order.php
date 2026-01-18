<?php
// CRITICAL: File ini HARUS dimulai dengan <?php di baris 1 kolom 1
// Tidak boleh ada spasi, BOM, atau karakter apapun sebelumnya

// Load config yang akan auto-start session
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Ambil data user untuk conditional rendering
$is_logged_in = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cara Order - Vision9 Store</title>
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

        .step-card {
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .step-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }

        .step-card:hover::before {
            transform: scaleX(1);
        }

        .step-card:hover {
            transform: translateY(-4px);
            border-color: rgba(255, 45, 110, 0.3);
        }

        .step-number {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--brand-gradient-from), var(--brand-gradient-to));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            flex-shrink: 0;
        }

        .payment-method {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .payment-method:hover {
            transform: scale(1.02);
            border-color: rgba(255, 45, 110, 0.5);
            box-shadow: 0 8px 24px rgba(255, 45, 110, 0.2);
        }

        .payment-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, rgba(255, 45, 110, 0.1), rgba(122, 11, 47, 0.1));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .btn-brand {
            background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
            box-shadow: 0 4px 15px rgba(255, 45, 110, 0.28);
            color: white;
            transition: all 0.3s ease;
        }

        .btn-brand:hover {
            box-shadow: 0 8px 28px rgba(255, 45, 110, 0.34);
            transform: translateY(-2px);
        }

        .info-box {
            background: rgba(255, 45, 110, 0.05);
            border-left: 4px solid var(--brand-pink);
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
        }

        .warning-box {
            background: rgba(251, 191, 36, 0.05);
            border-left: 4px solid #fbbf24;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-right: 8px;
            margin-bottom: 8px;
        }

        .badge-bank {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .badge-ewallet {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .badge-qris {
            background: rgba(168, 85, 247, 0.1);
            color: #a855f7;
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white overflow-x-hidden">

    <?php require 'view/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="pt-32 pb-12 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto text-center">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-4">
                Cara <span class="gradient-text">Order</span>
            </h1>
            <p class="text-lg md:text-xl text-gray-300 mb-8">
                Panduan lengkap untuk melakukan top up di Vision9 Store
            </p>
        </div>
    </section>

    <!-- Main Content -->
    <section class="pb-20 px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">

            <!-- Steps Section -->
            <div class="mb-16">
                <h2 class="text-3xl font-bold mb-8 text-center">Langkah-Langkah Order</h2>

                <div class="space-y-6">
                    <!-- Step 1 -->
                    <div class="glass-effect rounded-2xl p-6 md:p-8 step-card animate-fade-in-up"
                        style="animation-delay: 0.1s;">
                        <div class="flex gap-4 md:gap-6">
                            <div class="step-number">1</div>
                            <div class="flex-1">
                                <h3 class="text-xl md:text-2xl font-bold mb-3">Pilih Game & Produk</h3>
                                <p class="text-gray-300 mb-4">
                                    Cari game favorit kamu di halaman produk, lalu pilih paket diamond/voucher yang
                                    diinginkan.
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <span class="badge badge-bank">✓ Pilih game</span>
                                    <span class="badge badge-ewallet">✓ Pilih nominal</span>
                                    <span class="badge badge-qris">✓ Cek harga</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="glass-effect rounded-2xl p-6 md:p-8 step-card animate-fade-in-up"
                        style="animation-delay: 0.2s;">
                        <div class="flex gap-4 md:gap-6">
                            <div class="step-number">2</div>
                            <div class="flex-1">
                                <h3 class="text-xl md:text-2xl font-bold mb-3">Isi Data Akun Game</h3>
                                <p class="text-gray-300 mb-4">
                                    Masukkan User ID dan Zone ID (jika diperlukan) dengan benar. Pastikan data yang kamu
                                    isi sudah tepat!
                                </p>
                                <div class="info-box">
                                    <p class="text-sm text-gray-200">
                                        <strong>💡 Tips:</strong> Cek kembali ID kamu sebelum melanjutkan. Kesalahan
                                        input ID bukan tanggung jawab kami.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="glass-effect rounded-2xl p-6 md:p-8 step-card animate-fade-in-up"
                        style="animation-delay: 0.3s;">
                        <div class="flex gap-4 md:gap-6">
                            <div class="step-number">3</div>
                            <div class="flex-1">
                                <h3 class="text-xl md:text-2xl font-bold mb-3">Pilih Metode Pembayaran</h3>
                                <p class="text-gray-300 mb-6">
                                    Kami menerima 3 metode pembayaran manual. Pilih yang paling mudah untuk kamu:
                                </p>

                                <div class="grid md:grid-cols-3 gap-4 mb-6">
                                    <!-- Bank Transfer -->
                                    <div class="glass-effect rounded-xl p-6 payment-method">
                                        <div class="payment-icon mx-auto">
                                            <svg class="w-8 h-8 text-blue-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z">
                                                </path>
                                            </svg>
                                        </div>
                                        <h4 class="font-bold text-center mb-2">Bank Transfer</h4>
                                        <p class="text-sm text-gray-400 text-center">Transfer ke rekening bank kami</p>
                                    </div>

                                    <!-- E-Wallet -->
                                    <div class="glass-effect rounded-xl p-6 payment-method">
                                        <div class="payment-icon mx-auto">
                                            <svg class="w-8 h-8 text-green-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z">
                                                </path>
                                            </svg>
                                        </div>
                                        <h4 class="font-bold text-center mb-2">E-Wallet</h4>
                                        <p class="text-sm text-gray-400 text-center">OVO, DANA, GoPay, ShopeePay</p>
                                    </div>

                                    <!-- QRIS -->
                                    <div class="glass-effect rounded-xl p-6 payment-method">
                                        <div class="payment-icon mx-auto">
                                            <svg class="w-8 h-8 text-purple-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z">
                                                </path>
                                            </svg>
                                        </div>
                                        <h4 class="font-bold text-center mb-2">QRIS</h4>
                                        <p class="text-sm text-gray-400 text-center">Scan QR Code untuk bayar</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="glass-effect rounded-2xl p-6 md:p-8 step-card animate-fade-in-up"
                        style="animation-delay: 0.4s;">
                        <div class="flex gap-4 md:gap-6">
                            <div class="step-number">4</div>
                            <div class="flex-1">
                                <h3 class="text-xl md:text-2xl font-bold mb-3">Lakukan Pembayaran</h3>
                                <p class="text-gray-300 mb-4">Sesuai metode yang dipilih:</p>

                                <div class="space-y-4">
                                    <!-- Bank & E-Wallet -->
                                    <div class="glass-effect rounded-lg p-4">
                                        <h4 class="font-semibold mb-2 flex items-center gap-2">
                                            <span class="badge badge-bank">Bank</span>
                                            <span class="badge badge-ewallet">E-Wallet</span>
                                        </h4>
                                        <ul class="space-y-2 text-sm text-gray-300 ml-4">
                                            <li>• Transfer sesuai jumlah yang tertera</li>
                                            <li>• <strong>PENTING:</strong> Transfer dengan nominal yang TEPAT (termasuk
                                                angka unik jika ada)</li>
                                            <li>• Screenshot atau simpan bukti transfer</li>
                                        </ul>
                                    </div>

                                    <!-- QRIS -->
                                    <div class="glass-effect rounded-lg p-4">
                                        <h4 class="font-semibold mb-2 flex items-center gap-2">
                                            <span class="badge badge-qris">QRIS</span>
                                        </h4>
                                        <ul class="space-y-2 text-sm text-gray-300 ml-4">
                                            <li>• Download QR Code yang disediakan</li>
                                            <li>• Buka aplikasi e-wallet kamu (GoPay, OVO, DANA, dll)</li>
                                            <li>• Scan QR Code tersebut</li>
                                            <li>• Bayar sesuai nominal</li>
                                            <li>• Screenshot bukti pembayaran</li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="warning-box mt-4">
                                    <p class="text-sm text-yellow-200">
                                        <strong>⚠️ Perhatian:</strong> Jangan transfer ke rekening/nomor lain selain
                                        yang tertera di website kami!
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5 -->
                    <div class="glass-effect rounded-2xl p-6 md:p-8 step-card animate-fade-in-up"
                        style="animation-delay: 0.5s;">
                        <div class="flex gap-4 md:gap-6">
                            <div class="step-number">5</div>
                            <div class="flex-1">
                                <h3 class="text-xl md:text-2xl font-bold mb-3">Kirim Bukti Pembayaran</h3>
                                <p class="text-gray-300 mb-4">
                                    Upload atau kirim bukti transfer ke admin melalui:
                                </p>

                                <div class="grid sm:grid-cols-2 gap-4 mb-4">
                                    <!-- WhatsApp -->
                                    <div class="glass-effect rounded-lg p-4 flex items-center gap-3">
                                        <div
                                            class="w-12 h-12 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <svg class="w-6 h-6 text-green-400" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z">
                                                </path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-sm">WhatsApp</p>
                                            <p class="text-xs text-gray-400">+62 821-9466-7378</p>
                                        </div>
                                    </div>

                                    <!-- Instagram -->
                                    <div class="glass-effect rounded-lg p-4 flex items-center gap-3">
                                        <div
                                            class="w-12 h-12 bg-pink-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <svg class="w-6 h-6 text-pink-400" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z">
                                                </path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-sm">Instagram DM</p>
                                            <p class="text-xs text-gray-400">@vision9store</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="info-box">
                                    <p class="text-sm text-gray-200">
                                        Sertakan informasi berikut saat mengirim bukti:
                                    </p>
                                    <ul class="text-sm text-gray-200 ml-4 mt-2 space-y-1">
                                        <li>• Nama game</li>
                                        <li>• User ID & Zone ID</li>
                                        <li>• Paket yang dibeli</li>
                                        <li>• Screenshot bukti transfer</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 6 -->
                    <div class="glass-effect rounded-2xl p-6 md:p-8 step-card animate-fade-in-up"
                        style="animation-delay: 0.6s;">
                        <div class="flex gap-4 md:gap-6">
                            <div class="step-number">6</div>
                            <div class="flex-1">
                                <h3 class="text-xl md:text-2xl font-bold mb-3">Menunggu Proses Admin</h3>
                                <p class="text-gray-300 mb-4">
                                    Setelah bukti diterima, admin kami akan memproses pesanan kamu:
                                </p>

                                <div class="space-y-3">
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="w-8 h-8 bg-brand-diag rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M5 13l4 4L19 7"></path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-semibold">Verifikasi Pembayaran</p>
                                            <p class="text-sm text-gray-400">Admin akan cek bukti transfer kamu (1-5
                                                menit)</p>
                                        </div>
                                    </div>

                                    <div class="flex items-start gap-3">
                                        <div
                                            class="w-8 h-8 bg-brand-diag rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M5 13l4 4L19 7"></path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-semibold">Proses Top Up</p>
                                            <p class="text-sm text-gray-400">Diamond/voucher akan segera dikirim ke akun
                                                game kamu</p>
                                        </div>
                                    </div>

                                    <div class="flex items-start gap-3">
                                        <div
                                            class="w-8 h-8 bg-brand-diag rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M5 13l4 4L19 7"></path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p class="font-semibold">Konfirmasi Selesai</p>
                                            <p class="text-sm text-gray-400">Kamu akan mendapat notifikasi jika sudah
                                                selesai</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="info-box mt-4">
                                    <p class="text-sm text-gray-200">
                                        <strong>⏱️ Waktu Proses:</strong> Maksimal 1-10 menit setelah pembayaran
                                        terverifikasi. Jika lebih dari 10 menit, silakan hubungi admin.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- FAQ Section -->
            <div class="mb-16">
                <h2 class="text-3xl font-bold mb-8 text-center">Pertanyaan yang Sering Ditanyakan</h2>

                <div class="space-y-4">
                    <!-- FAQ 1 -->
                    <div class="glass-effect rounded-2xl p-6 hover:border-pink-500/30 transition-all cursor-pointer"
                        onclick="toggleFaq(this)">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex-1">
                                <h4 class="font-bold text-lg mb-2">Berapa lama proses top up?</h4>
                                <p class="text-gray-300 text-sm faq-answer" style="display: none;">
                                    Proses top up biasanya memakan waktu 1-10 menit setelah pembayaran terverifikasi.
                                    Untuk proses yang lebih cepat, pastikan bukti transfer dikirim dengan jelas dan
                                    lengkap.
                                </p>
                            </div>
                            <svg class="w-6 h-6 flex-shrink-0 transition-transform faq-icon" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- FAQ 2 -->
                    <div class="glass-effect rounded-2xl p-6 hover:border-pink-500/30 transition-all cursor-pointer"
                        onclick="toggleFaq(this)">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex-1">
                                <h4 class="font-bold text-lg mb-2">Bagaimana jika saya salah input ID?</h4>
                                <p class="text-gray-300 text-sm faq-answer" style="display: none;">
                                    Kesalahan input ID adalah tanggung jawab pembeli. Pastikan untuk mengecek kembali ID
                                    dan Zone ID sebelum melakukan pembayaran. Setelah diamond/voucher dikirim, tidak
                                    bisa dibatalkan atau dipindahkan.
                                </p>
                            </div>
                            <svg class="w-6 h-6 flex-shrink-0 transition-transform faq-icon" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- FAQ 3 -->
                    <div class="glass-effect rounded-2xl p-6 hover:border-pink-500/30 transition-all cursor-pointer"
                        onclick="toggleFaq(this)">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex-1">
                                <h4 class="font-bold text-lg mb-2">Apakah transaksi aman?</h4>
                                <p class="text-gray-300 text-sm faq-answer" style="display: none;">
                                    Ya, 100% aman! Kami sudah melayani ribuan customer dengan tingkat kepuasan tinggi.
                                    Semua transaksi dilakukan secara resmi dan data pribadi kamu dijaga kerahasiaannya.
                                </p>
                            </div>
                            <svg class="w-6 h-6 flex-shrink-0 transition-transform faq-icon" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- FAQ 4 -->
                    <div class="glass-effect rounded-2xl p-6 hover:border-pink-500/30 transition-all cursor-pointer"
                        onclick="toggleFaq(this)">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex-1">
                                <h4 class="font-bold text-lg mb-2">Bisa refund jika sudah transfer?</h4>
                                <p class="text-gray-300 text-sm faq-answer" style="display: none;">
                                    Refund hanya bisa dilakukan jika terjadi kesalahan dari pihak kami (misalnya produk
                                    tidak tersedia setelah pembayaran). Jika kesalahan dari pembeli (salah ID, salah
                                    nominal), tidak bisa refund.
                                </p>
                            </div>
                            <svg class="w-6 h-6 flex-shrink-0 transition-transform faq-icon" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- FAQ 5 -->
                    <div class="glass-effect rounded-2xl p-6 hover:border-pink-500/30 transition-all cursor-pointer"
                        onclick="toggleFaq(this)">
                        <div class="flex justify-between items-start gap-4">
                            <div class="flex-1">
                                <h4 class="font-bold text-lg mb-2">Apakah harus punya akun untuk order?</h4>
                                <p class="text-gray-300 text-sm faq-answer" style="display: none;">
                                    Tidak harus. Kamu bisa langsung order tanpa registrasi. Tapi dengan memiliki akun,
                                    kamu bisa tracking riwayat transaksi dan mendapat notifikasi otomatis.
                                </p>
                            </div>
                            <svg class="w-6 h-6 flex-shrink-0 transition-transform faq-icon" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Important Notes -->
            <div class="glass-effect rounded-2xl p-8 mb-16">
                <h3 class="text-2xl font-bold mb-6 text-center">
                    <span class="gradient-text">Hal Penting yang Perlu Diperhatikan</span>
                </h3>

                <div class="grid md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 bg-red-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-red-400 text-lg">⚠️</span>
                            </div>
                            <div>
                                <p class="font-semibold text-red-400 mb-1">Jangan Transfer ke Rekening Lain</p>
                                <p class="text-sm text-gray-300">Hanya transfer ke rekening yang tertera di website
                                    kami. Waspada penipuan!</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 bg-yellow-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-yellow-400 text-lg">📝</span>
                            </div>
                            <div>
                                <p class="font-semibold text-yellow-400 mb-1">Cek ID dengan Teliti</p>
                                <p class="text-sm text-gray-300">Pastikan User ID dan Zone ID sudah benar sebelum
                                    checkout. Tidak bisa dibatalkan setelah proses!</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 bg-blue-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-blue-400 text-lg">💰</span>
                            </div>
                            <div>
                                <p class="font-semibold text-blue-400 mb-1">Transfer Nominal yang Tepat</p>
                                <p class="text-sm text-gray-300">Pastikan transfer sesuai nominal yang tertera (termasuk
                                    kode unik jika ada).</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-green-400 text-lg">📸</span>
                            </div>
                            <div>
                                <p class="font-semibold text-green-400 mb-1">Simpan Bukti Transfer</p>
                                <p class="text-sm text-gray-300">Screenshot bukti transfer dengan jelas untuk
                                    mempercepat proses verifikasi.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 bg-purple-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-purple-400 text-lg">⏰</span>
                            </div>
                            <div>
                                <p class="font-semibold text-purple-400 mb-1">Kirim Bukti Segera</p>
                                <p class="text-sm text-gray-300">Semakin cepat kirim bukti, semakin cepat pesanan
                                    diproses admin.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div
                                class="w-8 h-8 bg-pink-500/20 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                <span class="text-pink-400 text-lg">💬</span>
                            </div>
                            <div>
                                <p class="font-semibold text-pink-400 mb-1">Hubungi Admin Jika Ada Masalah</p>
                                <p class="text-sm text-gray-300">Jangan ragu untuk menghubungi kami via WhatsApp atau
                                    Instagram jika ada kendala.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CTA Section -->
            <div class="text-center glass-effect rounded-2xl p-12">
                <h3 class="text-3xl md:text-4xl font-bold mb-4">
                    Siap untuk <span class="gradient-text">Top Up</span>?
                </h3>
                <p class="text-gray-300 text-lg mb-8 max-w-2xl mx-auto">
                    Proses mudah, cepat, dan aman. Ribuan gamers sudah mempercayai kami!
                </p>
                <div class="flex flex-wrap justify-center gap-4">
                    <a href="products.php"
                        class="btn-brand px-8 py-4 rounded-full font-semibold text-lg transition duration-300 inline-block">
                        Lihat Produk →
                    </a>
                    <a href="#contact"
                        class="glass-effect px-8 py-4 rounded-full font-semibold text-lg hover:bg-white/10 transition duration-300 inline-block">
                        Hubungi Admin
                    </a>
                </div>
            </div>

        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-16 px-6 lg:px-8 bg-black/20">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-4">Masih Ada Pertanyaan?</h2>
            <p class="text-gray-300 mb-8">Tim kami siap membantu kamu 24/7</p>

            <div class="grid md:grid-cols-3 gap-6">
                <!-- WhatsApp -->
                <a href="https://wa.me/6282194667378" target="_blank"
                    class="glass-effect rounded-2xl p-6 hover:border-pink-500/50 transition-all group">
                    <div
                        class="w-16 h-16 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-green-500/30 transition-all">
                        <svg class="w-8 h-8 text-green-400" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z">
                            </path>
                        </svg>
                    </div>
                    <h4 class="font-bold mb-2">WhatsApp</h4>
                    <p class="text-sm text-gray-400">+62 821-9466-7378</p>
                </a>

                <!-- Email -->
                <a href="mailto:visionstore799@gmail.com"
                    class="glass-effect rounded-2xl p-6 hover:border-pink-500/50 transition-all group">
                    <div
                        class="w-16 h-16 bg-blue-500/20 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-blue-500/30 transition-all">
                        <svg class="w-8 h-8 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                            </path>
                        </svg>
                    </div>
                    <h4 class="font-bold mb-2">Email</h4>
                    <p class="text-sm text-gray-400 break-all">visionstore799@gmail.com</p>
                </a>

                <!-- Instagram -->
                <a href="https://instagram.com/vision9store" target="_blank"
                    class="glass-effect rounded-2xl p-6 hover:border-pink-500/50 transition-all group">
                    <div
                        class="w-16 h-16 bg-pink-500/20 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-pink-500/30 transition-all">
                        <svg class="w-8 h-8 text-pink-400" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z">
                            </path>
                        </svg>
                    </div>
                    <h4 class="font-bold mb-2">Instagram</h4>
                    <p class="text-sm text-gray-400">@vision9store</p>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <!-- JavaScript -->
    <script>
        // Toggle FAQ
        function toggleFaq(element) {
            const answer = element.querySelector('.faq-answer');
            const icon = element.querySelector('.faq-icon');

            // Close all other FAQs
            document.querySelectorAll('.faq-answer').forEach(item => {
                if (item !== answer) {
                    item.style.display = 'none';
                }
            });

            document.querySelectorAll('.faq-icon').forEach(item => {
                if (item !== icon) {
                    item.style.transform = 'rotate(0deg)';
                }
            });

            // Toggle current FAQ
            if (answer.style.display === 'none' || answer.style.display === '') {
                answer.style.display = 'block';
                icon.style.transform = 'rotate(180deg)';
            } else {
                answer.style.display = 'none';
                icon.style.transform = 'rotate(0deg)';
            }
        }

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                if (href !== '#' && href !== '#contact') return;

                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>

</body>

</html>