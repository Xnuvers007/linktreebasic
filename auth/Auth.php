<?php
// auth/Auth.php

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function register($username, $email, $password, $fullName = '') {
        // Check if username is owner
        if (strtolower($username) === strtolower(OWNER_USERNAME)) {
            return ['success' => false, 'message' => 'Username ini tidak dapat digunakan'];
        }
        
        // Validate input
        if (strlen($username) < 3 || strlen($username) > 50) {
            return ['success' => false, 'message' => 'Username harus 3-50 karakter'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email tidak valid'];
        }
        
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password minimal 6 karakter'];
        }
        
        // Check if username exists
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username atau email sudah digunakan'];
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        // Insert user
        $stmt = $this->db->prepare("
            INSERT INTO users (username, email, password, full_name) 
            VALUES (?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$username, $email, $hashedPassword, $fullName])) {
            return ['success' => true, 'message' => 'Registrasi berhasil'];
        }
        
        return ['success' => false, 'message' => 'Terjadi kesalahan'];
    }
    
    public function login($usernameOrEmail, $password) {
        // Check rate limit
        if (!$this->checkRateLimit()) {
            return ['success' => false, 'message' => 'Terlalu banyak percobaan login. Coba lagi nanti'];
        }
        
        // Find user
        $stmt = $this->db->prepare("
            SELECT id, username, email, password 
            FROM users 
            WHERE username = ? OR email = ?
        ");
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $this->logLoginAttempt($usernameOrEmail);
            return ['success' => false, 'message' => 'Username/email atau password salah'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password'])) {
            $this->logLoginAttempt($usernameOrEmail);
            return ['success' => false, 'message' => 'Username/email atau password salah'];
        }
        
        // Create session
        $this->createSession($user);
        
        // Update last active
        $stmt = $this->db->prepare("UPDATE users SET is_online = 1, last_active = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        return ['success' => true, 'message' => 'Login berhasil'];
    }
    
    private function checkRateLimit() {
        $ip = $_SERVER['REMOTE_ADDR'];
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as attempts 
            FROM login_attempts 
            WHERE ip_address = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $stmt->execute([$ip]);
        $result = $stmt->fetch();
        
        return $result['attempts'] < MAX_LOGIN_ATTEMPTS;
    }
    
    private function logLoginAttempt($username) {
        $ip = $_SERVER['REMOTE_ADDR'];
        $stmt = $this->db->prepare("INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)");
        $stmt->execute([$ip, $username]);
    }
    
    private function createSession($user) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['logged_in_at'] = time();
        
        // Store session in database
        $sessionId = session_id();
        $ip = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $this->db->prepare("
            INSERT INTO sessions (id, user_id, ip_address, user_agent) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE last_activity = NOW()
        ");
        $stmt->execute([$sessionId, $user['id'], $ip, $userAgent]);
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            // Update online status
            $stmt = $this->db->prepare("UPDATE users SET is_online = 0, last_active = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Delete session from database
            $sessionId = session_id();
            $stmt = $this->db->prepare("DELETE FROM sessions WHERE id = ?");
            $stmt->execute([$sessionId]);
        }
        
        session_unset();
        session_destroy();
    }
    
    public function checkOwnership($userId) {
        return isset($_SESSION['user_id']) && $_SESSION['user_id'] == $userId;
    }
}
?>