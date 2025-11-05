<?php
// public/purchases.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

// Inisialisasi variabel
$purchases = [];
$search = $_GET['search'] ?? '';
$type = $_GET['type'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$message = '';
$message_type = '';

// Handle delete action
if (isset($_GET['delete_id'])) {
    try {
        $delete_id = $_GET['delete_id'];
        
        // Verifikasi bahwa transaksi milik user yang login
        $stmt = $pdo->prepare("SELECT * FROM purchases WHERE id = ? AND user_id = ?");
        $stmt->execute([$delete_id, $currentUserId]);
        $purchase_to_delete = $stmt->fetch();
        
        if ($purchase_to_delete) {
            $stmt = $pdo->prepare("DELETE FROM purchases WHERE id = ? AND user_id = ?");
            $stmt->execute([$delete_id, $currentUserId]);
            
            $message = 'Transaksi berhasil dihapus!';
            $message_type = 'success';
            
            // Redirect untuk menghindari resubmission
            header('Location: purchases.php?message=' . urlencode($message) . '&message_type=' . $message_type);
            exit;
        } else {
            $message = 'Transaksi tidak ditemukan atau tidak memiliki akses!';
            $message_type = 'danger';
        }
    } catch (Exception $e) {
        $message = 'Error menghapus transaksi: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Check for message from redirect
if (isset($_GET['message'])) {
    $message = $_GET['message'];
    $message_type = $_GET['message_type'] ?? 'success';
}

try {
    // Filter dan pencarian
    $where = ["user_id = ?"];
    $params = [$currentUserId];

    if ($search) {
        $where[] = "(item_name LIKE ? OR supplier LIKE ? OR notes LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($type && in_array($type, ['in', 'out'])) {
        $where[] = "transaction_type = ?";
        $params[] = $type;
    }

    if ($date_from) {
        $where[] = "DATE(transaction_date) >= ?";
        $params[] = $date_from;
    }

    if ($date_to) {
        $where[] = "DATE(transaction_date) <= ?";
        $params[] = $date_to;
    }

    // Bangun query dengan benar
    $where_clause = "";
    if (!empty($where)) {
        $where_clause = "WHERE " . implode(" AND ", $where);
    }

    // Query data
    $sql = "
        SELECT * 
        FROM purchases 
        $where_clause 
        ORDER BY transaction_date DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $purchases = $stmt->fetchAll();

} catch (PDOException $e) {
    $error_message = "Error loading data: " . $e->getMessage();
    error_log("Database error in purchases.php: " . $e->getMessage());
}

// Get theme from cookie or default to light
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Transaksi - Ztech Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .action-buttons {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
        }
        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #dc3545 100%);
            border-color: var(--danger);
        }
        .btn-danger:hover {
            background: linear-gradient(135deg, #c82333 0%, #bd2130 100%);
            border-color: #c82333;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }
        .modal-content {
            background: var(--bg-card);
            margin: 15% auto;
            padding: 2rem;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
        }
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }
        .in-stock, .out-stock {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .in-stock {
            background: linear-gradient(135deg, rgba(52, 206, 87, 0.2) 0%, rgba(40, 167, 69, 0.1) 100%);
            color: #34ce57;
            border: 1px solid rgba(52, 206, 87, 0.3);
        }
        .out-stock {
            background: linear-gradient(135deg, rgba(228, 96, 109, 0.2) 0%, rgba(220, 53, 69, 0.1) 100%);
            color: #e4606d;
            border: 1px solid rgba(228, 96, 109, 0.3);
        }
        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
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
            <h1>Data Transaksi</h1>
        </div>

        <!-- Content Body -->
        <div class="content-body">
            <div class="container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <div>
                        <h2>Manajemen Transaksi</h2>
                        <p style="color: var(--text-secondary); margin-top: 0.5rem;">Kelola semua transaksi barang masuk dan keluar</p>
                    </div>
                    <a href="purchase_add.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Tambah Transaksi
                    </a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error_message); ?>
                        <br><small>Database sedang diupdate. Silakan refresh halaman.</small>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;">
                        <i class="fas fa-filter"></i> Filter dan Pencarian
                    </h3>
                    
                    <form method="GET" action="">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto auto; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label for="search" style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-primary);">Cari:</label>
                                <input type="text" id="search" name="search" class="form-control" placeholder="Nama barang, supplier, catatan..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div>
                                <label for="type" style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-primary);">Tipe:</label>
                                <select id="type" name="type" class="form-control">
                                    <option value="">Semua Tipe</option>
                                    <option value="in" <?php echo $type == 'in' ? 'selected' : ''; ?>>Barang Masuk</option>
                                    <option value="out" <?php echo $type == 'out' ? 'selected' : ''; ?>>Barang Keluar</option>
                                </select>
                            </div>
                            <div>
                                <label for="date_from" style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-primary);">Dari Tanggal:</label>
                                <input type="date" id="date_from" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div>
                                <label for="date_to" style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-primary);">Sampai Tanggal:</label>
                                <input type="date" id="date_to" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div style="display: flex; align-items: end; gap: 0.5rem;">
                                <button type="submit" class="btn">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="purchases.php" class="btn btn-warning">
                                    <i class="fas fa-refresh"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3>
                            <i class="fas fa-table"></i> Daftar Transaksi 
                            <span style="font-size: 0.9rem; color: var(--text-secondary); margin-left: 0.5rem;">
                                (<?php echo count($purchases); ?> data)
                            </span>
                        </h3>
                    </div>

                    <?php if (empty($purchases)): ?>
                        <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                            <i class="fas fa-inbox" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                            <h4 style="margin-bottom: 1rem;">Tidak ada data transaksi yang ditemukan</h4>
                            <?php if ($search || $type || $date_from || $date_to): ?>
                                <p>Coba gunakan filter yang lebih longgar atau reset filter</p>
                                <a href="purchases.php" class="btn btn-warning" style="margin-top: 1rem;">
                                    <i class="fas fa-refresh"></i> Reset Filter
                                </a>
                            <?php else: ?>
                                <p>Mulai dengan menambahkan transaksi pertama Anda</p>
                                <a href="purchase_add.php" class="btn btn-success" style="margin-top: 1rem;">
                                    <i class="fas fa-plus"></i> Tambah Transaksi Pertama
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nama Barang</th>
                                        <th>Jumlah</th>
                                        <th>Harga Beli</th>
                                        <th>Harga Jual</th>
                                        <th>Total</th>
                                        <th>Supplier/Pelanggan</th>
                                        <th>Tipe</th>
                                        <th>Catatan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($purchases as $purchase): 
                                        $total_beli = $purchase['quantity'] * $purchase['price'];
                                        $harga_jual = $purchase['harga_jual'] ?? null;
                                        $total_jual = $purchase['transaction_type'] == 'out' && $harga_jual ? 
                                            $purchase['quantity'] * $harga_jual : 0;
                                        $keuntungan = $total_jual - $total_beli;
                                    ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($purchase['transaction_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($purchase['item_name']); ?></td>
                                        <td><?php echo number_format($purchase['quantity'], 0, ',', '.'); ?></td>
                                        <td>
                                            <?php if($purchase['price']): ?>
                                                Rp <?php echo number_format($purchase['price'], 0, ',', '.'); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($purchase['transaction_type'] == 'out' && $harga_jual): ?>
                                                Rp <?php echo number_format($harga_jual, 0, ',', '.'); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($purchase['transaction_type'] == 'in'): ?>
                                                Rp <?php echo number_format($total_beli, 0, ',', '.'); ?>
                                            <?php else: ?>
                                                Rp <?php echo number_format($total_jual, 0, ',', '.'); ?>
                                                <?php if($total_beli > 0): ?>
                                                    <br>
                                                    <small style="color: <?php echo $keuntungan >= 0 ? 'var(--success)' : 'var(--danger)'; ?>;">
                                                        <?php echo $keuntungan >= 0 ? '✓' : '✗'; ?> 
                                                        Rp <?php echo number_format(abs($keuntungan), 0, ',', '.'); ?>
                                                    </small>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($purchase['supplier'] ?? '-'); ?></td>
                                        <td>
                                            <?php if($purchase['transaction_type'] == 'in'): ?>
                                                <span class="in-stock">
                                                    <i class="fas fa-arrow-down"></i> Masuk
                                                </span>
                                            <?php else: ?>
                                                <span class="out-stock">
                                                    <i class="fas fa-arrow-up"></i> Keluar
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($purchase['notes'] ?? '-'); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="purchase_edit.php?id=<?php echo $purchase['id']; ?>" class="btn btn-warning" style="padding: 5px 10px; font-size: 0.875rem;">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <button onclick="confirmDelete(<?php echo $purchase['id']; ?>, '<?php echo htmlspecialchars(addslashes($purchase['item_name'])); ?>')" class="btn btn-danger" style="padding: 5px 10px; font-size: 0.875rem;">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </div>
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

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 1rem; color: var(--danger);">
                <i class="fas fa-exclamation-triangle"></i> Konfirmasi Hapus
            </h3>
            <p id="deleteMessage">Apakah Anda yakin ingin menghapus transaksi ini?</p>
            <div class="modal-actions">
                <button type="button" class="btn" onclick="closeModal()">
                    <i class="fas fa-times"></i> Batal
                </button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Ya, Hapus
                </a>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Set max date for date_to to today
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const dateTo = document.getElementById('date_to');
            if (dateTo && !dateTo.value) {
                dateTo.max = today;
            }
            
            const dateFrom = document.getElementById('date_from');
            if (dateFrom && dateFrom.value && dateTo) {
                dateTo.min = dateFrom.value;
            }
            
            // Update min/max dates when date_from changes
            if (dateFrom) {
                dateFrom.addEventListener('change', function() {
                    if (dateTo) {
                        dateTo.min = this.value;
                    }
                });
            }
        });

        // Delete confirmation modal functions
        function confirmDelete(id, itemName) {
            const modal = document.getElementById('deleteModal');
            const message = document.getElementById('deleteMessage');
            const confirmBtn = document.getElementById('confirmDeleteBtn');
            
            message.textContent = `Apakah Anda yakin ingin menghapus transaksi "${itemName}"? Tindakan ini tidak dapat dibatalkan.`;
            confirmBtn.href = `purchases.php?delete_id=${id}`;
            
            modal.style.display = 'block';
        }

        function closeModal() {
            const modal = document.getElementById('deleteModal');
            modal.style.display = 'none';
        }

        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                closeModal();
            }
        });

        // Auto-hide success message after 5 seconds
        <?php if ($message && $message_type === 'success'): ?>
        setTimeout(function() {
            const alert = document.querySelector('.alert-success');
            if (alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            }
        }, 5000);
        <?php endif; ?>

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