<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        .shake-animation {
            animation: shake 0.5s ease-in-out;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-red-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full text-center">
        <!-- Icon -->
        <div class="mb-8 shake-animation">
            <i class="fas fa-lock text-9xl text-red-500"></i>
        </div>
        
        <!-- Error Code -->
        <h1 class="text-8xl font-bold text-gray-800 mb-4">403</h1>
        
        <!-- Error Message -->
        <h2 class="text-3xl font-semibold text-gray-700 mb-4">Akses Ditolak</h2>
        
        <p class="text-gray-600 mb-8 text-lg">
            Maaf, Anda tidak memiliki izin untuk mengakses halaman ini.
            Silakan hubungi administrator jika Anda merasa ini adalah kesalahan.
        </p>
        
        <!-- Reasons -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Kemungkinan Penyebab:</h3>
            <ul class="text-left text-gray-600 space-y-2">
                <li class="flex items-start">
                    <i class="fas fa-times-circle text-red-500 mt-1 mr-3"></i>
                    <span>Anda belum login ke sistem</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-times-circle text-red-500 mt-1 mr-3"></i>
                    <span>Akun Anda tidak memiliki hak akses ke resource ini</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-times-circle text-red-500 mt-1 mr-3"></i>
                    <span>Halaman ini memerlukan role atau permission khusus</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-times-circle text-red-500 mt-1 mr-3"></i>
                    <span>Resource yang diminta bersifat private</span>
                </li>
            </ul>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="/login" class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-8 py-3 rounded-lg transition duration-300 shadow-lg hover:shadow-xl">
                <i class="fas fa-sign-in-alt mr-2"></i>
                Login
            </a>
            <?php endif; ?>
            
            <a href="/" class="inline-flex items-center justify-center bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold px-8 py-3 rounded-lg transition duration-300 shadow-lg hover:shadow-xl">
                <i class="fas fa-home mr-2"></i>
                Kembali ke Beranda
            </a>
            
            <a href="javascript:history.back()" class="inline-flex items-center justify-center bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold px-8 py-3 rounded-lg transition duration-300 shadow-lg hover:shadow-xl">
                <i class="fas fa-arrow-left mr-2"></i>
                Halaman Sebelumnya
            </a>
        </div>
        
        <!-- Support Link -->
        <div class="mt-8 text-gray-500">
            <p>Merasa ini kesalahan? <a href="#" class="text-indigo-600 hover:text-indigo-800 font-semibold">Laporkan kepada admin</a></p>
        </div>
    </div>
</body>
</html>
