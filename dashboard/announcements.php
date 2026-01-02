<?php
// dashboard/announcements.php
    
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// 1. Cek Login
if (session_status() === PHP_SESSION_NONE) session_start();

// Helper functions (antisipasi jika file config belum memuatnya)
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

// 1. Cek Login
if (!isLoggedIn()) {
    redirect('/login');
}

// 2. Cek Owner (Hanya Admin yang boleh akses)
if (function_exists('isOwner') && !isOwner()) {
    // Jika ada file view 403, gunakan. Jika tidak, echo error.
    if (file_exists(__DIR__ . '/../views/403.php')) {
        require __DIR__ . '/../views/403.php';
    } else {
        http_response_code(403);
        echo "403 Forbidden - Access Denied";
    }
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Ambil data user untuk sidebar
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// 3. Handle Form Actions
$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrf)) {
        $error = 'Invalid CSRF token';
    } else {
        switch ($action) {
            case 'add':
                $title = sanitize($_POST['title'] ?? '');
                $message = sanitize($_POST['message'] ?? '');
                $type = sanitize($_POST['type'] ?? 'info');
                
                if (empty($title) || empty($message)) {
                    $error = 'Judul dan Pesan wajib diisi';
                } else {
                    $stmt = $db->prepare("INSERT INTO announcements (title, message, type, created_by, is_active) VALUES (?, ?, ?, ?, 1)");
                    if ($stmt->execute([$title, $message, $type, $userId])) {
                        $success = 'Pengumuman berhasil dibuat!';
                    } else {
                        $error = 'Gagal membuat pengumuman';
                    }
                }
                break;

            case 'delete':
                $id = intval($_POST['id'] ?? 0);
                $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success = 'Pengumuman dihapus!';
                } else {
                    $error = 'Gagal menghapus pengumuman';
                }
                break;

            case 'toggle_active':
                $id = intval($_POST['id'] ?? 0);
                $stmt = $db->prepare("UPDATE announcements SET is_active = NOT is_active WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success = 'Status pengumuman diubah!';
                }
                break;
        }
    }
}

