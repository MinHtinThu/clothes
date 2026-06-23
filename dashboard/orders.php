<?php
$pageTitle = 'My Orders';
require_once '../includes/header.php';

// Redirect if not logged in
requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$whereConditions = ['o.user_id = ?'];
$params = [$userId];

if (!empty($status)) {
    $whereConditions[] = 'o.status = ?';
    $params[] = $status;
}

if (!empty($dateFrom)) {
    $whereConditions[] = 'DATE(o.created_at) >= ?';
    $params[] = $dateFrom;
}

if (!empty($dateTo)) {
    $whereConditions[] = 'DATE(o.created_at) <= ?';
    $params[] = $dateTo;
}

$whereClause = implode(' AND ', $whereConditions);

// Get orders with item count
$ordersStmt = $pdo->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count,
           (SELECT GROUP_CONCAT(p.name SEPARATOR ', ') 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = o.id 
            LIMIT 3) as item_names
    FROM orders o 
    WHERE $whereClause
    ORDER BY o.created_at DESC
");
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll();

// Get order statistics
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_orders,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
        COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing_orders,
        COUNT(CASE WHEN status = 'shipped' THEN 1 END) as shipped_orders,
        COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_orders,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders,
        COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_price END), 0) as total_spent
    FROM orders 
    WHERE user_id = ?
");
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch();
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="/clothes/dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active">My Orders</li>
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
                <a href="/clothes/dashboard/orders.php" class="list-group-item list-group-item-action active">
                    <i class="bi bi-bag me-2"></i>My Orders
                </a>
                <a href="/clothes/dashboard/track-order.php" class="list-group-item list-group-item-action">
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
                <h1 class="display-6 fw-bold" style="color: var(--accent-color);">My Orders</h1>
                <a href="/clothes/shop.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-2"></i>Shop More
                </a>
            </div>
            
            <!-- Order Statistics -->
            <div class="row g-3 mb-4">
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body py-3">
                            <h4 class="mb-0 text-primary"><?php echo $stats['total_orders']; ?></h4>
                            <small class="text-muted">Total</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body py-3">
                            <h4 class="mb-0 text-warning"><?php echo $stats['pending_orders']; ?></h4>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body py-3">
                            <h4 class="mb-0 text-info"><?php echo $stats['processing_orders']; ?></h4>
                            <small class="text-muted">Processing</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body py-3">
                            <h4 class="mb-0 text-primary"><?php echo $stats['shipped_orders']; ?></h4>
                            <small class="text-muted">Shipped</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body py-3">
                            <h4 class="mb-0 text-success"><?php echo $stats['delivered_orders']; ?></h4>
                            <small class="text-muted">Delivered</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body py-3">
                            <h4 class="mb-0 text-success">$<?php echo number_format($stats['total_spent'], 0); ?></h4>
                            <small class="text-muted">Spent</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Filter Orders</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="shipped" <?php echo $status === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                    <option value="delivered" <?php echo $status === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">From Date</label>
                                <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">To Date</label>
                                <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                    <a href="/clothes/dashboard/orders.php" class="btn btn-outline-secondary btn-sm">Clear</a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Orders List -->
            <?php if (empty($orders)): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-bag display-1 text-muted"></i>
                    <h3 class="mt-3">No orders found</h3>
                    <p class="text-muted mb-4">You haven't placed any orders yet or no orders match your filters.</p>
                    <a href="/clothes/shop.php" class="btn btn-primary btn-lg">Start Shopping</a>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Order History (<?php echo count($orders); ?> orders)</h5>
                </div>
                <div class="card-body p-0">
                    <?php foreach ($orders as $order): ?>
                    <div class="border-bottom p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center mb-2">
                                    <h5 class="mb-0 me-3">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h5>
                                    <?php
                                    $statusClass = [
                                        'pending' => 'warning',
                                        'processing' => 'info',
                                        'shipped' => 'primary',
                                        'delivered' => 'success',
                                        'cancelled' => 'danger'
                                    ];
                                    $class = $statusClass[$order['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $class; ?>"><?php echo ucfirst($order['status']); ?></span>
                                </div>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-calendar me-1"></i>
                                    Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                                </p>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-box me-1"></i>
                                    <?php echo $order['item_count']; ?> item(s): <?php echo htmlspecialchars($order['item_names']); ?>
                                    <?php if ($order['item_count'] > 3): ?>
                                    and more...
                                    <?php endif; ?>
                                </p>
                                <p class="text-muted mb-0">
                                    <i class="bi bi-credit-card me-1"></i>
                                    Payment: <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <h4 class="text-primary mb-3">$<?php echo number_format($order['total_price'], 2); ?></h4>
                                <div class="d-flex gap-2 justify-content-md-end">
                                    <a href="/clothes/dashboard/order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-eye me-1"></i>Details
                                    </a>
                                    <?php if (in_array($order['status'], ['pending', 'processing', 'shipped'])): ?>
                                    <a href="/clothes/dashboard/track-order.php?order_id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="bi bi-geo-alt me-1"></i>Track
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($order['status'] === 'delivered'): ?>
                                    <button class="btn btn-outline-success btn-sm" disabled>
                                        <i class="bi bi-check-circle me-1"></i>Delivered
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <?php if ($order['status'] === 'pending'): ?>
                                <div class="mt-2">
                                    <button class="btn btn-outline-danger btn-sm" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function cancelOrder(orderId) {
    if (confirm('Are you sure you want to cancel this order?')) {
        fetch('/clothes/actions/cancel_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `order_id=${orderId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error cancelling order');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error cancelling order');
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>