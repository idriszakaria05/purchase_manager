<?php
// public/index.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

try {
    // Hitung statistik dengan user_id
    $total_items = $pdo->query("SELECT COUNT(*) FROM purchases WHERE user_id = " . $currentUserId)->fetchColumn();
    $total_in = $pdo->query("SELECT SUM(quantity) FROM purchases WHERE user_id = " . $currentUserId . " AND transaction_type = 'in'")->fetchColumn();
    $total_out = $pdo->query("SELECT SUM(quantity) FROM purchases WHERE user_id = " . $currentUserId . " AND transaction_type = 'out'")->fetchColumn();
    
    $total_in = $total_in ?: 0;
    $total_out = $total_out ?: 0;
    $current_stock = $total_in - $total_out;

    // Hitung total nilai
    $total_nilai_beli = $pdo->query("SELECT SUM(quantity * price) FROM purchases WHERE user_id = " . $currentUserId . " AND transaction_type = 'in'")->fetchColumn();
    $total_nilai_jual = $pdo->query("SELECT SUM(quantity * harga_jual) FROM purchases WHERE user_id = " . $currentUserId . " AND transaction_type = 'out'")->fetchColumn();
    
    $total_nilai_beli = $total_nilai_beli ?: 0;
    $total_nilai_jual = $total_nilai_jual ?: 0;
    $total_keuntungan = $total_nilai_jual - $total_nilai_beli;

    // Transaksi terbaru
    $stmt = $pdo->prepare("
        SELECT * FROM purchases 
        WHERE user_id = ?
        ORDER BY transaction_date DESC 
        LIMIT 5
    ");
    $stmt->execute([$currentUserId]);
    $recent_transactions = $stmt->fetchAll();
    
} catch (PDOException $e) {
    // Jika ada error, set nilai default
    $total_items = 0;
    $total_in = 0;
    $total_out = 0;
    $current_stock = 0;
    $total_nilai_beli = 0;
    $total_nilai_jual = 0;
    $total_keuntungan = 0;
    $recent_transactions = [];
    $error_message = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Ztech Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar Navigation -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <i class="fas fa-boxes"></i> Ztech Manager
            </a>
        </div>
        
        <!-- Di bagian sidebar payment.php -->
<div class="sidebar-nav">
    <ul>
        <li>
            <a href="index.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="purchases.php">
                <i class="fas fa-list"></i> Data Transaksi
            </a>
        </li>
        <li>
            <a href="purchase_add.php">
                <i class="fas fa-plus-circle"></i> Tambah Transaksi
            </a>
        </li>
        <li>
            <a href="orders.php">
                <i class="fas fa-clipboard-list"></i> Orderan
            </a>
        </li>
        <li>
            <a href="orders_list.php">
                <i class="fas fa-clipboard-list"></i> List Order
            </a>
        </li>
        <li>
            <a href="payment.php" class="active">
                <i class="fas fa-money-bill-wave"></i> Pembayaran
            </a>
        </li>
        <li>
            <a href="reports.php">
                <i class="fas fa-chart-bar"></i> Laporan Keuangan
            </a>
        </li>
    </ul>
</div>
        <div class="sidebar-footer">
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars(Auth::getCurrentUser()); ?>)
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="content-header">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <h1>Dashboard</h1>
            <div class="theme-indicator" id="themeIndicator">
                <i class="fas fa-moon" style="color: #6c757d; margin-right: 0.5rem;"></i>
                <span style="color: #6c757d; font-size: 0.9rem;">Dark Mode</span>
            </div>
        </div>

        <!-- Content Body -->
        <div class="content-body">
            <div class="container">
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error_message); ?>
                        <br><small>Silakan coba refresh halaman atau <a href="logout.php">login kembali</a>.</small>
                    </div>
                <?php endif; ?>
                
                <div style="margin-bottom: 2rem;">
                    <h2>Selamat Datang, <?php echo htmlspecialchars(Auth::getCurrentUser()); ?>!</h2>
                    <p style="color: var(--text-secondary); margin-top: 0.5rem;">Ringkasan aktivitas dan statistik bisnis Anda</p>
                </div>
                
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($total_items, 0, ',', '.'); ?></div>
                        <div class="stat-label">Total Transaksi</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($total_in, 0, ',', '.'); ?></div>
                        <div class="stat-label">Barang Masuk</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($total_out, 0, ',', '.'); ?></div>
                        <div class="stat-label">Barang Keluar</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($current_stock, 0, ',', '.'); ?></div>
                        <div class="stat-label">Stok Saat Ini</div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
                    <div class="card">
                        <h3 style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                            <i class="fas fa-money-bill-wave" style="color: var(--success);"></i>
                            Ringkasan Keuangan
                        </h3>
                        <div style="display: grid; gap: 1rem;">
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid var(--border-color);">
                                <span>Total Nilai Beli:</span>
                                <strong>Rp <?php echo number_format($total_nilai_beli, 0, ',', '.'); ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid var(--border-color);">
                                <span>Total Nilai Jual:</span>
                                <strong>Rp <?php echo number_format($total_nilai_jual, 0, ',', '.'); ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0;">
                                <span>Keuntungan:</span>
                                <strong style="color: <?php echo $total_keuntungan >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                                    Rp <?php echo number_format($total_keuntungan, 0, ',', '.'); ?>
                                </strong>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h3 style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                            <i class="fas fa-rocket" style="color: var(--info);"></i>
                            Quick Actions
                        </h3>
                        <div style="display: grid; gap: 1rem;">
                            <a href="purchase_add.php?transaction_type=in" class="btn btn-success" style="text-align: center;">
                                <i class="fas fa-arrow-down"></i> Tambah Barang Masuk
                            </a>
                            <a href="purchase_add.php?transaction_type=out" class="btn" style="text-align: center;">
                                <i class="fas fa-arrow-up"></i> Tambah Barang Keluar
                            </a>
                            <a href="reports.php" class="btn" style="text-align: center; background: linear-gradient(135deg, #6f42c1 0%, #5a2d91 100%); border-color: #6f42c1;">
                                <i class="fas fa-chart-bar"></i> Lihat Laporan
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h3 style="display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                            <i class="fas fa-clock"></i>
                            Transaksi Terbaru
                        </h3>
                        <a href="purchases.php" class="btn">
                            <i class="fas fa-list"></i> Lihat Semua
                        </a>
                    </div>
                    
                    <?php if (empty($recent_transactions)): ?>
                        <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                            <p>Belum ada transaksi.</p>
                            <a href="purchase_add.php" class="btn btn-success" style="margin-top: 1rem;">
                                <i class="fas fa-plus"></i> Tambah Transaksi Pertama
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nama Barang</th>
                                        <th>Jumlah</th>
                                        <th>Harga</th>
                                        <th>Tipe</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recent_transactions as $transaction): 
                                        $total = $transaction['quantity'] * $transaction['price'];
                                    ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                                        <td><?php echo number_format($transaction['quantity'], 0, ',', '.'); ?></td>
                                        <td>
                                            <?php if($transaction['price']): ?>
                                                Rp <?php echo number_format($transaction['price'], 0, ',', '.'); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($transaction['transaction_type'] == 'in'): ?>
                                                <span class="in-stock">
                                                    <i class="fas fa-arrow-down"></i> Masuk
                                                </span>
                                            <?php else: ?>
                                                <span class="out-stock">
                                                    <i class="fas fa-arrow-up"></i> Keluar
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($transaction['transaction_type'] == 'in'): ?>
                                                Rp <?php echo number_format($total, 0, ',', '.'); ?>
                                            <?php else: ?>
                                                <?php 
                                                    $harga_jual = $transaction['harga_jual'] ?? 0;
                                                    $total_jual = $transaction['quantity'] * $harga_jual;
                                                ?>
                                                Rp <?php echo number_format($total_jual, 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Theme Toggle Button (Only in Index) -->
    <button class="theme-toggle" id="themeToggle" title="Switch to Dark Mode">
        🌙
    </button>

    <script>
        // Enhanced Theme Management
        class GlobalThemeManager {
            constructor() {
                this.theme = this.getStoredTheme();
                this.init();
            }

            getStoredTheme() {
                // Check cookie first, then localStorage
                const cookieTheme = this.getCookie('theme');
                if (cookieTheme) return cookieTheme;
                
                return localStorage.getItem('theme') || 'light';
            }

            getCookie(name) {
                const value = `; ${document.cookie}`;
                const parts = value.split(`; ${name}=`);
                if (parts.length === 2) return parts.pop().split(';').shift();
            }

            setCookie(name, value, days = 365) {
                const date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                document.cookie = `${name}=${value}; expires=${date.toUTCString()}; path=/`;
            }

            init() {
                this.applyTheme(this.theme);
                this.setupToggleButton();
                this.updateThemeIndicator();
            }

            applyTheme(theme) {
                document.documentElement.setAttribute('data-theme', theme);
                
                // Store in both localStorage and cookie for cross-page consistency
                localStorage.setItem('theme', theme);
                this.setCookie('theme', theme);
                
                this.updateToggleButton();
                this.updateThemeIndicator();
                
                // Dispatch event for other pages to listen to
                window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme } }));
            }

            toggleTheme() {
                this.theme = this.theme === 'light' ? 'dark' : 'light';
                this.applyTheme(this.theme);
                
                // Add animation effect
                this.animateThemeTransition();
            }

            animateThemeTransition() {
                document.documentElement.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
                
                setTimeout(() => {
                    document.documentElement.style.transition = '';
                }, 500);
            }

            setupToggleButton() {
                const toggleBtn = document.getElementById('themeToggle');
                if (toggleBtn) {
                    toggleBtn.addEventListener('click', () => this.toggleTheme());
                    this.updateToggleButton();
                }
            }

            updateToggleButton() {
                const toggleBtn = document.getElementById('themeToggle');
                if (toggleBtn) {
                    const isDark = this.theme === 'dark';
                    toggleBtn.innerHTML = isDark ? '☀️' : '🌙';
                    toggleBtn.setAttribute('title', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
                    
                    // Add pulse animation on toggle
                    toggleBtn.style.animation = 'pulse 0.5s ease';
                    setTimeout(() => {
                        toggleBtn.style.animation = '';
                    }, 500);
                }
            }

            updateThemeIndicator() {
                const indicator = document.getElementById('themeIndicator');
                if (indicator) {
                    const isDark = this.theme === 'dark';
                    const icon = indicator.querySelector('i');
                    const text = indicator.querySelector('span');
                    
                    if (icon) {
                        icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
                        icon.style.color = isDark ? '#ffd351' : '#6c757d';
                    }
                    
                    if (text) {
                        text.textContent = isDark ? 'Light Mode' : 'Dark Mode';
                        text.style.color = isDark ? '#ffd351' : '#6c757d';
                    }
                }
            }
        }

        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Initialize global theme manager
        document.addEventListener('DOMContentLoaded', function() {
            window.globalThemeManager = new GlobalThemeManager();
        });

        // Listen for theme changes from other pages
        window.addEventListener('themeChanged', function(event) {
            if (window.globalThemeManager) {
                window.globalThemeManager.applyTheme(event.detail.theme);
            }
        });
    </script>

    <style>
        /* Pulse Animation */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* Theme Indicator in Header */
        .theme-indicator {
            display: flex;
            align-items: center;
            margin-left: auto;
            margin-right: 2rem;
            padding: 0.5rem 1rem;
            background: var(--bg-secondary);
            border-radius: 20px;
            border: 1px solid var(--border-color);
        }

        .content-header {
            display: flex;
            align-items: center;
        }

        /* Enhanced Dark Mode Elegant Styles */
        [data-theme="dark"] {
            background: linear-gradient(135deg, #0f1419 0%, #1a1f2e 100%);
            min-height: 100vh;
        }

        [data-theme="dark"] .sidebar {
            background: linear-gradient(180deg, #1e2a3a 0%, #0f1419 100%);
            border-right: 1px solid rgba(57, 192, 214, 0.1);
        }

        [data-theme="dark"] .stat-card {
            background: linear-gradient(135deg, rgba(30, 42, 58, 0.8) 0%, rgba(26, 31, 46, 0.6) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(57, 192, 214, 0.2);
        }

        [data-theme="dark"] .card {
            background: linear-gradient(135deg, rgba(30, 42, 58, 0.9) 0%, rgba(26, 31, 46, 0.7) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(57, 192, 214, 0.15);
        }

        @media (max-width: 768px) {
            .theme-indicator {
                display: none;
            }
            
            .content-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</body>
</html>