<?php
// public/receipt.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

// Function to generate WhatsApp message
function generateWhatsAppMessage($payment, $total_paid, $remaining, $payment_types, $payment_methods, $order_types) {
    $message = "🚀 *ZTECH ELECTRONIC - Struk Pembayaran*\n\n";
    
    $message .= "📋 *INFORMASI TRANSAKSI*\n";
    $message .= "No. Transaksi: PAY" . sprintf('%06d', $payment['id']) . "\n";
    $message .= "Tanggal: " . date('d/m/Y H:i', strtotime($payment['payment_date'])) . "\n\n";
    
    $message .= "👤 *DATA CUSTOMER*\n";
    $message .= "Nama: " . $payment['customer_name'] . "\n";
    $message .= "Project: " . $payment['project_name'] . "\n";
    $message .= "Layanan: " . $order_types[$payment['order_type']] . "\n\n";
    
    $message .= "💳 *DETAIL PEMBAYARAN*\n";
    $message .= "Tipe Pembayaran: " . $payment_types[$payment['payment_type']] . "\n";
    $message .= "Metode: " . $payment_methods[$payment['payment_method']] . "\n";
    $message .= "Jumlah: *Rp " . number_format($payment['amount'], 0, ',', '.') . "*\n\n";
    
    $message .= "💰 *RINGKASAN PEMBAYARAN*\n";
    $message .= "Total Order: Rp " . number_format($payment['total_amount'], 0, ',', '.') . "\n";
    $message .= "Total Dibayar: Rp " . number_format($total_paid, 0, ',', '.') . "\n";
    $message .= "Sisa: Rp " . number_format($remaining, 0, ',', '.') . "\n\n";
    
    // Tambahkan info rekening
    $message .= "🏦 *REKENING PEMBAYARAN*\n";
    $message .= "BRI: 055301014865534 (Idris Zakaria)\n";
    $message .= "Seabank: 901522547326 (Idris Zakaria)\n\n";
    
    if (!empty($payment['notes'])) {
        $message .= "📝 *CATATAN*\n";
        $message .= $payment['notes'] . "\n\n";
    }
    
    $message .= "───────────────\n";
    $message .= "Terima kasih atas kepercayaan Anda!\n";
    $message .= "www.ztech-electronics.com\n";
    $message .= "📞 (022) 123-4567";
    
    return $message;
}

// Function to send to WhatsApp
function sendToWhatsApp($phone_number, $message) {
    // Clean phone number
    $phone_number = preg_replace('/[^0-9]/', '', $phone_number);
    
    // Ensure it starts with 62 (Indonesia country code)
    if (substr($phone_number, 0, 1) === '0') {
        $phone_number = '62' . substr($phone_number, 1);
    } elseif (substr($phone_number, 0, 2) !== '62') {
        $phone_number = '62' . $phone_number;
    }
    
    // URL encode the message
    $encoded_message = rawurlencode($message);
    
    // Create WhatsApp URL
    $whatsapp_url = "https://web.whatsapp.com/send?phone={$phone_number}&text={$encoded_message}";
    
    // Return the URL (will be handled by JavaScript)
    return $whatsapp_url;
}

// Function to generate QR code data
function generateQRCodeData($amount, $bank = 'bri') {
    $bankAccounts = [
        'bri' => [
            'bank' => 'BRI',
            'account' => '055301014865534',
            'name' => 'Idris Zakaria'
        ],
        'seabank' => [
            'bank' => 'Seabank',
            'account' => '901522547326', 
            'name' => 'Idris Zakaria'
        ]
    ];
    
    $bankInfo = $bankAccounts[$bank];
    
    // Format untuk QRIS atau deep link mobile banking
    $qrData = [
        'type' => 'payment',
        'bank' => $bankInfo['bank'],
        'account' => $bankInfo['account'],
        'name' => $bankInfo['name'],
        'amount' => $amount,
        'description' => 'Pembayaran ZTech Electronic'
    ];
    
    return $qrData;
}

