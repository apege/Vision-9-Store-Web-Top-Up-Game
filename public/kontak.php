<?php
// Pastikan config dan session dimuat sebelum ada output
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak - Visiion9 Store</title>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #1a1d3f 0%, #0f1123 100%);
            min-height: 100vh;
        }

        /* Brand tokens (align with testimoni.php) */
        :root {
            --brand-from: #D97706;
            --brand-mid: #EA580C;
            --brand-to: #F7941D;
            --brand-dark: #C2410C;
        }

        .gradient-text {
            background: linear-gradient(90deg, var(--brand-mid) 0%, var(--brand-to) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .card-glass {
            background: rgba(42, 45, 75, 0.6);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(176, 42, 80, 0.14);
        }

        .input-glow:focus {
            box-shadow: 0 0 20px rgba(176, 42, 80, 0.28);
            border-color: var(--brand-mid);
        }

        .btn-gradient,
        .btn-brand {
            background: linear-gradient(90deg, var(--brand-mid) 0%, var(--brand-to) 100%);
            transition: all 0.3s ease;
            color: #fff;
        }

        .btn-gradient:hover,
        .btn-brand:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(176, 42, 80, 0.28);
        }

        .contact-icon {
            background: linear-gradient(135deg, rgba(176, 42, 80, 0.08) 0%, rgba(176, 42, 80, 0.05) 100%);
            border: 1px solid rgba(176, 42, 80, 0.12);
        }

        .floating {
            animation: floating 3s ease-in-out infinite;
        }

        @keyframes floating {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        .pulse-border {
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(230, 62, 143, 0.7);
            }

            50% {
                box-shadow: 0 0 0 10px rgba(230, 62, 143, 0);
            }
        }

        .success-message {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.2) 0%, rgba(22, 163, 74, 0.2) 100%);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .error-message {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(220, 38, 38, 0.2) 100%);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white overflow-x-hidden">
    <?php require_once 'view/navbar.php'; ?>

    <!-- Main Content -->
    <div class="pt-32 pb-20 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-16">
                <h1 class="text-5xl md:text-6xl font-bold text-white mb-4">
                    Hubungi <span class="gradient-text">Kami</span>
                </h1>
                <p class="text-gray-400 text-lg max-w-2xl mx-auto">
                    Ada pertanyaan? Tim kami siap membantu Anda 24/7. Kirim pesan dan kami akan merespons secepat
                    mungkin!
                </p>
            </div>

            <div class="grid lg:grid-cols-3 gap-8">
                <!-- Contact Info -->
                <div class="lg:col-span-1 space-y-6">
                    <!-- Contact Card 1 -->
                    <div class="card-glass rounded-2xl p-6 floating">
                        <div class="contact-icon w-14 h-14 rounded-xl flex items-center justify-center mb-4">
                            <i class="fas fa-envelope text-brand text-xl"></i>
                        </div>
                        <h3 class="text-white font-semibold text-lg mb-2">Email Kami</h3>
                        <p class="text-gray-400">visionstore799@gmail.com</p>
                        <p class="text-gray-400">visionstore799@gmail.com</p>
                    </div>

                    <!-- Contact Card 2 -->
                    <div class="card-glass rounded-2xl p-6 floating" style="animation-delay: 0.2s;">
                        <div class="contact-icon w-14 h-14 rounded-xl flex items-center justify-center mb-4">
                            <i class="fas fa-phone text-brand text-xl"></i>
                        </div>
                        <h3 class="text-white font-semibold text-lg mb-2">Telepon</h3>
                        <p class="text-gray-400">+62 821-9466-7378</p>
                        <p class="text-gray-400">+62 821-9466-7378</p>
                    </div>

                    <!-- Contact Card 3 -->
                    <div class="card-glass rounded-2xl p-6 floating" style="animation-delay: 0.4s;">
                        <div class="contact-icon w-14 h-14 rounded-xl flex items-center justify-center mb-4">
                            <i class="fas fa-map-marker-alt text-brand text-xl"></i>
                        </div>
                        <h3 class="text-white font-semibold text-lg mb-2">Alamat</h3>
                        <p class="text-gray-400">Jl. Gunung Gede 1 No. 17, Cianjur, Bandung Jawa Barat 43212</p>
                        <p class="text-gray-400">Bandung, Jawa Barat 43212</p>
                    </div>

                    <!-- Social Media -->
                    <div class="card-glass rounded-2xl p-6">
                        <h3 class="text-white font-semibold text-lg mb-4">Ikuti Kami</h3>
                        <div class="flex space-x-4">
                            <a href="#"
                                class="contact-icon w-12 h-12 rounded-xl flex items-center justify-center hover:bg-[var(--brand-mid)] transition">
                                <i class="fab fa-facebook-f text-brand hover:text-white transition"></i>
                            </a>
                            <a href="https://instagram.com/vision9store"
                                class="contact-icon w-12 h-12 rounded-xl flex items-center justify-center hover:bg-[var(--brand-mid)] transition">
                                <i class="fab fa-instagram text-brand hover:text-white transition"></i>
                            </a>
                            <a href="mailto:visionstore799@gmail.com"
                                class="contact-icon w-12 h-12 rounded-xl flex items-center justify-center hover:bg-[var(--brand-mid)] transition">
                                <i class="fa-solid fa-envelope text-brand hover:text-white transition"></i>
                            </a>
                            <a href="https://wa.me/6282194667378"
                                class="contact-icon w-12 h-12 rounded-xl flex items-center justify-center hover:bg-[var(--brand-mid)] transition">
                                <i class="fab fa-whatsapp text-brand hover:text-white transition"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="lg:col-span-2">
                    <div class="card-glass rounded-2xl p-8 md:p-10">
                        <h2 class="text-3xl font-bold text-white mb-6">Kirim Pesan</h2>

                        <!-- Response Message -->
                        <div id="responseMessage" class="hidden mb-6 p-4 rounded-xl"></div>

                        <form id="contactForm" class="space-y-6">
                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-gray-300 font-medium mb-2">Nama Lengkap</label>
                                    <input type="text" id="nama" name="nama" required
                                        class="w-full bg-gray-800 bg-opacity-50 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none input-glow transition"
                                        placeholder="Masukkan nama Anda">
                                </div>
                                <div>
                                    <label class="block text-gray-300 font-medium mb-2">Email</label>
                                    <input type="email" id="email" name="email" required
                                        class="w-full bg-gray-800 bg-opacity-50 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none input-glow transition"
                                        placeholder="email@example.com">
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-gray-300 font-medium mb-2">Nomor Telepon</label>
                                    <input type="tel" id="telepon" name="telepon" required
                                        class="w-full bg-gray-800 bg-opacity-50 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none input-glow transition"
                                        placeholder="+62 812-xxxx-xxxx">
                                </div>
                                <div>
                                    <label class="block text-gray-300 font-medium mb-2">Subjek</label>
                                    <select id="subjek" name="subjek" required
                                        class="w-full bg-gray-800 bg-opacity-50 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none input-glow transition">
                                        <option value="">Pilih Subjek</option>
                                        <option value="top-up">Pertanyaan Top Up</option>
                                        <option value="pembayaran">Masalah Pembayaran</option>
                                        <option value="akun">Masalah Akun</option>
                                        <option value="lainnya">Lainnya</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-gray-300 font-medium mb-2">Pesan</label>
                                <textarea id="pesan" name="pesan" rows="6" required
                                    class="w-full bg-gray-800 bg-opacity-50 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none input-glow transition resize-none"
                                    placeholder="Tulis pesan Anda di sini..."></textarea>
                            </div>

                            <button type="submit" id="submitBtn"
                                class="btn-gradient w-full py-4 rounded-xl text-white font-semibold text-lg flex items-center justify-center space-x-2">
                                <span>Kirim Pesan</span>
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Stats Section -->
            <div class="grid md:grid-cols-3 gap-6 mt-16">
                <div class="card-glass rounded-2xl p-6 text-center">
                    <div class="text-4xl font-bold gradient-text mb-2">500K+</div>
                    <div class="text-gray-400">Transaksi Sukses</div>
                </div>
                <div class="card-glass rounded-2xl p-6 text-center">
                    <div class="text-4xl font-bold gradient-text mb-2">50+</div>
                    <div class="text-gray-400">Game Populer</div>
                </div>
                <div class="card-glass rounded-2xl p-6 text-center">
                    <div class="text-4xl font-bold gradient-text mb-2">24/7</div>
                    <div class="text-gray-400">Support</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php require_once 'view/footer.php'; ?>

    <script>
        // Ganti script di bagian bawah HTML (sebelum </body>) dengan kode ini:

        // Ganti script di bagian bawah HTML (sebelum </body>) dengan kode ini:

        document.getElementById('contactForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const submitBtn = document.getElementById('submitBtn');
            const responseMessage = document.getElementById('responseMessage');

            // Disable button and show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Memproses...</span><i class="fas fa-spinner fa-spin"></i>';

            // Get form data
            const nama = document.getElementById('nama').value;
            const email = document.getElementById('email').value;
            const telepon = document.getElementById('telepon').value;
            const subjek = document.getElementById('subjek').value;
            const pesan = document.getElementById('pesan').value;

            // Map subjek to readable text
            const subjekText = {
                'top-up': 'Pertanyaan Top Up',
                'pembayaran': 'Masalah Pembayaran',
                'akun': 'Masalah Akun',
                'lainnya': 'Lainnya'
            };

            // Create WhatsApp message template
            const waMessage = `*PESAN DARI WEBSITE Vision9 Store*
        =============================

        *Nama:* ${nama}
        *Email:* ${email}
        *Telepon:* ${telepon}
        *Subjek:* ${subjekText[subjek] || subjek}

        =============================
        *Pesan:*
        ${pesan}

        =============================
        _Dikirim melalui form kontak website_`;

            // Encode message for URL
            const encodedMessage = encodeURIComponent(waMessage);

            // WhatsApp URL
            const waURL = `https://wa.me/6282194667378?text=${encodedMessage}`;

            // Show success message
            responseMessage.className = 'success-message p-4 rounded-xl mb-6 flex items-center space-x-3';
            responseMessage.innerHTML = `
                <i class="fas fa-check-circle text-green-400 text-2xl"></i>
                <div>
                    <p class="text-white font-semibold">Membuka WhatsApp...</p>
                    <p class="text-gray-300 text-sm">Anda akan diarahkan ke WhatsApp dalam 2 detik.</p>
                </div>
            `;
            responseMessage.classList.remove('hidden');

            // Open WhatsApp after 2 seconds
            setTimeout(() => {
                window.open(waURL, '_blank');

                // Reset form
                document.getElementById('contactForm').reset();

                // Update message
                responseMessage.innerHTML = `
                    <i class="fas fa-check-circle text-green-400 text-2xl"></i>
                    <div>
                        <p class="text-white font-semibold">Berhasil!</p>
                        <p class="text-gray-300 text-sm">Silakan kirim pesan di WhatsApp yang sudah terbuka.</p>
                    </div>
                `;

                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>Kirim Pesan</span><i class="fas fa-paper-plane"></i>';

                // Hide message after 5 seconds
                setTimeout(() => {
                    responseMessage.classList.add('hidden');
                }, 5000);
            }, 2000);
        });
    </script>
</body>

</html>