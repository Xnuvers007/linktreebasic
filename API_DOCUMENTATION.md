# 🔌 API Documentation - xnuvers007 Bio Link

## 📋 Overview

Aplikasi ini memiliki beberapa endpoint API internal untuk tracking dan statistik. Semua endpoint menggunakan JSON format.

## 🔐 Authentication

Sebagian besar API endpoint tidak memerlukan authentication karena hanya untuk tracking public data. Untuk endpoint yang memerlukan auth, gunakan session-based authentication.

## 📍 Base URL

```
Production: https://yourdomain.com/api/
Development: http://localhost/xnuvers007/api/
```

## 🎯 Endpoints

### 1. Link Click Tracking

Track klik pada link dan redirect ke URL tujuan.

**Endpoint:** `/redirect`  
**Method:** `GET`  
**Auth:** Not required

**Parameters:**
```
id (required): Link ID (integer)
```

**Example Request:**
```
GET /redirect?id=123
```

**Response:**
- Jika link valid: Redirect 302 ke URL tujuan
- Jika link invalid/expired: HTML page dengan error message
- Jika link private: HTML form untuk PIN verification

**Process:**
1. Validate link ID
2. Check if link is active
3. Check if link is expired
4. Check if link requires PIN
5. Log click to database
6. Increment click counter
7. Redirect to target URL

---

### 2. Page View Tracking

Track page view pada profil publik user.

**File:** `api/page_view.php` (jika digunakan via AJAX)

**Endpoint:** `/api/page_view`  
**Method:** `POST`  
**Auth:** Not required

**Request Body:**
```json
{
  "username": "johndoe"
}
```

**Response:**
```json
{
  "success": true,
  "views_today": 42,
  "views_total": 1234
}
```

**Example cURL:**
```bash
curl -X POST https://yourdomain.com/api/page_view \
  -H "Content-Type: application/json" \
  -d '{"username":"johndoe"}'
```

---

### 3. Link Statistics

Get detailed statistics for a specific link.

**File:** `api/link_stats.php` (create this)

**Endpoint:** `/api/link_stats`  
**Method:** `GET`  
**Auth:** Required (must be link owner)

**Parameters:**
```
link_id (required): Link ID
period (optional): today|week|month|all (default: all)
```

**Example Request:**
```
GET /api/link_stats?link_id=123&period=week
```

**Response:**
```json
{
  "success": true,
  "data": {
    "link_id": 123,
    "title": "My Instagram",
    "total_clicks": 456,
    "period_clicks": 89,
    "clicks_by_day": [
      {"date": "2026-01-01", "clicks": 12},
      {"date": "2026-01-02", "clicks": 15}
    ],
    "top_referrers": [
      {"referrer": "twitter.com", "clicks": 45},
      {"referrer": "facebook.com", "clicks": 30}
    ],
    "devices": {
      "mobile": 320,
      "desktop": 120,
      "tablet": 16
    }
  }
}
```

---

### 4. User Profile Data

Get public profile data for a user.

**File:** `api/profile.php` (create this)

**Endpoint:** `/api/profile`  
**Method:** `GET`  
**Auth:** Not required

**Parameters:**
```
username (required): Username
```

**Example Request:**
```
GET /api/profile?username=johndoe
```

**Response:**
```json
{
  "success": true,
  "data": {
    "username": "johndoe",
    "full_name": "John Doe",
    "bio": "Software Developer",
    "avatar": "/uploads/avatar_123.jpg",
    "theme_color": "#6366f1",
    "total_links": 8,
    "total_views": 1234,
    "is_online": true,
    "last_active": "2026-01-02 14:30:00"
  }
}
```

---

### 5. Announcements

Get active announcements.

**File:** `api/announcements.php` (create this)

**Endpoint:** `/api/announcements`  
**Method:** `GET`  
**Auth:** Not required

**Example Request:**
```
GET /api/announcements
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "title": "Welcome!",
      "message": "Welcome to our bio link platform",
      "type": "info",
      "created_at": "2026-01-01 10:00:00"
    }
  ]
}
```

---

## 📊 Database Tables Reference

### links table
```sql
- id (INT, PK)
- user_id (INT, FK)
- title (VARCHAR)
- url (TEXT)
- description (VARCHAR)
- icon (VARCHAR) -- Font Awesome class
- is_pinned (BOOLEAN)
- is_private (BOOLEAN)
- pin_code (VARCHAR) -- 6 digits
- expires_at (DATETIME)
- click_count (INT)
- display_order (INT)
- is_active (BOOLEAN)
```

### link_clicks table
```sql
- id (INT, PK)
- link_id (INT, FK)
- ip_address (VARCHAR)
- user_agent (TEXT)
- referer (TEXT)
- clicked_at (TIMESTAMP)
```

### page_views table
```sql
- id (INT, PK)
- user_id (INT, FK)
- ip_address (VARCHAR)
- user_agent (TEXT)
- referer (TEXT)
- viewed_at (TIMESTAMP)
```

---

## 🔒 Security Notes

### Rate Limiting

Implement rate limiting untuk prevent abuse:

