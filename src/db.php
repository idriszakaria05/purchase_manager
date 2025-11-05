<?php
// src/db.php
require_once 'config.php';

class Database {
    private $pdo;
    private $initialized = false;
    
    public function __construct() {
        try {
            $dir = dirname(DB_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            
            $this->pdo = new PDO('sqlite:' . DB_PATH);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Cek dan inisialisasi database jika diperlukan
            $this->initializeDatabase();
        } catch(PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    
    private function initializeDatabase() {
        try {
            // Cek apakah tabel users sudah ada
            $result = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
            if ($result->fetch() === false) {
                $this->createTables();
                $this->insertDefaultData();
                $this->initialized = true;
            } else {
                // Update schema jika diperlukan
                $this->updateSchema();
            }
        } catch (PDOException $e) {
            // Jika error, buat tabel baru
            $this->createTables();
            $this->insertDefaultData();
            $this->initialized = true;
        }
    }
    
    private function createTables() {
        // Buat tabel users
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                email TEXT,
                fullname TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Buat tabel purchases dengan harga_jual
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS purchases (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                item_name TEXT NOT NULL,
                quantity INTEGER NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                harga_jual DECIMAL(10,2), -- Harga jual untuk barang keluar
                supplier TEXT,
                transaction_type TEXT NOT NULL CHECK(transaction_type IN ('in', 'out')),
                transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
                notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users (id)
            )
        ");
        
        // Buat tabel orders untuk berbagai jenis orderan
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                order_type TEXT NOT NULL CHECK(order_type IN ('pcb_assembly', 'prototype', '3d_printing', 'programming')),
                customer_name TEXT NOT NULL,
                customer_phone VARCHAR(20), -- Tambahan untuk WhatsApp
                customer_email TEXT,
                project_name TEXT NOT NULL,
                description TEXT NOT NULL,
                specifications TEXT,
                notes TEXT,
                order_date DATE NOT NULL,
                audit_date DATE,
                total_amount DECIMAL(15,2) DEFAULT 0, -- Tambahan untuk total harga order
                status TEXT DEFAULT 'pending' CHECK(status IN ('pending', 'in_progress', 'completed')),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users (id)
            )
        ");
        
        // Buat tabel payments untuk mencatat pembayaran
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                payment_type TEXT NOT NULL CHECK(payment_type IN ('down_payment', 'installment', 'full')),
                amount DECIMAL(15,2) NOT NULL,
                payment_date DATE NOT NULL,
                payment_method TEXT NOT NULL CHECK(payment_method IN ('cash', 'transfer', 'debit_card', 'credit_card')),
                notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
            )
        ");
        
        // Create indexes for better performance
        $this->pdo->exec("
            CREATE INDEX IF NOT EXISTS idx_orders_user_id ON orders(user_id);
            CREATE INDEX IF NOT EXISTS idx_orders_order_date ON orders(order_date);
            CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status);
            CREATE INDEX IF NOT EXISTS idx_orders_order_type ON orders(order_type);
            CREATE INDEX IF NOT EXISTS idx_payments_order_id ON payments(order_id);
            CREATE INDEX IF NOT EXISTS idx_payments_payment_date ON payments(payment_date);
        ");
    }
    
    private function updateSchema() {
        // Cek apakah kolom harga_jual sudah ada di purchases
        $stmt = $this->pdo->query("PRAGMA table_info(purchases)");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
        
        if (!in_array('harga_jual', $columns)) {
            // Tambahkan kolom harga_jual
            $this->pdo->exec("ALTER TABLE purchases ADD COLUMN harga_jual DECIMAL(10,2)");
            error_log("Database schema updated: added harga_jual column to purchases");
        }
        
        // Cek apakah tabel orders sudah ada
        $result = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='orders'");
        if ($result->fetch() === false) {
            // Buat tabel orders jika belum ada
            $this->createOrdersTable();
            error_log("Database schema updated: created orders table");
        } else {
            // Update struktur tabel orders
            $this->updateOrdersTableSchema();
        }
        
        // Cek apakah tabel payments sudah ada
        $result = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='payments'");
        if ($result->fetch() === false) {
            // Buat tabel payments jika belum ada
            $this->createPaymentsTable();
            error_log("Database schema updated: created payments table");
        } else {
            // Update struktur tabel payments
            $this->updatePaymentsTableSchema();
        }
    }
    
    private function createOrdersTable() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                order_type TEXT NOT NULL CHECK(order_type IN ('pcb_assembly', 'prototype', '3d_printing', 'programming')),
                customer_name TEXT NOT NULL,
                customer_phone VARCHAR(20),
                customer_email TEXT,
                project_name TEXT NOT NULL,
                description TEXT NOT NULL,
                specifications TEXT,
                notes TEXT,
                order_date DATE NOT NULL,
                audit_date DATE,
                total_amount DECIMAL(15,2) DEFAULT 0,
                status TEXT DEFAULT 'pending' CHECK(status IN ('pending', 'in_progress', 'completed')),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users (id)
            )
        ");
        
