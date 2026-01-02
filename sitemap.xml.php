<?php
// sitemap.xml - Dynamic sitemap generator
header('Content-Type: application/xml; charset=utf-8');

require_once 'config/database.php';

try {
    $db = Database::getInstance()->getConnection();

    // Base URL (AMAN untuk InfinityFree)
    $baseUrl = 'https://' . $_SERVER['HTTP_HOST'];

    // Get all users
    $stmt = $db->query("
        SELECT username, updated_at 
        FROM users 
        ORDER BY updated_at DESC
    ");
    $users = $stmt->fetchAll();

    // Start XML
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

    // Homepage
    echo '<url>';
    echo '<loc>' . $baseUrl . '/</loc>';
    echo '<lastmod>' . date('Y-m-d') . '</lastmod>';
    echo '<changefreq>daily</changefreq>';
    echo '<priority>1.0</priority>';
    echo '</url>';

    // Login page
    echo '<url>';
    echo '<loc>' . $baseUrl . '/login</loc>';
    echo '<lastmod>' . date('Y-m-d') . '</lastmod>';
    echo '<changefreq>monthly</changefreq>';
    echo '<priority>0.5</priority>';
    echo '</url>';

    // Register page
    echo '<url>';
    echo '<loc>' . $baseUrl . '/register</loc>';
    echo '<lastmod>' . date('Y-m-d') . '</lastmod>';
    echo '<changefreq>monthly</changefreq>';
    echo '<priority>0.5</priority>';
    echo '</url>';

    // User profiles
    foreach ($users as $user) {
        echo '<url>';
        echo '<loc>' . $baseUrl . '/' . htmlspecialchars($user['username'], ENT_XML1) . '</loc>';
        echo '<lastmod>' . date('Y-m-d', strtotime($user['updated_at'])) . '</lastmod>';
        echo '<changefreq>weekly</changefreq>';
        echo '<priority>0.8</priority>';
        echo '</url>';
    }

    echo '</urlset>';

} catch (Exception $e) {
    // Fallback sitemap
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    echo '<url><loc>https://' . $_SERVER['HTTP_HOST'] . '/</loc></url>';
    echo '</urlset>';
}
?>
