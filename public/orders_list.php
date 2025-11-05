<?php
// public/orders_list.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

// Handle delete action
if (isset($_GET['delete_id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$_GET['delete_id'], $currentUserId]);
        
        $_SESSION['message'] = 'Order berhasil dihapus!';
        $_SESSION['message_type'] = 'success';
        
        header('Location: orders_list.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['message'] = 'Error: ' . $e->getMessage();
        $_SESSION['message_type'] = 'danger';
    }
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$_POST['status'], $_POST['order_id'], $currentUserId]);
        
        $_SESSION['message'] = 'Status order berhasil diupdate!';
        $_SESSION['message_type'] = 'success';
        
        header('Location: orders_list.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['message'] = 'Error: ' . $e->getMessage();
        $_SESSION['message_type'] = 'danger';
    }
}

// Get filter parameters
$filter_status = $_GET['status'] ?? '';
$filter_type = $_GET['order_type'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$query = "SELECT * FROM orders WHERE user_id = ?";
$params = [$currentUserId];

if (!empty($filter_status)) {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_type)) {
    $query .= " AND order_type = ?";
    $params[] = $filter_type;
}

if (!empty($search)) {
    $query .= " AND (customer_name LIKE ? OR project_name LIKE ? OR description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " ORDER BY order_date DESC, created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get theme from cookie or default to light
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';

// Check for messages from session
$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Order - Ztech Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .filters {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border-left: 4px solid var(--info);
        }
        .filter-row {
            display: grid;
            grid-template-columns: 1fr 1fr 2fr auto;
            gap: 1rem;
            align-items: end;
        }
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid var(--info);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--info);
            margin-bottom: 0.5rem;
        }
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        .order-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .order-table th,
        .order-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        .order-table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-primary);
        }
        .order-table tr:hover {
            background: var(--bg-secondary);
        }
        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        .status-pending {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.2) 0%, rgba(255, 193, 7, 0.1) 100%);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        .status-in-progress {
            background: linear-gradient(135deg, rgba(23, 162, 184, 0.2) 0%, rgba(23, 162, 184, 0.1) 100%);
            color: #17a2b8;
            border: 1px solid rgba(23, 162, 184, 0.3);
        }
        .status-completed {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.2) 0%, rgba(40, 167, 69, 0.1) 100%);
            color: #28a745;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }
        .type-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            background: var(--bg-secondary);
            color: var(--text-secondary);
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--border-color);
        }
        .order-type-icon {
            width: 24px;
            text-align: center;
            margin-right: 0.5rem;
        }
        @media (max-width: 768px) {
            .filter-row {
                grid-template-columns: 1fr;
            }
            .stats-cards {
                grid-template-columns: 1fr;
            }
            .order-table {
                display: block;
                overflow-x: auto;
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
            <h1>Daftar Order</h1>
        </div>

        <!-- Content Body -->
        <div class="content-body">
            <div class="container">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="stats-cards">
                    <?php
                    // Get statistics
                    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                    $total_stmt->execute([$currentUserId]);
                    $total_orders = $total_stmt->fetchColumn();

                    $pending_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'pending'");
                    $pending_stmt->execute([$currentUserId]);
                    $pending_orders = $pending_stmt->fetchColumn();

                    $progress_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'in_progress'");
                    $progress_stmt->execute([$currentUserId]);
                    $progress_orders = $progress_stmt->fetchColumn();

                    $completed_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'completed'");
                    $completed_stmt->execute([$currentUserId]);
                    $completed_orders = $completed_stmt->fetchColumn();
                    ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $total_orders; ?></div>
                        <div class="stat-label">Total Order</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #ffc107;"><?php echo $pending_orders; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #17a2b8;"><?php echo $progress_orders; ?></div>
                        <div class="stat-label">In Progress</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #28a745;"><?php echo $completed_orders; ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filters">
                    <form method="GET" action="">
                        <div class="filter-row">
                            <div class="form-group">
                                <label for="status">Filter Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $filter_status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="order_type">Filter Tipe</label>
                                <select id="order_type" name="order_type" class="form-control">
                                    <option value="">Semua Tipe</option>
                                    <option value="pcb_assembly" <?php echo $filter_type == 'pcb_assembly' ? 'selected' : ''; ?>>PCB Assembly</option>
                                    <option value="prototype" <?php echo $filter_type == 'prototype' ? 'selected' : ''; ?>>Prototype</option>
                                    <option value="3d_printing" <?php echo $filter_type == '3d_printing' ? 'selected' : ''; ?>>Cetak 3D</option>
                                    <option value="programming" <?php echo $filter_type == 'programming' ? 'selected' : ''; ?>>Programming</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="search">Cari Order</label>
                                <input type="text" id="search" name="search" class="form-control" 
                                       placeholder="Cari berdasarkan customer, project, atau deskripsi..."
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-info">
                                    <i class="fas fa-filter"></i> Filter
                                </button>
                                <a href="orders_list.php" class="btn">
                                    <i class="fas fa-refresh"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Orders Table -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3>Daftar Order</h3>
                        <a href="orders.php" class="btn btn-success">
                            <i class="fas fa-plus"></i> Tambah Order Baru
                        </a>
                    </div>

                    <?php if (empty($orders)): ?>
                        <div class="empty-state">
                            <i class="fas fa-clipboard-list"></i>
                            <h3>Tidak ada order ditemukan</h3>
                            <p>Mulai dengan menambahkan order baru pertama Anda.</p>
                            <a href="orders.php" class="btn btn-success" style="margin-top: 1rem;">
                                <i class="fas fa-plus"></i> Tambah Order Baru
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="order-table">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Project</th>
                                        <th>Tipe</th>
                                        <th>Tanggal Masuk</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                                <br>
                                                <small style="color: var(--text-secondary);">
                                                    <?php echo strlen($order['description']) > 50 ? 
                                                        substr(htmlspecialchars($order['description']), 0, 50) . '...' : 
                                                        htmlspecialchars($order['description']); ?>
                                                </small>
                                            </td>
                                            <td><?php echo htmlspecialchars($order['project_name']); ?></td>
                                            <td>
                                                <span class="type-badge">
                                                    <?php 
                                                    $type_icons = [
                                                        'pcb_assembly' => 'fas fa-microchip',
                                                        'prototype' => 'fas fa-tools',
                                                        '3d_printing' => 'fas fa-print',
                                                        'programming' => 'fas fa-code'
                                                    ];
                                                    $type_labels = [
                                                        'pcb_assembly' => 'PCB Assembly',
                                                        'prototype' => 'Prototype',
                                                        '3d_printing' => 'Cetak 3D',
                                                        'programming' => 'Programming'
                                                    ];
                                                    ?>
                                                    <i class="<?php echo $type_icons[$order['order_type']]; ?>"></i>
                                                    <?php echo $type_labels[$order['order_type']]; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo date('d M Y', strtotime($order['order_date'])); ?>
                                                <?php if ($order['audit_date']): ?>
                                                    <br>
                                                    <small style="color: var(--text-secondary);">
                                                        Audit: <?php echo date('d M Y', strtotime($order['audit_date'])); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_classes = [
                                                    'pending' => 'status-pending',
                                                    'in_progress' => 'status-in-progress',
                                                    'completed' => 'status-completed'
                                                ];
                                                $status_labels = [
                                                    'pending' => 'Pending',
                                                    'in_progress' => 'In Progress',
                                                    'completed' => 'Completed'
                                                ];
                                                ?>
                                                <span class="status-badge <?php echo $status_classes[$order['status']]; ?>">
                                                    <?php echo $status_labels[$order['status']]; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <!-- Quick Status Update -->
                                                    <form method="POST" action="" style="display: inline;">
                                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                        <input type="hidden" name="update_status" value="1">
                                                        <select name="status" onchange="this.form.submit()" class="form-control" style="width: 120px; font-size: 0.8rem; padding: 0.3rem;">
                                                            <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                            <option value="in_progress" <?php echo $order['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                            <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                        </select>
                                                    </form>
                                                    
                                                    <!-- View Details -->
                                                    <button type="button" class="btn btn-sm btn-info" 
                                                            onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    
                                                    <!-- Delete -->
                                                    <button type="button" class="btn btn-sm btn-danger" 
                                                            onclick="confirmDelete(<?php echo $order['id']; ?>, '<?php echo htmlspecialchars($order['project_name']); ?>')">
                                                        <i class="fas fa-trash"></i>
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

    <!-- Order Details Modal -->
    <div id="orderModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Detail Order</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="orderDetails">
                <!-- Details will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <script>
        function viewOrderDetails(orderId) {
            // In a real application, you would fetch the order details via AJAX
            // For now, we'll redirect to a details page or show basic info
            alert('Fitur melihat detail order akan dikembangkan. Order ID: ' + orderId);
            // You can implement AJAX call here to load order details in modal
        }

        function confirmDelete(orderId, projectName) {
            if (confirm(`Apakah Anda yakin ingin menghapus order "${projectName}"?`)) {
                window.location.href = `orders_list.php?delete_id=${orderId}`;
            }
        }

        function closeModal() {
            document.getElementById('orderModal').style.display = 'none';
        }

        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Listen for theme changes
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