// 4. Ambil Daftar Pengumuman
$stmt = $db->prepare("SELECT * FROM announcements ORDER BY created_at DESC");
$stmt->execute();
$announcements = $stmt->fetchAll();

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengumuman - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
    </style>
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
            <a href="/dashboard/appearance" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-palette w-5"></i><span class="ml-3">Tampilan</span>
            </a>
            <a href="/dashboard/settings" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-cog w-5"></i><span class="ml-3">Pengaturan</span>
            </a>
            
            <a href="/dashboard/announcements" class="flex items-center px-4 py-3 bg-white/20 rounded-lg transition shadow-inner">
                <i class="fas fa-bullhorn w-5"></i><span class="ml-3 font-semibold">Pengumuman</span>
            </a>
            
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
            <h1 class="text-lg font-bold text-gray-800">Pengumuman</h1>
            <button onclick="toggleSidebar()" class="p-2 text-gray-600 rounded hover:bg-gray-100 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </div>

        <div class="p-4 md:p-8">
            <div class="max-w-6xl mx-auto">
                
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between mb-8 gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Kelola Pengumuman</h1>
                        <p class="text-gray-600 mt-1">Broadcast pesan ke semua pengguna & halaman profil</p>
                    </div>
                    <button onclick="showAddModal()" class="w-full md:w-auto bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-1 flex items-center justify-center font-medium">
                        <i class="fas fa-plus mr-2"></i>Buat Baru
                    </button>
                </div>
                
                <?php if (isset($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm" role="alert">
                    <p class="font-bold">Error</p>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm" role="alert">
                    <p class="font-bold">Sukses</p>
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (empty($announcements)): ?>
                    <div class="bg-white rounded-xl shadow-sm p-8 md:p-12 text-center border-2 border-dashed border-gray-300">
                        <div class="w-16 h-16 md:w-20 md:h-20 bg-indigo-50 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-bullhorn text-3xl md:text-4xl text-indigo-400"></i>
                        </div>
                        <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-2">Belum Ada Pengumuman</h3>
                        <p class="text-gray-500 mb-6 text-sm md:text-base">Buat pengumuman pertama untuk memberitahu info penting ke user.</p>
                        <button onclick="showAddModal()" class="bg-indigo-600 text-white px-6 py-2 md:px-8 md:py-3 rounded-lg hover:bg-indigo-700 transition">
                            Buat Pengumuman
                        </button>
                    </div>
                <?php else: ?>
                    <div class="grid gap-4 md:gap-6">
                        <?php foreach ($announcements as $anno): ?>
                            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 flex flex-col md:flex-row items-start justify-between transition hover:shadow-md gap-4">
                                <div class="flex items-start space-x-4 w-full">
                                    <div class="mt-1 flex-shrink-0">
                                        <?php
                                            $type = $anno['type'] ?? 'info';
                                            $iconClass = 'fa-info-circle';
                                            $colorClass = 'text-blue-500 bg-blue-50';

                                            if ($type === 'success') { 
                                                $iconClass = 'fa-check-circle'; 
                                                $colorClass = 'text-green-500 bg-green-50'; 
                                            } elseif ($type === 'warning') { 
                                                $iconClass = 'fa-exclamation-triangle'; 
                                                $colorClass = 'text-yellow-500 bg-yellow-50'; 
                                            } elseif ($type === 'danger') { 
                                                $iconClass = 'fa-exclamation-circle'; 
                                                $colorClass = 'text-red-500 bg-red-50'; 
                                            }
                                        ?>
                                        <div class="w-10 h-10 rounded-full <?php echo $colorClass; ?> flex items-center justify-center">
                                            <i class="fas <?php echo $iconClass; ?> text-xl"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <h3 class="text-lg font-bold text-gray-800 break-words"><?php echo htmlspecialchars($anno['title']); ?></h3>
                                            <span class="text-xs px-2 py-1 rounded-full whitespace-nowrap <?php echo $anno['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                <?php echo $anno['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-400 mb-2"><?php echo date('d M Y H:i', strtotime($anno['created_at'])); ?></p>
                                        <p class="text-gray-600 leading-relaxed text-sm md:text-base break-words"><?php echo nl2br(htmlspecialchars($anno['message'])); ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center justify-end w-full md:w-auto space-x-2 border-t md:border-t-0 pt-4 md:pt-0 mt-2 md:mt-0">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="action" value="toggle_active">
                                        <input type="hidden" name="id" value="<?php echo $anno['id']; ?>">
                                        <button type="submit" class="p-2 text-gray-400 hover:text-indigo-600 transition rounded-lg hover:bg-gray-100" title="<?php echo $anno['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                            <i class="fas fa-power-off text-lg"></i>
                                        </button>
                                    </form>
                                    
                                    <form method="POST" onsubmit="return confirm('Hapus pengumuman ini?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $anno['id']; ?>">
                                        <button type="submit" class="p-2 text-gray-400 hover:text-red-600 transition rounded-lg hover:bg-red-50" title="Hapus">
                                            <i class="fas fa-trash text-lg"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>

    <script>
        // Toggle Sidebar Function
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

        function showAddModal() {
            Swal.fire({
                title: 'Buat Pengumuman Baru',
                html: `
                    <form id="addAnnoForm" method="POST" class="text-left space-y-4">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="add">
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Judul</label>
                            <input type="text" name="title" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Pesan</label>
                            <select name="type" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                                <option value="info">Info (Biru)</option>
                                <option value="success">Success (Hijau)</option>
                                <option value="warning">Warning (Kuning)</option>
                                <option value="danger">Danger (Merah)</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Isi Pesan</label>
                            <textarea name="message" required rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500"></textarea>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Simpan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#4f46e5',
                width: 500,
                focusConfirm: false,
                preConfirm: () => {
                    const form = document.getElementById('addAnnoForm');
                    if (!form.checkValidity()) {
                        form.reportValidity();
                        return false;
                    }
                    form.submit();
                }
            });
        }
    </script>
</body>
</html>