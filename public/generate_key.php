<?php
// public/generate_key.php - HAPUS FILE INI SETELAH DIGUNAKAN!
require_once '../src/config.php';

header('Content-Type: text/plain');

echo "Current Encryption Key: " . ENCRYPTION_KEY . "\n\n";

// Generate new key
$newKey = base64_encode(random_bytes(32));
echo "New Generated Key: " . $newKey . "\n\n";

// Save to file
$keyFile = __DIR__ . '/../data/encryption_key.txt';
if (file_put_contents($keyFile, $newKey)) {
    echo "Key saved successfully to: " . $keyFile . "\n";
} else {
    echo "Failed to save key file.\n";
}

echo "\n=== IMPORTANT ===\n";
echo "1. HAPUS file ini setelah digunakan!\n";
echo "2. Backup database jika sudah ada data encrypted\n";
echo "3. Restart aplikasi\n";
?>