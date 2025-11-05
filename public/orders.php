<?php
// public/orders.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $order_type = $_POST['order_type'];
        $customer_name = trim($_POST['customer_name']);
        $customer_phone = trim($_POST['customer_phone'] ?? '');
        $project_name = trim($_POST['project_name']);
        $description = trim($_POST['description']);
        $specifications = trim($_POST['specifications'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $order_date = $_POST['order_date'];
        $audit_date = $_POST['audit_date'] ?? null;
        $status = $_POST['status'] ?? 'pending';
        
        // Tambahkan validasi dan processing untuk total_amount
        if (empty($_POST['total_amount'])) {
            throw new Exception('Total harga order harus diisi!');
        }
        
        $total_amount = floatval(str_replace(['.', ','], ['', '.'], $_POST['total_amount']));
        
        if ($total_amount <= 0) {
            throw new Exception('Total harga order harus lebih dari 0!');
        }
        
        // Validasi input
        if (empty($customer_name)) {
            throw new Exception('Nama customer harus diisi!');
        }
        
        if (empty($project_name)) {
            throw new Exception('Nama project harus diisi!');
        }
        
        if (empty($description)) {
            throw new Exception('Deskripsi order harus diisi!');
        }
        
        if (empty($order_date)) {
            throw new Exception('Tanggal masuk harus diisi!');
        }
        
        // Validasi tanggal audit tidak boleh sebelum tanggal order
        if ($audit_date && strtotime($audit_date) < strtotime($order_date)) {
            throw new Exception('Tanggal audit tidak boleh sebelum tanggal masuk!');
        }
        
        // Validasi spesifik berdasarkan tipe order
        switch ($order_type) {
            case 'pcb_assembly':
                if (empty($_POST['pcb_dimensions'])) {
                    throw new Exception('Dimensi PCB harus diisi untuk order PCB Assembly!');
                }
                $specifications = "Dimensi: " . trim($_POST['pcb_dimensions']);
                if (!empty($_POST['component_count'])) {
                    $specifications .= " | Komponen: " . trim($_POST['component_count']);
                }
                break;
                
            case 'prototype':
                if (empty($_POST['prototype_type'])) {
                    throw new Exception('Tipe prototype harus diisi!');
                }
                $specifications = "Tipe: " . trim($_POST['prototype_type']);
                if (!empty($_POST['material'])) {
                    $specifications .= " | Material: " . trim($_POST['material']);
                }
                break;
                
            case '3d_printing':
                if (empty($_POST['filament_weight'])) {
                    throw new Exception('Berat filament harus diisi untuk order Cetak 3D!');
                }
                if (empty($_POST['filament_type'])) {
                    throw new Exception('Tipe filament harus diisi!');
                }
                $specifications = "Berat: " . trim($_POST['filament_weight']) . "g | Tipe: " . trim($_POST['filament_type']);
                if (!empty($_POST['layer_height'])) {
                    $specifications .= " | Layer: " . trim($_POST['layer_height']) . "mm";
                }
                break;
                
            case 'programming':
                if (empty($_POST['programming_language'])) {
                    throw new Exception('Bahasa pemrograman harus diisi!');
                }
                $specifications = "Bahasa: " . trim($_POST['programming_language']);
                if (!empty($_POST['framework'])) {
                    $specifications .= " | Framework: " . trim($_POST['framework']);
                }
                break;
        }
        
        // Insert ke database dengan total_amount
        $stmt = $pdo->prepare("
            INSERT INTO orders (
                user_id, order_type, customer_name, customer_phone, project_name, description, 
                specifications, notes, order_date, audit_date, status, total_amount
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $currentUserId,
            $order_type,
            $customer_name,
            $customer_phone,
            $project_name,
            $description,
            $specifications,
            $notes,
            $order_date,
            $audit_date,
            $status,
            $total_amount
        ]);
        
        $message = 'Order berhasil ditambahkan!';
        $message_type = 'success';
        
        // Reset form jika add another
        if (isset($_POST['add_another']) && $_POST['add_another'] === '1') {
            $_POST = ['order_type' => $order_type];
        } else {
            header('Location: orders_list.php');
            exit;
        }
        
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Get theme from cookie or default to light
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';

// Set default values
$default_type = $_POST['order_type'] ?? 'pcb_assembly';
$default_order_date = $_POST['order_date'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Order - Ztech Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        .form-section {
            background: var(--bg-secondary);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--info);
        }
        .form-section h4 {
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .specification-fields {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            margin-bottom: 1.5rem;
        }
        .order-type-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .order-type-card {
            background: var(--bg-card);
            padding: 1.5rem;
            border-radius: 8px;
            border: 2px solid var(--border-color);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .order-type-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .order-type-card.selected {
            border-color: var(--info);
            background: linear-gradient(135deg, var(--bg-card) 0%, var(--info) 100%);
        }
        .order-type-card.selected .order-type-icon {
            color: white;
        }
        .order-type-card.selected .order-type-name {
            color: white;
        }
        .order-type-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: var(--info);
        }
        .order-type-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }
        .order-type-desc {
            font-size: 0.8rem;
            color: var(--text-secondary);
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
        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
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
        .amount-input {
            position: relative;
        }
        .amount-input .currency {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-weight: bold;
        }
        .amount-input input {
            padding-left: 40px;
        }
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            .order-type-cards {
                grid-template-columns: 1fr 1fr;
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
                    <a href="orders.php" class="active">
                        <i class="fas fa-clipboard-list"></i> Orderan
                    </a>
                </li>
                <li>
            <a href="orders_list.php">
                <i class="fas fa-clipboard-list"></i> List Order
            </a>
        </li>
                <li>
                    <a href="payment.php">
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
            <h1>Tambah Order Baru</h1>
        </div>

        <!-- Content Body -->
        <div class="content-body">
            <div class="container">
                <div style="margin-bottom: 2rem;">
                    <h2>Form Order</h2>
                    <p style="color: var(--text-secondary); margin-top: 0.5rem;">Tambah orderan baru untuk berbagai jenis layanan</p>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <form method="POST" action="" id="orderForm">
                        <!-- Order Type Selection -->
                        <div class="form-section">
                            <h4><i class="fas fa-tags"></i> Pilih Jenis Order</h4>
                            <div class="order-type-cards">
                                <div class="order-type-card <?php echo $default_type == 'pcb_assembly' ? 'selected' : ''; ?>" 
                                     onclick="selectOrderType('pcb_assembly')">
                                    <div class="order-type-icon">
                                        <i class="fas fa-microchip"></i>
                                    </div>
                                    <div class="order-type-name">PCB Assembly</div>
                                    <div class="order-type-desc">Perakitan PCB dan komponen elektronik</div>
                                    <input type="radio" name="order_type" value="pcb_assembly" 
                                           <?php echo $default_type == 'pcb_assembly' ? 'checked' : ''; ?> style="display: none;">
                                </div>
                                
                                <div class="order-type-card <?php echo $default_type == 'prototype' ? 'selected' : ''; ?>" 
                                     onclick="selectOrderType('prototype')">
                                    <div class="order-type-icon">
                                        <i class="fas fa-tools"></i>
                                    </div>
                                    <div class="order-type-name">Prototype</div>
                                    <div class="order-type-desc">Pembuatan prototype alat</div>
                                    <input type="radio" name="order_type" value="prototype" 
                                           <?php echo $default_type == 'prototype' ? 'checked' : ''; ?> style="display: none;">
                                </div>
                                
                                <div class="order-type-card <?php echo $default_type == '3d_printing' ? 'selected' : ''; ?>" 
                                     onclick="selectOrderType('3d_printing')">
                                    <div class="order-type-icon">
                                        <i class="fas fa-print"></i>
                                    </div>
                                    <div class="order-type-name">Cetak 3D</div>
                                    <div class="order-type-desc">Printing 3D berbagai model</div>
                                    <input type="radio" name="order_type" value="3d_printing" 
                                           <?php echo $default_type == '3d_printing' ? 'checked' : ''; ?> style="display: none;">
                                </div>
                                
                                <div class="order-type-card <?php echo $default_type == 'programming' ? 'selected' : ''; ?>" 
                                     onclick="selectOrderType('programming')">
                                    <div class="order-type-icon">
                                        <i class="fas fa-code"></i>
                                    </div>
                                    <div class="order-type-name">Programming</div>
                                    <div class="order-type-desc">Pengembangan software</div>
                                    <input type="radio" name="order_type" value="programming" 
                                           <?php echo $default_type == 'programming' ? 'checked' : ''; ?> style="display: none;">
                                </div>
                            </div>
                        </div>

                        <!-- Basic Information -->
                        <div class="form-section">
                            <h4><i class="fas fa-info-circle"></i> Informasi Dasar</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="customer_name">Nama Customer *</label>
                                    <input type="text" id="customer_name" name="customer_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="customer_phone">No. WhatsApp Customer</label>
                                    <input type="text" id="customer_phone" name="customer_phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>" 
                                           placeholder="6281234567890">
                                    <small style="color: var(--text-muted);">Untuk mengirim struk via WhatsApp</small>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="project_name">Nama Project *</label>
                                    <input type="text" id="project_name" name="project_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['project_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group amount-input">
                                    <label for="total_amount">Total Harga Order *</label>
                                    <span class="currency">Rp</span>
                                    <input type="text" id="total_amount" name="total_amount" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['total_amount'] ?? ''); ?>" 
                                           placeholder="0" required
                                           oninput="formatCurrency(this)">
                                    <small style="color: var(--text-muted);">Total harga untuk order ini</small>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Deskripsi Order *</label>
                                <textarea id="description" name="description" class="form-control" rows="3" 
                                          placeholder="Jelaskan detail order yang diminta..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <!-- Specification Fields (Dynamic based on order type) -->
                        <div class="specification-fields" id="specificationFields">
                            <?php if ($default_type == 'pcb_assembly'): ?>
                                <!-- PCB Assembly Specifications -->
                                <h4 style="margin-bottom: 1rem; color: var(--text-primary);">
                                    <i class="fas fa-microchip"></i> Spesifikasi PCB Assembly
                                </h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="pcb_dimensions">Dimensi PCB (mm) *</label>
                                        <input type="text" id="pcb_dimensions" name="pcb_dimensions" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['pcb_dimensions'] ?? ''); ?>" 
                                               placeholder="Contoh: 100x80mm">
                                    </div>
                                    <div class="form-group">
                                        <label for="component_count">Jumlah Komponen</label>
                                        <input type="number" id="component_count" name="component_count" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['component_count'] ?? ''); ?>" 
                                               placeholder="Total komponen">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="pcb_layers">Layer PCB</label>
                                        <select id="pcb_layers" name="pcb_layers" class="form-control">
                                            <option value="">Pilih jumlah layer</option>
                                            <option value="1">Single Layer</option>
                                            <option value="2">Double Layer</option>
                                            <option value="4">4 Layer</option>
                                            <option value="6">6 Layer</option>
                                            <option value="8">8 Layer+</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="soldering_type">Tipe Soldering</label>
                                        <select id="soldering_type" name="soldering_type" class="form-control">
                                            <option value="">Pilih tipe soldering</option>
                                            <option value="manual">Manual</option>
                                            <option value="reflow">Reflow</option>
                                            <option value="wave">Wave Soldering</option>
                                        </select>
                                    </div>
                                </div>
                                
                            <?php elseif ($default_type == 'prototype'): ?>
                                <!-- Prototype Specifications -->
                                <h4 style="margin-bottom: 1rem; color: var(--text-primary);">
                                    <i class="fas fa-tools"></i> Spesifikasi Prototype
                                </h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="prototype_type">Tipe Prototype *</label>
                                        <select id="prototype_type" name="prototype_type" class="form-control" required>
                                            <option value="">Pilih tipe prototype</option>
                                            <option value="electronic">Elektronik</option>
                                            <option value="mechanical">Mekanik</option>
                                            <option value="electromechanical">Elektro-Mekanik</option>
                                            <option value="iot">IoT Device</option>
                                            <option value="robotics">Robotika</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="material">Material Utama</label>
                                        <input type="text" id="material" name="material" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['material'] ?? ''); ?>" 
                                               placeholder="Material yang digunakan">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="dimensions">Dimensi (mm)</label>
                                        <input type="text" id="dimensions" name="dimensions" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['dimensions'] ?? ''); ?>" 
                                               placeholder="Contoh: 150x100x50mm">
                                    </div>
                                    <div class="form-group">
                                        <label for="power_requirements">Requirements Daya</label>
                                        <input type="text" id="power_requirements" name="power_requirements" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['power_requirements'] ?? ''); ?>" 
                                               placeholder="Contoh: 12V DC, 2A">
                                    </div>
                                </div>
                                
                            <?php elseif ($default_type == '3d_printing'): ?>
                                <!-- 3D Printing Specifications -->
                                <h4 style="margin-bottom: 1rem; color: var(--text-primary);">
                                    <i class="fas fa-print"></i> Spesifikasi Cetak 3D
                                </h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="filament_weight">Berat Filament (gram) *</label>
                                        <input type="number" id="filament_weight" name="filament_weight" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['filament_weight'] ?? ''); ?>" 
                                               placeholder="Estimasi berat filament" step="0.1" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label for="filament_type">Tipe Filament *</label>
                                        <select id="filament_type" name="filament_type" class="form-control" required>
                                            <option value="">Pilih tipe filament</option>
                                            <option value="pla">PLA</option>
                                            <option value="abs">ABS</option>
                                            <option value="petg">PETG</option>
                                            <option value="tpu">TPU (Flexible)</option>
                                            <option value="nylon">Nylon</option>
                                            <option value="resin">Resin (SLA)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="layer_height">Tinggi Layer (mm)</label>
                                        <input type="number" id="layer_height" name="layer_height" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['layer_height'] ?? '0.2'); ?>" 
                                               step="0.05" min="0.05" max="0.4">
                                    </div>
                                    <div class="form-group">
                                        <label for="print_time">Estimasi Waktu Print (jam)</label>
                                        <input type="number" id="print_time" name="print_time" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['print_time'] ?? ''); ?>" 
                                               step="0.5" min="0">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="infill_percentage">Infill Percentage</label>
                                    <input type="range" id="infill_percentage" name="infill_percentage" class="form-control" 
                                           min="0" max="100" value="<?php echo htmlspecialchars($_POST['infill_percentage'] ?? '20'); ?>">
                                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-secondary);">
                                        <span>0%</span>
                                        <span id="infillValue">20%</span>
                                        <span>100%</span>
                                    </div>
                                </div>
                                
                            <?php elseif ($default_type == 'programming'): ?>
                                <!-- Programming Specifications -->
                                <h4 style="margin-bottom: 1rem; color: var(--text-primary);">
                                    <i class="fas fa-code"></i> Spesifikasi Programming
                                </h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="programming_language">Bahasa Pemrograman *</label>
                                        <select id="programming_language" name="programming_language" class="form-control" required>
                                            <option value="">Pilih bahasa pemrograman</option>
                                            <option value="c">C/C++</option>
                                            <option value="python">Python</option>
                                            <option value="java">Java</option>
                                            <option value="javascript">JavaScript</option>
                                            <option value="php">PHP</option>
                                            <option value="arduino">Arduino</option>
                                            <option value="embedded_c">Embedded C</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="framework">Framework</label>
                                        <input type="text" id="framework" name="framework" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['framework'] ?? ''); ?>" 
                                               placeholder="Framework yang digunakan">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="microcontroller">Mikrokontroler</label>
                                        <select id="microcontroller" name="microcontroller" class="form-control">
                                            <option value="">Pilih mikrokontroler</option>
                                            <option value="arduino_uno">Arduino Uno</option>
                                            <option value="arduino_nano">Arduino Nano</option>
                                            <option value="esp32">ESP32</option>
                                            <option value="esp8266">ESP8266</option>
                                            <option value="stm32">STM32</option>
                                            <option value="raspberry_pi">Raspberry Pi</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="development_time">Estimasi Waktu Development (hari)</label>
                                        <input type="number" id="development_time" name="development_time" class="form-control" 
                                               value="<?php echo htmlspecialchars($_POST['development_time'] ?? ''); ?>" 
                                               min="1">
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Additional Information -->
                        <div class="form-section">
                            <h4><i class="fas fa-calendar-alt"></i> Informasi Tambahan</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="order_date">Tanggal Masuk *</label>
                                    <input type="date" id="order_date" name="order_date" class="form-control" 
                                           value="<?php echo $default_order_date; ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="audit_date">Tanggal Audit</label>
                                    <input type="date" id="audit_date" name="audit_date" class="form-control" 
                                           value="<?php echo htmlspecialchars($_POST['audit_date'] ?? ''); ?>">
                                    <small style="color: var(--text-muted); margin-top: 0.25rem; display: block;">
                                        Opsional - untuk quality control
                                    </small>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="status">Status Order</label>
                                    <select id="status" name="status" class="form-control">
                                        <option value="pending" selected>Pending</option>
                                        <option value="in_progress">In Progress</option>
                                        <option value="completed">Completed</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="notes">Catatan Tambahan</label>
                                    <textarea id="notes" name="notes" class="form-control" rows="2" 
                                              placeholder="Catatan khusus atau instruksi tambahan..."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="checkbox-group">
                            <input type="checkbox" id="add_another" name="add_another" value="1" 
                                   style="accent-color: var(--info);">
                            <label for="add_another" style="color: var(--text-secondary);">
                                Tambah order lagi setelah ini
                            </label>
                        </div>

                        <div class="button-group">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Simpan Order
                            </button>
                            <a href="orders_list.php" class="btn">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function selectOrderType(orderType) {
            // Update radio button
            document.querySelectorAll('input[name="order_type"]').forEach(radio => {
                radio.checked = radio.value === orderType;
            });
            
            // Update card selection
            document.querySelectorAll('.order-type-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // Load specification fields via AJAX or show/hide
            updateSpecificationFields(orderType);
        }
        
        function updateSpecificationFields(orderType) {
            // In a real application, you might want to use AJAX to load the fields
            // For now, we'll redirect to the same page with the new order type
            const form = document.getElementById('orderForm');
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'refresh';
            input.value = '1';
            form.appendChild(input);
            form.submit();
        }
        
        // Format currency input
        function formatCurrency(input) {
            // Remove non-numeric characters
            let value = input.value.replace(/[^\d]/g, '');
            
            // Format with thousand separators
            if (value) {
                value = parseInt(value).toLocaleString('id-ID');
                input.value = value;
            }
        }
        
        // Infill percentage slider
        const infillSlider = document.getElementById('infill_percentage');
        const infillValue = document.getElementById('infillValue');
        
        if (infillSlider && infillValue) {
            infillSlider.addEventListener('input', function() {
                infillValue.textContent = this.value + '%';
            });
        }
        
        // Date validation
        const orderDate = document.getElementById('order_date');
        const auditDate = document.getElementById('audit_date');
        
        if (orderDate && auditDate) {
            orderDate.addEventListener('change', function() {
                if (auditDate.value && new Date(auditDate.value) < new Date(this.value)) {
                    alert('Tanggal audit tidak boleh sebelum tanggal masuk!');
                    auditDate.value = '';
                }
                auditDate.min = this.value;
            });
            
            auditDate.addEventListener('change', function() {
                if (this.value && new Date(this.value) < new Date(orderDate.value)) {
                    alert('Tanggal audit tidak boleh sebelum tanggal masuk!');
                    this.value = '';
                }
            });
        }

        // Mobile menu toggle
        document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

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