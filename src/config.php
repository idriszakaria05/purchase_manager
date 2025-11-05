<?php
// src/config.php
session_start();

// Konfigurasi dasar
define('APP_NAME', 'Purchase Management System');
define('DB_PATH', __DIR__ . '/../data/database.sqlite');

function getEncryptionKey() {
    $keyFile = __DIR__ . '/../data/encryption_key.txt';
    
    // Coba baca dari file
    if (file_exists($keyFile)) {
        $key = trim(file_get_contents($keyFile));
        if (!empty($key) && strlen($key) >= 16) {
            return $key;
        }
    }
    
    // Generate new secure key
    $newKey = base64_encode(random_bytes(32));
    
    // Buat folder data
    $dir = dirname($keyFile);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    // Simpan key
    if (file_put_contents($keyFile, $newKey) === false) {
        // Fallback key untuk development
        error_log("Warning: Could not save encryption key file. Using fallback key.");
        return 'dev-fallback-key-2024-change-in-production';
    }
    
    return $newKey;
}

// Set encryption key
define('ENCRYPTION_KEY', getEncryptionKey());

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>