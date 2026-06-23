<?php
$pageTitle = 'Orders Management';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';
$orderId = $_GET['id'] ?? $_GET['view'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $id = intval($_POST['id']);
        $newStatus = $_POST['status'];
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        
        if (!in_array($newStatus, $validStatuses)) {
            $error = 'Invalid status selected.';
        } else {
            try {
                $pdo->beginTransaction();
                
                // Get current order details
                $orderStmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
                $orderStmt->execute([$id]);
                $order = $orderStmt->fetch();
                
                if (!$order) {
                    throw new Exception('Order not found.');
                }
                
                $oldStatus = $order['status'];
                
                // Update order status
                $updateStmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $updateStmt->execute([$newStatus, $id]);
                
                // Add tracking entry
                $trackingStmt = $pdo->prepare("INSERT INTO tracking (order_id, status, message) VALUES (?, ?, ?)");
                $message = "Order status updated from '$oldStatus' to '$newStatus' by admin";
                $trackingStmt->execute([$id, $newStatus, $message]);
                
                // If order is cancelled, restore stock
                if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                    $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                    $itemsStmt->execute([$id]);
                    $items = $itemsStmt->fetchAll();
                    
                    foreach ($items as $item) {
                        $stockStmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                        $stockStmt->execute([$item['quantity'], $item['product_id']]);
                    }
                }
                
                $pdo->commit();
                logAdminActivity('update', 'orders', $id, "Updated order status from '$oldStatus' to '$newStatus'");
                $success = 'Order status updated successfully!';
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error updating order: ' . $e->getMessage();
            }
        }
    }
}

