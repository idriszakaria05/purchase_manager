<?php
// public/check_stock.php
require_once '../src/auth.php';
require_once '../src/db.php';

Auth::requireAuth();

header('Content-Type: application/json');

if (!isset($_GET['item'])) {
    echo json_encode(['error' => 'Item parameter required']);
    exit;
}

$item = $_GET['item'];
$currentUserId = Auth::getCurrentUserId();

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("
        SELECT 
            SUM(CASE WHEN transaction_type = 'in' THEN quantity ELSE -quantity END) as available_stock
        FROM purchases 
        WHERE user_id = ? AND item_name = ?
    ");
    $stmt->execute([$currentUserId, $item]);
    $stock = $stmt->fetchColumn();
    
    echo json_encode([
        'item' => $item,
        'available_stock' => $stock !== null ? (int)$stock : null
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>