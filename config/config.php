<?php
// config/config.php

// 1. Konfigurasi Dasar
define('SITE_NAME', 'Bio Link App'); // Sesuaikan nama aplikasi
define('OWNER_USERNAME', 'xnuvers007'); // Username admin/owner

// Security & Upload Settings
define('SESSION_LIFETIME', 7200);      // 2 hours
define('MAX_LOGIN_ATTEMPTS', 5);       // Max login attempts
define('LOGIN_TIMEOUT', 900);          // 15 minutes lockout
define('MAX_FILE_SIZE', 5242880);      // 5MB
define('UPLOAD_PATH', __DIR__ . '/../uploads/'); // Folder upload absolute path
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp'
]);

// 2. Start Session (Wajib untuk login)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'domain' => '', // Set domain jika production, misal: .domain.com
        'secure' => isset($_SERVER['HTTPS']), // True jika HTTPS
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// 3. Helper Functions (Fungsi Bantuan)

// Membersihkan input user (Anti-XSS)
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Redirect halaman
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Cek apakah user adalah owner/admin
function isOwner() {
    return isLoggedIn() && isset($_SESSION['username']) && $_SESSION['username'] === OWNER_USERNAME;
}

// Generate CSRF Token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verifikasi CSRF Token
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// JSON Response Helper (untuk API)
function jsonResponse($success, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}
?>