// Get order details for viewing
$order = null;
$orderItems = [];
$tracking = [];
if ($action === 'view' && $orderId) {
    try {
        // Get order with customer info
        $stmt = $pdo->prepare("
            SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        
        if ($order) {
            // Get order items
            $itemsStmt = $pdo->prepare("
                SELECT oi.*, p.name as product_name, p.image_url 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?
            ");
            $itemsStmt->execute([$orderId]);
            $orderItems = $itemsStmt->fetchAll();
            
            // Get tracking history
            $trackingStmt = $pdo->prepare("
                SELECT * FROM tracking 
                WHERE order_id = ? 
                ORDER BY updated_at ASC
            ");
            $trackingStmt->execute([$orderId]);
            $tracking = $trackingStmt->fetchAll();
        } else {
            $error = 'Order not found.';
            $action = 'list';
        }
    } catch (Exception $e) {
        $error = 'Error loading order details: ' . $e->getMessage();
        $action = 'list';
    }
}

// Get orders list with filters
if ($action === 'list') {
    $statusFilter = $_GET['status'] ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';
    $search = $_GET['search'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($statusFilter)) {
        $whereConditions[] = "o.status = ?";
        $params[] = $statusFilter;
    }
    
    if (!empty($dateFrom)) {
        $whereConditions[] = "DATE(o.created_at) >= ?";
        $params[] = $dateFrom;
    }
    
    if (!empty($dateTo)) {
        $whereConditions[] = "DATE(o.created_at) <= ?";
        $params[] = $dateTo;
    }
    
    if (!empty($search)) {
        $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ? OR o.id = ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $search;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $stmt = $pdo->prepare("
        SELECT o.*, u.name as customer_name, u.email as customer_email
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        $whereClause
        ORDER BY o.created_at DESC
    ");
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
    // Get order statistics
    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
            SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
            SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
            SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
            SUM(CASE WHEN status != 'cancelled' THEN total_price ELSE 0 END) as total_revenue
        FROM orders
    ");
    $stats = $statsStmt->fetch();
}
?>

<?php if ($error): ?>
<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success">
    <i class="bi bi-check-circle me-2"></i><?php echo $success; ?>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Order Statistics -->
<div class="row mb-4">
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-primary"><?php echo number_format($stats['total_orders']); ?></h4>
                <small class="text-muted">Total Orders</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-warning"><?php echo number_format($stats['pending_orders']); ?></h4>
                <small class="text-muted">Pending</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-info"><?php echo number_format($stats['processing_orders']); ?></h4>
                <small class="text-muted">Processing</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-primary"><?php echo number_format($stats['shipped_orders']); ?></h4>
                <small class="text-muted">Shipped</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-success"><?php echo number_format($stats['delivered_orders']); ?></h4>
                <small class="text-muted">Delivered</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-success"><?php echo formatCurrency($stats['total_revenue']); ?></h4>
                <small class="text-muted">Revenue</small>
            </div>
        </div>
    </div>
</div>

<!-- Orders List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-cart-check me-2"></i>Orders</h5>
    </div>
    
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <input type="hidden" name="action" value="list">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search orders..." 
                       value="<?php echo htmlspecialchars($search ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo ($statusFilter === 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo ($statusFilter === 'processing') ? 'selected' : ''; ?>>Processing</option>
                    <option value="shipped" <?php echo ($statusFilter === 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo ($statusFilter === 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo ($statusFilter === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_from" 
                       value="<?php echo htmlspecialchars($dateFrom ?? ''); ?>" placeholder="From Date">
            </div>
            <div class="col-md-2">
                <input type="date" class="form-control" name="date_to" 
                       value="<?php echo htmlspecialchars($dateTo ?? ''); ?>" placeholder="To Date">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
            <div class="col-md-1">
                <a href="?action=list" class="btn btn-outline-secondary w-100" title="Clear Filters">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
        
        <!-- Orders Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="bi bi-cart-x text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No orders found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                    <tr>
                        <td><strong>#<?php echo $ord['id']; ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($ord['customer_name'] ?? 'Guest'); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($ord['customer_email'] ?? ''); ?></small>
                        </td>
                        <td><?php echo formatDateTime($ord['created_at']); ?></td>
                        <td>
                            <span class="badge <?php echo getOrderStatusBadge($ord['status']); ?>">
                                <?php echo ucfirst($ord['status']); ?>
                            </span>
                        </td>
                        <td><?php echo formatCurrency($ord['total_price']); ?></td>
                        <td>
                            <span class="badge <?php echo (($ord['payment_status'] ?? 'pending') === 'paid') ? 'bg-success' : 'bg-warning'; ?>">
                                <?php echo ucfirst($ord['payment_status'] ?? 'pending'); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="?action=view&id=<?php echo $ord['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="View Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($ord['status'] !== 'delivered' && $ord['status'] !== 'cancelled'): ?>
                                <button type="button" class="btn btn-sm btn-outline-warning" 
                                        onclick="updateOrderStatus(<?php echo $ord['id']; ?>, '<?php echo $ord['status']; ?>')" 
                                        title="Update Status">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'view' && $order): ?>
<!-- Order Details -->
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Order #<?php echo $order['id']; ?></h5>
                <span class="badge <?php echo getOrderStatusBadge($order['status']); ?> fs-6">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>
            
            <div class="card-body">
                <!-- Order Items -->
                <h6 class="mb-3">Order Items</h6>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                             class="img-thumbnail me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                        <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo formatCurrency($item['price']); ?></td>
                                <td><?php echo formatCurrency($item['price'] * $item['quantity']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3">Total Amount</th>
                                <th><?php echo formatCurrency($order['total_price']); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Update Status Form -->
                <?php if ($order['status'] !== 'delivered' && $order['status'] !== 'cancelled'): ?>
                <hr>
                <h6 class="mb-3">Update Order Status</h6>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="id" value="<?php echo $order['id']; ?>">
                    <div class="col-md-6">
                        <select name="status" class="form-select" required>
                            <option value="pending" <?php echo ($order['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo ($order['status'] === 'processing') ? 'selected' : ''; ?>>Processing</option>
                            <option value="shipped" <?php echo ($order['status'] === 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                            <option value="delivered" <?php echo ($order['status'] === 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo ($order['status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <button type="submit" name="update_status" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Update Status
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Customer Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-person me-2"></i>Customer Information</h6>
            </div>
            <div class="card-body">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email'] ?? 'N/A'); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone'] ?? 'N/A'); ?></p>
                <p><strong>Order Date:</strong> <?php echo formatDateTime($order['created_at']); ?></p>
            </div>
        </div>
        
        <!-- Shipping Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-truck me-2"></i>Shipping Information</h6>
            </div>
            <div class="card-body">
                <p><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                <p><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                <p><strong>Payment Status:</strong> 
                    <span class="badge <?php echo (($order['payment_status'] ?? 'pending') === 'paid') ? 'bg-success' : 'bg-warning'; ?>">
                        <?php echo ucfirst($order['payment_status'] ?? 'pending'); ?>
                    </span>
                </p>
            </div>
        </div>
        
        <!-- Order Tracking -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Order Tracking</h6>
            </div>
            <div class="card-body">
                <?php if (empty($tracking)): ?>
                <p class="text-muted">No tracking information available</p>
                <?php else: ?>
                <div class="timeline">
                    <?php foreach ($tracking as $track): ?>
                    <div class="timeline-item mb-3">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <span class="badge <?php echo getOrderStatusBadge($track['status']); ?> rounded-pill">
                                    <i class="bi bi-check"></i>
                                </span>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1"><?php echo ucfirst($track['status']); ?></h6>
                                <p class="mb-1 small"><?php echo htmlspecialchars($track['message']); ?></p>
                                <small class="text-muted"><?php echo formatDateTime($track['updated_at']); ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="?action=list" class="btn btn-secondary w-100">
                <i class="bi bi-arrow-left me-2"></i>Back to Orders
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Update Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Order Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="statusOrderId">
                    <div class="mb-3">
                        <label for="statusSelect" class="form-label">New Status</label>
                        <select name="status" id="statusSelect" class="form-select" required>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateOrderStatus(orderId, currentStatus) {
    document.getElementById('statusOrderId').value = orderId;
    document.getElementById('statusSelect').value = currentStatus;
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>