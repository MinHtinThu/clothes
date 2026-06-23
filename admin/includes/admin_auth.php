<?php
require_once __DIR__ . '/../../config/database.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Get current admin data
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'],
        'name' => $_SESSION['admin_name'],
        'email' => $_SESSION['admin_email']
    ];
}

// Require admin login - redirect if not logged in
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: /clothes/admin/login.php');
        exit();
    }
}

// Admin logout
function adminLogout() {
    if (isAdminLoggedIn()) {
        try {
            $pdo = getConnection();
            $logStmt = $pdo->prepare("INSERT INTO admin_activity_log (admin_id, action, details, ip_address) VALUES (?, 'logout', 'Admin logged out', ?)");
            $logStmt->execute([$_SESSION['admin_id'], $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
        } catch (Exception $e) {
            // Log error but continue with logout
        }
    }
    
    // Clear all session data
    $_SESSION = [];
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy the session
    session_destroy();
}

// Log admin activity
function logAdminActivity($action, $table_name = null, $record_id = null, $description = null) {
    if (!isAdminLoggedIn()) {
        return false;
    }
    
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("INSERT INTO admin_activity_log (admin_id, action, table_name, record_id, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['admin_id'],
            $action,
            $table_name,
            $record_id,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Get dashboard statistics
function getDashboardStats() {
    try {
        $pdo = getConnection();
        
        // Total sales
        $salesStmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) as total_sales FROM orders WHERE status != 'cancelled'");
        $totalSales = $salesStmt->fetch()['total_sales'];
        
        // Total users
        $usersStmt = $pdo->query("SELECT COUNT(*) as total_users FROM users WHERE role = 'user'");
        $totalUsers = $usersStmt->fetch()['total_users'];
        
        // Total orders
        $ordersStmt = $pdo->query("SELECT COUNT(*) as total_orders FROM orders");
        $totalOrders = $ordersStmt->fetch()['total_orders'];
        
        // Pending orders
        $pendingStmt = $pdo->query("SELECT COUNT(*) as pending_orders FROM orders WHERE status = 'pending'");
        $pendingOrders = $pendingStmt->fetch()['pending_orders'];
        
        // Low stock products
        $lowStockStmt = $pdo->query("SELECT COUNT(*) as low_stock FROM products WHERE stock < 5");
        $lowStock = $lowStockStmt->fetch()['low_stock'];
        
        // Total products
        $productsStmt = $pdo->query("SELECT COUNT(*) as total_products FROM products");
        $totalProducts = $productsStmt->fetch()['total_products'];
        
        // Recent orders
        $recentOrdersStmt = $pdo->prepare("
            SELECT o.*, u.name as customer_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            ORDER BY o.created_at DESC 
            LIMIT 5
        ");
        $recentOrdersStmt->execute();
        $recentOrders = $recentOrdersStmt->fetchAll();
        
        // Low stock products details
        $lowStockProductsStmt = $pdo->query("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.stock < 5 
            ORDER BY p.stock ASC 
            LIMIT 10
        ");
        $lowStockProducts = $lowStockProductsStmt->fetchAll();
        
        return [
            'total_sales' => $totalSales,
            'total_users' => $totalUsers,
            'total_orders' => $totalOrders,
            'pending_orders' => $pendingOrders,
            'low_stock' => $lowStock,
            'total_products' => $totalProducts,
            'recent_orders' => $recentOrders,
            'low_stock_products' => $lowStockProducts
        ];
    } catch (Exception $e) {
        return [
            'total_sales' => 0,
            'total_users' => 0,
            'total_orders' => 0,
            'pending_orders' => 0,
            'low_stock' => 0,
            'total_products' => 0,
            'recent_orders' => [],
            'low_stock_products' => []
        ];
    }
}

// Format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Format date
function formatDate($date) {
    return date('M j, Y', strtotime($date));
}

// Format datetime
function formatDateTime($datetime) {
    return date('M j, Y g:i A', strtotime($datetime));
}

// Get order status badge class
function getOrderStatusBadge($status) {
    switch ($status) {
        case 'pending':
            return 'bg-warning';
        case 'processing':
            return 'bg-info';
        case 'shipped':
            return 'bg-primary';
        case 'delivered':
            return 'bg-success';
        case 'cancelled':
            return 'bg-danger';
        default:
            return 'bg-secondary';
    }
}

// Get stock status badge class
function getStockStatusBadge($stock) {
    if ($stock <= 0) {
        return 'bg-danger';
    } elseif ($stock < 5) {
        return 'bg-warning';
    } elseif ($stock < 10) {
        return 'bg-info';
    } else {
        return 'bg-success';
    }
}

// Get coupon status badge class
function getCouponStatusBadge($status) {
    switch ($status) {
        case 'active': return 'bg-success';
        case 'expired': return 'bg-warning';
        case 'inactive': return 'bg-secondary';
        case 'used_up': return 'bg-danger';
        default: return 'bg-secondary';
    }
}

// Get review status badge class
function getReviewStatusBadge($status) {
    switch ($status) {
        case 'approved': return 'bg-success';
        case 'rejected': return 'bg-danger';
        case 'pending': return 'bg-warning';
        default: return 'bg-secondary';
    }
}

// Sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Generate random string
function generateRandomString($length = 10) {
    return substr(str_shuffle(str_repeat($x='0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/strlen($x)) )),1,$length);
}
?>