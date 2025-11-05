<?php
// public/reports.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

// Get theme from cookie or default to light
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';

try {
    // Hitung statistik laporan
    $total_pembelian = $pdo->query("SELECT SUM(quantity * price) FROM purchases WHERE user_id = " . $currentUserId . " AND transaction_type = 'in'")->fetchColumn();
    $total_penjualan = $pdo->query("SELECT SUM(quantity * harga_jual) FROM purchases WHERE user_id = " . $currentUserId . " AND transaction_type = 'out'")->fetchColumn();
    
    $total_pembelian = $total_pembelian ?: 0;
    $total_penjualan = $total_penjualan ?: 0;
    $total_keuntungan = $total_penjualan - $total_pembelian;

    // Data untuk chart (last 7 days)
    $seven_days_ago = date('Y-m-d', strtotime('-7 days'));
    $stmt = $pdo->prepare("
        SELECT 
            DATE(transaction_date) as date,
            SUM(CASE WHEN transaction_type = 'in' THEN quantity * price ELSE 0 END) as pembelian,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * harga_jual ELSE 0 END) as penjualan
        FROM purchases 
        WHERE user_id = ? AND transaction_date >= ?
        GROUP BY DATE(transaction_date)
        ORDER BY date
    ");
    $stmt->execute([$currentUserId, $seven_days_ago]);
    $chart_data = $stmt->fetchAll();

} catch (PDOException $e) {
    $error_message = "Error loading report data: " . $e->getMessage();
    $total_pembelian = 0;
    $total_penjualan = 0;
    $total_keuntungan = 0;
    $chart_data = [];
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Ztech Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, var(--bg-card) 0%, var(--bg-secondary) 100%);
            padding: 2rem 1.5rem;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s ease;
        }

        .stat-card:hover::before {
            left: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 12px 30px rgba(0,0,0,0.25);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .chart-container {
            background: var(--bg-card);
            border-radius: 12px;
            padding: 2rem;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .stats {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .chart-container {
                padding: 1rem;
            }
        }
    </style>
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
            <h1>Laporan Keuangan</h1>
        </div>

        <!-- Content Body -->
        <div class="content-body">
            <div class="container">
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <div style="margin-bottom: 2rem;">
                    <h2>Analisis Keuangan</h2>
                    <p style="color: var(--text-secondary); margin-top: 0.5rem;">Ringkasan performa keuangan bisnis Anda</p>
                </div>
                
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-number">Rp <?php echo number_format($total_pembelian, 0, ',', '.'); ?></div>
                        <div class="stat-label">Total Pembelian</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">Rp <?php echo number_format($total_penjualan, 0, ',', '.'); ?></div>
                        <div class="stat-label">Total Penjualan</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: <?php echo $total_keuntungan >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                            Rp <?php echo number_format($total_keuntungan, 0, ',', '.'); ?>
                        </div>
                        <div class="stat-label">Total Keuntungan</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: <?php echo $total_pembelian > 0 ? 'var(--info)' : 'var(--text-secondary)'; ?>">
                            <?php echo $total_pembelian > 0 ? round(($total_keuntungan / $total_pembelian) * 100, 2) : '0'; ?>%
                        </div>
                        <div class="stat-label">Margin Keuntungan</div>
                    </div>
                </div>

                <div class="chart-container">
                    <h3 style="margin-bottom: 1.5rem; color: var(--text-primary);">
                        <i class="fas fa-chart-line"></i> Grafik 7 Hari Terakhir
                    </h3>
                    <canvas id="financialChart" height="300"></canvas>
                </div>

                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;">
                        <i class="fas fa-lightbulb"></i> Insight Keuangan
                    </h3>
                    <div style="display: grid; gap: 1rem;">
                        <div style="padding: 1rem; background: var(--bg-secondary); border-radius: 8px; border-left: 4px solid var(--info);">
                            <strong>Total Transaksi:</strong> 
                            <?php 
                                $total_transactions = $pdo->query("SELECT COUNT(*) FROM purchases WHERE user_id = " . $currentUserId)->fetchColumn();
                                echo number_format($total_transactions, 0, ',', '.');
                            ?> transaksi
                        </div>
                        <div style="padding: 1rem; background: var(--bg-secondary); border-radius: 8px; border-left: 4px solid var(--success);">
                            <strong>Rata-rata Keuntungan per Transaksi:</strong> 
                            Rp <?php echo $total_transactions > 0 ? number_format($total_keuntungan / $total_transactions, 0, ',', '.') : '0'; ?>
                        </div>
                        <div style="padding: 1rem; background: var(--bg-secondary); border-radius: 8px; border-left: 4px solid var(--warning);">
                            <strong>Status:</strong> 
                            <span style="color: <?php echo $total_keuntungan >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                                <?php echo $total_keuntungan >= 0 ? 'Profit' : 'Rugi'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Financial Chart
        const ctx = document.getElementById('financialChart').getContext('2d');
        
        // Prepare chart data
        const dates = <?php echo json_encode(array_column($chart_data, 'date')); ?>;
        const pembelian = <?php echo json_encode(array_column($chart_data, 'pembelian')); ?>;
        const penjualan = <?php echo json_encode(array_column($chart_data, 'penjualan')); ?>;

        const financialChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Pembelian',
                        data: pembelian,
                        borderColor: '#e4606d',
                        backgroundColor: 'rgba(228, 96, 109, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Penjualan',
                        data: penjualan,
                        borderColor: '#34ce57',
                        backgroundColor: 'rgba(52, 206, 87, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary')
                        }
                    },
                    title: {
                        display: true,
                        text: 'Trend Pembelian vs Penjualan',
                        color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary')
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: getComputedStyle(document.documentElement).getPropertyValue('--text-secondary')
                        },
                        grid: {
                            color: getComputedStyle(document.documentElement).getPropertyValue('--border-color')
                        }
                    },
                    y: {
                        ticks: {
                            color: getComputedStyle(document.documentElement).getPropertyValue('--text-secondary'),
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        },
                        grid: {
                            color: getComputedStyle(document.documentElement).getPropertyValue('--border-color')
                        }
                    }
                }
            }
        });

        // Listen for theme changes from index page
        window.addEventListener('themeChanged', function(event) {
            document.documentElement.setAttribute('data-theme', event.detail.theme);
            localStorage.setItem('theme', event.detail.theme);
            
            // Set cookie for persistence
            const date = new Date();
            date.setTime(date.getTime() + (365 * 24 * 60 * 60 * 1000));
            document.cookie = `theme=${event.detail.theme}; expires=${date.toUTCString()}; path=/`;
            
            // Update chart colors
            financialChart.update();
        });

        // Apply stored theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            const storedTheme = localStorage.getItem('theme') || 
                               (document.cookie.match(/theme=([^;]+)/) ? document.cookie.match(/theme=([^;]+)/)[1] : 'light');
            document.documentElement.setAttribute('data-theme', storedTheme);
        });
    </script>
</body>
</html>