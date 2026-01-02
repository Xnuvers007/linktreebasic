<?php
// dashboard/index.php
    
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
    
// 1. Cek Login & Koneksi DB
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /login");
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// 2. Setup Base URL (Auto Detect Protocol)
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
// Cek jika dibelakang proxy (seperti Cloudflare di InfinityFree)
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $protocol = 'https';
}
$baseUrl = $protocol . "://" . $_SERVER['HTTP_HOST'];

// 3. Helper Functions untuk Fetch Data
function fetchOne($db, $sql, $params) {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

function fetchValue($db, $sql, $params) {
    $result = fetchOne($db, $sql, $params);
    return $result ? ($result['total'] ?? 0) : 0;
}

// Ambil Data User
$user = fetchOne($db, "SELECT * FROM users WHERE id = ?", [$userId]);

// Statistik
$totalLinks = fetchValue($db, "SELECT COUNT(*) as total FROM links WHERE user_id = ? AND is_active = 1", [$userId]);
$totalClicks = fetchValue($db, "SELECT SUM(click_count) as total FROM links WHERE user_id = ?", [$userId]);
$todayViews = fetchValue($db, "SELECT COUNT(*) as total FROM page_views WHERE user_id = ? AND DATE(viewed_at) = CURDATE()", [$userId]);
$totalViews = fetchValue($db, "SELECT COUNT(*) as total FROM page_views WHERE user_id = ?", [$userId]);

// Link Terbaru
$stmt = $db->prepare("SELECT * FROM links WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$recentLinks = $stmt->fetchAll();

// Pengumuman
$stmt = $db->prepare("SELECT * FROM announcements WHERE is_active = 1 ORDER BY created_at DESC LIMIT 3");
$stmt->execute();
$announcements = $stmt->fetchAll();

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <?php require_once __DIR__ . '/../includes/pwa-head.php'; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
<!--    <div class="fixed inset-y-0 left-0 w-64 bg-gradient-to-b from-indigo-600 to-purple-600 text-white z-50"> -->
<div id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-gradient-to-b from-indigo-600 to-purple-600 text-white z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out">
    
    <div class="absolute top-4 right-4 md:hidden">
        <button onclick="toggleSidebar()" class="text-white hover:text-gray-200">
            <i class="fas fa-times text-xl"></i>
        </button>
    </div>
        <div class="p-6">
            <h1 class="text-2xl font-bold mb-1"><?php echo SITE_NAME; ?></h1>
            <p class="text-white/80 text-sm">@<?php echo htmlspecialchars($user['username'] ?? 'User'); ?></p>
        </div>
        
        <nav class="px-4 space-y-2">
            <a href="/dashboard" class="flex items-center px-4 py-3 bg-white/20 rounded-lg shadow-inner">
                <i class="fas fa-home w-5"></i>
                <span class="ml-3 font-semibold">Dashboard</span>
            </a>
            <a href="/dashboard/links" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-link w-5"></i>
                <span class="ml-3">Kelola Link</span>
            </a>
            <a href="/dashboard/appearance" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-palette w-5"></i>
                <span class="ml-3">Tampilan</span>
            </a>
            <a href="/dashboard/settings" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-cog w-5"></i>
                <span class="ml-3">Pengaturan</span>
            </a>
            
            <?php if (function_exists('isOwner') && isOwner()): ?>
            <a href="/dashboard/announcements" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-bullhorn w-5"></i>
                <span class="ml-3">Pengumuman</span>
            </a>
            <?php endif; ?>
            
            <a href="/<?php echo htmlspecialchars($user['username'] ?? ''); ?>" target="_blank" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition mt-8">
                <i class="fas fa-external-link-alt w-5"></i>
                <span class="ml-3">Lihat Profil</span>
            </a>
            <a href="/logout" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition text-red-200 hover:text-red-100">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span class="ml-3">Logout</span>
            </a>
        </nav>
    </div>
    
<!--    <div class="ml-64 p-8"> -->
<div class="ml-0 md:ml-64 p-4 md:p-8 min-h-screen transition-all duration-200">
    
    <div class="md:hidden mb-6 flex items-center justify-between">
        <button onclick="toggleSidebar()" class="p-2 bg-white rounded-lg shadow text-indigo-600">
            <i class="fas fa-bars text-xl"></i>
        </button>
    </div>

        <div class="mb-8">
            <h2 class="text-3xl font-bold text-gray-800">Dashboard</h2>
            <p class="text-gray-600 mt-1">Selamat datang kembali, <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>!</p>
        </div>
        
        <?php if (!empty($announcements)): ?>
        <div class="mb-6 space-y-3">
            <?php foreach ($announcements as $announcement): ?>
                <?php 
                    $type = $announcement['type'] ?? 'info';
                    $color = 'blue'; 
                    if ($type === 'success') $color = 'green';
                    elseif ($type === 'warning') $color = 'yellow';
                    elseif ($type === 'danger' || $type === 'red') $color = 'red';
                    
                    $icon = 'fa-info-circle';
                    if ($color === 'green') $icon = 'fa-check-circle';
                    elseif ($color === 'yellow') $icon = 'fa-exclamation-triangle';
                    elseif ($color === 'red') $icon = 'fa-exclamation-circle';
                ?>
                <div class="bg-<?php echo $color; ?>-50 border-l-4 border-<?php echo $color; ?>-500 p-4 rounded-r-lg shadow-sm">
                    <div class="flex items-start">
                        <i class="fas <?php echo $icon; ?> text-<?php echo $color; ?>-500 mt-1 mr-3 text-lg"></i>
                        <div class="flex-1">
                            <h4 class="font-bold text-gray-800"><?php echo htmlspecialchars($announcement['title']); ?></h4>
                            <p class="text-gray-600 text-sm mt-1 leading-relaxed"><?php echo nl2br(htmlspecialchars($announcement['message'])); ?></p>
                            <p class="text-xs text-gray-400 mt-2"><?php echo date('d M Y, H:i', strtotime($announcement['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Total Link</p>
                        <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($totalLinks); ?></p>
                    </div>
                    <div class="bg-indigo-50 p-3 rounded-xl">
                        <i class="fas fa-link text-indigo-600 text-2xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Total Klik</p>
                        <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($totalClicks); ?></p>
                    </div>
                    <div class="bg-green-50 p-3 rounded-xl">
                        <i class="fas fa-mouse-pointer text-green-600 text-2xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Views Hari Ini</p>
                        <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($todayViews); ?></p>
                    </div>
                    <div class="bg-blue-50 p-3 rounded-xl">
                        <i class="fas fa-eye text-blue-600 text-2xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Total Views</p>
                        <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format($totalViews); ?></p>
                    </div>
                    <div class="bg-purple-50 p-3 rounded-xl">
                        <i class="fas fa-chart-line text-purple-600 text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                <h3 class="text-lg font-bold text-gray-800">Link Terbaru</h3>
                <a href="/dashboard/links" class="text-indigo-600 hover:text-indigo-700 text-sm font-semibold flex items-center">
                    Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            
            <div class="p-6">
                <?php if (empty($recentLinks)): ?>
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-link text-2xl text-gray-400"></i>
                        </div>
                        <h3 class="text-gray-900 font-medium">Belum ada link</h3>
                        <p class="text-gray-500 text-sm mt-1 mb-4">Mulai tambahkan link untuk ditampilkan di profil Anda.</p>
                        <a href="/dashboard/links" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition shadow-sm text-sm font-medium">
                            <i class="fas fa-plus mr-2"></i> Tambah Link
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($recentLinks as $link): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl hover:bg-white hover:shadow-md border border-transparent hover:border-gray-100 transition duration-200 group">
                            <div class="flex items-center min-w-0">
                                <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center flex-shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition">
                                    <i class="fas fa-link"></i>
                                </div>
                                <div class="ml-4 min-w-0">
                                    <h4 class="font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($link['title']); ?></h4>
                                    <p class="text-xs text-gray-500 truncate mt-0.5"><?php echo htmlspecialchars($link['url']); ?></p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4 ml-4 flex-shrink-0">
                                <div class="text-right hidden sm:block">
                                    <p class="text-sm font-bold text-gray-800"><?php echo number_format($link['click_count']); ?></p>
                                    <p class="text-xs text-gray-500">klik</p>
                                </div>
                                <?php if ($link['is_pinned']): ?>
                                <span class="bg-yellow-100 text-yellow-700 text-xs px-2.5 py-1 rounded-full font-medium"><i class="fas fa-thumbtack mr-1"></i> Pinned</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-indigo-50 to-purple-50 rounded-xl shadow-sm border border-indigo-100 overflow-hidden">
            <div class="p-6 border-b border-indigo-100 bg-gradient-to-r from-indigo-600 to-purple-600">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-code text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-white">API Documentation</h3>
                            <p class="text-indigo-100 text-sm">REST API untuk mengakses data profil & link</p>
                        </div>
                    </div>
                    <span class="bg-white/20 text-white text-xs px-3 py-1 rounded-full font-semibold">v1.0</span>
                </div>
            </div>
            
            <div class="p-6">
                <div class="space-y-6">
                    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                        <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <span class="bg-green-100 text-green-700 text-xs font-bold px-2.5 py-1 rounded">GET</span>
                                    <code class="text-sm font-mono text-gray-800">/api/{username}</code>
                                </div>
                                <button onclick="copyToClipboard('api1')" class="text-gray-500 hover:text-indigo-600 transition">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-4">
                            <p class="text-sm text-gray-600 mb-3">Mendapatkan profil user beserta semua link yang aktif.</p>
                            <div class="bg-gray-900 text-gray-100 p-4 rounded-lg text-xs font-mono overflow-x-auto whitespace-pre" id="api1">GET <?php echo $baseUrl; ?>/api/<?php echo htmlspecialchars($user['username']); ?>

Response:
{
  "success": true,
  "message": "Success",
  "data": {
    "user": {
      "username": "<?php echo htmlspecialchars($user['username']); ?>",
      "full_name": "..."
    },
    "links": [
      {
        "id": 1,
        "title": "Instagram",
        "url": "https://instagram.com/..."
      }
    ],
    "stats": {
      "total_views": 100,
      "total_clicks": 50
    }
  }
}</div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                        <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <span class="bg-green-100 text-green-700 text-xs font-bold px-2.5 py-1 rounded">GET</span>
                                    <code class="text-sm font-mono text-gray-800">/api/</code>
                                </div>
                                <button onclick="copyToClipboard('api2')" class="text-gray-500 hover:text-indigo-600 transition">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-4">
                            <p class="text-sm text-gray-600 mb-3">Mendapatkan semua link aktif (maksimal 50).</p>
                            <div class="bg-gray-900 text-gray-100 p-4 rounded-lg text-xs font-mono overflow-x-auto whitespace-pre" id="api2">GET <?php echo $baseUrl; ?>/api/

Response:
{
  "success": true,
  "data": {
    "links": [
      {
        "id": 1,
        "title": "...",
        "url": "...",
        "username": "..."
      }
    ]
  }
}</div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                        <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <span class="bg-blue-100 text-blue-700 text-xs font-bold px-2.5 py-1 rounded">POST</span>
                                    <code class="text-sm font-mono text-gray-800">/api/click/{link_id}</code>
                                </div>
                                <button onclick="copyToClipboard('api3')" class="text-gray-500 hover:text-indigo-600 transition">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-4">
                            <p class="text-sm text-gray-600 mb-3">Track klik pada link (menambah counter klik). <br /> <strong>NOTE: MASIH BISA JIKA WEB ORANG MENG-ORIGIN KE WEB SAYA lihat source code <a href="https://github.com/Xnuvers007/linktreebasic">Klik ini</a></strong></p>
                            <div class="bg-gray-900 text-gray-100 p-4 rounded-lg text-xs font-mono overflow-x-auto whitespace-pre" id="api3">POST <?php echo $baseUrl; ?>/api/click/1

Response:
{
  "success": true,
  "message": "Click tracked",
  "data": {
    "url": "https://target-url.com"
  }
}</div>
                        </div>
                    </div>
                    
                    <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-4">
                        <h4 class="font-bold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-lightbulb text-indigo-600 mr-2"></i>
                            Contoh Penggunaan (JavaScript) <br /> <strong>NOTE: MASIH BISA JIKA DI <?php echo $baseUrl . "/yourUsername" ?> WEB ORANG MENG-ORIGIN KE WEB SAYA lihat source code <a href="https://github.com/Xnuvers007/linktreebasic">Klik ini</a></strong>
                        </h4>
                        <div class="bg-gray-900 text-gray-100 p-4 rounded-lg text-xs font-mono overflow-x-auto whitespace-pre">// 1. Fetch user profile
fetch('<?php echo $baseUrl; ?>/api/<?php echo htmlspecialchars($user['username']); ?>')
  .then(res => res.json())
  .then(data => console.log(data));

// 2. Track link click
fetch('<?php echo $baseUrl; ?>/api/click/1', { 
  method: 'POST' 
})
  .then(res => res.json())
  .then(data => console.log('Clicked:', data.data.url));</div>
                    </div>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="bg-white border border-gray-200 rounded-lg p-3 text-center">
                            <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-check text-green-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-700">CORS Enabled</p>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-lg p-3 text-center">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-shield-alt text-blue-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-700">Sanitized</p>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-lg p-3 text-center">
                            <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-code text-purple-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-700">JSON Format</p>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-lg p-3 text-center">
                            <div class="w-8 h-8 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-chart-bar text-orange-600 text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-gray-700">Click Tracking</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            navigator.clipboard.writeText(text).then(() => {
                // Show feedback
                const button = event.currentTarget;
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check"></i>';
                button.classList.add('text-green-600');
                setTimeout(() => {
                    button.innerHTML = originalHTML;
                    button.classList.remove('text-green-600');
                }, 2000);
            });
        }

function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        // Toggle class translate
        if (sidebar.classList.contains('-translate-x-full')) {
            sidebar.classList.remove('-translate-x-full'); // Buka
        } else {
            sidebar.classList.add('-translate-x-full'); // Tutup
        }
    }
    </script>
</body>
</html>