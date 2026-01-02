<?php
    
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
    
// index.php - Main routing file
require_once 'config/database.php';
require_once 'config/config.php';

// Helper function untuk meload Auth class jika belum ada
function loadAuth() {
    require_once 'auth/Auth.php';
}

// Simple Router
$request = $_SERVER['REQUEST_URI'];
$basePath = ''; // Sesuaikan jika ada subfolder
$request = str_replace($basePath, '', $request);
$request = strtok($request, '?');

// Routes
switch (true) {
    case $request === '' || $request === '/':
        require 'views/home.php';
        break;
        
    case $request === '/login':
        require 'auth/login.php';
        break;
        
    case $request === '/register':
        require 'auth/register.php';
        break;
        
    case $request === '/logout':
        // PERBAIKAN DISINI: Load file Auth.php sebelum instansiasi
        loadAuth(); 
        $auth = new Auth();
        $auth->logout();
        redirect('/login');
        break;
        
    case $request === '/dashboard':
        if (!isLoggedIn()) redirect('/login');
        require 'dashboard/index.php';
        break;
        
    case strpos($request, '/dashboard/') === 0:
        if (!isLoggedIn()) redirect('/login');
        $page = str_replace('/dashboard/', '', $request);
        // Sanitasi nama file untuk keamanan (mencegah LFI sederhana)
        $page = preg_replace('/[^a-zA-Z0-9_-]/', '', $page);
        
        $file = "dashboard/{$page}.php";
        if (file_exists($file)) {
            require $file;
        } else {
            require 'views/404.php';
        }
        break;
        
    case $request === '/api/link-click':
        require 'api/link_click.php';
        break;
        
    case $request === '/api/page-view':
        require 'api/page_view.php';
        break;
    
    case $request === '/sitemap.xml':
        require 'sitemap.xml.php';
        break;
        
    case strpos($request, '/api/') === 0:
        $apiFile = str_replace('/api/', '', $request);
        $apiFile = preg_replace('/[^a-zA-Z0-9_-]/', '', $apiFile);
        $file = "api/{$apiFile}.php";
        if (file_exists($file)) {
            require $file;
        } else {
            jsonResponse(false, 'API endpoint not found');
        }
        break;
        
    case $request === '/redirect':
        require 'public/redirect.php';
        break;
        
    default:
        // Check if it's a username page
        $username = trim($request, '/');
        // Validasi username hanya boleh huruf, angka, dash, underscore
        if (preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            $_GET['username'] = $username;
            require 'public/profile.php';
        } else {
            require 'views/404.php';
        }
        break;
}
?>