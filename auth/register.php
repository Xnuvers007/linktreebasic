<?php
// auth/register.php
    
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Pastikan class Auth diload
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/../config/config.php'; // Load config untuk SITE_NAME
    
if (isLoggedIn()) {
    redirect('/dashboard');
}

$usernameVal = '';
$emailVal = '';
$fullNameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $fullName = sanitize($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';
    
    // Simpan nilai input biar tidak hilang kalau error
    $usernameVal = $username;
    $emailVal = $email;
    $fullNameVal = $fullName;
    
    if (!verifyCSRFToken($csrf)) {
        $error = 'Sesi tidak valid (CSRF Token Error). Silakan refresh.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Password dan Konfirmasi Password tidak sama.';
    } else {
        $auth = new Auth();
        $result = $auth->register($username, $email, $password, $fullName);
        
        if ($result['success']) {
            redirect('/login?registered=1');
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
    <title>Daftar Akun Baru - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
    <?php require_once __DIR__ . '/../includes/pwa-head.php'; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .auth-bg {
            background-image: url('https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?q=80&w=1964&auto=format&fit=crop');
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
        <div class="absolute inset-0 bg-gradient-to-br from-indigo-900/90 to-purple-900/80 z-0"></div>
        
        <div class="relative z-10 flex items-center gap-2">
            <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-sm">
                <i class="fas fa-link text-white text-xl"></i>
            </div>
            <span class="text-2xl font-bold tracking-tight"><?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></span>
        </div>

        <div class="relative z-10 max-w-lg">
            <h2 class="text-4xl font-bold leading-tight mb-6">Tampilkan Jati Dirimu <br>Hanya dengan <span class="text-yellow-300">Satu Link</span>.</h2>
            <p class="text-indigo-100 text-lg leading-relaxed mb-8">
                Gabungkan semua media sosial, musik, video, dan portofolio kamu dalam satu halaman yang estetik dan mudah dibagikan.
            </p>
            
            <div class="flex gap-4">
                <div class="glass-panel px-4 py-3 rounded-xl flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-green-400/20 flex items-center justify-center text-green-300">
                        <i class="fas fa-check"></i>
                    </div>
                    <div>
                        <p class="font-bold text-sm">Gratis Selamanya</p>
                        <p class="text-xs text-indigo-200">Fitur dasar lengkap</p>
                    </div>
                </div>
                <div class="glass-panel px-4 py-3 rounded-xl flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-400/20 flex items-center justify-center text-blue-300">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div>
                        <p class="font-bold text-sm">Analitik Lengkap</p>
                        <p class="text-xs text-indigo-200">Pantau pengunjungmu</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-sm text-indigo-200">
            &copy; <?php echo date('Y'); ?> All Rights Reserved.
        </div>
    </div>

    <div class="w-full lg:w-1/2 flex items-center justify-center p-6 lg:p-12 bg-white">
        <div class="w-full max-w-md">
            
            <div class="text-center lg:text-left mb-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Buat Akun Baru</h1>
                <p class="text-gray-500">Mulai buat bio link kerenmu dalam hitungan detik.</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r mb-6 flex items-start gap-3 animate-pulse">
                    <i class="fas fa-exclamation-circle mt-1"></i>
                    <div>
                        <p class="font-bold text-sm">Gagal Mendaftar</p>
                        <p class="text-sm"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="/register" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Username Unik</label>
                    <div class="relative">
                        <span class="absolute left-4 top-3.5 text-gray-400 font-medium">@</span>
                        <input type="text" name="username" required pattern="[a-zA-Z0-9_-]+" minlength="3" maxlength="50"
                            class="w-full pl-9 pr-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-900 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition outline-none font-medium"
                            placeholder="username" value="<?php echo htmlspecialchars($usernameVal); ?>">
                    </div>
                    <p class="text-xs text-gray-400 mt-1 ml-1">Hanya huruf, angka, garis bawah (_), dan strip (-).</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Email</label>
                    <input type="email" name="email" required 
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-900 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition outline-none"
                        placeholder="nama@email.com" value="<?php echo htmlspecialchars($emailVal); ?>">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap <span class="text-gray-400 font-normal">(Opsional)</span></label>
                    <input type="text" name="full_name" 
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-900 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition outline-none"
                        placeholder="Contoh: Budi Santoso" value="<?php echo htmlspecialchars($fullNameVal); ?>">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Password</label>
                        <input type="password" name="password" required minlength="6"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-900 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition outline-none"
                            placeholder="Min. 6 karakter">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Ulangi Password</label>
                        <input type="password" name="confirm_password" required minlength="6"
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-gray-900 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition outline-none"
                            placeholder="Samakan password">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" 
                        class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-bold py-3.5 rounded-xl hover:from-indigo-700 hover:to-purple-700 focus:ring-4 focus:ring-indigo-500/30 transform hover:-translate-y-0.5 transition duration-200 shadow-lg shadow-indigo-500/30">
                        Daftar Sekarang <i class="fas fa-arrow-right ml-2 text-sm"></i>
                    </button>
                </div>
            </form>

            <div class="mt-8 pt-6 border-t border-gray-100 text-center">
                <p class="text-gray-500">
                    Sudah punya akun? 
                    <a href="/login" class="text-indigo-600 font-bold hover:text-indigo-800 transition">Login Disini</a>
                </p>
            </div>

        </div>
    </div>

</body>
</html>