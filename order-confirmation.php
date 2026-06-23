<?php
$pageTitle = 'Order Confirmation';
require_once 'includes/header.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: /clothes/auth/login.php');
    exit();
}

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId <= 0) {
    header('Location: /clothes/index.php');
    exit();
}

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Get order details
$orderStmt = $pdo->prepare("
    SELECT o.*, u.name as customer_name, u.email as customer_email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$orderStmt->execute([$orderId, $userId]);
$order = $orderStmt->fetch();

if (!$order) {
    header('Location: /clothes/index.php');
    exit();
}

// Get order items
$itemsStmt = $pdo->prepare("
    SELECT oi.*, p.name, p.image_url, p.size, p.color 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$itemsStmt->execute([$orderId]);
$orderItems = $itemsStmt->fetchAll();

// Calculate estimated delivery date (5 business days from now)
$estimatedDelivery = date('F j, Y', strtotime('+5 weekdays'));
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Success Message -->
            <div class="text-center mb-5">
                <div class="mb-4">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                </div>
                <h1 class="display-5 fw-bold text-success mb-3">Order Confirmed!</h1>
                <p class="lead text-muted">Thank you for your order. We've received your order and will begin processing it soon.</p>
            </div>
            
            <!-- Order Details Card -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h5>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-light text-dark">Order Placed</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold">Order Information</h6>
                            <p class="mb-1"><strong>Order Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                            <p class="mb-1"><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                            <p class="mb-1"><strong>Total Amount:</strong> <span class="text-primary fw-bold">$<?php echo number_format($order['total_price'], 2); ?></span></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold">Delivery Information</h6>
                            <p class="mb-1"><strong>Estimated Delivery:</strong> <?php echo $estimatedDelivery; ?></p>
                            <p class="mb-1"><strong>Shipping Address:</strong></p>
                            <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        </div>
                    </div>
                    
                    <!-- Order Items -->
                    <h6 class="fw-bold mb-3">Order Items</h6>
                    <div class="table-responsive">
                        <table class="table table-borderless">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Details</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="me-3" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            Size: <?php echo htmlspecialchars($item['size']); ?><br>
                                            Color: <?php echo htmlspecialchars($item['color']); ?>
                                        </small>
                                    </td>
                                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                                    <td class="text-end">$<?php echo number_format($item['price'], 2); ?></td>
                                    <td class="text-end fw-bold">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Next Steps -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">What's Next?</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-3">
                            <i class="bi bi-box-seam text-primary" style="font-size: 2rem;"></i>
                            <h6 class="mt-2">Processing</h6>
                            <small class="text-muted">We'll prepare your order for shipment</small>
                        </div>
                        <div class="col-md-4 text-center mb-3">
                            <i class="bi bi-truck text-primary" style="font-size: 2rem;"></i>
                            <h6 class="mt-2">Shipping</h6>
                            <small class="text-muted">Your order will be shipped within 1-2 business days</small>
                        </div>
                        <div class="col-md-4 text-center mb-3">
                            <i class="bi bi-house-door text-primary" style="font-size: 2rem;"></i>
                            <h6 class="mt-2">Delivery</h6>
                            <small class="text-muted">Estimated delivery: <?php echo $estimatedDelivery; ?></small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="row g-3">
                <div class="col-md-4">
                    <a href="/clothes/dashboard/orders.php" class="btn btn-primary w-100">
                        <i class="bi bi-list-ul me-2"></i>View All Orders
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="/clothes/dashboard/track-order.php?order_id=<?php echo $order['id']; ?>" class="btn btn-outline-primary w-100">
                        <i class="bi bi-geo-alt me-2"></i>Track Order
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="/clothes/shop.php" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-bag me-2"></i>Continue Shopping
                    </a>
                </div>
            </div>
            
            <!-- Contact Info -->
            <div class="alert alert-info mt-4">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h6 class="alert-heading mb-1">Need Help?</h6>
                        <p class="mb-0">If you have any questions about your order, please contact our customer service team.</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <a href="#" class="btn btn-outline-info btn-sm">Contact Support</a>
                    </div>
                </div>
            </div>
            
            <!-- Email Confirmation Notice -->
            <div class="text-center mt-4">
                <p class="text-muted">
                    <i class="bi bi-envelope me-1"></i>
                    A confirmation email has been sent to <strong><?php echo htmlspecialchars($order['customer_email']); ?></strong>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Print Order Button -->
<div class="d-print-none text-center mb-4">
    <button onclick="window.print()" class="btn btn-outline-secondary">
        <i class="bi bi-printer me-2"></i>Print Order Details
    </button>
</div>

<style>
@media print {
    .navbar, .footer, .d-print-none {
        display: none !important;
    }
    
    .container {
        max-width: 100% !important;
    }
    
    .card {
        border: 1px solid #dee2e6 !important;
        box-shadow: none !important;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>