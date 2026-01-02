<?php
// public/redirect.php

// 1. Load Konfigurasi & Database (Gunakan __DIR__ agar path akurat)
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// Pastikan session aktif (jika belum dimulai oleh config.php)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = Database::getInstance()->getConnection();
$linkId = intval($_GET['id'] ?? 0);

// Helper function untuk redirect jika tidak valid
if (!$linkId) {
    header("Location: /");
    exit;
}

// 2. Ambil Data Link
$stmt = $db->prepare("SELECT * FROM links WHERE id = ? AND is_active = 1");
$stmt->execute([$linkId]);
$link = $stmt->fetch();

if (!$link) {
    // Link tidak ditemukan atau tidak aktif
    header("Location: /");
    exit;
}

// 3. Cek apakah Link Expired
if ($link['expires_at'] && strtotime($link['expires_at']) < time()) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Link Kedaluwarsa - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
        <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
    </head>
    <body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl p-8 max-w-md w-full text-center border border-gray-100">
            <div class="w-20 h-20 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-hourglass-end text-3xl text-red-500"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Link Sudah Kedaluwarsa</h1>
            <p class="text-gray-500 mb-8 leading-relaxed">Maaf, tautan yang Anda tuju sudah tidak aktif karena telah melewati batas waktu yang ditentukan.</p>
            <a href="/" class="inline-flex items-center justify-center w-full bg-gray-900 text-white px-6 py-3 rounded-xl font-semibold hover:bg-gray-800 transition">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Beranda
            </a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 4. Cek Private Link (PIN Protection)
if ($link['is_private']) {
    // Gunakan nama session yang unik per link ID agar tidak bentrok
    $sessionKey = 'link_verified_' . $linkId;
    
    // Jika belum terverifikasi di session
    if (!isset($_SESSION[$sessionKey]) || $_SESSION[$sessionKey] !== true) {
        $error = null;
        
        // Handle Submit PIN
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $inputPin = $_POST['pin'] ?? '';
            // Validasi PIN
            if ($inputPin === $link['pin_code']) {
                $_SESSION[$sessionKey] = true;
                // Refresh halaman untuk lanjut ke redirect
                header("Location: " . $_SERVER['REQUEST_URI']);
                exit;
            } else {
                $error = 'PIN yang Anda masukkan salah.';
            }
        }
        
        // Tampilkan Form Input PIN
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Link Terkunci - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
            <script src="https://cdn.tailwindcss.com"></script>
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
            <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
        </head>
        <body class="bg-gradient-to-br from-indigo-900 to-purple-900 min-h-screen flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-indigo-500 to-purple-500"></div>
                
                <div class="text-center mb-8">
                    <div class="w-16 h-16 bg-indigo-50 rounded-2xl flex items-center justify-center mx-auto mb-4 rotate-3">
                        <i class="fas fa-lock text-2xl text-indigo-600"></i>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-900">Link Terproteksi</h1>
                    <p class="text-gray-500 mt-2 text-sm">Pemilik link ini melindunginya dengan kode PIN.</p>
                </div>
                
                <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r mb-6 flex items-start text-sm animate-pulse">
                    <i class="fas fa-exclamation-circle mt-0.5 mr-2"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php endif; ?>
                
                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Masukkan 6 Digit PIN</label>
                        <input type="text" name="pin" maxlength="6" required autofocus
                               class="w-full text-center text-3xl font-bold tracking-[0.5em] border-2 border-gray-200 rounded-xl px-4 py-4 focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition text-gray-800 placeholder-gray-300"
                               placeholder="••••••" pattern="[0-9]*" inputmode="numeric">
                    </div>
                    
                    <button type="submit" class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white py-3.5 rounded-xl font-bold hover:shadow-lg hover:from-indigo-700 hover:to-purple-700 transform hover:-translate-y-0.5 transition duration-200">
                        <i class="fas fa-unlock-alt mr-2"></i> Buka Link
                    </button>
                </form>
                
                <div class="mt-6 text-center">
                    <a href="/" class="text-sm text-gray-400 hover:text-gray-600 transition">Batal dan kembali</a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// 5. Catat Statistik Klik (Logging)
$ip = $_SERVER['REMOTE_ADDR'];
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// Cek spam klik sederhana (opsional: bisa dikembangkan)
$stmt = $db->prepare("INSERT INTO link_clicks (link_id, ip_address, user_agent, referer) VALUES (?, ?, ?, ?)");
$stmt->execute([$linkId, $ip, $userAgent, $referer]);

// Update counter di tabel links
$stmt = $db->prepare("UPDATE links SET click_count = click_count + 1 WHERE id = ?");
$stmt->execute([$linkId]);

// 6. Redirect ke URL Asli
header("Location: " . $link['url']);
exit;
?>