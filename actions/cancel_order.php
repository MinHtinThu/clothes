<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to cancel orders']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$userId = $_SESSION['user_id'];

if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order']);
    exit();
}

try {
    $pdo = getConnection();
    
    // Check if order exists and belongs to user
    $orderStmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
    $orderStmt->execute([$orderId, $userId]);
    $order = $orderStmt->fetch();
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit();
    }
    
    // Check if order can be cancelled (only pending orders)
    if ($order['status'] !== 'pending') {
        echo json_encode(['success' => false, 'message' => 'Order cannot be cancelled. It is already being processed.']);
        exit();
    }
    
    $pdo->beginTransaction();
    
    // Get order items to restore stock
    $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$orderId]);
    $orderItems = $itemsStmt->fetchAll();
    
    // Restore product stock
    foreach ($orderItems as $item) {
        $updateStockStmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $updateStockStmt->execute([$item['quantity'], $item['product_id']]);
    }
    
    // Update order status
    $updateOrderStmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
    $updateOrderStmt->execute([$orderId]);
    
    // Add tracking entry
    $trackingStmt = $pdo->prepare("
        INSERT INTO tracking (order_id, status, message) 
        VALUES (?, 'Order Cancelled', 'Order has been cancelled by customer request')
    ");
    $trackingStmt->execute([$orderId]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Order cancelled successfully'
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error cancelling order']);
}
?>