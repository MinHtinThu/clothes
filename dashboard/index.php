<?php
$pageTitle = 'Dashboard';
require_once '../includes/header.php';

// Redirect if not logged in
requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Get user statistics
$statsStmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM orders WHERE user_id = ?) as total_orders,
        (SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'pending') as pending_orders,
        (SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'delivered') as delivered_orders,
        (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) as wishlist_count,
        (SELECT COUNT(*) FROM cart WHERE user_id = ?) as cart_count,
        (SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE user_id = ? AND status != 'cancelled') as total_spent
");
$statsStmt->execute([$userId, $userId, $userId, $userId, $userId, $userId]);
$stats = $statsStmt->fetch();

// Get recent orders
$recentOrdersStmt = $pdo->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrdersStmt->execute([$userId]);
$recentOrders = $recentOrdersStmt->fetchAll();

// Get recent wishlist items
$recentWishlistStmt = $pdo->prepare("
    SELECT w.*, p.name, p.price, p.image_url
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    WHERE w.user_id = ? 
    ORDER BY w.created_at DESC 
    LIMIT 4
");
$recentWishlistStmt->execute([$userId]);
$recentWishlist = $recentWishlistStmt->fetchAll();

$currentUser = getCurrentUser();
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active">Dashboard</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-person-circle display-4" style="color: var(--primary-color);"></i>
                    </div>
                    <h5 class="card-title"><?php echo htmlspecialchars($currentUser['name']); ?></h5>
                    <p class="card-text text-muted"><?php echo htmlspecialchars($currentUser['email']); ?></p>
                    <small class="text-muted">Member since <?php echo date('F Y', strtotime($currentUser['created_at'])); ?></small>
                </div>
            </div>
            
            <div class="list-group mt-3">
                <a href="/clothes/dashboard/index.php" class="list-group-item list-group-item-action active">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
                <a href="/clothes/dashboard/orders.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-bag me-2"></i>My Orders
                    <?php if ($stats['pending_orders'] > 0): ?>
                    <span class="badge bg-primary rounded-pill float-end"><?php echo $stats['pending_orders']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="/clothes/dashboard/track-order.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-geo-alt me-2"></i>Track Orders
                </a>
                <a href="/clothes/wishlist.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-heart me-2"></i>Wishlist
                    <?php if ($stats['wishlist_count'] > 0): ?>
                    <span class="badge bg-danger rounded-pill float-end"><?php echo $stats['wishlist_count']; ?></span>
                    <?php endif; ?>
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
            <!-- Welcome Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="card-title">Welcome back, <?php echo htmlspecialchars(explode(' ', $currentUser['name'])[0]); ?>! 👋</h2>
                    <p class="card-text text-muted">Here's what's happening with your account today.</p>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="bi bi-bag-check text-primary" style="font-size: 2rem;"></i>
                            <h3 class="mt-2 mb-0"><?php echo $stats['total_orders']; ?></h3>
                            <p class="text-muted mb-0">Total Orders</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="bi bi-clock text-warning" style="font-size: 2rem;"></i>
                            <h3 class="mt-2 mb-0"><?php echo $stats['pending_orders']; ?></h3>
                            <p class="text-muted mb-0">Pending Orders</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="bi bi-heart-fill text-danger" style="font-size: 2rem;"></i>
                            <h3 class="mt-2 mb-0"><?php echo $stats['wishlist_count']; ?></h3>
                            <p class="text-muted mb-0">Wishlist Items</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <i class="bi bi-currency-dollar text-success" style="font-size: 2rem;"></i>
                            <h3 class="mt-2 mb-0">$<?php echo number_format($stats['total_spent'], 0); ?></h3>
                            <p class="text-muted mb-0">Total Spent</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Recent Orders -->
                <div class="col-lg-8 mb-4">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Orders</h5>
                            <a href="/clothes/dashboard/orders.php" class="btn btn-outline-primary btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentOrders)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-bag text-muted" style="font-size: 3rem;"></i>
                                <h6 class="mt-2">No orders yet</h6>
                                <p class="text-muted mb-3">Start shopping to see your orders here.</p>
                                <a href="/clothes/shop.php" class="btn btn-primary">Start Shopping</a>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Date</th>
                                            <th>Items</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td><strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                            <td><?php echo $order['item_count']; ?> item(s)</td>
                                            <td><strong>$<?php echo number_format($order['total_price'], 2); ?></strong></td>
                                            <td>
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
                                            </td>
                                            <td>
                                                <a href="/clothes/dashboard/track-order.php?order_id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm">Track</a>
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
                
                <!-- Quick Actions & Wishlist -->
                <div class="col-lg-4">
                    <!-- Quick Actions -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="/clothes/shop.php" class="btn btn-primary">
                                    <i class="bi bi-bag-plus me-2"></i>Shop Now
                                </a>
                                <a href="/clothes/cart.php" class="btn btn-outline-primary">
                                    <i class="bi bi-cart me-2"></i>View Cart
                                    <?php if ($stats['cart_count'] > 0): ?>
                                    <span class="badge bg-primary rounded-pill ms-1"><?php echo $stats['cart_count']; ?></span>
                                    <?php endif; ?>
                                </a>
                                <a href="/clothes/wishlist.php" class="btn btn-outline-danger">
                                    <i class="bi bi-heart me-2"></i>Wishlist
                                    <?php if ($stats['wishlist_count'] > 0): ?>
                                    <span class="badge bg-danger rounded-pill ms-1"><?php echo $stats['wishlist_count']; ?></span>
                                    <?php endif; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Wishlist -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Wishlist</h5>
                            <a href="/clothes/wishlist.php" class="btn btn-outline-primary btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentWishlist)): ?>
                            <div class="text-center py-3">
                                <i class="bi bi-heart text-muted" style="font-size: 2rem;"></i>
                                <p class="text-muted mt-2 mb-0">No wishlist items yet</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($recentWishlist as $item): ?>
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="me-3" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                <div class="flex-grow-1">
                                    <h6 class="mb-0"><?php echo htmlspecialchars(substr($item['name'], 0, 20)) . (strlen($item['name']) > 20 ? '...' : ''); ?></h6>
                                    <small class="text-primary">$<?php echo number_format($item['price'], 2); ?></small>
                                </div>
                                <a href="/clothes/product.php?id=<?php echo $item['product_id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>