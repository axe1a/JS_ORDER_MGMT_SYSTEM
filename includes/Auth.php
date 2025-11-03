<?php
session_start();
require_once __DIR__ . '/Database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function login($username, $password) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND is_suspended = 0");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Update last login
            $updateStmt = $conn->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE user_id = ?");
            $updateStmt->execute([$user['user_id']]);
            
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            return true;
        }
        return false;
    }
    
    /**
     * Register a new user. Only callable by a superadmin.
     * To satisfy the users table constraints this will fill in a sensible
     * default for full_name and email if they are not provided.
     */
    public function register($username, $password, $role = 'admin', $full_name = null, $email = null) {
        if (!$this->isSuperAdmin()) {
            return false;
        }

        $conn = $this->db->getConnection();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Provide defaults to satisfy NOT NULL / UNIQUE constraints in the schema
        $full_name = $full_name ?? $username;
        $email = $email ?? ($username . '@local');

        try {
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, full_name, email) VALUES (?, ?, ?, ?, ?)");
            return $stmt->execute([$username, $hashedPassword, $role, $full_name, $email]);
        } catch (PDOException $e) {
            // Log error in future, but return false for now
            return false;
        }
    }
    
    public function suspendUser($userId) {
        if (!$this->isSuperAdmin()) {
            return false;
        }
        
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("UPDATE users SET is_suspended = 1 WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }
    
    public function unsuspendUser($userId) {
        if (!$this->isSuperAdmin()) {
            return false;
        }
        
        $conn = $this->db->getConnection();
        $stmt = $conn->prepare("UPDATE users SET is_suspended = 0 WHERE user_id = ?");
        return $stmt->execute([$userId]);
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isSuperAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'superadmin';
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
}