// Get payment data
$payment_id = $_GET['payment_id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT p.*, o.customer_name, o.project_name, o.description, o.order_type, o.total_amount,
           o.customer_phone, o.customer_email
    FROM payments p 
    JOIN orders o ON p.order_id = o.id 
    WHERE p.id = ? AND o.user_id = ?
");
$stmt->execute([$payment_id, $currentUserId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    die('Data pembayaran tidak ditemukan!');
}

// Get payment history for this order
$stmt = $pdo->prepare("
    SELECT SUM(amount) as total_paid 
    FROM payments 
    WHERE order_id = ? AND id <= ?
");
$stmt->execute([$payment['order_id'], $payment_id]);
$total_paid_result = $stmt->fetch(PDO::FETCH_ASSOC);
$total_paid = $total_paid_result['total_paid'] ?? 0;

$remaining = $payment['total_amount'] - $total_paid;

// Format data
$payment_types = [
    'down_payment' => 'DP (Down Payment)',
    'installment' => 'Pelunasan',
    'full' => 'Lunas'
];

$payment_methods = [
    'cash' => 'Cash',
    'transfer' => 'Transfer Bank',
    'debit_card' => 'Kartu Debit',
    'credit_card' => 'Kartu Kredit'
];

$order_types = [
    'pcb_assembly' => 'PCB Assembly',
    'prototype' => 'Prototype',
    '3d_printing' => 'Cetak 3D',
    'programming' => 'Programming'
];

// Generate WhatsApp message
$whatsapp_message = generateWhatsAppMessage($payment, $total_paid, $remaining, $payment_types, $payment_methods, $order_types);

// Generate QR code data
$qr_data_bri = generateQRCodeData($remaining, 'bri');
$qr_data_seabank = generateQRCodeData($remaining, 'seabank');

// Handle WhatsApp send
if (isset($_POST['send_whatsapp'])) {
    $phone_number = $_POST['customer_phone'];
    $whatsapp_url = sendToWhatsApp($phone_number, $whatsapp_message);
    
    // Redirect to WhatsApp
    header("Location: " . $whatsapp_url);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - Ztech</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- QR Code Library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .receipt, .receipt * {
                visibility: visible;
            }
            .receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
        body {
            font-family: 'Courier New', monospace;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .receipt {
            max-width: 300px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            border-radius: 8px;
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .company-address {
            font-size: 12px;
            color: #666;
        }
        .receipt-title {
            text-align: center;
            font-weight: bold;
            margin: 15px 0;
            font-size: 16px;
        }
        .divider {
            border-bottom: 1px dashed #333;
            margin: 10px 0;
        }
        .item {
            margin: 8px 0;
            font-size: 13px;
        }
        .item-label {
            font-weight: bold;
            display: inline-block;
            width: 120px;
        }
        .amount {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 20px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 11px;
            color: #666;
        }
        .barcode {
            text-align: center;
            margin: 15px 0;
            font-family: 'Libre Barcode 128', cursive;
            font-size: 24px;
        }
        .button-group {
            text-align: center;
            margin: 20px 0;
        }
        .btn {
            padding: 10px 20px;
            margin: 5px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-print {
            background: #28a745;
            color: white;
        }
        .btn-whatsapp {
            background: #25D366;
            color: white;
        }
        .btn-back {
            background: #6c757d;
            color: white;
        }
        .whatsapp-form {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #25D366;
        }
        .form-group {
            margin-bottom: 10px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            text-align: center;
        }
        .bank-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #007bff;
        }
        .bank-info h4 {
            margin: 0 0 10px 0;
            color: #007bff;
            text-align: center;
        }
        .bank-account {
            margin: 10px 0;
            padding: 10px;
            background: white;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .bank-name {
            font-weight: bold;
            color: #333;
        }
        .account-number {
            font-size: 16px;
            font-weight: bold;
            color: #007bff;
            margin: 5px 0;
        }
        .account-name {
            color: #666;
            font-size: 12px;
        }
        .qr-code {
            text-align: center;
            margin: 10px 0;
        }
        .qr-code canvas {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px;
            background: white;
        }
        .qr-instruction {
            font-size: 11px;
            color: #666;
            text-align: center;
            margin-top: 5px;
        }
        .bank-selection {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        .bank-option {
            flex: 1;
            text-align: center;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .bank-option.selected {
            border-color: #007bff;
            background: #e7f3ff;
        }
        .bank-option input {
            display: none;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">
</head>
<body>
    <div class="button-group no-print">
        <button class="btn btn-print" onclick="window.print()">
            <i class="fas fa-print"></i> Print Struk
        </button>
        
        <?php if (!empty($payment['customer_phone'])): ?>
        <a href="#" class="btn btn-whatsapp" onclick="document.getElementById('whatsappForm').style.display='block'">
            <i class="fab fa-whatsapp"></i> Kirim WA
        </a>
        <?php endif; ?>
        
        <button class="btn btn-back" onclick="window.history.back()">
            <i class="fas fa-arrow-left"></i> Kembali
        </button>
    </div>

    <!-- WhatsApp Form -->
    <?php if (!empty($payment['customer_phone'])): ?>
    <div id="whatsappForm" class="whatsapp-form no-print" style="display: none;">
        <h3 style="margin-top: 0; color: #25D366;">
            <i class="fab fa-whatsapp"></i> Kirim Struk ke WhatsApp
        </h3>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="customer_phone">Nomor WhatsApp Customer</label>
                <input type="text" id="customer_phone" name="customer_phone" 
                       class="form-control" value="<?php echo htmlspecialchars($payment['customer_phone']); ?>" 
                       placeholder="6281234567890" required>
                <small style="color: #666;">Format: 6281234567890 (tanpa + dan spasi)</small>
            </div>
            
            <div class="form-group">
                <label>Pratinjau Pesan:</label>
                <div style="background: white; padding: 10px; border-radius: 5px; font-size: 12px; max-height: 200px; overflow-y: auto;">
                    <?php echo nl2br(htmlspecialchars($whatsapp_message)); ?>
                </div>
            </div>
            
            <div style="text-align: center;">
                <button type="submit" name="send_whatsapp" class="btn btn-whatsapp">
                    <i class="fab fa-whatsapp"></i> Kirim Sekarang
                </button>
                <button type="button" class="btn btn-back" onclick="document.getElementById('whatsappForm').style.display='none'">
                    Batal
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if (isset($_POST['send_whatsapp'])): ?>
    <div class="success-message no-print">
        <i class="fas fa-check-circle"></i> Struk berhasil dikirim ke WhatsApp!
        <br>
        <small>Membuka WhatsApp web...</small>
    </div>
    
    <script>
        setTimeout(function() {
            const phone = '<?php echo $_POST["customer_phone"]; ?>';
            const message = `<?php echo rawurlencode($whatsapp_message); ?>`;
            const whatsappUrl = `https://web.whatsapp.com/send?phone=${phone}&text=${message}`;
            window.open(whatsappUrl, '_blank');
        }, 1000);
    </script>
    <?php endif; ?>

    <div class="receipt">
        <!-- Header -->
        <div class="header">
            <div class="company-name">ZTech Indonesia</div>
            <div class="company-address">
                Jl. Keputih Perintis 2 No. 12<br>
                Surabaya - Jawa Timur<br>
                Telp: 0857 1875 8296
            </div>
        </div>

        <!-- Receipt Title -->
        <div class="receipt-title">INVOICE</div>

        <!-- Payment Info -->
        <div class="item">
            <span class="item-label">No. Transaksi:</span>
            <?php echo sprintf('PAY%06d', $payment['id']); ?>
        </div>
        <div class="item">
            <span class="item-label">Tanggal:</span>
            <?php echo date('d/m/Y H:i', strtotime($payment['payment_date'])); ?>
        </div>

        <div class="divider"></div>

        <!-- Order Info -->
        <div class="item">
            <span class="item-label">Customer:</span>
            <?php echo htmlspecialchars($payment['customer_name']); ?>
        </div>
        <div class="item">
            <span class="item-label">Project:</span>
            <?php echo htmlspecialchars($payment['project_name']); ?>
        </div>
        <div class="item">
            <span class="item-label">Layanan:</span>
            <?php echo $order_types[$payment['order_type']]; ?>
        </div>

        <div class="divider"></div>

        <!-- Payment Details -->
        <div class="item">
            <span class="item-label">Tipe Bayar:</span>
            <?php echo $payment_types[$payment['payment_type']]; ?>
        </div>
        <div class="item">
            <span class="item-label">Metode:</span>
            <?php echo $payment_methods[$payment['payment_method']]; ?>
        </div>

        <?php if (!empty($payment['notes'])): ?>
        <div class="item">
            <span class="item-label">Catatan:</span>
            <?php echo htmlspecialchars($payment['notes']); ?>
        </div>
        <?php endif; ?>

        <div class="divider"></div>

        <!-- Amount -->
        <div class="amount">
            Rp <?php echo number_format($payment['amount'], 0, ',', '.'); ?>
        </div>

        <!-- Payment Summary -->
        <div class="item">
            <span class="item-label">Total Order:</span>
            Rp <?php echo number_format($payment['total_amount'], 0, ',', '.'); ?>
        </div>
        <div class="item">
            <span class="item-label">Total Dibayar:</span>
            Rp <?php echo number_format($total_paid, 0, ',', '.'); ?>
        </div>
        <div class="item">
            <span class="item-label">Sisa:</span>
            Rp <?php echo number_format($remaining, 0, ',', '.'); ?>
        </div>

        <div class="divider"></div>

        <!-- Bank Information & QR Code -->
        <div class="bank-info">
            <h4><i class="fas fa-qrcode"></i> PEMBAYARAN TRANSFER</h4>
            
            <div class="bank-selection">
                <label class="bank-option selected" onclick="selectBank('bri')">
                    <input type="radio" name="bank" value="bri" checked>
                    <div>BRI</div>
                </label>
                <label class="bank-option" onclick="selectBank('seabank')">
                    <input type="radio" name="bank" value="seabank">
                    <div>Seabank</div>
                </label>
            </div>

            <!-- BRI Account -->
            <div class="bank-account" id="bri-account">
                <div class="bank-name">BANK BRI</div>
                <div class="account-number">0553 0101 4865 534</div>
                <div class="account-name">IDRIS ZAKARIA</div>
                <div class="qr-code">
                    <div id="qrcode-bri"></div>
                    <div class="qr-instruction">Scan QR code untuk transfer</div>
                </div>
            </div>

            <!-- Seabank Account -->
            <div class="bank-account" id="seabank-account" style="display: none;">
                <div class="bank-name">SEABANK</div>
                <div class="account-number">9015 2254 7326</div>
                <div class="account-name">IDRIS ZAKARIA</div>
                <div class="qr-code">
                    <div id="qrcode-seabank"></div>
                    <div class="qr-instruction">Scan QR code untuk transfer</div>
                </div>
            </div>
        </div>

        <div class="divider"></div>

        <!-- Barcode -->
        <div class="barcode">
            *<?php echo sprintf('PAY%06d', $payment['id']); ?>*
        </div>

        <!-- Footer -->
        <div class="footer">
            Terima kasih atas kepercayaan Anda<br>
            Barang yang sudah dibeli tidak dapat dikembalikan<br>
            www.ztech-electronics.com
        </div>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 1000);
            
            // Generate QR Codes
            generateQRCode('bri');
            generateQRCode('seabank');
        };

        // After print, go back to payment page
        window.onafterprint = function() {
            setTimeout(function() {
                window.location.href = 'payment.php?order_id=<?php echo $payment['order_id']; ?>';
            }, 1000);
        };

        // Bank selection
        function selectBank(bank) {
            // Update radio buttons
            document.querySelectorAll('input[name="bank"]').forEach(radio => {
                radio.checked = radio.value === bank;
            });
            
            // Update UI
            document.querySelectorAll('.bank-option').forEach(option => {
                option.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // Show selected bank account
            document.getElementById('bri-account').style.display = bank === 'bri' ? 'block' : 'none';
            document.getElementById('seabank-account').style.display = bank === 'seabank' ? 'block' : 'none';
        }

        // Generate QR Code
        function generateQRCode(bank) {
            const amount = <?php echo $remaining; ?>;
            const bankInfo = {
                'bri': {
                    account: '055301014865534',
                    name: 'Idris Zakaria'
                },
                'seabank': {
                    account: '901522547326',
                    name: 'Idris Zakaria'
                }
            };
            
            // Create QR code data - format untuk mobile banking
            const qrData = `bank:${bankInfo[bank].account}|amount:${amount}|name:${bankInfo[bank].name}|desc:Pembayaran ZTech`;
            
            // Generate QR Code
            QRCode.toCanvas(document.getElementById(`qrcode-${bank}`), qrData, {
                width: 150,
                height: 150,
                colorDark: "#000000",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            }, function(error) {
                if (error) console.error(error);
            });
        }
    </script>
</body>
</html>