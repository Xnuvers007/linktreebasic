<?php
// dashboard/appearance.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 1. Import Konfigurasi & Database
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// 2. Cek Login
if (session_status() === PHP_SESSION_NONE) session_start();

// Helper functions (Safe guard)
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() { return isset($_SESSION['user_id']); }
}
if (!function_exists('redirect')) {
    function redirect($url) { header("Location: $url"); exit; }
}
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
if (!function_exists('verifyCSRFToken')) {
    function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}
if (!function_exists('isOwner')) {
    function isOwner() {
        // Implementasi sederhana atau ambil dari config
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}

if (!isLoggedIn()) {
    redirect('/login');
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Handle form submission
$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf)) {
        $error = 'Token keamanan tidak valid. Silakan refresh halaman.';
    } else {
        $backgroundType = sanitize($_POST['background_type'] ?? 'gradient');
        $backgroundValue = sanitize($_POST['background_value'] ?? '');
        $themeColor = sanitize($_POST['theme_color'] ?? '#6366f1');
        $fontFamily = sanitize($_POST['font_family'] ?? 'Inter');
        $bio = sanitize($_POST['bio'] ?? '');
        $statusText = sanitize($_POST['status_text'] ?? '');
        $customCss = $_POST['custom_css'] ?? ''; // CSS boleh mengandung karakter khusus
        
        // Widget settings
        $spotifyWidget = isset($_POST['spotify_widget']) ? 1 : 0;
        $spotifyUri = sanitize($_POST['spotify_uri'] ?? '');
        $showStats = isset($_POST['show_stats']) ? 1 : 0;
        $showQuotes = isset($_POST['show_quotes']) ? 1 : 0;
        
        // Handle avatar upload
        $avatarPath = null;
        
        // Cek Avatar Lama
        $stmt = $db->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $currentUser = $stmt->fetch();
        $avatarPath = $currentUser['avatar'];

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = $_FILES['avatar']['type'];
            $fileSize = $_FILES['avatar']['size'];
            
            $maxSize = defined('MAX_FILE_SIZE') ? MAX_FILE_SIZE : 5242880; // 5MB
            
            if (!in_array($fileType, $allowedTypes)) {
                $error = 'Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
            } elseif ($fileSize > $maxSize) {
                $error = 'Ukuran file terlalu besar (max 5MB)';
            } else {
                $extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                $newFilename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
                
                $uploadDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $targetPath = $uploadDir . $newFilename;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    // Hapus avatar lama jika ada
                    if ($currentUser['avatar'] && file_exists(__DIR__ . '/..' . $currentUser['avatar'])) {
                        @unlink(__DIR__ . '/..' . $currentUser['avatar']);
                    }
                    $avatarPath = '/uploads/' . $newFilename;
                } else {
                    $error = 'Gagal mengupload avatar ke server.';
                }
            }
        }
        
        if (!isset($error)) {
            $stmt = $db->prepare("
                UPDATE users SET 
                    background_type = ?,
                    background_value = ?,
                    theme_color = ?,
                    font_family = ?,
                    bio = ?,
                    status_text = ?,
                    custom_css = ?,
                    avatar = ?,
                    spotify_widget = ?,
                    spotify_uri = ?,
                    show_stats = ?,
                    show_quotes = ?
                WHERE id = ?
            ");
            
            if ($stmt->execute([
                $backgroundType, $backgroundValue, $themeColor, $fontFamily,
                $bio, $statusText, $customCss, $avatarPath,
                $spotifyWidget, $spotifyUri, $showStats, $showQuotes,
                $userId
            ])) {
                $success = 'Tampilan berhasil disimpan!';
            } else {
                $error = 'Gagal menyimpan data ke database.';
            }
        }
    }
}

