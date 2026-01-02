<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Internal Server Error</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .pulse-animation {
            animation: pulse 2s ease-in-out infinite;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 via-white to-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full text-center">
        <!-- Icon -->
        <div class="mb-8 pulse-animation">
            <i class="fas fa-server text-9xl text-gray-600"></i>
        </div>
        
        <!-- Error Code -->
        <h1 class="text-8xl font-bold text-gray-800 mb-4">500</h1>
        
        <!-- Error Message -->
        <h2 class="text-3xl font-semibold text-gray-700 mb-4">Internal Server Error</h2>
        
        <p class="text-gray-600 mb-8 text-lg">
            Ups! Terjadi kesalahan pada server kami. 
            Tim teknis kami sudah diberitahu dan sedang bekerja untuk memperbaikinya.
        </p>
        
        <!-- Info Box -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Apa yang terjadi?</h3>
            <p class="text-gray-600 text-left mb-4">
                Server mengalami kondisi tak terduga yang mencegahnya memenuhi permintaan Anda. 
                Ini bisa disebabkan oleh berbagai hal seperti:
            </p>
            <ul class="text-left text-gray-600 space-y-2">
                <li class="flex items-start">
                    <i class="fas fa-cog text-yellow-500 mt-1 mr-3"></i>
                    <span>Kesalahan konfigurasi server</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-cog text-yellow-500 mt-1 mr-3"></i>
                    <span>Database tidak dapat diakses</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-cog text-yellow-500 mt-1 mr-3"></i>
                    <span>Resource server tidak mencukupi</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-cog text-yellow-500 mt-1 mr-3"></i>
                    <span>Bug pada aplikasi</span>
                </li>
            </ul>
        </div>
        
        <!-- Suggestions -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-8">
            <h3 class="text-lg font-semibold text-blue-800 mb-2">
                <i class="fas fa-info-circle mr-2"></i>
                Yang Dapat Anda Lakukan:
            </h3>
            <ul class="text-left text-blue-700 space-y-1 text-sm">
                <li>• Tunggu beberapa menit dan coba refresh halaman</li>
                <li>• Kembali ke halaman sebelumnya</li>
                <li>• Mulai dari halaman utama</li>
                <li>• Hubungi support jika masalah berlanjut</li>
            </ul>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="javascript:location.reload()" class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-8 py-3 rounded-lg transition duration-300 shadow-lg hover:shadow-xl">
                <i class="fas fa-sync-alt mr-2"></i>
                Refresh Halaman
            </a>
            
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
            <p>Masalah berlanjut? <a href="#" class="text-indigo-600 hover:text-indigo-800 font-semibold">Hubungi support</a></p>
        </div>
        
        <!-- Error ID (for debugging) -->
        <?php if (isset($error_id)): ?>
        <div class="mt-6 text-xs text-gray-400">
            Error ID: <?php echo htmlspecialchars($error_id); ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
