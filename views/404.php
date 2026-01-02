<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .float-animation {
            animation: float 3s ease-in-out infinite;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-purple-50 via-white to-indigo-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full text-center">
        <!-- Icon -->
        <div class="mb-8 float-animation">
            <i class="fas fa-exclamation-circle text-9xl text-indigo-500"></i>
        </div>
        
        <!-- Error Code -->
        <h1 class="text-8xl font-bold text-gray-800 mb-4">404</h1>
        
        <!-- Error Message -->
        <h2 class="text-3xl font-semibold text-gray-700 mb-4">Halaman Tidak Ditemukan</h2>
        
        <p class="text-gray-600 mb-8 text-lg">
            Maaf, halaman yang Anda cari tidak dapat ditemukan. 
            Halaman mungkin telah dihapus, dipindahkan, atau tidak pernah ada.
        </p>
        
        <!-- Suggestions -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Saran:</h3>
            <ul class="text-left text-gray-600 space-y-2">
                <li class="flex items-start">
                    <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
                    <span>Periksa kembali URL yang Anda masukkan</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
                    <span>Kembali ke halaman sebelumnya</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-check-circle text-green-500 mt-1 mr-3"></i>
                    <span>Kunjungi halaman utama untuk memulai dari awal</span>
                </li>
            </ul>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="/" class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-8 py-3 rounded-lg transition duration-300 shadow-lg hover:shadow-xl">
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
            <p>Butuh bantuan? <a href="#" class="text-indigo-600 hover:text-indigo-800 font-semibold">Hubungi kami</a></p>
        </div>
    </div>
</body>
</html>
