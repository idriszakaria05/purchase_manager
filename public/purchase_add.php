<?php
// public/purchase_add.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $item_name = trim($_POST['item_name']);
        $quantity = intval($_POST['quantity']);
        $price = !empty($_POST['price']) ? floatval($_POST['price']) : 0;
        $harga_jual = !empty($_POST['harga_jual']) ? floatval($_POST['harga_jual']) : null;
        $supplier = trim($_POST['supplier'] ?? '');
        $transaction_type = $_POST['transaction_type'];
        $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d H:i:s');
        $notes = trim($_POST['notes'] ?? '');
        
        // Validasi input
        if (empty($item_name)) {
            throw new Exception('Nama barang harus diisi!');
        }
        
        if ($quantity <= 0) {
            throw new Exception('Jumlah harus lebih dari 0!');
        }

        // Validasi tanggal tidak melebihi waktu sekarang
        $current_datetime = new DateTime();
        $transaction_datetime = new DateTime($transaction_date);
        if ($transaction_datetime > $current_datetime) {
            throw new Exception('Tanggal transaksi tidak boleh melebihi waktu saat ini!');
        }

        // Validasi berdasarkan tipe transaksi
        if ($transaction_type === 'in') {
            // Barang masuk: wajib harga beli
            if ($price <= 0) {
                throw new Exception('Harga beli harus diisi untuk barang masuk!');
            }
            if ($harga_jual !== null && $harga_jual < 0) {
                throw new Exception('Harga jual tidak boleh negatif!');
            }
        } else {
            // Barang keluar: wajib harga jual, harga beli di-set 0
            if ($harga_jual === null || $harga_jual <= 0) {
                throw new Exception('Harga jual harus diisi untuk barang keluar!');
            }
            // Untuk barang keluar, set harga beli menjadi 0 (bukan null)
            $price = 0;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO purchases (user_id, item_name, quantity, price, harga_jual, supplier, transaction_type, transaction_date, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $currentUserId, 
            $item_name, 
            $quantity, 
            $price, 
            $harga_jual,
            $supplier, 
            $transaction_type, 
            $transaction_date,
            $notes
        ]);
        
        $message = 'Transaksi berhasil ditambahkan!';
        $message_type = 'success';
        
        // Reset form jika add another
        if (isset($_POST['add_another']) && $_POST['add_another'] === '1') {
            $_POST = ['transaction_type' => $transaction_type];
        } else {
            header('Location: purchases.php');
            exit;
        }
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Set default values
$default_type = $_POST['transaction_type'] ?? 'in';
$default_date = $_POST['transaction_date'] ?? date('Y-m-d\TH:i', strtotime('-1 minute'));

