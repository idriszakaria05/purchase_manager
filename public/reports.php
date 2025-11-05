<?php
// public/reports.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

// Default filter: bulan dan tahun saat ini
$selected_month = $_GET['month'] ?? date('m');
$selected_year = $_GET['year'] ?? date('Y');

// Validasi input
$selected_month = intval($selected_month);
$selected_year = intval($selected_year);

if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = date('m');
}
if ($selected_year < 2020 || $selected_year > 2100) {
    $selected_year = date('Y');
}

try {
    // Query untuk summary bulanan
    $stmt = $pdo->prepare("
        SELECT 
            -- Total barang masuk
            SUM(CASE WHEN transaction_type = 'in' THEN quantity ELSE 0 END) as total_barang_masuk,
            SUM(CASE WHEN transaction_type = 'in' THEN quantity * price ELSE 0 END) as total_harga_beli,
            
            -- Total barang keluar
            SUM(CASE WHEN transaction_type = 'out' THEN quantity ELSE 0 END) as total_barang_keluar,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * harga_jual ELSE 0 END) as total_harga_jual,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * price ELSE 0 END) as total_harga_beli_keluar,
            
            -- Keuntungan
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * (harga_jual - price) ELSE 0 END) as total_keuntungan,
            
            -- Rata-rata
            AVG(CASE WHEN transaction_type = 'out' THEN harga_jual - price ELSE NULL END) as rata_rata_keuntungan_per_item
            
        FROM purchases 
        WHERE user_id = ? 
            AND strftime('%m', transaction_date) = ? 
            AND strftime('%Y', transaction_date) = ?
    ");
    
    $month_str = str_pad($selected_month, 2, '0', STR_PAD_LEFT);
    $stmt->execute([$currentUserId, $month_str, $selected_year]);
    $summary = $stmt->fetch();
    
    // Query untuk detail transaksi per item
    $detail_stmt = $pdo->prepare("
        SELECT 
            item_name,
            SUM(CASE WHEN transaction_type = 'in' THEN quantity ELSE 0 END) as stok_masuk,
            SUM(CASE WHEN transaction_type = 'in' THEN quantity * price ELSE 0 END) as total_beli_masuk,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity ELSE 0 END) as stok_keluar,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * harga_jual ELSE 0 END) as total_jual_keluar,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * price ELSE 0 END) as total_beli_keluar,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * (harga_jual - price) ELSE 0 END) as keuntungan_item
        FROM purchases 
        WHERE user_id = ? 
            AND strftime('%m', transaction_date) = ? 
            AND strftime('%Y', transaction_date) = ?
        GROUP BY item_name
        HAVING stok_masuk > 0 OR stok_keluar > 0
        ORDER BY keuntungan_item DESC
    ");
    
    $detail_stmt->execute([$currentUserId, $month_str, $selected_year]);
    $item_details = $detail_stmt->fetchAll();
    
    // Query untuk transaksi harian
    $daily_stmt = $pdo->prepare("
        SELECT 
            DATE(transaction_date) as tanggal,
            COUNT(*) as jumlah_transaksi,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * harga_jual ELSE 0 END) as penjualan_harian,
            SUM(CASE WHEN transaction_type = 'out' THEN quantity * (harga_jual - price) ELSE 0 END) as keuntungan_harian
        FROM purchases 
        WHERE user_id = ? 
            AND strftime('%m', transaction_date) = ? 
            AND strftime('%Y', transaction_date) = ?
            AND transaction_type = 'out'
        GROUP BY DATE(transaction_date)
        ORDER BY tanggal DESC
    ");
    
    $daily_stmt->execute([$currentUserId, $month_str, $selected_year]);
    $daily_sales = $daily_stmt->fetchAll();
    
} catch (PDOException $e) {
    $error_message = "Error loading report data: " . $e->getMessage();
    $summary = [];
    $item_details = [];
    $daily_sales = [];
}

// Format values
$total_barang_masuk = $summary['total_barang_masuk'] ?? 0;
$total_harga_beli = $summary['total_harga_beli'] ?? 0;
$total_barang_keluar = $summary['total_barang_keluar'] ?? 0;
$total_harga_jual = $summary['total_harga_jual'] ?? 0;
$total_harga_beli_keluar = $summary['total_harga_beli_keluar'] ?? 0;
$total_keuntungan = $summary['total_keuntungan'] ?? 0;
$rata_rata_keuntungan = $summary['rata_rata_keuntungan_per_item'] ?? 0;

