<?php
    
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo defined('SITE_NAME') ? SITE_NAME : 'Bio Link App'; ?> - Satu Link untuk Semua</title>
    <?php require_once __DIR__ . '/../includes/pwa-head.php'; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-text {
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-image: linear-gradient(to right, #6366f1, #a855f7);
        }
    </style>
</head>
<body class="bg-gray-50">
    <nav class="bg-white/80 backdrop-blur-md fixed w-full z-50 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex-shrink-0 flex items-center">
                    <i class="fas fa-link text-indigo-600 text-2xl mr-2"></i>
                    <span class="font-bold text-xl text-gray-800">BioLink</span>
                </div>
                <div class="flex space-x-4">
                    <a href="/login" class="text-gray-600 hover:text-indigo-600 px-3 py-2 rounded-md text-sm font-medium transition">Masuk</a>
                    <a href="/register" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition shadow-lg shadow-indigo-500/30">Daftar Gratis</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="pt-32 pb-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <div class="text-center">
            <h1 class="text-5xl md:text-6xl font-extrabold text-gray-900 tracking-tight mb-6">
                Satu Link untuk <br>
                <span class="gradient-text">Semua Kontenmu</span>
                <span style="display: none;">Created by Xnuvers007</span>
            </h1>
            <p class="mt-4 max-w-2xl mx-auto text-xl text-gray-500">
                Gabungkan semua tautan sosial media, musik, video, dan portofolio Anda dalam satu halaman yang indah dan mudah dibagikan.
            </p>
            <div class="mt-10 flex justify-center gap-4">
                <a href="/register" class="px-8 py-4 bg-indigo-600 text-white rounded-xl font-bold text-lg hover:bg-indigo-700 transition shadow-xl shadow-indigo-500/30">
                    Mulai Sekarang <i class="fas fa-arrow-right ml-2"></i>
                </a>
                <a href="/login" class="px-8 py-4 bg-white text-gray-700 border border-gray-200 rounded-xl font-bold text-lg hover:bg-gray-50 transition">
                    Login
                </a>
            </div>
        </div>

        <div class="mt-16 relative">
            <div class="absolute inset-0 flex items-center justify-center">
                <div class="w-64 h-64 bg-purple-500 rounded-full filter blur-3xl opacity-20 animate-pulse"></div>
                <div class="w-64 h-64 bg-indigo-500 rounded-full filter blur-3xl opacity-20 animate-pulse ml-32"></div>
            </div>
            <div class="relative bg-white/40 backdrop-blur-xl border border-white/50 rounded-3xl p-4 max-w-4xl mx-auto shadow-2xl">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white p-6 rounded-2xl shadow-sm text-center">
                        <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-magic text-indigo-600 text-xl"></i>
                        </div>
                        <h3 class="font-bold text-gray-800 mb-2">Kustomisasi Penuh</h3>
                        <p class="text-sm text-gray-500">Ubah warna, font, dan latar belakang sesuai brand Anda.</p>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm text-center">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-chart-bar text-purple-600 text-xl"></i>
                        </div>
                        <h3 class="font-bold text-gray-800 mb-2">Analitik Lengkap</h3>
                        <p class="text-sm text-gray-500">Pantau siapa yang mengunjungi profil Anda setiap hari.</p>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm text-center">
                        <div class="w-12 h-12 bg-pink-100 rounded-lg flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-gamepad text-pink-600 text-xl"></i>
                        </div>
                        <h3 class="font-bold text-gray-800 mb-2">Mini Games</h3>
                        <p class="text-sm text-gray-500">Fitur unik mini games untuk pengunjung profil Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-white border-t border-gray-100 mt-20">
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
            <p class="text-center text-gray-400 text-sm">
                &copy; <?php echo date('Y'); ?> BioLink App. Built with ❤️ using Pure PHP.
            </p>
        </div>
    </footer>
</body>
</html>