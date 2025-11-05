<?php
// public/init_db.php
require_once '../src/config.php';
require_once '../src/db.php';

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Buat tabel users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            email TEXT,
            fullname TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Buat tabel purchases dengan user_id
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS purchases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            item_name TEXT NOT NULL,
            quantity INTEGER NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            supplier TEXT,
            transaction_type TEXT NOT NULL CHECK(transaction_type IN ('in', 'out')),
            transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users (id)
        )
    ");
    
    // Insert user admin default (password: admin123)
    $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("
        INSERT OR IGNORE INTO users (username, password, email, fullname) VALUES
        ('admin', '$hashedPassword', 'admin@example.com', 'Administrator')
    ");
    
    // Insert sample data purchases dengan user_id
    $adminId = $pdo->query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();
    
    $pdo->exec("
        INSERT OR IGNORE INTO purchases (user_id, item_name, quantity, price, supplier, transaction_type, notes) VALUES
        ($adminId, 'Laptop Dell XPS 13', 5, 15000000, 'PT. Elektro Makmur', 'in', 'Stok awal'),
        ($adminId, 'Mouse Wireless Logitech', 10, 250000, 'PT. Aksesori Komputer', 'in', 'Stok awal'),
        ($adminId, 'Keyboard Mechanical', 8, 800000, 'PT. Aksesori Komputer', 'in', 'Stok awal'),
        ($adminId, 'Monitor 24 inch', 3, 2000000, 'PT. Visual Jaya', 'in', 'Stok awal'),
        ($adminId, 'Laptop Dell XPS 13', 1, 15000000, 'Pelanggan A', 'out', 'Penjualan'),
        ($adminId, 'Mouse Wireless Logitech', 2, 250000, 'Pelanggan B', 'out', 'Penjualan')
    ");
    
    echo "Database initialized successfully!<br>";
    echo "<a href='login.php'>Go to Login Page</a>";
    
} catch(PDOException $e) {
    die("Database initialization failed: " . $e->getMessage());
}
?>