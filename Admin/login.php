<?php
// Load global config to get BASE_URL, session helper and DB
require_once __DIR__ . '/../config/config.php';

// Ensure session started in a safe way
if (function_exists('safe_session_start')) {
    safe_session_start();
} else {
    if (session_status() === PHP_SESSION_NONE)
        session_start();
}

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($password)) {
        $error = 'Email dan password harus diisi';
    } else {
        try {
            // Use global $pdo from config.php; fallback to include database.php if missing
            if (!isset($pdo)) {
                require_once __DIR__ . '/../config/database.php';
            }
            $stmt = $pdo->prepare("SELECT id, name, password FROM admins WHERE name = ?");
            $stmt->execute([$name]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];

                // Redirect ke dashboard admin (relative path saja)
                echo json_encode(['success' => true, 'redirect' => 'index.php']);
                exit;
            } else {
                echo json_encode(['success' => false, 'message' => 'Username atau password salah']);
                exit;
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Vision9 Store</title>
    <link rel="icon" type="image/x-icon" href="/assets/img/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: linear-gradient(135deg, #c2410c 0%, #7c2d12 100%);
            min-height: 100vh;
        }

        .card-glow {
            box-shadow: 0 10px 40px rgba(249, 115, 22, 0.3);
        }

        .input-focus:focus {
            border-color: #f97316;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #f97316 0%, #fb923c 100%);
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(249, 115, 22, 0.4);
        }

        .logo-container {
            animation: fadeInDown 0.8s ease-out;
        }

        .form-container {
            animation: fadeInUp 0.8s ease-out;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .loading {
            display: none;
        }

        .loading.active {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spinner 0.6s linear infinite;
        }

        @keyframes spinner {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body class="flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="logo-container text-center mb-8">
            <div class="inline-block bg-gradient-to-br from-orange-500 to-amber-600 p-8 rounded-full shadow-2xl">
                <img src="/assets/img/vision.png" alt="Vision Logo" class="rounded-full w-24 h-24 object-cover">
            </div>
            <h1 class="text-4xl font-bold text-white mt-6 mb-2">Vision9</h1>
            <p class="text-orange-300 text-lg font-semibold">STORE</p>
            <p class="text-gray-300 text-sm mt-2">Admin Panel</p>
        </div>

        <!-- Login Form -->
        <div class="form-container bg-white/10 backdrop-blur-lg rounded-2xl p-8 card-glow border border-white/20">
            <h2 class="text-2xl font-bold text-white mb-6 text-center">Login Admin</h2>

            <form id="loginForm" class="space-y-5">
                <!-- Email Input -->
                <div>
                    <label class="block text-sm font-medium text-gray-200 mb-2" for="name">
                        Username
                    </label>
                    <input type="text" id="name" name="name" required
                        class="w-full px-4 py-3 bg-white/10 border border-white/30 rounded-lg text-white placeholder-gray-400 focus:outline-none input-focus transition-all"
                        placeholder="Masukkan username">
                </div>

                <!-- Password Input -->
                <div>
                    <label class="block text-sm font-medium text-gray-200 mb-2" for="password">
                        Password
                    </label>
                    <input type="password" id="password" name="password" required
                        class="w-full px-4 py-3 bg-white/10 border border-white/30 rounded-lg text-white placeholder-gray-400 focus:outline-none input-focus transition-all"
                        placeholder="••••••••">
                </div>

                <!-- Error Message -->
                <div id="errorMessage"
                    class="hidden bg-red-500/20 border border-red-500 text-red-200 px-4 py-3 rounded-lg text-sm">
                </div>

                <!-- Submit Button -->
                <button type="submit" id="submitBtn"
                    class="w-full btn-primary text-white font-semibold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 focus:ring-offset-transparent flex items-center justify-center">
                    <span id="btnText">Login</span>
                    <span class="loading ml-2"></span>
                </button>
            </form>

            <!-- Footer -->
            <div class="mt-6 text-center">
                <p class="text-gray-300 text-sm">
                    © 2024 Vision9 Store. All rights reserved.
                </p>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const loading = document.querySelector('.loading');
        const errorMessage = document.getElementById('errorMessage');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Reset error
            errorMessage.classList.add('hidden');

            // Show loading
            submitBtn.disabled = true;
            btnText.textContent = 'Loading...';
            loading.classList.add('active');

            const formData = new FormData(form);

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Success - redirect (relative path)
                    window.location.href = data.redirect;
                } else {
                    // Show error
                    errorMessage.textContent = data.message;
                    errorMessage.classList.remove('hidden');

                    // Reset button
                    submitBtn.disabled = false;
                    btnText.textContent = 'Login';
                    loading.classList.remove('active');
                }
            } catch (error) {
                errorMessage.textContent = 'Terjadi kesalahan. Silakan coba lagi.';
                errorMessage.classList.remove('hidden');

                // Reset button
                submitBtn.disabled = false;
                btnText.textContent = 'Login';
                loading.classList.remove('active');
            }
        });
    </script>
</body>

</html>