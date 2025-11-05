<?php
// public/receipt_quick.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

$db = new Database();
$pdo = $db->getConnection();
$currentUserId = Auth::getCurrentUserId();

$order_id = $_GET['order_id'] ?? 0;

// Get latest payment for this order
$stmt = $pdo->prepare("
    SELECT p.*, o.customer_name, o.project_name, o.description, o.order_type, 
           o.total_amount, o.customer_phone
    FROM payments p 
    JOIN orders o ON p.order_id = o.id 
    WHERE p.order_id = ? AND o.user_id = ?
    ORDER BY p.created_at DESC 
    LIMIT 1
");
$stmt->execute([$order_id, $currentUserId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment || empty($payment['customer_phone'])) {
    die('Data pembayaran atau nomor WhatsApp tidak ditemukan!');
}

// Get payment history for this order
$stmt = $pdo->prepare("
    SELECT SUM(amount) as total_paid 
    FROM payments 
    WHERE order_id = ? AND id <= ?
");
$stmt->execute([$payment['order_id'], $payment['id']]);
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

// Redirect langsung ke WhatsApp
$phone_number = preg_replace('/[^0-9]/', '', $payment['customer_phone']);
if (substr($phone_number, 0, 1) === '0') {
    $phone_number = '62' . substr($phone_number, 1);
} elseif (substr($phone_number, 0, 2) !== '62') {
    $phone_number = '62' . $phone_number;
}

$encoded_message = rawurlencode($whatsapp_message);
$whatsapp_url = "https://web.whatsapp.com/send?phone={$phone_number}&text={$encoded_message}";

header("Location: $whatsapp_url");
exit;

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
?>