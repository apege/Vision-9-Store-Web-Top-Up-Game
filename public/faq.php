<?php
// CRITICAL: File ini HARUS dimulai dengan <?php di baris 1 kolom 1
// Tidak boleh ada spasi, BOM, atau karakter apapun sebelumnya

// Load config yang akan auto-start session
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Ambil data user untuk conditional rendering
$is_logged_in = isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true;
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';

// FAQ Categories dan Questions
$faq_categories = [
    [
        'id' => 'general',
        'name' => 'Umum',
        'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
        'questions' => [
            [
                'question' => 'Apa itu Vision9 Store?',
                'answer' => 'Vision9 Store adalah platform top up game terpercaya yang menyediakan layanan pembelian diamond, voucher, dan item game dengan proses cepat, aman, dan harga terjangkau. Kami melayani berbagai game populer seperti Mobile Legends, Free Fire, PUBG Mobile, Genshin Impact, dan masih banyak lagi.'
            ],
            [
                'question' => 'Apakah Vision9 Store aman dan terpercaya?',
                'answer' => 'Ya, sangat aman! Vision9 Store telah melayani ribuan transaksi dengan tingkat kepuasan pelanggan yang tinggi. Kami menggunakan sistem pembayaran yang aman dan terintegrasi. Semua transaksi diproses secara otomatis dan data pelanggan dijamin kerahasiaannya.'
            ],
            [
                'question' => 'Berapa lama proses pengiriman diamond/voucher?',
                'answer' => 'Proses pengiriman sangat cepat! Untuk sebagian besar produk, diamond/voucher akan masuk ke akun Anda dalam waktu 1-5 menit setelah pembayaran berhasil. Namun, pada jam sibuk atau kondisi tertentu, proses bisa memakan waktu hingga 1-24 jam.'
            ],
            [
                'question' => 'Apakah ada jam operasional untuk top up?',
                'answer' => 'Sistem kami beroperasi 24/7 (24 jam non-stop). Anda bisa melakukan top up kapan saja, dimana saja. Namun, untuk layanan customer service tersedia pada jam kerja 08.00 - 22.00 WIB.'
            ]
        ]
    ],
    [
        'id' => 'payment',
        'name' => 'Pembayaran',
        'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>',
        'questions' => [
            [
                'question' => 'Metode pembayaran apa saja yang tersedia?',
                'answer' => 'Kami menyediakan 3 metode pembayaran manual untuk kemudahan Anda:<br>
                • <strong>Transfer Bank</strong> - Transfer ke rekening bank kami (BCA, BNI, BRI, Mandiri, dll)<br>
                • <strong>E-Wallet</strong> - Transfer ke nomor e-wallet kami (GoPay, OVO, DANA, ShopeePay)<br>
                • <strong>QRIS</strong> - Scan kode QRIS yang diberikan admin<br><br>
                Semua pembayaran bersifat manual dan akan dikonfirmasi oleh admin setelah bukti transfer dikirim.'
            ],
            [
                'question' => 'Bagaimana cara melakukan pembayaran?',
                'answer' => 'Berikut langkah-langkah pembayaran:<br>
                1. Pilih produk dan nominal yang ingin dibeli<br>
                2. Pilih metode pembayaran (Bank Transfer/E-Wallet/QRIS)<br>
                3. Admin akan memberikan nomor rekening/e-wallet atau kode QRIS<br>
                4. Lakukan transfer sesuai nominal yang tertera<br>
                5. Kirim bukti transfer ke admin (WhatsApp/Email)<br>
                6. Tunggu konfirmasi dari admin (biasanya 5-30 menit)<br>
                7. Setelah dikonfirmasi, pesanan akan segera diproses'
            ],
            [
                'question' => 'Berapa lama admin mengkonfirmasi pembayaran?',
                'answer' => 'Admin akan mengkonfirmasi pembayaran Anda dalam waktu 5-30 menit setelah bukti transfer diterima. Pada jam sibuk atau di luar jam operasional (malam hari), konfirmasi mungkin memakan waktu lebih lama. Pastikan Anda mengirim bukti transfer yang jelas agar proses konfirmasi lebih cepat.'
            ],
            [
                'question' => 'Apakah ada biaya admin?',
                'answer' => 'Tidak ada biaya admin tambahan dari kami. Anda hanya perlu membayar sesuai harga produk yang dipilih. Namun, biaya transfer dari bank/e-wallet Anda mungkin berlaku sesuai ketentuan masing-masing platform pembayaran.'
            ],
            [
                'question' => 'Bagaimana jika saya sudah transfer tapi belum dikonfirmasi?',
                'answer' => 'Jika Anda sudah melakukan transfer tetapi belum menerima konfirmasi lebih dari 1 jam, segera hubungi admin melalui WhatsApp atau email dengan menyertakan:<br>
                • Bukti transfer yang jelas<br>
                • Nomor pesanan (jika ada)<br>
                • Nama pengirim dan nominal transfer<br>
                Admin kami akan segera mengecek dan memproses pesanan Anda.'
            ],
            [
                'question' => 'Apakah bisa membatalkan pesanan setelah transfer?',
                'answer' => 'Pesanan yang sudah dibayar dan dikonfirmasi tidak dapat dibatalkan. Namun, jika Anda sudah transfer tetapi pesanan belum dikonfirmasi oleh admin, Anda bisa menghubungi admin untuk pembatalan dan refund. Pastikan data pesanan Anda sudah benar sebelum melakukan pembayaran.'
            ]
        ]
    ],
    [
        'id' => 'order',
        'name' => 'Pemesanan',
        'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>',
        'questions' => [
            [
                'question' => 'Bagaimana cara melakukan top up?',
                'answer' => 'Cara top up sangat mudah:<br>
                1. Pilih game yang ingin Anda top up<br>
                2. Masukkan User ID dan Zone ID (jika diperlukan)<br>
                3. Pilih jumlah diamond/voucher yang diinginkan<br>
                4. Pilih metode pembayaran<br>
                5. Selesaikan pembayaran<br>
                6. Diamond/voucher akan otomatis masuk ke akun game Anda'
            ],
            [
                'question' => 'Bagaimana cara mengetahui ID game saya?',
                'answer' => 'Setiap game memiliki cara berbeda untuk melihat ID:<br>
                • Mobile Legends: Buka profil > ID dan nama akun Anda akan terlihat<br>
                • Free Fire: Buka profil > Salin ID di pojok kiri atas<br>
                • PUBG Mobile: Settings > Basic > Character ID<br>
                • Genshin Impact: Settings > Account > UID<br>
                Jika masih bingung, hubungi customer service kami untuk panduan lengkap.'
            ],
            [
                'question' => 'Apakah perlu login untuk melakukan pemesanan?',
                'answer' => 'Ya, Anda perlu login menggunakan akun Google sebelum melakukan pemesanan. Login ini bertujuan untuk keamanan data, mempermudah pelacakan pesanan, serta menyimpan riwayat transaksi Anda.'
            ],
            [
                'question' => 'Bagaimana cara mengecek status pesanan?',
                'answer' => 'Anda bisa mengecek status pesanan melalui:<br>
                • Email konfirmasi yang dikirimkan setelah pembayaran<br>
                • Menu "Cek Pesanan" di website dengan memasukkan nomor invoice<br>
                • Menghubungi customer service kami dengan memberikan nomor invoice'
            ]
        ]
    ],
    [
        'id' => 'account',
        'name' => 'Akun & Keamanan',
        'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>',
        'questions' => [
            [
                'question' => 'Apakah saya perlu memberikan password game?',
                'answer' => 'TIDAK! Kami TIDAK PERNAH meminta password game Anda. Proses top up hanya memerlukan User ID dan Zone ID (untuk beberapa game). Jangan pernah memberikan password game Anda kepada siapapun termasuk yang mengaku sebagai customer service.'
            ],
            [
                'question' => 'Apakah akun game saya aman?',
                'answer' => 'Sangat aman! Kami hanya memerlukan User ID untuk memproses top up. Kami tidak memiliki akses ke akun game Anda sama sekali. Semua transaksi dilakukan melalui sistem resmi dari publisher game.'
            ],
            [
                'question' => 'Bagaimana jika akun game saya terkena banned?',
                'answer' => 'Vision9 Store tidak bertanggung jawab atas banned akun yang disebabkan oleh pelanggaran terms of service dari game yang bersangkutan. Pastikan Anda bermain secara fair dan tidak menggunakan cheat/hack. Top up melalui Vision9 Store dijamin aman dan legal.'
            ],
            [
                'question' => 'Apakah data pribadi saya aman?',
                'answer' => 'Ya, kami sangat menjaga kerahasiaan data pribadi Anda. Data yang Anda berikan (email, nomor HP) hanya digunakan untuk keperluan transaksi dan tidak akan dibagikan kepada pihak ketiga. Kami menggunakan enkripsi SSL untuk melindungi data Anda.'
            ]
        ]
    ],
    [
        'id' => 'problem',
        'name' => 'Masalah & Keluhan',
        'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>',
        'questions' => [
            [
                'question' => 'Diamond tidak masuk, apa yang harus dilakukan?',
                'answer' => 'Jika diamond belum masuk setelah pembayaran berhasil, mohon tunggu hingga 1-24 jam. Jika setelah 24 jam belum masuk, segera hubungi customer service dengan menyertakan:<br>
                • Nomor invoice/order<br>
                • Screenshot bukti pembayaran<br>
                • User ID dan Zone ID yang digunakan<br>
                • Screenshot akun game (tunjukkan jumlah diamond saat ini)'
            ],
            [
                'question' => 'Bagaimana jika salah memasukkan ID game?',
                'answer' => 'Jika Anda salah memasukkan ID game dan diamond sudah terkirim ke akun yang salah, kami tidak dapat membatalkan atau memindahkan diamond tersebut. Oleh karena itu, SANGAT PENTING untuk memastikan ID game yang Anda masukkan sudah benar sebelum melakukan pembayaran. Selalu cek dan ricek ID Anda.'
            ],
            [
                'question' => 'Bagaimana cara mengajukan komplain atau refund?',
                'answer' => 'Untuk mengajukan komplain atau permintaan refund, hubungi customer service kami melalui:<br>
                • WhatsApp: +62 821-9466-7378<br>
                • Email: visionstore799@gmail.com<br>
                • Instagram: @vision9store<br>
                Sertakan bukti transaksi dan jelaskan masalah yang Anda alami secara detail. Tim kami akan merespon dalam waktu maksimal 1x24 jam.'
            ],
            [
                'question' => 'Apakah bisa tukar diamond yang sudah dibeli?',
                'answer' => 'Maaf, diamond atau voucher yang sudah dibeli dan masuk ke akun game tidak dapat ditukar atau direfund karena sudah menjadi aset digital di akun Anda. Pastikan Anda memilih produk yang tepat sebelum melakukan pembayaran.'
            ]
        ]
    ]
];

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQ - Pertanyaan yang Sering Ditanyakan | Vision9 Store</title>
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

        /* Brand colors (from logo) */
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

        .text-brand {
            color: var(--brand-pink);
        }

        /* Category Tab Styles */
        .category-tab {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .category-tab:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateY(-2px);
        }

        .category-tab.active {
            background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
            border-color: var(--brand-pink);
        }

        /* FAQ Item Styles */
        .faq-item {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .faq-item:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 45, 110, 0.3);
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease, opacity 0.3s ease, padding 0.3s ease;
            opacity: 0;
        }

        .faq-item.active .faq-answer {
            max-height: 1000px;
            opacity: 1;
            padding-top: 1rem;
        }

        .faq-icon {
            transition: transform 0.3s ease;
        }

        .faq-item.active .faq-icon {
            transform: rotate(180deg);
        }

        /* Search Box */
        .search-box {
            transition: all 0.3s ease;
        }

        .search-box:focus-within {
            border-color: var(--brand-pink);
            box-shadow: 0 0 0 3px rgba(255, 45, 110, 0.1);
        }

        /* Smooth scroll behavior */
        html {
            scroll-behavior: smooth;
        }

        /* Mobile category tabs scroll */
        .category-tabs-container {
            scrollbar-width: none;
            /* Firefox */
            -ms-overflow-style: none;
            /* IE and Edge */
        }

        .category-tabs-container::-webkit-scrollbar {
            display: none;
            /* Chrome, Safari, Opera */
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white">

    <?php require 'view/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="pt-32 pb-12 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto text-center">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-4">
                <span class="gradient-text">Frequently Asked Questions</span>
            </h1>
            <p class="text-lg md:text-xl text-gray-300 mb-8">
                Temukan jawaban atas pertanyaan yang sering ditanyakan
            </p>

            <!-- Search Box -->
            <div class="max-w-2xl mx-auto">
                <div class="glass-effect rounded-2xl p-2 search-box">
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-gray-400 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" id="searchInput" placeholder="Cari pertanyaan..."
                            class="w-full bg-transparent border-none outline-none px-4 py-3 text-white placeholder-gray-400">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="py-12 px-6 lg:px-8 pb-20">
        <div class="max-w-6xl mx-auto">

            <!-- Category Tabs -->
            <div class="mb-8 overflow-x-auto category-tabs-container">
                <div class="flex gap-3 md:gap-4 pb-2 min-w-max md:min-w-0 md:flex-wrap md:justify-center">
                    <?php foreach ($faq_categories as $index => $category): ?>
                        <button
                            class="category-tab glass-effect rounded-xl px-4 md:px-6 py-3 md:py-4 flex items-center gap-2 md:gap-3 whitespace-nowrap border border-transparent <?php echo $index === 0 ? 'active' : ''; ?>"
                            data-category="<?php echo $category['id']; ?>">
                            <div class="flex-shrink-0">
                                <?php echo $category['icon']; ?>
                            </div>
                            <span class="font-semibold text-sm md:text-base"><?php echo $category['name']; ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- FAQ Content -->
            <div id="faqContent" class="space-y-3 md:space-y-4">
                <?php foreach ($faq_categories as $catIndex => $category): ?>
                    <div class="category-content <?php echo $catIndex !== 0 ? 'hidden' : ''; ?>"
                        data-category="<?php echo $category['id']; ?>">
                        <?php foreach ($category['questions'] as $qIndex => $item): ?>
                            <div class="faq-item glass-effect rounded-xl md:rounded-2xl border border-transparent mb-3 md:mb-4"
                                data-faq-id="<?php echo $category['id'] . '-' . $qIndex; ?>">
                                <div class="p-4 md:p-6 flex items-start justify-between gap-3 md:gap-4">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-base md:text-lg text-white pr-2">
                                            <?php echo $item['question']; ?>
                                        </h3>
                                        <div class="faq-answer text-sm md:text-base text-gray-300 leading-relaxed">
                                            <?php echo $item['answer']; ?>
                                        </div>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <svg class="faq-icon w-5 h-5 md:w-6 md:h-6 text-brand" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- No Results Message -->
            <div id="noResults" class="hidden text-center py-12">
                <div class="glass-effect rounded-2xl p-8 md:p-12 max-w-md mx-auto">
                    <svg class="w-16 h-16 md:w-20 md:h-20 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>
                    <h3 class="text-xl md:text-2xl font-bold mb-2">Tidak Ada Hasil</h3>
                    <p class="text-gray-400 text-sm md:text-base">Maaf, tidak ada pertanyaan yang cocok dengan pencarian
                        Anda.</p>
                </div>
            </div>

        </div>
    </section>

    <!-- Contact CTA Section -->
    <section class="py-12 md:py-16 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <div class="glass-effect rounded-2xl md:rounded-3xl p-8 md:p-12 text-center">
                <h2 class="text-2xl md:text-3xl lg:text-4xl font-bold mb-3 md:mb-4">Masih Ada Pertanyaan?</h2>
                <p class="text-base md:text-lg text-gray-300 mb-6 md:mb-8">
                    Tim customer service kami siap membantu Anda 24/7
                </p>

                <div class="flex flex-col sm:flex-row gap-3 md:gap-4 justify-center">
                    <a href="https://wa.me/6282194667378" target="_blank"
                        class="btn-brand px-6 md:px-8 py-3 md:py-4 rounded-full font-semibold text-sm md:text-base inline-flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z">
                            </path>
                        </svg>
                        Hubungi WhatsApp
                    </a>
                    <a href="mailto:visionstore799@gmail.com"
                        class="glass-effect px-6 md:px-8 py-3 md:py-4 rounded-full font-semibold text-sm md:text-base hover:bg-white/10 transition duration-300 inline-flex items-center justify-center gap-2 border border-white/10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                            </path>
                        </svg>
                        Kirim Email
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <!-- JavaScript -->
    <script>
        // FAQ Toggle Functionality
        document.addEventListener('DOMContentLoaded', function () {
            const faqItems = document.querySelectorAll('.faq-item');
            const categoryTabs = document.querySelectorAll('.category-tab');
            const categoryContents = document.querySelectorAll('.category-content');
            const searchInput = document.getElementById('searchInput');
            const noResults = document.getElementById('noResults');

            // Toggle FAQ Item
            faqItems.forEach(item => {
                item.addEventListener('click', function () {
                    const wasActive = this.classList.contains('active');

                    // Close all FAQ items
                    faqItems.forEach(faq => faq.classList.remove('active'));

                    // Open clicked item if it wasn't active
                    if (!wasActive) {
                        this.classList.add('active');
                    }
                });
            });

            // Category Tab Switch
            categoryTabs.forEach(tab => {
                tab.addEventListener('click', function () {
                    const category = this.dataset.category;

                    // Remove active class from all tabs
                    categoryTabs.forEach(t => t.classList.remove('active'));

                    // Add active class to clicked tab
                    this.classList.add('active');

                    // Hide all category contents
                    categoryContents.forEach(content => content.classList.add('hidden'));

                    // Show selected category content
                    const targetContent = document.querySelector(`.category-content[data-category="${category}"]`);
                    if (targetContent) {
                        targetContent.classList.remove('hidden');
                    }

                    // Close all FAQ items
                    faqItems.forEach(faq => faq.classList.remove('active'));

                    // Hide no results message
                    noResults.classList.add('hidden');

                    // Clear search
                    searchInput.value = '';
                });
            });

            // Search Functionality
            searchInput.addEventListener('input', function (e) {
                const searchTerm = e.target.value.toLowerCase().trim();
                let hasResults = false;

                if (searchTerm === '') {
                    // Show all items in current category
                    const activeTab = document.querySelector('.category-tab.active');
                    const activeCategory = activeTab ? activeTab.dataset.category : null;

                    categoryContents.forEach(content => {
                        if (activeCategory && content.dataset.category === activeCategory) {
                            content.classList.remove('hidden');
                            const items = content.querySelectorAll('.faq-item');
                            items.forEach(item => {
                                item.classList.remove('hidden');
                                item.classList.remove('active');
                            });
                        }
                    });

                    noResults.classList.add('hidden');
                    return;
                }

                // Search across all categories
                categoryContents.forEach(content => {
                    content.classList.remove('hidden');
                    const items = content.querySelectorAll('.faq-item');

                    items.forEach(item => {
                        const question = item.querySelector('h3').textContent.toLowerCase();
                        const answer = item.querySelector('.faq-answer').textContent.toLowerCase();

                        if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                            item.classList.remove('hidden');
                            hasResults = true;
                        } else {
                            item.classList.add('hidden');
                            item.classList.remove('active');
                        }
                    });
                });

                // Show/hide no results message
                if (hasResults) {
                    noResults.classList.add('hidden');
                } else {
                    noResults.classList.remove('hidden');
                }

                // Deactivate all category tabs during search
                if (searchTerm !== '') {
                    categoryTabs.forEach(tab => tab.classList.remove('active'));
                }
            });

            // Mobile Menu Toggle (if needed)
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');

            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    mobileMenu.classList.toggle('open');
                    document.body.classList.toggle('mobile-menu-open');
                });

                // Close mobile menu when clicking a link
                const mobileLinks = mobileMenu.querySelectorAll('a');
                mobileLinks.forEach(link => {
                    link.addEventListener('click', () => {
                        mobileMenu.classList.remove('open');
                        document.body.classList.remove('mobile-menu-open');
                    });
                });
            }
        });
    </script>