// Get theme from cookie or default to light
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Transaksi - Ztech Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        .button-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        .button-group .btn {
            flex: 1;
        }
        .harga-jual-field, .harga-beli-field {
            display: block;
        }
        .harga-jual-field.required label::after,
        .harga-beli-field.required label::after {
            content: " *";
            color: var(--danger);
        }
        .calculation-display {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-top: 1rem;
            transition: all 0.3s ease;
        }
        .calculation-display h4 {
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            font-size: 1rem;
            font-weight: 600;
        }
        .calculation-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        .calculation-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .calculation-label {
            flex: 1;
            color: var(--text-secondary);
            font-weight: 500;
        }
        .calculation-value {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 1.1rem;
        }
        .profit-positive {
            color: var(--success) !important;
        }
        .profit-negative {
            color: var(--danger) !important;
        }
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            .calculation-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.25rem;
            }
            .calculation-value {
                font-size: 1rem;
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
            <h1>Tambah Transaksi Baru</h1>
        </div>

        <!-- Content Body -->
        <div class="content-body">
            <div class="container">
                <div style="margin-bottom: 2rem;">
                    <h2>Form Transaksi</h2>
                    <p style="color: var(--text-secondary); margin-top: 0.5rem;">Tambah transaksi barang masuk atau keluar</p>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <form method="POST" action="" id="transactionForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="item_name">Nama Barang *</label>
                                <input type="text" id="item_name" name="item_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['item_name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="transaction_type">Tipe Transaksi *</label>
                                <select id="transaction_type" name="transaction_type" class="form-control" required>
                                    <option value="in" <?php echo $default_type == 'in' ? 'selected' : ''; ?>>Barang Masuk</option>
                                    <option value="out" <?php echo $default_type == 'out' ? 'selected' : ''; ?>>Barang Keluar</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="quantity">Jumlah *</label>
                                <input type="number" id="quantity" name="quantity" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['quantity'] ?? '1'); ?>" 
                                       min="1" step="1" required>
                            </div>
                            
                            <div class="form-group harga-beli-field" id="harga_beli_field">
                                <label for="price">Harga Beli (Rp) *</label>
                                <input type="number" id="price" name="price" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['price'] ?? '0'); ?>" 
                                       min="0" step="100">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group harga-jual-field" id="harga_jual_field">
                                <label for="harga_jual">Harga Jual (Rp) *</label>
                                <input type="number" id="harga_jual" name="harga_jual" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['harga_jual'] ?? ''); ?>" 
                                       min="0" step="100">
                            </div>
                            
                            <div class="form-group">
                                <label for="supplier" id="supplier_label">Supplier</label>
                                <input type="text" id="supplier" name="supplier" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['supplier'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- Display Kalkulasi -->
                        <div class="calculation-display" id="calculationDisplay" style="display: none;">
                            <h4>📊 Kalkulasi Transaksi</h4>
                            <div class="calculation-item">
                                <span class="calculation-label" id="calculationLabel">Total Pembelian:</span>
                                <span class="calculation-value" id="calculationValue">Rp 0</span>
                            </div>
                            <div class="calculation-item" id="profitCalculation" style="display: none;">
                                <span class="calculation-label">Estimasi Keuntungan:</span>
                                <span class="calculation-value" id="profitValue">Rp 0</span>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="transaction_date">Tanggal Transaksi *</label>
                                <input type="datetime-local" id="transaction_date" name="transaction_date" 
                                       class="form-control" 
                                       value="<?php echo $default_date; ?>" required>
                                <small style="color: var(--text-muted); margin-top: 0.25rem; display: block;">
                                    <i class="fas fa-info-circle"></i> Tanggal tidak boleh melebihi waktu saat ini
                                </small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes">Catatan</label>
                            <textarea id="notes" name="notes" class="form-control" rows="3" 
                                      placeholder="Catatan tambahan tentang transaksi ini..."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                        </div>

                        <div class="checkbox-group">
                            <input type="checkbox" id="add_another" name="add_another" value="1" 
                                   style="accent-color: var(--info);">
                            <label for="add_another" style="color: var(--text-secondary);">
                                Tambah transaksi lagi setelah ini
                            </label>
                        </div>

                        <div class="button-group">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Simpan Transaksi
                            </button>
                            <a href="purchases.php" class="btn">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const transactionType = document.getElementById('transaction_type');
            const supplierLabel = document.getElementById('supplier_label');
            const hargaBeliField = document.getElementById('harga_beli_field');
            const hargaBeliInput = document.getElementById('price');
            const hargaJualField = document.getElementById('harga_jual_field');
            const hargaJualInput = document.getElementById('harga_jual');
            const transactionDate = document.getElementById('transaction_date');
            const calculationDisplay = document.getElementById('calculationDisplay');
            const calculationLabel = document.getElementById('calculationLabel');
            const calculationValue = document.getElementById('calculationValue');
            const profitCalculation = document.getElementById('profitCalculation');
            const profitValue = document.getElementById('profitValue');
            const quantityInput = document.getElementById('quantity');
            
            // Format currency
            function formatCurrency(amount) {
                return 'Rp ' + amount.toLocaleString('id-ID');
            }
            
            // Update kalkulasi
            function updateCalculation() {
                const quantity = parseInt(quantityInput.value) || 0;
                const isBarangKeluar = transactionType.value === 'out';
                
                if (isBarangKeluar) {
                    // Barang keluar: kalkulasi penjualan
                    const hargaJual = parseFloat(hargaJualInput.value) || 0;
                    const totalPenjualan = quantity * hargaJual;
                    
                    calculationLabel.textContent = 'Total Penjualan:';
                    calculationValue.textContent = formatCurrency(totalPenjualan);
                    calculationDisplay.style.display = 'block';
                    profitCalculation.style.display = 'none';
                } else {
                    // Barang masuk: kalkulasi pembelian
                    const hargaBeli = parseFloat(hargaBeliInput.value) || 0;
                    const totalPembelian = quantity * hargaBeli;
                    const hargaJual = parseFloat(hargaJualInput.value) || 0;
                    
                    calculationLabel.textContent = 'Total Pembelian:';
                    calculationValue.textContent = formatCurrency(totalPembelian);
                    calculationDisplay.style.display = 'block';
                    
                    // Tampilkan estimasi keuntungan jika ada harga jual
                    if (hargaJual > 0 && hargaBeli > 0) {
                        const totalPenjualan = quantity * hargaJual;
                        const estimasiKeuntungan = totalPenjualan - totalPembelian;
                        profitValue.textContent = formatCurrency(estimasiKeuntungan);
                        profitValue.className = `calculation-value ${estimasiKeuntungan >= 0 ? 'profit-positive' : 'profit-negative'}`;
                        profitCalculation.style.display = 'block';
                    } else {
                        profitCalculation.style.display = 'none';
                    }
                }
            }
            
            // Update form berdasarkan tipe transaksi
            function updateForm() {
                const isBarangKeluar = transactionType.value === 'out';
                
                // Update label supplier/pelanggan
                supplierLabel.textContent = isBarangKeluar ? 'Pelanggan' : 'Supplier';
                
                if (isBarangKeluar) {
                    // Barang keluar: wajib harga jual, sembunyikan harga beli
                    hargaJualField.style.display = 'block';
                    hargaJualField.classList.add('required');
                    hargaJualInput.required = true;
                    
                    hargaBeliField.style.display = 'none';
                    hargaBeliField.classList.remove('required');
                    hargaBeliInput.required = false;
                    hargaBeliInput.value = '0';
                } else {
                    // Barang masuk: wajib harga beli, harga jual optional
                    hargaBeliField.style.display = 'block';
                    hargaBeliField.classList.add('required');
                    hargaBeliInput.required = true;
                    
                    hargaJualField.style.display = 'block';
                    hargaJualField.classList.remove('required');
                    hargaJualInput.required = false;
                }
                
                updateCalculation();
            }
            
            // Set max untuk datetime-local ke waktu sekarang (format yang benar)
            function setMaxDateTime() {
                const now = new Date();
                // Format: YYYY-MM-DDTHH:MM
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                
                const maxDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
                transactionDate.max = maxDateTime;
                
                // Jika nilai saat ini melebihi waktu sekarang, set ke waktu sekarang
                if (transactionDate.value > maxDateTime) {
                    transactionDate.value = maxDateTime;
                }
            }
            
            // Event listeners untuk kalkulasi real-time
            quantityInput.addEventListener('input', updateCalculation);
            hargaBeliInput.addEventListener('input', updateCalculation);
            hargaJualInput.addEventListener('input', updateCalculation);
            transactionType.addEventListener('change', updateForm);
            transactionDate.addEventListener('focus', setMaxDateTime);
            transactionDate.addEventListener('click', setMaxDateTime);
            
            // Inisialisasi
            updateForm();
            setMaxDateTime();
            
            // Mobile menu toggle
            document.getElementById('menuToggle').addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('active');
            });
            
            // Validasi form sebelum submit
            document.getElementById('transactionForm').addEventListener('submit', function(e) {
                let isValid = true;
                let errorMessage = '';
                
                // Validasi nama barang
                const itemName = document.getElementById('item_name').value.trim();
                if (!itemName) {
                    isValid = false;
                    errorMessage = 'Nama barang harus diisi!';
                    document.getElementById('item_name').focus();
                }
                
                // Validasi jumlah
                if (isValid) {
                    const quantity = parseInt(document.getElementById('quantity').value);
                    if (quantity <= 0 || isNaN(quantity)) {
                        isValid = false;
                        errorMessage = 'Jumlah harus lebih dari 0!';
                        document.getElementById('quantity').focus();
                    }
                }
                
                // Validasi berdasarkan tipe transaksi
                if (isValid) {
                    const isBarangKeluar = transactionType.value === 'out';
                    
                    if (isBarangKeluar) {
                        // Validasi barang keluar: harga jual wajib
                        const hargaJual = parseFloat(hargaJualInput.value);
                        if (hargaJual <= 0 || isNaN(hargaJual)) {
                            isValid = false;
                            errorMessage = 'Harga jual harus diisi untuk barang keluar!';
                            hargaJualInput.focus();
                        }
                    } else {
                        // Validasi barang masuk: harga beli wajib
                        const hargaBeli = parseFloat(hargaBeliInput.value);
                        if (hargaBeli <= 0 || isNaN(hargaBeli)) {
                            isValid = false;
                            errorMessage = 'Harga beli harus diisi untuk barang masuk!';
                            hargaBeliInput.focus();
                        }
                    }
                }
                
                // Validasi tanggal tidak melebihi waktu sekarang
                if (isValid) {
                    const selectedDate = new Date(transactionDate.value);
                    const now = new Date();
                    if (selectedDate > now) {
                        isValid = false;
                        errorMessage = 'Tanggal transaksi tidak boleh melebihi waktu saat ini!';
                        transactionDate.focus();
                    }
                }
                
                if (!isValid) {
                    e.preventDefault();
                    alert(errorMessage);
                }
            });

            // Auto-format harga untuk kemudahan input
            function formatPriceInput(input) {
                input.addEventListener('blur', function() {
                    if (this.value) {
                        const value = parseInt(this.value);
                        if (!isNaN(value) && value >= 0) {
                            // Bulatkan ke ratusan terdekat
                            const roundedValue = Math.round(value / 100) * 100;
                            this.value = roundedValue;
                            updateCalculation();
                        }
                    }
                });
            }

            // Terapkan format untuk input harga
            formatPriceInput(document.getElementById('price'));
            formatPriceInput(document.getElementById('harga_jual'));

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
            const storedTheme = localStorage.getItem('theme') || 
                               (document.cookie.match(/theme=([^;]+)/) ? document.cookie.match(/theme=([^;]+)/)[1] : 'light');
            document.documentElement.setAttribute('data-theme', storedTheme);
        });
    </script>
</body>
</html>