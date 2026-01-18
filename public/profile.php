<?php
// profile.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle AJAX Request untuk update nomor telepon
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    $phone = trim($_POST['phone'] ?? '');

    // Update phone number
    try {
        $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
        $stmt->execute([$phone, $user_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Nomor telepon berhasil disimpan'
        ]);
        exit;

    } catch (PDOException $e) {
        error_log("Error updating phone: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan nomor telepon']);
        exit;
    }
}

// Fetch user data for display
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error fetching user: " . $e->getMessage());
    die("Error loading profile");
}

// Get profile picture from session (same as navbar)
$user_picture = isset($_SESSION['user_picture']) ? $_SESSION['user_picture'] : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Vision9 Store</title>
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
            z-index: 0;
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

        .btn-brand {
            background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
            box-shadow: 0 4px 15px rgba(255, 45, 110, 0.28);
            transition: all 0.3s ease;
        }

        .btn-brand:hover {
            box-shadow: 0 8px 28px rgba(255, 45, 110, 0.34);
            transform: translateY(-2px);
        }

        .text-brand {
            color: var(--brand-pink);
        }

        .bg-brand {
            background: linear-gradient(90deg, var(--brand-gradient-from), var(--brand-gradient-to));
        }

        .relative {
            position: relative;
            z-index: 1;
        }

        .profile-img {
            width: 128px;
            height: 128px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(255, 45, 110, 0.3);
            box-shadow: 0 8px 32px rgba(255, 45, 110, 0.4);
        }
    </style>
</head>

