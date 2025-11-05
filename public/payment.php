<?php
// public/payment.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

$message = '';
$message_type = '';

// Get all orders for dropdown
$stmt = $pdo->prepare("SELECT id, customer_name, project_name, order_type FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$currentUserId]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get payment history for selected order
$selected_order_id = $_GET['order_id'] ?? '';
$payment_history = [];
$order_details = null;
$remaining_amount = 0;
$total_paid = 0;

if ($selected_order_id) {
    // Get order details
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$selected_order_id, $currentUserId]);
    $order_details = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order_details) {
        // Get payment history
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? ORDER BY payment_date ASC");
        $stmt->execute([$selected_order_id]);
        $payment_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate totals
        foreach ($payment_history as $payment) {
            $total_paid += $payment['amount'];
        }
        
        // Get order total from order record or calculate
        $order_total = $order_details['total_amount'] ?? 0;
        $remaining_amount = $order_total - $total_paid;
    }
}

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $order_id = $_POST['order_id'];
        $payment_type = $_POST['payment_type'];
        $amount = floatval(str_replace(['.', ','], ['', '.'], $_POST['amount']));
        $payment_date = $_POST['payment_date'];
        $payment_method = $_POST['payment_method'];
        $notes = trim($_POST['notes'] ?? '');
        
        // Validasi
        if (empty($order_id)) {
            throw new Exception('Pilih order terlebih dahulu!');
        }
        
        if (empty($amount) || $amount <= 0) {
            throw new Exception('Jumlah pembayaran harus lebih dari 0!');
        }
        
        if (empty($payment_date)) {
            throw new Exception('Tanggal pembayaran harus diisi!');
        }
        
        // Get order details
        $stmt = $pdo->prepare("SELECT total_amount FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$order_id, $currentUserId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            throw new Exception('Order tidak ditemukan!');
        }
        
        $order_total = $order['total_amount'] ?? 0;
        
        // Get existing payments
        $stmt = $pdo->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $total_paid = $result['total_paid'] ?? 0;
        $remaining_before = $order_total - $total_paid;
        
        // Validasi jumlah pembayaran
        if ($payment_type === 'full' && $amount != $remaining_before) {
            throw new Exception("Untuk pembayaran lunas, jumlah harus tepat {$remaining_before}!");
        }
        
        if ($payment_type === 'down_payment' && $amount >= $remaining_before) {
            throw new Exception('Jumlah DP tidak boleh melebihi atau sama dengan sisa pembayaran!');
        }
        
        if ($payment_type === 'installment' && $amount > $remaining_before) {
            throw new Exception('Jumlah pelunasan tidak boleh melebihi sisa pembayaran!');
        }
        
        // Insert payment
        $stmt = $pdo->prepare("
            INSERT INTO payments (order_id, payment_type, amount, payment_date, payment_method, notes) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $order_id,
            $payment_type,
            $amount,
            $payment_date,
            $payment_method,
            $notes
        ]);
        
        // Update order status if fully paid
        $new_total_paid = $total_paid + $amount;
        if ($new_total_paid >= $order_total) {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
            $stmt->execute([$order_id]);
        }
        
        $message = 'Pembayaran berhasil dicatat!';
        $message_type = 'success';
        
        // Redirect to print receipt
        $payment_id = $pdo->lastInsertId();
        header("Location: receipt.php?payment_id={$payment_id}");
        exit;
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get theme from cookie
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Order - Ztech Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .payment-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        .payment-form {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: 8px;
        }
        .order-info {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid var(--info);
        }
        .payment-history {
            margin-top: 2rem;
        }
        .payment-card {
            background: var(--bg-card);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--success);
        }
        .payment-type-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
            margin-bottom: 0.5rem;
        }
        .type-dp { background: rgba(255, 193, 7, 0.2); color: #ffc107; }
        .type-installment { background: rgba(23, 162, 184, 0.2); color: #17a2b8; }
        .type-full { background: rgba(40, 167, 69, 0.2); color: #28a745; }
        .amount-display {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--info);
            margin: 1rem 0;
        }
        .progress-bar {
            width: 100%;
            height: 10px;
            background: var(--border-color);
            border-radius: 5px;
            overflow: hidden;
            margin: 1rem 0;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--info), var(--success));
            transition: width 0.3s ease;
        }
        @media (max-width: 768px) {
            .payment-container {
                grid-template-columns: 1fr;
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
        <div class="content-header">
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <h1>Pembayaran Order</h1>
        </div>

        <div class="content-body">
            <div class="container">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="payment-container">
                    <!-- Payment Form -->
                    <div class="payment-form">
                        <h3 style="margin-bottom: 1.5rem;">Form Pembayaran</h3>
                        
                        <form method="POST" action="" id="paymentForm">
                            <div class="form-group">
                                <label for="order_select">Pilih Order *</label>
                                <select id="order_select" name="order_id" class="form-control" required 
                                        onchange="window.location.href = 'payment.php?order_id=' + this.value">
                                    <option value="">-- Pilih Order --</option>
                                    <?php foreach ($orders as $order): ?>
                                        <option value="<?php echo $order['id']; ?>" 
                                                <?php echo $selected_order_id == $order['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($order['customer_name'] . ' - ' . $order['project_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <?php if ($selected_order_id && $order_details): ?>
                                <div class="form-group">
                                    <label for="payment_type">Tipe Pembayaran *</label>
                                    <select id="payment_type" name="payment_type" class="form-control" required>
                                        <option value="down_payment">DP (Down Payment)</option>
                                        <option value="installment">Pelunasan</option>
                                        <option value="full">Langsung Lunas</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="amount">Jumlah Pembayaran *</label>
                                    <input type="text" id="amount" name="amount" class="form-control" 
                                           placeholder="0" required
                                           oninput="formatCurrency(this)">
                                    <small id="amountHelp" class="form-text" style="color: var(--text-muted);">
                                        Sisa yang harus dibayar: <span id="remainingDisplay"><?php echo number_format($remaining_amount, 0, ',', '.'); ?></span>
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="payment_date">Tanggal Pembayaran *</label>
                                    <input type="date" id="payment_date" name="payment_date" class="form-control" 
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="payment_method">Metode Pembayaran *</label>
                                    <select id="payment_method" name="payment_method" class="form-control" required>
                                        <option value="cash">Cash</option>
                                        <option value="transfer">Transfer Bank</option>
                                        <option value="debit_card">Kartu Debit</option>
                                        <option value="credit_card">Kartu Kredit</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="notes">Catatan</label>
                                    <textarea id="notes" name="notes" class="form-control" rows="2" 
                                              placeholder="Catatan tambahan..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-success btn-block">
                                    <i class="fas fa-print"></i> Simpan & Cetak Struk
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>

                    <!-- Order Information -->
                    <?php if ($selected_order_id && $order_details): ?>
                        <div class="order-info">
                            <h3>Informasi Order</h3>
                            
                            <div style="margin-bottom: 1.5rem;">
                                <strong>Customer:</strong> <?php echo htmlspecialchars($order_details['customer_name']); ?><br>
                                <strong>Project:</strong> <?php echo htmlspecialchars($order_details['project_name']); ?><br>
                                <strong>Deskripsi:</strong> <?php echo htmlspecialchars($order_details['description']); ?>
                            </div>

                            <?php
                            $order_total = $order_details['total_amount'] ?? 0;
                            $progress_percentage = $order_total > 0 ? ($total_paid / $order_total) * 100 : 0;
                            ?>
                            
                            <div class="amount-display">
                                Total Order: Rp <?php echo number_format($order_total, 0, ',', '.'); ?>
                            </div>

                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $progress_percentage; ?>%"></div>
                            </div>

                            <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
                                <span>Terbayar: Rp <?php echo number_format($total_paid, 0, ',', '.'); ?></span>
                                <span>Sisa: Rp <?php echo number_format($remaining_amount, 0, ',', '.'); ?></span>
                            </div>

                            <!-- Payment History -->
                            <?php if (!empty($payment_history)): ?>
                                <div class="payment-history">
                                    <h4>Riwayat Pembayaran</h4>
                                    <?php foreach ($payment_history as $payment): ?>
                                        <div class="payment-card">
                                            <?php
                                            $type_badges = [
                                                'down_payment' => 'type-dp',
                                                'installment' => 'type-installment',
                                                'full' => 'type-full'
                                            ];
                                            $type_labels = [
                                                'down_payment' => 'DP',
                                                'installment' => 'Pelunasan',
                                                'full' => 'Lunas'
                                            ];
                                            ?>
                                            <span class="payment-type-badge <?php echo $type_badges[$payment['payment_type']]; ?>">
                                                <?php echo $type_labels[$payment['payment_type']]; ?>
                                            </span>
                                            <div style="font-size: 1.1rem; font-weight: bold; color: var(--success);">
                                                Rp <?php echo number_format($payment['amount'], 0, ',', '.'); ?>
                                            </div>
                                            <div style="font-size: 0.8rem; color: var(--text-secondary);">
                                                <?php echo date('d M Y', strtotime($payment['payment_date'])); ?> 
                                                • <?php echo ucfirst($payment['payment_method']); ?>
                                            </div>
                                            <?php if (!empty($payment['notes'])): ?>
                                                <div style="font-size: 0.8rem; margin-top: 0.5rem;">
                                                    <?php echo htmlspecialchars($payment['notes']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (!empty($order_details['customer_phone'])): ?>
                                    <div style="margin-top: 1rem; text-align: center;">
                                        <a href="receipt_quick.php?order_id=<?php echo $order_details['id']; ?>" 
                                        class="btn btn-whatsapp" style="background: #25D366; color: white; padding: 0.5rem 1rem;">
                                        <i class="fab fa-whatsapp"></i> Kirim Struk ke WA
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function formatCurrency(input) {
            // Remove non-numeric characters
            let value = input.value.replace(/[^\d]/g, '');
            
            // Format with thousand separators
            if (value) {
                value = parseInt(value).toLocaleString('id-ID');
                input.value = value;
            }
        }

        // Auto-fill amount based on payment type
        document.getElementById('payment_type').addEventListener('change', function() {
            const paymentType = this.value;
            const amountInput = document.getElementById('amount');
            const remainingAmount = <?php echo $remaining_amount; ?>;
            
            switch(paymentType) {
                case 'full':
                    amountInput.value = remainingAmount.toLocaleString('id-ID');
                    break;
                case 'down_payment':
                    // Suggest 50% of remaining or minimum 100k
                    const suggestedDP = Math.max(100000, Math.floor(remainingAmount * 0.5));
                    amountInput.value = suggestedDP.toLocaleString('id-ID');
                    break;
                case 'installment':
                    // Suggest full remaining amount
                    amountInput.value = remainingAmount.toLocaleString('id-ID');
                    break;
            }
        });

        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Theme handling
        window.addEventListener('themeChanged', function(event) {
            document.documentElement.setAttribute('data-theme', event.detail.theme);
            localStorage.setItem('theme', event.detail.theme);
            document.cookie = `theme=${event.detail.theme}; expires=${new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toUTCString()}; path=/`;
        });

        document.addEventListener('DOMContentLoaded', function() {
            const storedTheme = localStorage.getItem('theme') || 
                               (document.cookie.match(/theme=([^;]+)/) ? document.cookie.match(/theme=([^;]+)/)[1] : 'light');
            document.documentElement.setAttribute('data-theme', storedTheme);
        });
    </script>
</body>
</html>