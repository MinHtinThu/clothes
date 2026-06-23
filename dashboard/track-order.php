<?php
$pageTitle = 'Track Order';
require_once '../includes/header.php';

// Redirect if not logged in
requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$selectedOrder = null;
$trackingData = [];
$orderItems = [];

// Get user's orders for dropdown
$ordersStmt = $pdo->prepare("
    SELECT id, created_at, status, total_price 
    FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$ordersStmt->execute([$userId]);
$userOrders = $ordersStmt->fetchAll();

if ($orderId > 0) {
    // Get order details
    $orderStmt = $pdo->prepare("
        SELECT o.*, u.name as customer_name 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $orderStmt->execute([$orderId, $userId]);
    $selectedOrder = $orderStmt->fetch();
    
    if ($selectedOrder) {
        // Get tracking data
        $trackingStmt = $pdo->prepare("
            SELECT * FROM tracking 
            WHERE order_id = ? 
            ORDER BY updated_at ASC
        ");
        $trackingStmt->execute([$orderId]);
        $trackingData = $trackingStmt->fetchAll();
        
        // Get order items
        $itemsStmt = $pdo->prepare("
            SELECT oi.*, p.name, p.image_url, p.size, p.color 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $itemsStmt->execute([$orderId]);
        $orderItems = $itemsStmt->fetchAll();
    }
}

// Define tracking steps
$trackingSteps = [
    'Order Placed' => 'Your order has been successfully placed',
    'Processing' => 'Your order is being prepared for shipment',
    'Shipped' => 'Your order has been shipped and is on the way',
    'Out for Delivery' => 'Your order is out for delivery',
    'Delivered' => 'Your order has been delivered'
];

// Calculate estimated delivery date
$estimatedDelivery = $selectedOrder ? date('F j, Y', strtotime($selectedOrder['created_at'] . ' +5 weekdays')) : '';
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="/clothes/dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active">Track Order</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="list-group">
                <a href="/clothes/dashboard/index.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
                <a href="/clothes/dashboard/orders.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-bag me-2"></i>My Orders
                </a>
                <a href="/clothes/dashboard/track-order.php" class="list-group-item list-group-item-action active">
                    <i class="bi bi-geo-alt me-2"></i>Track Orders
                </a>
                <a href="/clothes/wishlist.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-heart me-2"></i>Wishlist
                </a>
                <a href="/clothes/dashboard/profile.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-person me-2"></i>Profile Settings
                </a>
                <a href="/clothes/dashboard/change-password.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-key me-2"></i>Change Password
                </a>
                <a href="/clothes/auth/logout.php" class="list-group-item list-group-item-action text-danger">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="display-6 fw-bold" style="color: var(--accent-color);">Track Your Order</h1>
            </div>
            
            <!-- Order Selection -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Select Order to Track</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($userOrders)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-bag text-muted" style="font-size: 3rem;"></i>
                        <h6 class="mt-2">No orders to track</h6>
                        <p class="text-muted mb-3">You haven't placed any orders yet.</p>
                        <a href="/clothes/shop.php" class="btn btn-primary">Start Shopping</a>
                    </div>
                    <?php else: ?>
                    <form method="GET" action="">
                        <div class="row align-items-end">
                            <div class="col-md-8">
                                <label class="form-label">Choose an order:</label>
                                <select class="form-select" name="order_id" required>
                                    <option value="">Select an order...</option>
                                    <?php foreach ($userOrders as $order): ?>
                                    <option value="<?php echo $order['id']; ?>" <?php echo $orderId == $order['id'] ? 'selected' : ''; ?>>
                                        Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?> - 
                                        <?php echo date('M j, Y', strtotime($order['created_at'])); ?> - 
                                        $<?php echo number_format($order['total_price'], 2); ?> - 
                                        <?php echo ucfirst($order['status']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">Track Order</button>
                            </div>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($selectedOrder): ?>
            <!-- Order Information -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">Order #<?php echo str_pad($selectedOrder['id'], 6, '0', STR_PAD_LEFT); ?></h5>
                        </div>
                        <div class="col-auto">
                            <?php
                            $statusClass = [
                                'pending' => 'warning',
                                'processing' => 'info',
                                'shipped' => 'light',
                                'delivered' => 'success',
                                'cancelled' => 'danger'
                            ];
                            $class = $statusClass[$selectedOrder['status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?php echo $class; ?> text-dark"><?php echo ucfirst($selectedOrder['status']); ?></span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Order Date:</strong> <?php echo date('F j, Y g:i A', strtotime($selectedOrder['created_at'])); ?></p>
                            <p class="mb-1"><strong>Total Amount:</strong> $<?php echo number_format($selectedOrder['total_price'], 2); ?></p>
                            <p class="mb-0"><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $selectedOrder['payment_method'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1"><strong>Estimated Delivery:</strong> <?php echo $estimatedDelivery; ?></p>
                            <p class="mb-1"><strong>Shipping Address:</strong></p>
                            <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars($selectedOrder['shipping_address'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tracking Timeline -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Order Tracking</h5>
                </div>
                <div class="card-body">
                    <?php if ($selectedOrder['status'] === 'cancelled'): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-x-circle me-2"></i>
                        <strong>Order Cancelled</strong> - This order has been cancelled.
                    </div>
                    <?php endif; ?>
                    
                    <div class="timeline">
                        <?php 
                        $completedSteps = [];
                        foreach ($trackingData as $track) {
                            $completedSteps[] = $track['status'];
                        }
                        
                        $stepIndex = 0;
                        foreach ($trackingSteps as $stepName => $stepDesc): 
                            $isCompleted = in_array($stepName, $completedSteps);
                            $isCurrent = false;
                            
                            // Find if this is the current step
                            if ($isCompleted) {
                                foreach ($trackingData as $track) {
                                    if ($track['status'] === $stepName) {
                                        $isCurrent = ($track === end($trackingData));
                                        break;
                                    }
                                }
                            }
                            
                            $stepIndex++;
                        ?>
                        <div class="timeline-item <?php echo $isCompleted ? 'completed' : 'pending'; ?> <?php echo $isCurrent ? 'current' : ''; ?>">
                            <div class="timeline-marker">
                                <?php if ($isCompleted): ?>
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <?php else: ?>
                                <i class="bi bi-circle text-muted"></i>
                                <?php endif; ?>
                            </div>
                            <div class="timeline-content">
                                <h6 class="mb-1 <?php echo $isCompleted ? 'text-success' : 'text-muted'; ?>"><?php echo $stepName; ?></h6>
                                <p class="mb-1 <?php echo $isCompleted ? '' : 'text-muted'; ?>"><?php echo $stepDesc; ?></p>
                                <?php 
                                // Find the timestamp for this step
                                foreach ($trackingData as $track) {
                                    if ($track['status'] === $stepName) {
                                        echo '<small class="text-muted">' . date('M j, Y g:i A', strtotime($track['updated_at'])) . '</small>';
                                        if (!empty($track['message'])) {
                                            echo '<br><small class="text-muted">' . htmlspecialchars($track['message']) . '</small>';
                                        }
                                        break;
                                    }
                                }
                                ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Order Items -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Order Items</h5>
                </div>
                <div class="card-body">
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
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    padding-bottom: 30px;
}

.timeline-item:not(:last-child)::before {
    content: '';
    position: absolute;
    left: -19px;
    top: 30px;
    width: 2px;
    height: calc(100% - 10px);
    background-color: #dee2e6;
}

.timeline-item.completed:not(:last-child)::before {
    background-color: #28a745;
}

.timeline-marker {
    position: absolute;
    left: -30px;
    top: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: white;
    border-radius: 50%;
}

.timeline-content {
    margin-left: 10px;
}

.timeline-item.current .timeline-content h6 {
    color: var(--bs-primary) !important;
    font-weight: bold;
}
</style>

<?php require_once '../includes/footer.php'; ?>