<body class="gradient-bg min-h-screen text-white overflow-x-hidden">

    <?php require 'view/navbar.php'; ?>

    <!-- Profile Section -->
    <section class="pt-32 pb-20 px-6 lg:px-8 relative">
        <div class="max-w-4xl mx-auto">

            <!-- Header Card -->
            <div class="glass-effect rounded-t-3xl shadow-2xl p-6 md:p-8">
                <div class="flex items-center justify-between mb-6">
                    <h1 class="text-3xl md:text-4xl font-bold">
                        <span class="gradient-text">Profile Saya</span>
                    </h1>
                </div>

                <!-- Avatar Section -->
                <div class="flex flex-col items-center mb-8">
                    <?php if (!empty($user_picture)): ?>
                        <img src="<?= htmlspecialchars($user_picture) ?>" alt="<?= htmlspecialchars($user['name']) ?>"
                            class="profile-img mb-4"
                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="w-32 h-32 bg-brand rounded-full items-center justify-center mb-4 shadow-2xl"
                            style="display:none;">
                            <span class="text-5xl font-bold text-white">
                                <?= strtoupper(substr($user['name'], 0, 2)) ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <div class="w-32 h-32 bg-brand rounded-full flex items-center justify-center mb-4 shadow-2xl">
                            <span class="text-5xl font-bold text-white">
                                <?= strtoupper(substr($user['name'], 0, 2)) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <h2 class="text-2xl font-semibold text-white">
                        <?= htmlspecialchars($user['name']) ?>
                    </h2>
                    <span
                        class="inline-block mt-2 px-4 py-1 glass-effect rounded-full text-sm font-medium capitalize text-brand">
                        <?= htmlspecialchars($user['role']) ?>
                    </span>
                </div>
            </div>

            <!-- Profile Details Card -->
            <div class="glass-effect rounded-b-3xl shadow-2xl p-6 md:p-8">
                <h3 class="text-xl font-semibold mb-6 gradient-text">Informasi Akun</h3>

                <div class="space-y-6">
                    <!-- Name -->
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-brand rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-300 mb-2">Nama Lengkap</label>
                            <p class="text-white text-lg"><?= htmlspecialchars($user['name']) ?></p>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-brand rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                                </path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-300 mb-2">Email</label>
                            <p class="text-white text-lg"><?= htmlspecialchars($user['email']) ?></p>
                        </div>
                    </div>

                    <!-- Phone with WhatsApp -->
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-brand rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z">
                                </path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-300 mb-2">Nomor Telepon / WhatsApp</label>

                            <?php if (!empty($user['phone'])): ?>
                                <!-- Display Mode -->
                                <div id="phoneDisplay" class="space-y-2">
                                    <div class="flex items-center gap-2">
                                        <p class="text-white text-lg"><?= htmlspecialchars($user['phone']) ?></p>
                                        <div
                                            class="flex items-center gap-1 px-3 py-1 bg-green-500/20 text-green-400 rounded-full text-xs font-medium">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z">
                                                </path>
                                            </svg>
                                            WhatsApp
                                        </div>
                                    </div>
                                    <button id="editPhoneBtn"
                                        class="text-sm text-pink-400 hover:text-pink-300 transition-colors">
                                        Ubah Nomor
                                    </button>
                                </div>
                            <?php else: ?>
                                <!-- No Phone Yet -->
                                <div id="phoneDisplay">
                                    <p class="text-gray-400 text-sm mb-2">Belum ada nomor telepon</p>
                                    <button id="editPhoneBtn"
                                        class="text-sm text-pink-400 hover:text-pink-300 transition-colors">
                                        + Tambahkan Nomor WhatsApp
                                    </button>
                                </div>
                            <?php endif; ?>

                            <!-- Edit Mode (Hidden by default) -->
                            <div id="phoneEdit" class="hidden space-y-3">
                                <div class="flex gap-2">
                                    <input type="tel" id="inputPhone"
                                        value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                                        placeholder="+62 812-xxxx-xxxx"
                                        class="flex-1 px-4 py-3 glass-effect border border-white/10 rounded-xl text-white focus:ring-2 focus:ring-pink-500 focus:border-transparent transition-all">
                                    <button id="savePhoneBtn"
                                        class="px-4 py-2 bg-green-600 text-white rounded-xl font-semibold hover:bg-green-700 transition-all">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    </button>
                                    <button id="cancelPhoneBtn"
                                        class="px-4 py-2 bg-gray-600 text-white rounded-xl font-semibold hover:bg-gray-700 transition-all">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                                <p class="text-xs text-gray-400">
                                    <svg class="w-4 h-4 inline text-green-400" fill="currentColor" viewBox="0 0 24 24">
                                        <path
                                            d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z">
                                        </path>
                                    </svg>
                                    Nomor ini akan digunakan untuk notifikasi transaksi via WhatsApp
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Created At -->
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-brand rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                </path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-300 mb-2">Bergabung Sejak</label>
                            <p class="text-white text-lg">
                                <?= date('d F Y', strtotime($user['created_at'])) ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Alert Messages -->
                <div id="alertSuccess"
                    class="hidden mt-6 p-4 bg-green-500/20 border border-green-500/50 rounded-xl text-green-400">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7">
                            </path>
                        </svg>
                        <span>Nomor telepon berhasil disimpan!</span>
                    </div>
                </div>

                <div id="alertError"
                    class="hidden mt-6 p-4 bg-red-500/20 border border-red-500/50 rounded-xl text-red-400">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        <span id="errorMessage">Terjadi kesalahan!</span>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- Footer -->
    <?php require 'view/footer.php'; ?>

    <script>
        const editPhoneBtn = document.getElementById('editPhoneBtn');
        const savePhoneBtn = document.getElementById('savePhoneBtn');
        const cancelPhoneBtn = document.getElementById('cancelPhoneBtn');
        const phoneDisplay = document.getElementById('phoneDisplay');
        const phoneEdit = document.getElementById('phoneEdit');
        const inputPhone = document.getElementById('inputPhone');
        const alertSuccess = document.getElementById('alertSuccess');
        const alertError = document.getElementById('alertError');
        const errorMessage = document.getElementById('errorMessage');

        let originalPhone = inputPhone.value;

        // Edit Mode
        editPhoneBtn.addEventListener('click', () => {
            phoneDisplay.classList.add('hidden');
            phoneEdit.classList.remove('hidden');
            inputPhone.focus();
        });

        // Cancel
        cancelPhoneBtn.addEventListener('click', () => {
            phoneEdit.classList.add('hidden');
            phoneDisplay.classList.remove('hidden');
            inputPhone.value = originalPhone;
            alertSuccess.classList.add('hidden');
            alertError.classList.add('hidden');
        });

        // Save Phone Number
        savePhoneBtn.addEventListener('click', async () => {
            const phone = inputPhone.value.trim();

            if (!phone) {
                errorMessage.textContent = 'Nomor telepon tidak boleh kosong';
                alertError.classList.remove('hidden');
                return;
            }

            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('phone', phone);

            try {
                savePhoneBtn.disabled = true;
                savePhoneBtn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

                const response = await fetch('profile.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    originalPhone = phone;

                    // Update display
                    location.reload(); // Refresh untuk update tampilan

                } else {
                    errorMessage.textContent = result.message || 'Terjadi kesalahan!';
                    alertError.classList.remove('hidden');
                    alertSuccess.classList.add('hidden');
                }
            } catch (error) {
                console.error('Error:', error);
                errorMessage.textContent = 'Terjadi kesalahan koneksi!';
                alertError.classList.remove('hidden');
                alertSuccess.classList.add('hidden');
            } finally {
                savePhoneBtn.disabled = false;
                savePhoneBtn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';
            }
        });

        // Hide alerts after 5 seconds
        [alertSuccess, alertError].forEach(alert => {
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.target.classList.contains('hidden') === false) {
                        setTimeout(() => {
                            mutation.target.classList.add('hidden');
                        }, 5000);
                    }
                });
            });
            observer.observe(alert, { attributes: true, attributeFilter: ['class'] });
        });
    </script>

</body>

</html>