// Hitung persentase keuntungan
$persentase_keuntungan = $total_harga_beli_keluar > 0 ? 
    ($total_keuntungan / $total_harga_beli_keluar) * 100 : 0;

// Get theme from cookie or default to light
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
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
    <style>
        .financial-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .financial-card {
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
        .financial-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s ease;
        }
        .financial-card:hover::before {
            left: 100%;
        }
        .financial-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 12px 30px rgba(0,0,0,0.25);
        }
        .financial-card.income {
            border-left: 4px solid var(--success);
        }
        .financial-card.profit {
            border-left: 4px solid var(--warning);
        }
        .financial-card.expense {
            border-left: 4px solid var(--danger);
        }
        .financial-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .financial-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
            font-weight: 500;
        }
        .percentage {
            font-size: 0.8rem;
            padding: 0.3rem 0.7rem;
            border-radius: 15px;
            margin-left: 0.5rem;
            font-weight: 600;
        }
        .percentage.positive {
            background: linear-gradient(135deg, rgba(52, 206, 87, 0.2) 0%, rgba(40, 167, 69, 0.1) 100%);
            color: var(--success);
            border: 1px solid rgba(52, 206, 87, 0.3);
        }
        .percentage.negative {
            background: linear-gradient(135deg, rgba(228, 96, 109, 0.2) 0%, rgba(220, 53, 69, 0.1) 100%);
            color: var(--danger);
            border: 1px solid rgba(228, 96, 109, 0.3);
        }
        .tab-container {
            margin-bottom: 2rem;
        }
        .tabs {
            display: flex;
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 1.5rem;
            background: var(--bg-secondary);
            border-radius: 8px 8px 0 0;
            padding: 0.5rem;
        }
        .tab {
            padding: 12px 24px;
            cursor: pointer;
            border: none;
            background: none;
            font-size: 1rem;
            border-radius: 6px;
            color: var(--text-secondary);
            transition: all 0.3s ease;
            font-weight: 500;
        }
        .tab.active {
            background: var(--info);
            color: white;
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.3);
        }
        .tab:hover:not(.active) {
            background: var(--bg-primary);
            color: var(--text-primary);
        }
        .tab-content {
            display: none;
            animation: fadeIn 0.5s ease;
        }
        .tab-content.active {
            display: block;
        }
        .filter-form {
            background: var(--bg-card);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }
        .filter-row {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }
        .month-name {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 0;
            border-bottom: 2px solid var(--border-color);
        }
        .month-name i {
            color: var(--info);
            font-size: 2rem;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 768px) {
            .financial-stats {
                grid-template-columns: 1fr;
            }
            .financial-number {
                font-size: 1.5rem;
            }
            .tabs {
                flex-direction: column;
                gap: 0.5rem;
            }
            .filter-row {
                flex-direction: column;
                align-items: stretch;
            }
            .month-name {
                font-size: 1.4rem;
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
                <div style="margin-bottom: 2rem;">
                    <h2>Analisis Keuangan</h2>
                    <p style="color: var(--text-secondary); margin-top: 0.5rem;">Analisis pemasukan, pengeluaran, dan keuntungan bisnis Anda</p>
                </div>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <!-- Filter Form -->
                <div class="filter-form">
                    <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; color: var(--text-primary);">
                        <i class="fas fa-filter"></i> Filter Laporan
                    </h3>
                    <form method="GET" action="">
                        <div class="filter-row">
                            <div class="form-group">
                                <label for="month" style="color: var(--text-primary);">Bulan</label>
                                <select id="month" name="month" class="form-control">
                                    <?php for($i = 1; $i <= 12; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $selected_month == $i ? 'selected' : ''; ?>>
                                            <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="year" style="color: var(--text-primary);">Tahun</label>
                                <select id="year" name="year" class="form-control">
                                    <?php for($i = date('Y'); $i >= 2020; $i--): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $selected_year == $i ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-chart-line"></i> Tampilkan Laporan
                                </button>
                                <a href="reports.php" class="btn">
                                    <i class="fas fa-sync"></i> Bulan Ini
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Summary Stats -->
                <div class="month-name">
                    <i class="fas fa-calendar-alt"></i> 
                    Laporan Bulan <?php echo date('F Y', mktime(0, 0, 0, $selected_month, 1, $selected_year)); ?>
                </div>

                <div class="financial-stats">
                    <div class="financial-card expense">
                        <div class="financial-number">Rp <?php echo number_format($total_harga_beli, 0, ',', '.'); ?></div>
                        <div class="financial-label">Total Pembelian</div>
                    </div>
                    <div class="financial-card income">
                        <div class="financial-number">Rp <?php echo number_format($total_harga_jual, 0, ',', '.'); ?></div>
                        <div class="financial-label">Total Penjualan</div>
                    </div>
                    <div class="financial-card profit">
                        <div class="financial-number">
                            Rp <?php echo number_format($total_keuntungan, 0, ',', '.'); ?>
                            <span class="percentage <?php echo $persentase_keuntungan >= 0 ? 'positive' : 'negative'; ?>">
                                <?php echo number_format($persentase_keuntungan, 1); ?>%
                            </span>
                        </div>
                        <div class="financial-label">Keuntungan Bersih</div>
                    </div>
                    <div class="financial-card">
                        <div class="financial-number"><?php echo number_format($total_barang_keluar, 0, ',', '.'); ?></div>
                        <div class="financial-label">Barang Terjual</div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="tab-container">
                    <div class="tabs">
                        <button class="tab active" onclick="showTab('summary')">
                            <i class="fas fa-chart-pie"></i> Ringkasan
                        </button>
                        <button class="tab" onclick="showTab('items')">
                            <i class="fas fa-cube"></i> Per Item
                        </button>
                        <button class="tab" onclick="showTab('daily')">
                            <i class="fas fa-calendar-day"></i> Harian
                        </button>
                    </div>

                    <!-- Tab 1: Ringkasan -->
                    <div id="summary-tab" class="tab-content active">
                        <div class="card">
                            <h3 style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem; color: var(--text-primary);">
                                <i class="fas fa-chart-pie"></i> Ringkasan Keuangan
                            </h3>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                                <div>
                                    <h4 style="color: var(--info); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                        <i class="fas fa-arrow-down"></i> Barang Masuk
                                    </h4>
                                    <div style="display: grid; gap: 0.75rem;">
                                        <div style="display: flex; justify-content: space-between; padding: 0.75rem; background: var(--bg-secondary); border-radius: 8px;">
                                            <span style="color: var(--text-secondary);">Total Item:</span>
                                            <strong style="color: var(--text-primary);"><?php echo number_format($total_barang_masuk, 0, ',', '.'); ?></strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.75rem; background: var(--bg-secondary); border-radius: 8px;">
                                            <span style="color: var(--text-secondary);">Total Nilai:</span>
                                            <strong style="color: var(--text-primary);">Rp <?php echo number_format($total_harga_beli, 0, ',', '.'); ?></strong>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <h4 style="color: var(--success); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                        <i class="fas fa-arrow-up"></i> Barang Keluar
                                    </h4>
                                    <div style="display: grid; gap: 0.75rem;">
                                        <div style="display: flex; justify-content: space-between; padding: 0.75rem; background: var(--bg-secondary); border-radius: 8px;">
                                            <span style="color: var(--text-secondary);">Total Item:</span>
                                            <strong style="color: var(--text-primary);"><?php echo number_format($total_barang_keluar, 0, ',', '.'); ?></strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.75rem; background: var(--bg-secondary); border-radius: 8px;">
                                            <span style="color: var(--text-secondary);">Total Penjualan:</span>
                                            <strong style="color: var(--success);">Rp <?php echo number_format($total_harga_jual, 0, ',', '.'); ?></strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.75rem; background: var(--bg-secondary); border-radius: 8px;">
                                            <span style="color: var(--text-secondary);">Nilai Beli:</span>
                                            <strong style="color: var(--text-primary);">Rp <?php echo number_format($total_harga_beli_keluar, 0, ',', '.'); ?></strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.75rem; background: var(--bg-secondary); border-radius: 8px;">
                                            <span style="color: var(--text-secondary);">Keuntungan:</span>
                                            <strong style="color: <?php echo $total_keuntungan >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                                                Rp <?php echo number_format($total_keuntungan, 0, ',', '.'); ?>
                                            </strong>
                                        </div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.75rem; background: var(--bg-secondary); border-radius: 8px;">
                                            <span style="color: var(--text-secondary);">Rata-rata Keuntungan/Item:</span>
                                            <strong style="color: var(--text-primary);">Rp <?php echo number_format($rata_rata_keuntungan, 0, ',', '.'); ?></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Per Item -->
                    <div id="items-tab" class="tab-content">
                        <div class="card">
                            <h3 style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem; color: var(--text-primary);">
                                <i class="fas fa-cube"></i> Performance Per Item
                            </h3>
                            <?php if (empty($item_details)): ?>
                                <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                                    <i class="fas fa-chart-bar" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                                    <h4 style="margin-bottom: 1rem;">Tidak ada data transaksi untuk periode ini</h4>
                                    <p>Data akan muncul setelah Anda melakukan transaksi</p>
                                </div>
                            <?php else: ?>
                                <div style="overflow-x: auto;">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Nama Barang</th>
                                                <th>Stok Masuk</th>
                                                <th>Stok Keluar</th>
                                                <th>Total Beli</th>
                                                <th>Total Jual</th>
                                                <th>Keuntungan</th>
                                                <th>Margin</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($item_details as $item): 
                                                $margin = $item['total_beli_keluar'] > 0 ? 
                                                    ($item['keuntungan_item'] / $item['total_beli_keluar']) * 100 : 0;
                                            ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                                                <td><?php echo number_format($item['stok_masuk'], 0, ',', '.'); ?></td>
                                                <td><?php echo number_format($item['stok_keluar'], 0, ',', '.'); ?></td>
                                                <td>Rp <?php echo number_format($item['total_beli_keluar'], 0, ',', '.'); ?></td>
                                                <td>Rp <?php echo number_format($item['total_jual_keluar'], 0, ',', '.'); ?></td>
                                                <td>
                                                    <strong style="color: <?php echo $item['keuntungan_item'] >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                                                        Rp <?php echo number_format($item['keuntungan_item'], 0, ',', '.'); ?>
                                                    </strong>
                                                </td>
                                                <td>
                                                    <span class="percentage <?php echo $margin >= 0 ? 'positive' : 'negative'; ?>">
                                                        <?php echo number_format($margin, 1); ?>%
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tab 3: Harian -->
                    <div id="daily-tab" class="tab-content">
                        <div class="card">
                            <h3 style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem; color: var(--text-primary);">
                                <i class="fas fa-calendar-day"></i> Penjualan Harian
                            </h3>
                            <?php if (empty($daily_sales)): ?>
                                <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                                    <i class="fas fa-calendar" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                                    <h4 style="margin-bottom: 1rem;">Tidak ada data penjualan untuk periode ini</h4>
                                    <p>Data akan muncul setelah Anda melakukan penjualan</p>
                                </div>
                            <?php else: ?>
                                <div style="overflow-x: auto;">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Jumlah Transaksi</th>
                                                <th>Total Penjualan</th>
                                                <th>Keuntungan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($daily_sales as $daily): ?>
                                            <tr>
                                                <td><strong><?php echo date('d/m/Y', strtotime($daily['tanggal'])); ?></strong></td>
                                                <td><?php echo number_format($daily['jumlah_transaksi'], 0, ',', '.'); ?></td>
                                                <td>
                                                    <strong style="color: var(--success);">
                                                        Rp <?php echo number_format($daily['penjualan_harian'], 0, ',', '.'); ?>
                                                    </strong>
                                                </td>
                                                <td>
                                                    <strong style="color: <?php echo $daily['keuntungan_harian'] >= 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                                                        Rp <?php echo number_format($daily['keuntungan_harian'], 0, ',', '.'); ?>
                                                    </strong>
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
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Show selected tab
            document.querySelector(`.tab:nth-child(${tabName === 'summary' ? 1 : tabName === 'items' ? 2 : 3})`).classList.add('active');
            document.getElementById(`${tabName}-tab`).classList.add('active');
        }

        // Listen for theme changes from index page
        window.addEventListener('themeChanged', function(event) {
            document.documentElement.setAttribute('data-theme', event.detail.theme);
            localStorage.setItem('theme', event.detail.theme);
            
            // Set cookie for persistence
            const date = new Date();
            date.setTime(date.getTime() + (365 * 24 * 60 * 60 * 1000));
            document.cookie = `theme=${event.detail.theme}; expires=${date.toUTCString()}; path=/`;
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