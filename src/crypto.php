<?php
// src/crypto.php
require_once 'config.php';

class Crypto {
    private static function validateKey() {
        if (strlen(ENCRYPTION_KEY) < 16) {
            throw new Exception('Encryption key is too short. Minimum 16 characters required.');
        }
    }
    
    public static function encrypt($data) {
        self::validateKey();
        
        if (empty($data)) {
            return '';
        }
        
        $method = 'aes-256-cbc';
        $iv_length = openssl_cipher_iv_length($method);
        $iv = openssl_random_pseudo_bytes($iv_length);
        
        $encrypted = openssl_encrypt($data, $method, ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);
        
        if ($encrypted === false) {
            throw new Exception('Encryption failed');
        }
        
        return base64_encode($iv . $encrypted);
    }
    
    public static function decrypt($data) {
        self::validateKey();
        
        if (empty($data)) {
            return '';
        }
        
        $data = base64_decode($data);
        $method = 'aes-256-cbc';
        $iv_length = openssl_cipher_iv_length($method);
        
        if (strlen($data) < $iv_length) {
            throw new Exception('Invalid encrypted data');
        }
        
        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);
        
        $decrypted = openssl_decrypt($encrypted, $method, ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);
        
        if ($decrypted === false) {
            throw new Exception('Decryption failed');
        }
        
        return $decrypted;
    }
    
    // Generate new key (untuk maintenance)
    public static function generateKey() {
        return base64_encode(random_bytes(32));
    }
    
    // Change key (migrate data)
    public static function changeKey($oldKey, $newKey, $encryptedData) {
        $decrypted = self::decryptWithKey($encryptedData, $oldKey);
        return self::encryptWithKey($decrypted, $newKey);
    }
    
    private static function encryptWithKey($data, $key) {
        $method = 'aes-256-cbc';
        $iv_length = openssl_cipher_iv_length($method);
        $iv = openssl_random_pseudo_bytes($iv_length);
        
        $encrypted = openssl_encrypt($data, $method, $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }
    
    private static function decryptWithKey($data, $key) {
        $data = base64_decode($data);
        $method = 'aes-256-cbc';
        $iv_length = openssl_cipher_iv_length($method);
        
        $iv = substr($data, 0, $iv_length);
        $encrypted = substr($data, $iv_length);
        
        return openssl_decrypt($encrypted, $method, $key, OPENSSL_RAW_DATA, $iv);
    }
}
?>