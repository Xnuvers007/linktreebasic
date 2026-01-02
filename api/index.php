<?php
// api/index.php
// Simple REST API untuk Bio Link App

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// Response helper
function sendResponse($status, $data = [], $message = '') {
    http_response_code($status);
    echo json_encode([
        'success' => $status < 400,
        'message' => $message,
        'data' => $data
    ], JSON_PRETTY_PRINT);
    exit;
}

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/api/', '', $path);
// $segments = array_filter(explode('/', $path));
$segments = array_values(array_filter(explode('/', $path)));

// Handle OPTIONS request for CORS
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Route: GET /api/user/{username}
    if ($method === 'GET' && isset($segments[0]) && $segments[0] !== 'index.php') {
        $username = sanitize(array_values($segments)[0]);
        
        // Get user profile
        $stmt = $db->prepare("
            SELECT 
                id, username, full_name, bio, avatar, 
                background_type, background_value, theme_color, 
                font_family, status_text, is_online,
                spotify_widget, spotify_uri, show_stats, show_quotes
            FROM users 
            WHERE username = :username
        ");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            sendResponse(404, [], 'User not found');
        }
        
        // Get user links
        $stmt = $db->prepare("
            SELECT 
                id, title, url, description, icon, 
                is_pinned, click_count, display_order
            FROM links 
            WHERE user_id = :user_id 
            AND is_active = 1 
            AND is_private = 0
            AND (expires_at IS NULL OR expires_at > NOW())
            ORDER BY is_pinned DESC, display_order ASC
        ");
        $stmt->execute(['user_id' => $user['id']]);
        $links = $stmt->fetchAll();
        
        // Get stats if enabled
        $stats = null;
        if ($user['show_stats']) {
            $stmt = $db->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM page_views WHERE user_id = :user_id) as total_views,
                    (SELECT SUM(click_count) FROM links WHERE user_id = :user_id) as total_clicks,
                    (SELECT COUNT(*) FROM links WHERE user_id = :user_id AND is_active = 1) as total_links
            ");
            $stmt->execute(['user_id' => $user['id']]);
            $stats = $stmt->fetch();
        }
        
        sendResponse(200, [
            'user' => $user,
            'links' => $links,
            'stats' => $stats
        ], 'Success');
    }
    
    // Route: GET /api/links (All active links)
    if ($method === 'GET' && empty($segments)) {
        $stmt = $db->prepare("
            SELECT 
                l.id, l.title, l.url, l.description, l.icon,
                l.click_count, u.username, u.full_name
            FROM links l
            JOIN users u ON l.user_id = u.id
            WHERE l.is_active = 1 
            AND l.is_private = 0
            AND (l.expires_at IS NULL OR l.expires_at > NOW())
            ORDER BY l.created_at DESC
            LIMIT 50
        ");
        $stmt->execute();
        $links = $stmt->fetchAll();
        
        sendResponse(200, ['links' => $links], 'Success');
    }
    
    // Route: POST /api/click/{link_id} - Track link click
    if ($method === 'POST' && isset($segments[0]) && $segments[0] === 'click' && isset($segments[1])) {
        $link_id = (int)$segments[1];
        
        // Get link
        $stmt = $db->prepare("SELECT id, url FROM links WHERE id = :id AND is_active = 1");
        $stmt->execute(['id' => $link_id]);
        $link = $stmt->fetch();
        
        if (!$link) {
            sendResponse(404, [], 'Link not found');
        }
        
        // Update click count
        $stmt = $db->prepare("UPDATE links SET click_count = click_count + 1 WHERE id = :id");
        $stmt->execute(['id' => $link_id]);
        
        // Log click
        $stmt = $db->prepare("
            INSERT INTO link_clicks (link_id, ip_address, user_agent, referer)
            VALUES (:link_id, :ip, :user_agent, :referer)
        ");
        $stmt->execute([
            'link_id' => $link_id,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'referer' => $_SERVER['HTTP_REFERER'] ?? null
        ]);
        
        sendResponse(200, ['url' => $link['url']], 'Click tracked');
    }
    
    // Route not found
    sendResponse(404, [], 'Endpoint not found');
    
} catch (Exception $e) {
    sendResponse(500, [], 'Server error: ' . $e->getMessage());
}
?>