// Get user data terbaru
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tampilan - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> body { font-family: 'Inter', system-ui, -apple-system, sans-serif; } </style>
</head>
<body class="bg-gray-50 text-gray-800">

    <aside id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-gradient-to-b from-indigo-600 to-purple-600 text-white z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out shadow-xl">
        <div class="p-6 relative">
            <h1 class="text-2xl font-bold mb-1"><?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></h1>
            <p class="text-white/80 text-sm">@<?php echo htmlspecialchars($user['username']); ?></p>
            
            <button onclick="toggleSidebar()" class="absolute top-6 right-4 text-white md:hidden hover:text-gray-200 focus:outline-none">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <nav class="px-4 space-y-2 overflow-y-auto h-[calc(100vh-100px)]">
            <a href="/dashboard" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-home w-5"></i><span class="ml-3">Dashboard</span>
            </a>
            <a href="/dashboard/links" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-link w-5"></i><span class="ml-3">Kelola Link</span>
            </a>
            <a href="/dashboard/appearance" class="flex items-center px-4 py-3 bg-white/20 rounded-lg shadow-inner transition">
                <i class="fas fa-palette w-5"></i><span class="ml-3 font-semibold">Tampilan</span>
            </a>
            <a href="/dashboard/settings" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-cog w-5"></i><span class="ml-3">Pengaturan</span>
            </a>
            
            <?php if (function_exists('isOwner') && isOwner()): ?>
            <a href="/dashboard/announcements" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-bullhorn w-5"></i><span class="ml-3">Pengumuman</span>
            </a>
            <?php endif; ?>
            
            <a href="/<?php echo htmlspecialchars($user['username']); ?>" target="_blank" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition mt-8 border border-white/20">
                <i class="fas fa-external-link-alt w-5"></i><span class="ml-3">Lihat Profil</span>
            </a>
            <a href="/logout" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition text-red-200 hover:text-red-100">
                <i class="fas fa-sign-out-alt w-5"></i><span class="ml-3">Logout</span>
            </a>
        </nav>
    </aside>

    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden md:hidden transition-opacity"></div>

    <div class="ml-0 md:ml-64 min-h-screen flex flex-col transition-all duration-200">
        
        <div class="bg-white p-4 shadow-sm flex items-center justify-between md:hidden sticky top-0 z-30">
            <h1 class="text-lg font-bold text-gray-800">Tampilan</h1>
            <button onclick="toggleSidebar()" class="p-2 text-gray-600 rounded hover:bg-gray-100 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </div>

        <div class="p-4 md:p-8">
            <div class="max-w-6xl mx-auto">
                
                <div class="mb-8">
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Kustomisasi Tampilan</h1>
                    <p class="text-gray-600 mt-1">Ubah tema, background, dan identitas profil publik Anda.</p>
                </div>
                
                <?php if (isset($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($success); ?>
                </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div class="space-y-6">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                                <h3 class="text-xl font-bold text-gray-800 mb-4 pb-2 border-b">Identitas Profil</h3>
                                
                                <div class="mb-6">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Avatar</label>
                                    <div class="flex items-center space-x-4">
                                        <?php if ($user['avatar']): ?>
                                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" class="w-16 h-16 md:w-20 md:h-20 rounded-full object-cover border-2 border-indigo-100 flex-shrink-0">
                                        <?php else: ?>
                                        <div class="w-16 h-16 md:w-20 md:h-20 rounded-full bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white text-2xl font-bold shadow flex-shrink-0">
                                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                        </div>
                                        <?php endif; ?>
                                        <div class="flex-1 min-w-0">
                                            <input type="file" name="avatar" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"/>
                                            <p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF, WebP (Max 5MB)</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Bio Singkat</label>
                                    <textarea name="bio" rows="3" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Ceritakan tentang diri Anda..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Status Text (Badge)</label>
                                    <input type="text" name="status_text" value="<?php echo htmlspecialchars($user['status_text'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: Open for Commission 🎨">
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                                <h3 class="text-xl font-bold text-gray-800 mb-4 pb-2 border-b">Latar Belakang</h3>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Tipe Background</label>
                                    <select name="background_type" id="bgType" onchange="changeBgType()" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <option value="color" <?php echo $user['background_type'] === 'color' ? 'selected' : ''; ?>>Warna Solid</option>
                                        <option value="gradient" <?php echo $user['background_type'] === 'gradient' ? 'selected' : ''; ?>>Gradient</option>
                                        <option value="image" <?php echo $user['background_type'] === 'image' ? 'selected' : ''; ?>>Gambar URL</option>
                                    </select>
                                </div>
                                
                                <div id="bgValueField" class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nilai Background</label>
                                    <input type="text" name="background_value" id="bgValue" value="<?php echo htmlspecialchars($user['background_value'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <small class="text-gray-500 block mt-1"><span id="bgHint"></span></small>
                                </div>
                                
                                <div id="gradientPresets" class="grid grid-cols-3 gap-2">
                                    <button type="button" onclick="setGradient('linear-gradient(135deg, #667eea 0%, #764ba2 100%)')" class="h-12 rounded-lg ring-2 ring-transparent hover:ring-indigo-400 transition" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);"></button>
                                    <button type="button" onclick="setGradient('linear-gradient(135deg, #f093fb 0%, #f5576c 100%)')" class="h-12 rounded-lg ring-2 ring-transparent hover:ring-indigo-400 transition" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);"></button>
                                    <button type="button" onclick="setGradient('linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)')" class="h-12 rounded-lg ring-2 ring-transparent hover:ring-indigo-400 transition" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);"></button>
                                    <button type="button" onclick="setGradient('linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)')" class="h-12 rounded-lg ring-2 ring-transparent hover:ring-indigo-400 transition" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);"></button>
                                    <button type="button" onclick="setGradient('linear-gradient(135deg, #fa709a 0%, #fee140 100%)')" class="h-12 rounded-lg ring-2 ring-transparent hover:ring-indigo-400 transition" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);"></button>
                                    <button type="button" onclick="setGradient('linear-gradient(135deg, #30cfd0 0%, #330867 100%)')" class="h-12 rounded-lg ring-2 ring-transparent hover:ring-indigo-400 transition" style="background: linear-gradient(135deg, #30cfd0 0%, #330867 100%);"></button>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                                <h3 class="text-xl font-bold text-gray-800 mb-4 pb-2 border-b">Tema Tombol & Font</h3>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Warna Aksen</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="theme_color" id="themeColorInput" value="<?php echo htmlspecialchars($user['theme_color'] ?? '#6366f1'); ?>" class="w-16 h-10 border border-gray-300 rounded cursor-pointer">
                                        <input type="text" onchange="document.getElementById('themeColorInput').value = this.value" value="<?php echo htmlspecialchars($user['theme_color'] ?? '#6366f1'); ?>" class="w-full border border-gray-300 rounded-lg px-4 py-2 uppercase">
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Jenis Font</label>
                                    <select name="font_family" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <option value="Inter" <?php echo $user['font_family'] === 'Inter' ? 'selected' : ''; ?>>Inter (Modern)</option>
                                        <option value="Poppins" <?php echo $user['font_family'] === 'Poppins' ? 'selected' : ''; ?>>Poppins (Geometric)</option>
                                        <option value="Roboto" <?php echo $user['font_family'] === 'Roboto' ? 'selected' : ''; ?>>Roboto (Standard)</option>
                                        <option value="Montserrat" <?php echo $user['font_family'] === 'Montserrat' ? 'selected' : ''; ?>>Montserrat (Bold)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                                <h3 class="text-xl font-bold text-gray-800 mb-4 pb-2 border-b">Widget Tambahan</h3>
                                
                                <div class="space-y-4">
                                    <label class="flex items-center cursor-pointer">
                                        <input type="checkbox" name="show_stats" value="1" <?php echo $user['show_stats'] ? 'checked' : ''; ?> class="w-5 h-5 text-indigo-600 rounded focus:ring-indigo-500 border-gray-300">
                                        <span class="ml-3 text-gray-700">Tampilkan Statistik Visitor</span>
                                    </label>
                                    
                                    <label class="flex items-center cursor-pointer">
                                        <input type="checkbox" name="show_quotes" value="1" <?php echo $user['show_quotes'] ? 'checked' : ''; ?> class="w-5 h-5 text-indigo-600 rounded focus:ring-indigo-500 border-gray-300">
                                        <span class="ml-3 text-gray-700">Tampilkan Quote Harian</span>
                                    </label>
                                    
                                    <div class="pt-2 border-t">
                                        <label class="flex items-center cursor-pointer mb-2">
                                            <input type="checkbox" name="spotify_widget" id="spotifyToggle" value="1" <?php echo $user['spotify_widget'] ? 'checked' : ''; ?> class="w-5 h-5 text-green-600 rounded focus:ring-green-500 border-gray-300" onchange="toggleSpotify()">
                                            <span class="ml-3 text-gray-700 font-medium flex items-center"><i class="fab fa-spotify text-green-500 mr-2 text-lg"></i> Spotify Widget</span>
                                        </label>
                                        
                                        <div id="spotifyField" class="<?php echo !$user['spotify_widget'] ? 'hidden' : ''; ?> ml-8 bg-gray-50 p-3 rounded-lg">
                                            <label class="block text-xs text-gray-500 mb-1">Spotify Link / URI</label>
                                            <input type="text" name="spotify_uri" value="<?php echo htmlspecialchars($user['spotify_uri'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-green-500 focus:border-green-500" placeholder="Contoh: spotify:track:4cOdK2...">
                                            <small class="text-xs text-gray-400 mt-1 block">Klik kanan lagu di Spotify > Share > Copy Spotify URI</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                                <h3 class="text-xl font-bold text-gray-800 mb-4">Custom CSS <span class="text-xs font-normal bg-gray-200 px-2 py-1 rounded text-gray-600">Advanced</span></h3>
                                <textarea name="custom_css" rows="6" class="w-full border border-gray-300 rounded-lg px-4 py-2 font-mono text-sm bg-gray-50 focus:outline-none focus:border-indigo-500" placeholder=".link-btn { border-radius: 50px; }"><?php echo htmlspecialchars($user['custom_css'] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" class="w-full bg-indigo-600 text-white py-4 rounded-xl font-bold hover:bg-indigo-700 transition shadow-lg hover:shadow-indigo-500/30 transform hover:-translate-y-0.5 sticky bottom-4 z-20">
                                <i class="fas fa-save mr-2"></i> Simpan Perubahan
                            </button>
                        </form>
                    </div>
                    
<div class="mt-10 lg:mt-0">
    
    <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-200 lg:sticky lg:top-8">
        
        <h3 class="text-xl font-bold text-gray-800 mb-4 flex justify-between items-center">
            Live Preview
            <a href="/<?php echo htmlspecialchars($user['username']); ?>" target="_blank" class="text-indigo-600 text-sm hover:underline font-normal">
                Buka Tab Baru <i class="fas fa-external-link-alt ml-1"></i>
            </a>
        </h3>

        <div class="mockup-browser border-4 border-gray-800 rounded-3xl overflow-hidden bg-gray-100 shadow-2xl h-96 lg:h-[650px]">
            <div class="w-full h-full overflow-hidden">
                <iframe src="/<?php echo htmlspecialchars($user['username']); ?>" class="w-full h-full border-0" title="Preview"></iframe>
            </div>
        </div>
        
        <p class="text-center text-sm text-gray-500 mt-4">
            <span class="lg:hidden">Scroll ke atas untuk mengedit.</span>
            Preview mungkin tidak 100% akurat.
        </p>
    </div>
</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // FUNGSI TOGGLE SIDEBAR
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            
            if (sidebar.classList.contains('-translate-x-full')) {
                // Open Sidebar
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            } else {
                // Close Sidebar
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        function changeBgType() {
            const type = document.getElementById('bgType').value;
            const hint = document.getElementById('bgHint');
            const presets = document.getElementById('gradientPresets');
            
            if (type === 'color') {
                hint.textContent = 'Masukkan kode warna HEX (Contoh: #667eea)';
                presets.classList.add('hidden');
            } else if (type === 'gradient') {
                hint.textContent = 'CSS Gradient (Contoh: linear-gradient(...)) atau pilih di bawah:';
                presets.classList.remove('hidden');
            } else {
                hint.textContent = 'Masukkan URL gambar langsung (https://...)';
                presets.classList.add('hidden');
            }
        }
        
        function setGradient(value) {
            document.getElementById('bgValue').value = value;
        }
        
        function toggleSpotify() {
            const isChecked = document.getElementById('spotifyToggle').checked;
            const field = document.getElementById('spotifyField');
            if (isChecked) {
                field.classList.remove('hidden');
            } else {
                field.classList.add('hidden');
            }
        }
        
        // Initialize on load
        changeBgType();
        toggleSpotify();
    </script>
</body>
</html>