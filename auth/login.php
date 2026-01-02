<?php
// auth/login.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Pastikan class Auth & Config diload
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/../config/config.php'; 

// Cek jika user sudah login
if (function_exists('isLoggedIn') && isLoggedIn()) {
    redirect('/dashboard');
}

$usernameVal = '';

// Handle Form Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';
    
    $usernameVal = $username; // Simpan username biar user gak ngetik ulang kalo salah pass

    if (!verifyCSRFToken($csrf)) {
        $error = 'Sesi tidak valid (CSRF Token Error). Silakan refresh halaman.';
    } else {
        $auth = new Auth();
        $result = $auth->login($username, $password);
        
        if ($result['success']) {
            redirect('/dashboard');
        } else {
            $error = $result['message'];
        }
    }
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Masuk - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
    <?php require_once __DIR__ . '/../includes/pwa-head.php'; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .auth-bg {
            /* Gambar berbeda untuk Login agar fresh */
            background-image: url('https://images.unsplash.com/photo-1614850523459-c2f4c699c52e?q=80&w=1964&auto=format&fit=crop'); 
            background-size: cover;
            background-position: center;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex">

    <div class="hidden lg:flex lg:w-1/2 auth-bg relative flex-col justify-between p-12 text-white overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-purple-900/90 to-indigo-900/80 z-0"></div>
        
        <div class="relative z-10 flex items-center gap-2">
            <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                <i class="fas fa-link text-white text-xl"></i>
            </div>
            <span class="text-2xl font-bold tracking-tight"><?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></span>
        </div>

        <div class="relative z-10 max-w-lg">
            <h2 class="text-4xl font-bold leading-tight mb-6">Selamat Datang <br>Kembali, <span class="text-purple-300">Creator!</span></h2>
            <p class="text-indigo-100 text-lg leading-relaxed mb-8">
                Lanjutkan mengelola tautan, pantau statistik pengunjung, dan kembangkan audiensmu hari ini.
            </p>
            
            <div class="glass-panel p-4 rounded-xl max-w-sm border-l-4 border-purple-400 transform hover:scale-105 transition duration-300">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center">
                        <i class="fas fa-chart-line text-xl text-white"></i>
                    </div>
                    <div>
                        <p class="text-sm text-indigo-200">Total Kunjungan</p>
                        <p class="text-2xl font-bold text-white">+12,450 <span class="text-xs font-normal text-green-300 ml-1">▲ 12%</span></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-sm text-indigo-200">
            &copy; <?php echo date('Y'); ?> <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?>.
        </div>
    </div>

    <div class="w-full lg:w-1/2 flex items-center justify-center p-6 lg:p-12 bg-white">
        <div class="w-full max-w-md">
            
            <div class="text-center lg:text-left mb-10">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Masuk ke Dashboard</h1>
                <p class="text-gray-500">Masukkan detail akun Anda untuk melanjutkan.</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r mb-6 flex items-start gap-3 animate-pulse">
                    <i class="fas fa-exclamation-circle mt-1"></i>
                    <div>
                        <p class="font-bold text-sm">Gagal Login</p>
                        <p class="text-sm"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-r mb-6 flex items-start gap-3">
                    <i class="fas fa-check-circle mt-1"></i>
                    <div>
                        <p class="font-bold text-sm">Registrasi Berhasil</p>
                        <p class="text-sm">Akun Anda siap digunakan. Silakan login.</p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="/login" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Username atau Email</label>
                    <div class="relative">
                        <span class="absolute left-4 top-3.5 text-gray-400"><i class="fas fa-user"></i></span>
                        <input type="text" name="username" required 
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-900 focus:bg-white focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 transition outline-none font-medium"
                            placeholder="username / email" value="<?php echo htmlspecialchars($usernameVal); ?>">
                    </div>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="block text-sm font-semibold text-gray-700">Password</label>
                        <a href="#" class="text-xs font-semibold text-purple-600 hover:text-purple-800" onclick="alert('Fitur reset password belum tersedia.')">Lupa Password?</a>
                    </div>
                    <div class="relative">
                        <span class="absolute left-4 top-3.5 text-gray-400"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" required 
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-900 focus:bg-white focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 transition outline-none"
                            placeholder="••••••••">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" 
                        class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white font-bold py-3.5 rounded-xl hover:from-purple-700 hover:to-indigo-700 focus:ring-4 focus:ring-purple-500/30 transform hover:-translate-y-0.5 transition duration-200 shadow-lg shadow-purple-500/30">
                        Masuk Sekarang <i class="fas fa-sign-in-alt ml-2"></i>
                    </button>
                </div>
            </form>

            <div class="mt-8 pt-6 border-t border-gray-100 text-center">
                <p class="text-gray-500">
                    Belum punya akun? 
                    <a href="/register" class="text-purple-600 font-bold hover:text-purple-800 transition">Daftar Gratis</a>
                </p>
            </div>

        </div>
    </div>

</body>
</html>