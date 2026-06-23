<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to manage wishlist']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$userId = $_SESSION['user_id'];

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product']);
    exit();
}

try {
    $pdo = getConnection();
    
    // Check if product exists
    $productStmt = $pdo->prepare("SELECT id, name FROM products WHERE id = ?");
    $productStmt->execute([$productId]);
    $product = $productStmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    // Check if item already exists in wishlist
    $wishlistStmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $wishlistStmt->execute([$userId, $productId]);
    $existingItem = $wishlistStmt->fetch();
    
    if ($existingItem) {
        // Remove from wishlist
        $deleteStmt = $pdo->prepare("DELETE FROM wishlist WHERE id = ?");
        $deleteStmt->execute([$existingItem['id']]);
        $action = 'removed';
        $message = 'Item removed from wishlist';
    } else {
        // Add to wishlist
        $insertStmt = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $insertStmt->execute([$userId, $productId]);
        $action = 'added';
        $message = 'Item added to wishlist';
    }
    
    // Get updated wishlist count
    $countStmt = $pdo->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
    $countStmt->execute([$userId]);
    $wishlistCount = $countStmt->fetch()['count'] ?? 0;
    
    echo json_encode([
        'success' => true, 
        'message' => $message,
        'action' => $action,
        'wishlist_count' => $wishlistCount
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error updating wishlist']);
}
?>