```php
// Example implementation
function checkRateLimit($ip, $action, $maxAttempts = 100, $timeWindow = 3600) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT COUNT(*) as count 
        FROM rate_limits 
        WHERE ip_address = ? 
        AND action = ? 
        AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ");
    $stmt->execute([$ip, $action, $timeWindow]);
    $result = $stmt->fetch();
    
    if ($result['count'] >= $maxAttempts) {
        return false;
    }
    
    // Log attempt
    $stmt = $db->prepare("INSERT INTO rate_limits (ip_address, action) VALUES (?, ?)");
    $stmt->execute([$ip, $action]);
    
    return true;
}
```

### CORS Headers

Jika API diakses dari domain lain:

```php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');
```

### Input Validation

Selalu validate dan sanitize input:

```php
function validateLinkId($id) {
    if (!is_numeric($id) || $id <= 0) {
        jsonResponse(false, 'Invalid link ID');
    }
    return intval($id);
}

function validateUsername($username) {
    if (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $username)) {
        jsonResponse(false, 'Invalid username');
    }
    return sanitize($username);
}
```

---

## 📈 Analytics Implementation

### Example: Get Click Trends

```php
// api/analytics.php
require_once '../config/database.php';
require_once '../config/config.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized');
}

$userId = $_SESSION['user_id'];
$period = sanitize($_GET['period'] ?? 'week');

$days = [
    'week' => 7,
    'month' => 30,
    'year' => 365
][$period] ?? 7;

$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT 
        DATE(lc.clicked_at) as date,
        COUNT(*) as clicks
    FROM link_clicks lc
    JOIN links l ON lc.link_id = l.id
    WHERE l.user_id = ?
    AND lc.clicked_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
    GROUP BY DATE(lc.clicked_at)
    ORDER BY date ASC
");
$stmt->execute([$userId, $days]);
$data = $stmt->fetchAll();

jsonResponse(true, 'Success', [
    'period' => $period,
    'trends' => $data
]);
```

### Frontend Usage (Chart.js):

```javascript
// Load analytics data
fetch('/api/analytics?period=week')
    .then(res => res.json())
    .then(data => {
        const labels = data.data.trends.map(item => item.date);
        const values = data.data.trends.map(item => item.clicks);
        
        new Chart(document.getElementById('clicksChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Clicks',
                    data: values,
                    borderColor: '#6366f1',
                    tension: 0.4
                }]
            }
        });
    });
```

---

## 🧪 Testing APIs

### Using cURL:

```bash
# Test page view
curl -X POST http://localhost/xnuvers007/api/page_view \
  -H "Content-Type: application/json" \
  -d '{"username":"xnuvers007"}'

# Test link stats (with session cookie)
curl -X GET "http://localhost/xnuvers007/api/link_stats?link_id=1" \
  -H "Cookie: PHPSESSID=abc123..."
```

### Using Postman:

1. Create new request
2. Set method (GET/POST)
3. Enter URL
4. Add headers (Content-Type: application/json)
5. Add body (for POST)
6. Send request

### Using JavaScript (Browser):

```javascript
// Async/Await
async function trackPageView(username) {
    try {
        const response = await fetch('/api/page_view', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ username })
        });
        const data = await response.json();
        console.log(data);
    } catch (error) {
        console.error('Error:', error);
    }
}

// Promise
fetch('/api/profile?username=johndoe')
    .then(response => response.json())
    .then(data => console.log(data))
    .catch(error => console.error('Error:', error));
```

---

## 📝 Error Handling

Semua endpoint menggunakan format error yang konsisten:

```json
{
  "success": false,
  "message": "Error message here",
  "error_code": "ERROR_CODE" // optional
}
```

### Common Error Codes:

- `INVALID_INPUT`: Input validation failed
- `NOT_FOUND`: Resource tidak ditemukan
- `UNAUTHORIZED`: Authentication required
- `FORBIDDEN`: Tidak punya akses
- `RATE_LIMITED`: Terlalu banyak request
- `SERVER_ERROR`: Internal server error

---

## 🚀 Future API Endpoints

Rencana endpoint yang bisa ditambahkan:

1. **Export Data**
   - `GET /api/export/links` - Export links to CSV/JSON
   - `GET /api/export/analytics` - Export analytics data

2. **Bulk Operations**
   - `POST /api/links/bulk` - Create multiple links
   - `PUT /api/links/bulk` - Update multiple links
   - `DELETE /api/links/bulk` - Delete multiple links

3. **Social Integration**
   - `GET /api/social/instagram` - Get Instagram data
   - `GET /api/social/twitter` - Get Twitter data

4. **QR Code**
   - `GET /api/qr?url=...` - Generate QR code

5. **Short URL**
   - `POST /api/shorten` - Create short URL
   - `GET /s/:code` - Redirect short URL

---

## 📚 Additional Resources

- [PHP PDO Documentation](https://www.php.net/manual/en/book.pdo.php)
- [RESTful API Best Practices](https://restfulapi.net/)
- [HTTP Status Codes](https://httpstatuses.com/)
- [JSON API Specification](https://jsonapi.org/)

---

**Last Updated:** January 2026  
**Version:** 1.0.0  
**Maintainer:** xnuvers007