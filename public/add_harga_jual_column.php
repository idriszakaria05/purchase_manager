<?php
// public/add_harga_jual_column.php - HAPUS SETELAH DIGUNAKAN!
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();

try {
    // Cek apakah kolom harga_jual sudah ada
    $stmt = $pdo->query("PRAGMA table_info(purchases)");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
    
    if (in_array('harga_jual', $columns)) {
        echo "Kolom harga_jual sudah ada di tabel purchases.<br>";
    } else {
        // Tambahkan kolom harga_jual
        $pdo->exec("ALTER TABLE purchases ADD COLUMN harga_jual DECIMAL(10,2)");
        echo "Kolom harga_jual berhasil ditambahkan.<br>";
    }
    
    // Update data existing: untuk transaksi out, set harga_jual = price (default)
    $stmt = $pdo->prepare("UPDATE purchases SET harga_jual = price WHERE transaction_type = 'out' AND harga_jual IS NULL");
    $affected = $stmt->execute();
    echo "Data existing updated: " . $stmt->rowCount() . " records.<br>";
    
    echo "<br><strong>Update berhasil!</strong><br>";
    echo "<a href='purchases.php'>Kembali ke Data Transaksi</a>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>