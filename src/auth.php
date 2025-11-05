<?php
// src/auth.php
require_once 'config.php';
require_once 'db.php';

class Auth {
    public static function login($username, $password) {
        $db = new Database();
        $pdo = $db->getConnection();
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user['username'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['logged_in'] = true;
            return true;
        }
        return false;
    }
    
    public static function register($username, $password, $email = '', $fullname = '') {
        $db = new Database();
        $pdo = $db->getConnection();
        
        // Cek apakah username sudah ada
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username sudah digunakan'];
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (username, password, email, fullname, created_at) 
                VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$username, $hashedPassword, $email, $fullname]);
            
            return ['success' => true, 'message' => 'Registrasi berhasil! Silakan login.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    public static function logout() {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    
    public static function check() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    public static function requireAuth() {
        if (!self::check()) {
            header('Location: login.php');
            exit;
        }
    }
    
    public static function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }
    
    public static function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
}
?>