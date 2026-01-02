<?php
// dashboard/links.php
    
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 1. Cek Login & Koneksi DB
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Helper functions (Safe guard)
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() { return isset($_SESSION['user_id']); }
}
if (!function_exists('redirect')) {
    function redirect($url) { header("Location: $url"); exit; }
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
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!isLoggedIn()) {
    redirect('/login');
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// 2. Ambil Data User
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf)) {
        $error = 'Invalid CSRF token';
    } else {
        switch ($action) {
            // --- ACTION: ADD LINK ---
            case 'add':
                $title = sanitize($_POST['title'] ?? '');
                $url = sanitize($_POST['url'] ?? '');
                $description = sanitize($_POST['description'] ?? '');
                $icon = sanitize($_POST['icon'] ?? '');
                $isPrivate = isset($_POST['is_private']) ? 1 : 0;
                $pinCode = $isPrivate ? ($_POST['pin_code'] ?? '') : null;
                // $expiresAt = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
                $expiresAt = !empty($_POST['expires_at']) ? str_replace('T', ' ', $_POST['expires_at']) . ':00' : null;
                
                if (empty($title) || empty($url)) {
                    $error = 'Title dan URL wajib diisi';
                } elseif ($isPrivate && (empty($pinCode) || strlen($pinCode) != 6)) {
                    $error = 'PIN harus 6 digit';
                } else {
                    $stmt = $db->prepare("INSERT INTO links (user_id, title, url, description, icon, is_private, pin_code, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$userId, $title, $url, $description, $icon, $isPrivate, $pinCode, $expiresAt])) {
                        $success = 'Link berhasil ditambahkan!';
                    } else {
                        $error = 'Gagal menambahkan link';
                    }
                }
                break;

            // --- ACTION: UPDATE LINK (Fix) ---
            case 'update':
                $linkId = intval($_POST['link_id'] ?? 0);
                $title = sanitize($_POST['title'] ?? '');
                $url = sanitize($_POST['url'] ?? '');
                $description = sanitize($_POST['description'] ?? '');
                $icon = sanitize($_POST['icon'] ?? '');
                $isPrivate = isset($_POST['is_private']) ? 1 : 0;
                $pinCode = $isPrivate ? ($_POST['pin_code'] ?? '') : null;
                
                // PERBAIKAN FORMAT TANGGAL YANG KUAT
                $expiresAt = null;
                if (!empty($_POST['expires_at'])) {
                    // Ambil string mentah "YYYY-MM-DDTHH:MM"
                    $rawDate = $_POST['expires_at'];
                    // Ubah "T" jadi spasi
                    $cleanDate = str_replace('T', ' ', $rawDate);
                    // Pastikan formatnya Y-m-d H:i:s (tambah detik :00 jika perlu)
                    if (strlen($cleanDate) == 16) { // Jika format "2026-01-01 23:59"
                        $cleanDate .= ':00';
                    }
                    $expiresAt = $cleanDate;
                }

                if (empty($title) || empty($url)) {
                    $error = 'Title dan URL wajib diisi';
                } elseif ($isPrivate && (empty($pinCode) || strlen($pinCode) != 6)) {
                    $error = 'PIN harus 6 digit';
                } else {
                    // Cek kepemilikan sebelum update untuk keamanan
                    $check = $db->prepare("SELECT id FROM links WHERE id = ? AND user_id = ?");
                    $check->execute([$linkId, $userId]);
                    
                    if ($check->rowCount() > 0) {
                        $stmt = $db->prepare("
                            UPDATE links 
                            SET title=?, url=?, description=?, icon=?, is_private=?, pin_code=?, expires_at=? 
                            WHERE id=? AND user_id=?
                        ");
                        if ($stmt->execute([$title, $url, $description, $icon, $isPrivate, $pinCode, $expiresAt, $linkId, $userId])) {
                            $success = 'Link berhasil diperbarui!';
                        } else {
                            $error = 'Gagal memperbarui database.';
                        }
                    } else {
                        $error = 'Link tidak ditemukan atau bukan milik Anda.';
                    }
                }
                break;                
            // --- ACTION: DELETE ---
            case 'delete':
                $linkId = intval($_POST['link_id'] ?? 0);
                $stmt = $db->prepare("DELETE FROM links WHERE id = ? AND user_id = ?");
                if ($stmt->execute([$linkId, $userId])) {
                    $success = 'Link berhasil dihapus!';
                } else {
                    $error = 'Gagal menghapus link';
                }
                break;
                
            // --- ACTION: TOGGLE PIN ---
            case 'toggle_pin':
                $linkId = intval($_POST['link_id'] ?? 0);
                $stmt = $db->prepare("UPDATE links SET is_pinned = NOT is_pinned WHERE id = ? AND user_id = ?");
                if ($stmt->execute([$linkId, $userId])) {
                    $success = 'Status pin berhasil diubah!';
                }
                break;
                
            // --- ACTION: TOGGLE ACTIVE ---
            case 'toggle_active':
                $linkId = intval($_POST['link_id'] ?? 0);
                $stmt = $db->prepare("UPDATE links SET is_active = NOT is_active WHERE id = ? AND user_id = ?");
                if ($stmt->execute([$linkId, $userId])) {
                    $success = 'Status link berhasil diubah!';
                }
                break;
        }
    }
}