        $this->pdo->exec("
            CREATE INDEX IF NOT EXISTS idx_orders_user_id ON orders(user_id);
            CREATE INDEX IF NOT EXISTS idx_orders_order_date ON orders(order_date);
            CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status);
            CREATE INDEX IF NOT EXISTS idx_orders_order_type ON orders(order_type);
        ");
    }
    
    private function createPaymentsTable() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                payment_type TEXT NOT NULL CHECK(payment_type IN ('down_payment', 'installment', 'full')),
                amount DECIMAL(15,2) NOT NULL,
                payment_date DATE NOT NULL,
                payment_method TEXT NOT NULL CHECK(payment_method IN ('cash', 'transfer', 'debit_card', 'credit_card')),
                notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
            )
        ");
        
        $this->pdo->exec("
            CREATE INDEX IF NOT EXISTS idx_payments_order_id ON payments(order_id);
            CREATE INDEX IF NOT EXISTS idx_payments_payment_date ON payments(payment_date);
        ");
    }
    
    private function updateOrdersTableSchema() {
        $stmt = $this->pdo->query("PRAGMA table_info(orders)");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnNames = array_column($columns, 'name');
        
        // Daftar kolom yang harus ada di tabel orders
        $requiredColumns = [
            'customer_phone' => "ADD COLUMN customer_phone VARCHAR(20)",
            'customer_email' => "ADD COLUMN customer_email TEXT",
            'total_amount' => "ADD COLUMN total_amount DECIMAL(15,2) DEFAULT 0",
            'specifications' => "ADD COLUMN specifications TEXT",
            'audit_date' => "ADD COLUMN audit_date DATE",
            'updated_at' => "ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP"
        ];
        
        // Tambahkan kolom yang belum ada
        foreach ($requiredColumns as $columnName => $alterCommand) {
            if (!in_array($columnName, $columnNames)) {
                try {
                    $this->pdo->exec("ALTER TABLE orders " . $alterCommand);
                    error_log("Database schema updated: " . $alterCommand);
                } catch (PDOException $e) {
                    error_log("Error updating orders table: " . $e->getMessage());
                }
            }
        }
    }
    
    private function updatePaymentsTableSchema() {
        $stmt = $this->pdo->query("PRAGMA table_info(payments)");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $columnNames = array_column($columns, 'name');
        
        // Daftar kolom yang harus ada di tabel payments
        $requiredColumns = [
            'notes' => "ADD COLUMN notes TEXT",
            'payment_method' => "ALTER COLUMN payment_method TEXT NOT NULL CHECK(payment_method IN ('cash', 'transfer', 'debit_card', 'credit_card'))"
        ];
        
        // Tambahkan kolom yang belum ada
        foreach ($requiredColumns as $columnName => $alterCommand) {
            if (!in_array($columnName, $columnNames)) {
                try {
                    if (strpos($alterCommand, 'ADD COLUMN') !== false) {
                        $this->pdo->exec("ALTER TABLE payments " . $alterCommand);
                        error_log("Database schema updated: " . $alterCommand);
                    }
                } catch (PDOException $e) {
                    error_log("Error updating payments table: " . $e->getMessage());
                }
            }
        }
    }
    
    private function insertDefaultData() {
        // Insert user admin default (password: admin123)
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("
            INSERT OR IGNORE INTO users (username, password, email, fullname) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute(['admin', $hashedPassword, 'admin@example.com', 'Administrator']);
        
        // Insert sample order data untuk testing (optional)
        $this->insertSampleOrders();
    }
    
    private function insertSampleOrders() {
        // Sample data untuk testing - hanya insert jika tabel orders kosong
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM orders");
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            $sampleOrders = [
                [
                    'user_id' => 1,
                    'order_type' => 'pcb_assembly',
                    'customer_name' => 'PT Elektro Maju',
                    'customer_phone' => '6281234567890',
                    'project_name' => 'Smart Home Controller',
                    'description' => 'Perakitan PCB untuk smart home controller dengan WiFi module',
                    'specifications' => 'Dimensi: 100x80mm | Komponen: 45 | Layer: 2 | Soldering: Reflow',
                    'notes' => 'Perhatikan kualitas solder pada komponen SMD',
                    'order_date' => date('Y-m-d', strtotime('-5 days')),
                    'total_amount' => 2500000,
                    'status' => 'completed'
                ],
                [
                    'user_id' => 1,
                    'order_type' => '3d_printing',
                    'customer_name' => 'CV Kreatif Design',
                    'customer_phone' => '6289876543210',
                    'project_name' => 'Prototype Housing Sensor',
                    'description' => 'Printing housing untuk sensor IoT dengan mounting points',
                    'specifications' => 'Berat: 150g | Tipe: PLA | Layer: 0.2mm | Infill: 25%',
                    'notes' => 'Gunakan warna hitam, finish rapi',
                    'order_date' => date('Y-m-d', strtotime('-2 days')),
                    'total_amount' => 750000,
                    'status' => 'in_progress'
                ],
                [
                    'user_id' => 1,
                    'order_type' => 'programming',
                    'customer_name' => 'Universitas Teknologi',
                    'customer_phone' => '6281122334455',
                    'project_name' => 'Sistem Monitoring Tanaman',
                    'description' => 'Pengembangan firmware untuk monitoring kelembaban tanah',
                    'specifications' => 'Bahasa: Arduino | Framework: ESP32 | Mikrokontroler: ESP32',
                    'notes' => 'Dokumentasi kode yang jelas',
                    'order_date' => date('Y-m-d'),
                    'total_amount' => 1500000,
                    'status' => 'pending'
                ]
            ];
            
            $stmt = $this->pdo->prepare("
                INSERT INTO orders (
                    user_id, order_type, customer_name, customer_phone, project_name, 
                    description, specifications, notes, order_date, total_amount, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($sampleOrders as $order) {
                $stmt->execute([
                    $order['user_id'],
                    $order['order_type'],
                    $order['customer_name'],
                    $order['customer_phone'],
                    $order['project_name'],
                    $order['description'],
                    $order['specifications'],
                    $order['notes'],
                    $order['order_date'],
                    $order['total_amount'],
                    $order['status']
                ]);
            }
            
            // Insert sample payments untuk testing
            $this->insertSamplePayments();
            
            error_log("Sample orders and payments data inserted");
        }
    }
    
    private function insertSamplePayments() {
        $samplePayments = [
            [
                'order_id' => 1,
                'payment_type' => 'down_payment',
                'amount' => 1000000,
                'payment_date' => date('Y-m-d', strtotime('-5 days')),
                'payment_method' => 'transfer',
                'notes' => 'DP 40%'
            ],
            [
                'order_id' => 1,
                'payment_type' => 'installment',
                'amount' => 1500000,
                'payment_date' => date('Y-m-d', strtotime('-2 days')),
                'payment_method' => 'cash',
                'notes' => 'Pelunasan'
            ],
            [
                'order_id' => 2,
                'payment_type' => 'down_payment',
                'amount' => 300000,
                'payment_date' => date('Y-m-d', strtotime('-1 day')),
                'payment_method' => 'transfer',
                'notes' => 'DP 40%'
            ]
        ];
        
        $stmt = $this->pdo->prepare("
            INSERT INTO payments (order_id, payment_type, amount, payment_date, payment_method, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($samplePayments as $payment) {
            $stmt->execute([
                $payment['order_id'],
                $payment['payment_type'],
                $payment['amount'],
                $payment['payment_date'],
                $payment['payment_method'],
                $payment['notes']
            ]);
        }
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    public function isInitialized() {
        return $this->initialized;
    }
    
    /**
     * Backup database (utility function)
     */
    public function backup($backupPath = null) {
        if ($backupPath === null) {
            $backupPath = dirname(DB_PATH) . '/backup_' . date('Y-m-d_H-i-s') . '.db';
        }
        
        try {
            copy(DB_PATH, $backupPath);
            return $backupPath;
        } catch (Exception $e) {
            error_log("Backup failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Utility function untuk mengecek kesehatan database
     */
    public function checkDatabaseHealth() {
        $tables = ['users', 'purchases', 'orders', 'payments'];
        $health = [];
        
        foreach ($tables as $table) {
            try {
                $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM " . $table);
                $result = $stmt->fetch();
                $health[$table] = [
                    'exists' => true,
                    'count' => $result['count']
                ];
            } catch (PDOException $e) {
                $health[$table] = [
                    'exists' => false,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $health;
    }
}
?>