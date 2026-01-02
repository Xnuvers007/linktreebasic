<?php
// dashboard/settings.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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

if (!isLoggedIn()) {
    redirect('/login');
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$csrf_token = generateCSRFToken();

// 2. Handle Form Submission
$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Token keamanan tidak valid. Silakan refresh halaman.";
    } else {
        // --- A. UPDATE PROFIL & WIDGET ---
        if ($action === 'update_profile') {
            $fullName = sanitize($_POST['full_name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $bio = sanitize($_POST['bio'] ?? '');
            $statusText = sanitize($_POST['status_text'] ?? '');
            
            $showStats = isset($_POST['show_stats']) ? 1 : 0;
            $showQuotes = isset($_POST['show_quotes']) ? 1 : 0;
            $spotifyWidget = isset($_POST['spotify_widget']) ? 1 : 0;
            $spotifyUri = sanitize($_POST['spotify_uri'] ?? '');

            // Cek Email Unik
            $checkEmail = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $checkEmail->execute([$email, $userId]);
            
            if ($checkEmail->rowCount() > 0) {
                $error = "Email sudah digunakan oleh pengguna lain.";
            } else {
                $sql = "UPDATE users SET 
                        full_name = ?, email = ?, bio = ?, status_text = ?, 
                        show_stats = ?, show_quotes = ?, spotify_widget = ?, spotify_uri = ? 
                        WHERE id = ?";
                $stmt = $db->prepare($sql);
                if ($stmt->execute([$fullName, $email, $bio, $statusText, $showStats, $showQuotes, $spotifyWidget, $spotifyUri, $userId])) {
                    $success = "Profil berhasil diperbarui.";
                } else {
                    $error = "Gagal memperbarui profil.";
                }
            }
        }

        // --- B. UPLOAD AVATAR ---
        elseif ($action === 'upload_avatar') {
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                $filename = $_FILES['avatar']['name'];
                $filesize = $_FILES['avatar']['size'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                if (!in_array($ext, $allowed)) {
                    $error = "Format file tidak diizinkan (Gunakan JPG, PNG, WEBP).";
                } elseif ($filesize > 2 * 1024 * 1024) {
                    $error = "Ukuran file terlalu besar (Maks 2MB).";
                } else {
                    $newFilename = "avatar_" . $userId . "_" . time() . "." . $ext;
                    $uploadDir = __DIR__ . '/../uploads/';
                    
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                    // Hapus avatar lama jika ada
                    $stmt = $db->prepare("SELECT avatar FROM users WHERE id = ?");
                    $stmt->execute([$userId]);
                    $oldAvatar = $stmt->fetch()['avatar'] ?? null;
                    if ($oldAvatar && file_exists(__DIR__ . '/..' . $oldAvatar)) {
                        @unlink(__DIR__ . '/..' . $oldAvatar);
                    }

                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $newFilename)) {
                        $avatarPath = '/uploads/' . $newFilename;
                        $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                        $stmt->execute([$avatarPath, $userId]);
                        $success = "Foto profil berhasil diganti.";
                    } else {
                        $error = "Gagal upload file.";
                    }
                }
            } else {
                $error = "Pilih file gambar terlebih dahulu.";
            }
        }

        // --- C. GANTI PASSWORD ---
        elseif ($action === 'change_password') {
            $currentPass = $_POST['current_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $userPass = $stmt->fetch();

            if (!password_verify($currentPass, $userPass['password'])) {
                $error = "Password saat ini salah.";
            } elseif (strlen($newPass) < 6) {
                $error = "Password baru minimal 6 karakter.";
            } elseif ($newPass !== $confirmPass) {
                $error = "Konfirmasi password baru tidak cocok.";
            } else {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$newHash, $userId]);
                $success = "Password berhasil diubah.";
            }
        }

        // --- D. HAPUS AKUN ---
        elseif ($action === 'delete_account') {
            $confirmPass = $_POST['password_confirmation'] ?? '';
            
            $stmt = $db->prepare("SELECT password, avatar FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch();

            if (password_verify($confirmPass, $userData['password'])) {
                if (!empty($userData['avatar']) && file_exists(__DIR__ . '/..' . $userData['avatar'])) {
                    @unlink(__DIR__ . '/..' . $userData['avatar']);
                }

                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                
                if ($stmt->execute([$userId])) {
                    session_unset();
                    session_destroy();
                    header("Location: /login?error=" . urlencode("Akun Anda telah dihapus secara permanen."));
                    exit;
                } else {
                    $error = "Terjadi kesalahan database saat menghapus akun.";
                }
            } else {
                $error = "Password konfirmasi salah. Penghapusan akun dibatalkan.";
            }
        }
    }
}