// 4. Ambil Semua Link User
$stmt = $db->prepare("SELECT * FROM links WHERE user_id = ? ORDER BY is_pinned DESC, display_order ASC, created_at DESC");
$stmt->execute([$userId]);
$links = $stmt->fetchAll();

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Link - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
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
            <a href="/dashboard/links" class="flex items-center px-4 py-3 bg-white/20 rounded-lg transition shadow-inner">
                <i class="fas fa-link w-5"></i><span class="ml-3 font-semibold">Kelola Link</span>
            </a>
            <a href="/dashboard/appearance" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-palette w-5"></i><span class="ml-3">Tampilan</span>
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
            <h1 class="text-lg font-bold text-gray-800">Kelola Link</h1>
            <button onclick="toggleSidebar()" class="p-2 text-gray-600 rounded hover:bg-gray-100 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </div>

        <div class="p-4 md:p-8">
            <div class="max-w-6xl mx-auto">
                
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between mb-8 gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-bold text-gray-800 hidden md:block">Kelola Link</h1>
                        <p class="text-gray-600 mt-1 hidden md:block">Tambah, edit, dan atur urutan link Anda</p>
                        <p class="text-sm text-gray-600 md:hidden">Atur semua tautan profil Anda di sini.</p>
                    </div>
                    
                    <button onclick="showAddModal()" class="w-full md:w-auto bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-1 flex items-center justify-center font-medium">
                        <i class="fas fa-plus mr-2"></i>Tambah Link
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
                
                <?php if (empty($links)): ?>
                <div class="bg-white rounded-xl shadow-sm p-8 md:p-12 text-center border-2 border-dashed border-gray-300">
                    <div class="w-16 h-16 md:w-20 md:h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-link text-3xl md:text-4xl text-gray-400"></i>
                    </div>
                    <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-2">Belum Ada Link</h3>
                    <p class="text-gray-500 mb-6 max-w-sm mx-auto text-sm md:text-base">Mulai tambahkan link sosial media, musik, atau website Anda sekarang!</p>
                    <button onclick="showAddModal()" class="bg-indigo-600 text-white px-6 py-2 md:px-8 md:py-3 rounded-lg hover:bg-indigo-700 transition">
                        Tambah Link Pertama
                    </button>
                </div>
                <?php else: ?>
                <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                    <div class="overflow-x-auto">
                        <table class="w-full whitespace-nowrap">
                            <thead class="bg-gray-50 border-b border-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Link Detail</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">URL Tujuan</th>
                                    <th class="px-6 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Statistik</th>
                                    <th class="px-6 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($links as $link): ?>
                                <tr class="hover:bg-gray-50 transition duration-150">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10 bg-indigo-50 rounded-lg flex items-center justify-center text-indigo-600">
                                                <i class="<?php echo htmlspecialchars($link['icon'] ?: 'fas fa-globe'); ?>"></i>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-semibold text-gray-900 flex items-center">
                                                    <?php echo htmlspecialchars($link['title']); ?>
                                                    <?php if ($link['is_pinned']): ?>
                                                    <span class="ml-2 text-yellow-500" title="Pinned"><i class="fas fa-thumbtack"></i></span>
                                                    <?php endif; ?>
                                                    <?php if ($link['is_private']): ?>
                                                    <span class="ml-2 text-gray-400" title="Private"><i class="fas fa-lock"></i></span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($link['description']): ?>
                                                <div class="text-xs text-gray-500 mt-0.5 truncate max-w-[150px]"><?php echo htmlspecialchars($link['description']); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium truncate block max-w-xs hover:underline">
                                            <?php echo htmlspecialchars($link['url']); ?> <i class="fas fa-external-link-alt text-xs ml-1 opacity-50"></i>
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <i class="fas fa-mouse-pointer mr-1.5"></i>
                                            <?php echo number_format($link['click_count']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($link['expires_at'] && strtotime($link['expires_at']) < time()): ?>
                                            <span class="inline-flex px-2 text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Expired</span>
                                        <?php elseif ($link['is_active']): ?>
                                            <span class="inline-flex px-2 text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Aktif</span>
                                        <?php else: ?>
                                            <span class="inline-flex px-2 text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-sm font-medium">
                                        <div class="flex justify-center space-x-3 items-center">
                                            <button 
                                                onclick="handleEdit(this)"
                                                data-link="<?php echo htmlspecialchars(json_encode($link)); ?>" 
                                                class="text-blue-500 hover:text-blue-700 transition p-1" 
                                                title="Edit Link">
                                                <i class="fas fa-edit text-lg"></i>
                                            </button>

                                            <form method="POST" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="action" value="toggle_pin">
                                                <input type="hidden" name="link_id" value="<?php echo $link['id']; ?>">
                                                <button type="submit" class="text-gray-400 hover:text-yellow-500 transition p-1" title="<?php echo $link['is_pinned'] ? 'Unpin' : 'Pin to Top'; ?>">
                                                    <i class="fas fa-thumbtack text-lg <?php echo $link['is_pinned'] ? 'text-yellow-500' : ''; ?>"></i>
                                                </button>
                                            </form>
                                            
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="link_id" value="<?php echo $link['id']; ?>">
                                                <button type="submit" class="<?php echo $link['is_active'] ? 'text-green-600 hover:text-green-800' : 'text-gray-400 hover:text-green-600'; ?> transition p-1" title="<?php echo $link['is_active'] ? 'Matikan Link' : 'Aktifkan Link'; ?>">
                                                    <i class="fas fa-power-off text-lg"></i>
                                                </button>
                                            </form>
                                            
                                            <form method="POST" class="inline" onsubmit="return confirm('Hapus permanen?')">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="link_id" value="<?php echo $link['id']; ?>">
                                                <button type="submit" class="text-red-400 hover:text-red-600 transition p-1" title="Hapus Permanen">
                                                    <i class="fas fa-trash text-lg"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        // Generate HTML untuk Modal Form
        function getModalFormHtml(isEdit = false, data = {}) {
            const actionValue = isEdit ? 'update' : 'add';
            // Hindari undefined dengan fallback string kosong
            const titleValue = isEdit ? (data.title || '') : '';
            const urlValue = isEdit ? (data.url || '') : '';
            const descValue = isEdit ? (data.description || '') : '';
            const iconValue = isEdit ? (data.icon || '') : '';
            const isPrivate = isEdit ? (data.is_private == 1) : false;
            const pinCode = isEdit ? (data.pin_code || '') : '';
            
            // Format Datetime untuk input HTML (YYYY-MM-DDTHH:MM)
            let expiresAt = '';
            if (isEdit && data.expires_at) {
                // Konversi format MySQL ke HTML datetime-local
                expiresAt = data.expires_at.replace(' ', 'T').slice(0, 16);
            }

            return `
                <form id="linkForm" method="POST" class="text-left space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="${actionValue}">
                    ${isEdit ? `<input type="hidden" name="link_id" value="${data.id}">` : ''}
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Judul Link <span class="text-red-500">*</span></label>
                        <input type="text" name="title" value="${titleValue.replace(/"/g, '&quot;')}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500" placeholder="Contoh: Instagram Saya">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">URL Tujuan <span class="text-red-500">*</span></label>
                        <input type="url" name="url" value="${urlValue}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500" placeholder="https://instagram.com/username">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi (Opsional)</label>
                        <textarea name="description" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500" rows="2">${descValue}</textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Icon FontAwesome (Opsional)</label>
                        <div class="flex gap-2">
                            <input type="text" name="icon" value="${iconValue}" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500" placeholder="fab fa-instagram">
                            <a href="https://fontawesome.com/search?o=r&m=free" target="_blank" class="bg-gray-100 px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-200" title="Cari Icon"><i class="fas fa-search"></i></a>
                        </div>
                    </div>
                    
                    <div class="border-t pt-4 mt-2">
                        <label class="flex items-center space-x-2 cursor-pointer">
                            <input type="checkbox" name="is_private" id="isPrivate" ${isPrivate ? 'checked' : ''} class="rounded text-indigo-600 focus:ring-indigo-500" onchange="togglePin()">
                            <span class="text-sm font-medium text-gray-700"><i class="fas fa-lock text-gray-400 mr-1"></i> Link Privat (Butuh PIN)</span>
                        </label>
                    </div>
                    
                    <div id="pinField" class="${isPrivate ? '' : 'hidden'} bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Set PIN (6 Angka)</label>
                        <input type="text" name="pin_code" value="${pinCode}" pattern="[0-9]{6}" maxlength="6" class="w-full border border-gray-300 rounded-lg px-3 py-2 tracking-widest text-center font-mono" placeholder="123456">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Link Expired Pada (Opsional)</label>
                        <input type="datetime-local" name="expires_at" value="${expiresAt}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </form>
            `;
        }

        // Modal Tambah Link
        function showAddModal() {
            Swal.fire({
                title: 'Tambah Link Baru',
                html: getModalFormHtml(false),
                showCancelButton: true,
                confirmButtonText: 'Simpan Link',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#4f46e5',
                width: 600,
                focusConfirm: false,
                preConfirm: () => {
                    const form = document.getElementById('linkForm');
                    if (!form.checkValidity()) { form.reportValidity(); return false; }
                    form.submit();
                }
            });
        }

        // Handler untuk tombol Edit
        function handleEdit(btn) {
            try {
                // Mengambil data JSON dari atribut tombol
                const linkData = JSON.parse(btn.getAttribute('data-link'));
                
                Swal.fire({
                    title: 'Edit Link',
                    html: getModalFormHtml(true, linkData),
                    showCancelButton: true,
                    confirmButtonText: 'Update Link',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#2563eb', // Blue for edit
                    width: 600,
                    focusConfirm: false,
                    didOpen: () => {
                        // Re-trigger togglePin untuk memastikan state UI benar saat modal dibuka
                        togglePin();
                    },
                    preConfirm: () => {
                        const form = document.getElementById('linkForm');
                        if (!form.checkValidity()) { form.reportValidity(); return false; }
                        form.submit();
                    }
                });
            } catch (e) {
                console.error("Error parsing link data:", e);
                Swal.fire('Error', 'Gagal memuat data link.', 'error');
            }
        }
        
        function togglePin() {
            // Cek elemen ada atau tidak untuk menghindari error null reference
            const isPrivateEl = document.getElementById('isPrivate');
            const pinField = document.getElementById('pinField');
            
            if (isPrivateEl && pinField) {
                if (isPrivateEl.checked) {
                    pinField.classList.remove('hidden');
                    pinField.querySelector('input').setAttribute('required', 'required');
                } else {
                    pinField.classList.add('hidden');
                    pinField.querySelector('input').removeAttribute('required');
                }
            }
        }
    </script>
</body>
</html>