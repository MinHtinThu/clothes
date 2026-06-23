<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';

// Get dashboard statistics
$stats = getDashboardStats();
?>

<!-- Dashboard Stats Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Sales
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo formatCurrency($stats['total_sales']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-currency-dollar fa-2x text-gray-300" style="font-size: 2rem; color: var(--primary-color);"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Total Orders
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo number_format($stats['total_orders']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-cart-check fa-2x text-gray-300" style="font-size: 2rem; color: #28a745;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Total Users
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo number_format($stats['total_users']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-people fa-2x text-gray-300" style="font-size: 2rem; color: #17a2b8;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Low Stock Items
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo number_format($stats['low_stock']); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-exclamation-triangle fa-2x text-gray-300" style="font-size: 2rem; color: #ffc107;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="/clothes/admin/products.php?action=add" class="btn btn-primary w-100">
                            <i class="bi bi-plus-circle me-2"></i>Add Product
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="/clothes/admin/orders.php?status=pending" class="btn btn-warning w-100">
                            <i class="bi bi-clock me-2"></i>Pending Orders (<?php echo $stats['pending_orders']; ?>)
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="/clothes/admin/inventory.php?filter=low_stock" class="btn btn-danger w-100">
                            <i class="bi bi-exclamation-triangle me-2"></i>Low Stock Alert
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="/clothes/admin/coupons.php?action=add" class="btn btn-success w-100">
                            <i class="bi bi-percent me-2"></i>Create Coupon
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders and Low Stock Products -->
<div class="row">
    <!-- Recent Orders -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Orders</h5>
                <a href="/clothes/admin/orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($stats['recent_orders'])): ?>
                <div class="text-center py-4">
                    <i class="bi bi-cart-x text-muted" style="font-size: 3rem;"></i>
                    <p class="text-muted mt-2">No recent orders found</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats['recent_orders'] as $order): ?>
                            <tr>
                                <td><strong>#<?php echo $order['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></td>
                                <td><?php echo formatDate($order['created_at']); ?></td>
                                <td>
                                    <span class="badge <?php echo getOrderStatusBadge($order['status']); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatCurrency($order['total_price']); ?></td>
                                <td>
                                    <a href="/clothes/admin/orders.php?view=<?php echo $order['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Products -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Low Stock Alert</h5>
                <a href="/clothes/admin/inventory.php" class="btn btn-sm btn-outline-danger">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($stats['low_stock_products'])): ?>
                <div class="text-center py-4">
                    <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                    <p class="text-muted mt-2">All products are well stocked!</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($stats['low_stock_products'], 0, 5) as $product): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars($product['category_name'] ?? 'No Category'); ?></small>
                        </div>
                        <div class="text-end">
                            <span class="badge <?php echo getStockStatusBadge($product['stock']); ?>">
                                <?php echo $product['stock']; ?> left
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Additional Stats -->
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Order Status Overview</h5>
            </div>
            <div class="card-body">
                <?php
                try {
                    $pdo = getConnection();
                    $statusStmt = $pdo->query("
                        SELECT status, COUNT(*) as count 
                        FROM orders 
                        GROUP BY status 
                        ORDER BY count DESC
                    ");
                    $statusData = $statusStmt->fetchAll();
                } catch (Exception $e) {
                    $statusData = [];
                }
                ?>
                
                <?php if (empty($statusData)): ?>
                <p class="text-muted">No order data available</p>
                <?php else: ?>
                <div class="row">
                    <?php foreach ($statusData as $status): ?>
                    <div class="col-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-capitalize"><?php echo $status['status']; ?></span>
                            <span class="badge <?php echo getOrderStatusBadge($status['status']); ?>">
                                <?php echo $status['count']; ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>System Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 mb-2">
                        <strong>Total Products:</strong> <?php echo number_format($stats['total_products']); ?>
                    </div>
                    <div class="col-12 mb-2">
                        <strong>Server Time:</strong> <?php echo formatDateTime(date('Y-m-d H:i:s')); ?>
                    </div>
                    <div class="col-12 mb-2">
                        <strong>PHP Version:</strong> <?php echo PHP_VERSION; ?>
                    </div>
                    <div class="col-12 mb-2">
                        <strong>Admin:</strong> <?php echo htmlspecialchars($currentAdmin['name']); ?>
                    </div>
                    <div class="col-12">
                        <strong>Last Login:</strong> <?php echo formatDateTime(date('Y-m-d H:i:s')); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>