// 3. Ambil Data User Terbaru
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - <?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> body { font-family: 'Inter', system-ui, -apple-system, sans-serif; } </style>
</head>
<body class="bg-gray-50 text-gray-800">

    <aside id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-gradient-to-b from-indigo-600 to-purple-600 text-white z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out shadow-xl">
        <div class="p-6 relative">
            <h1 class="text-2xl font-bold mb-1"><?php echo defined('SITE_NAME') ? SITE_NAME : 'BioLink'; ?></h1>
            <p class="text-white/80 text-sm">@<?php echo htmlspecialchars($user['username'] ?? ''); ?></p>
            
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
            <a href="/dashboard/settings" class="flex items-center px-4 py-3 bg-white/20 rounded-lg shadow-inner transition">
                <i class="fas fa-cog w-5"></i><span class="ml-3 font-semibold">Pengaturan</span>
            </a>
            <?php if (function_exists('isOwner') && isOwner()): ?>
            <a href="/dashboard/announcements" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition">
                <i class="fas fa-bullhorn w-5"></i><span class="ml-3">Pengumuman</span>
            </a>
            <?php endif; ?>
            <a href="/<?php echo htmlspecialchars($user['username'] ?? ''); ?>" target="_blank" class="flex items-center px-4 py-3 hover:bg-white/10 rounded-lg transition mt-8 border border-white/20">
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
            <h1 class="text-lg font-bold text-gray-800">Pengaturan</h1>
            <button onclick="toggleSidebar()" class="p-2 text-gray-600 rounded hover:bg-gray-100 focus:outline-none">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </div>

        <div class="p-4 md:p-8">
            <div class="max-w-4xl mx-auto">
                <div class="mb-8">
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mb-2">Pengaturan Akun</h1>
                    <p class="text-gray-600">Kelola informasi profil, preferensi, dan keamanan akun Anda.</p>
                </div>

                <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($success); ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error); ?>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <div class="space-y-8">
                        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                            <h3 class="font-bold text-gray-800 mb-4">Foto Profil</h3>
                            <div class="text-center">
                                <?php if (!empty($user['avatar'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" class="w-32 h-32 rounded-full mx-auto border-4 border-indigo-100 object-cover mb-4">
                                <?php else: ?>
                                    <div class="w-32 h-32 rounded-full mx-auto bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white text-4xl font-bold mb-4">
                                        <?php echo strtoupper(substr($user['username'] ?? 'U', 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="action" value="upload_avatar">
                                    <input type="file" name="avatar" accept="image/*" class="block w-full text-sm text-gray-500 mb-3 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"/>
                                    <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-lg hover:bg-indigo-700 transition text-sm">Upload Foto</button>
                                </form>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                            <h3 class="font-bold text-gray-800 mb-4">Ganti Password</h3>
                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="action" value="change_password">
                                <input type="password" name="current_password" required placeholder="Password Lama" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                <input type="password" name="new_password" required minlength="6" placeholder="Password Baru" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                <input type="password" name="confirm_password" required minlength="6" placeholder="Konfirmasi Baru" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                <button type="submit" class="w-full bg-gray-800 text-white py-2 rounded-lg hover:bg-gray-900 transition text-sm">Simpan Password</button>
                            </form>
                        </div>
                    </div>

                    <div class="lg:col-span-2 space-y-8">
                        
                        <div class="bg-white rounded-xl shadow-sm p-6 md:p-8 border border-gray-100">
                            <h3 class="font-bold text-gray-800 text-xl mb-6 pb-4 border-b">Informasi Dasar</h3>
                            <form method="POST" class="space-y-6">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="action" value="update_profile">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                                        <input type="text" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" disabled class="w-full bg-gray-100 border border-gray-300 rounded-lg px-4 py-2 text-gray-500 cursor-not-allowed">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Bio Singkat</label>
                                    <textarea name="bio" rows="3" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Teks</label>
                                    <input type="text" name="status_text" value="<?php echo htmlspecialchars($user['status_text'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none" placeholder="Contoh: Open for work!">
                                </div>
                                <div class="border-t pt-6 mt-6">
                                    <h4 class="font-bold text-gray-800 mb-4">Widget</h4>
                                    <div class="space-y-3">
                                        <label class="flex items-center space-x-3 cursor-pointer">
                                            <input type="checkbox" name="show_stats" value="1" <?php echo ($user['show_stats'] ?? 0) ? 'checked' : ''; ?> class="w-5 h-5 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500">
                                            <span class="text-gray-700">Tampilkan Statistik di Profil</span>
                                        </label>
                                        <label class="flex items-center space-x-3 cursor-pointer">
                                            <input type="checkbox" name="show_quotes" value="1" <?php echo ($user['show_quotes'] ?? 0) ? 'checked' : ''; ?> class="w-5 h-5 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500">
                                            <span class="text-gray-700">Tampilkan Quotes Random</span>
                                        </label>
                                        <div class="pt-2">
                                            <label class="flex items-center space-x-3 cursor-pointer mb-2">
                                                <input type="checkbox" name="spotify_widget" id="spotifyCheck" value="1" <?php echo ($user['spotify_widget'] ?? 0) ? 'checked' : ''; ?> class="w-5 h-5 text-green-600 rounded border-gray-300 focus:ring-green-500" onchange="toggleSpotify()">
                                                <span class="text-gray-700 font-medium"><i class="fab fa-spotify text-green-500 mr-1"></i> Widget Spotify</span>
                                            </label>
                                            <div id="spotifyInput" class="<?php echo ($user['spotify_widget'] ?? 0) ? '' : 'hidden'; ?> ml-8 transition-all duration-300">
                                                <input type="text" name="spotify_uri" value="<?php echo htmlspecialchars($user['spotify_uri'] ?? ''); ?>" placeholder="Spotify URI / Link" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="pt-6">
                                    <button type="submit" class="w-full md:w-auto bg-indigo-600 text-white px-8 py-3 rounded-lg hover:bg-indigo-700 transition font-semibold shadow-lg">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>

                        <div class="bg-red-50 rounded-xl shadow-sm p-6 md:p-8 border border-red-200">
                            <div class="flex items-center mb-4">
                                <div class="bg-red-100 p-3 rounded-full mr-4">
                                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-red-800 text-xl">Area Berbahaya</h3>
                                    <p class="text-red-600 text-sm">Tindakan di bawah ini tidak dapat dibatalkan.</p>
                                </div>
                            </div>
                            
                            <p class="text-gray-600 mb-6 text-sm md:text-base">Menghapus akun akan menghilangkan semua data secara permanen, termasuk:</p>
                            <ul class="list-disc list-inside text-gray-600 mb-6 text-sm ml-2 space-y-1">
                                <li>Profil Publik & Bio Link</li>
                                <li>Semua Link yang telah dibuat</li>
                                <li>Statistik Pengunjung (Page Views & Clicks)</li>
                                <li>Data Pengumuman & Skor Game</li>
                            </ul>

                            <button onclick="confirmDelete()" class="w-full md:w-auto bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition font-bold shadow-lg hover:shadow-red-500/30">
                                Hapus Akun Saya Permanen
                            </button>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <form id="deleteAccountForm" method="POST" class="hidden">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        <input type="hidden" name="action" value="delete_account">
        <input type="hidden" name="password_confirmation" id="deletePasswordInput">
    </form>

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

        // Toggle Spotify Input
        function toggleSpotify() {
            const checkbox = document.getElementById('spotifyCheck');
            const inputDiv = document.getElementById('spotifyInput');
            if (checkbox.checked) {
                inputDiv.classList.remove('hidden');
            } else {
                inputDiv.classList.add('hidden');
            }
        }

        // SweetAlert Delete Confirmation
        function confirmDelete() {
            Swal.fire({
                title: 'Apakah Anda Yakin?',
                text: "Akun yang dihapus tidak bisa dikembalikan! Semua data akan hilang selamanya.",
                icon: 'warning',
                input: 'password',
                inputPlaceholder: 'Masukkan password Anda untuk konfirmasi',
                inputAttributes: {
                    autocapitalize: 'off',
                    autocorrect: 'off'
                },
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Hapus Akun',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                preConfirm: (password) => {
                    if (!password) {
                        Swal.showValidationMessage('Password wajib diisi untuk keamanan!')
                    }
                    return password;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('deletePasswordInput').value = result.value;
                    document.getElementById('deleteAccountForm').submit();
                }
            })
        }
    </script>
</body>
</html>