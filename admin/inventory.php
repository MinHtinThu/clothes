<?php
$pageTitle = 'Inventory Management';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_stock'])) {
        $productId = intval($_POST['product_id']);
        $newStock = intval($_POST['new_stock']);
        $reason = sanitizeInput($_POST['reason']);
        
        if ($newStock < 0) {
            $error = 'Stock quantity cannot be negative.';
        } else {
            try {
                // Get current stock and product name
                $productStmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = ?");
                $productStmt->execute([$productId]);
                $product = $productStmt->fetch();
                
                if (!$product) {
                    $error = 'Product not found.';
                } else {
                    $oldStock = $product['stock'];
                    $difference = $newStock - $oldStock;
                    
                    // Update stock
                    $updateStmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
                    $updateStmt->execute([$newStock, $productId]);
                    
                    // Log the change
                    $logMessage = "Stock updated from $oldStock to $newStock (" . 
                                ($difference >= 0 ? '+' : '') . "$difference). Reason: $reason";
                    
                    logAdminActivity('update', 'products', $productId, $logMessage);
                    $success = "Stock updated successfully for {$product['name']}!";
                }
            } catch (Exception $e) {
                $error = 'Error updating stock: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['bulk_update'])) {
        $updates = $_POST['stock_updates'] ?? [];
        $reason = sanitizeInput($_POST['bulk_reason']);
        
        if (empty($updates)) {
            $error = 'No stock updates provided.';
        } else {
            try {
                $pdo->beginTransaction();
                $updatedCount = 0;
                
                foreach ($updates as $productId => $newStock) {
                    $productId = intval($productId);
                    $newStock = intval($newStock);
                    
                    if ($newStock >= 0) {
                        // Get current stock
                        $productStmt = $pdo->prepare("SELECT name, stock FROM products WHERE id = ?");
                        $productStmt->execute([$productId]);
                        $product = $productStmt->fetch();
                        
                        if ($product && $product['stock'] != $newStock) {
                            $oldStock = $product['stock'];
                            $difference = $newStock - $oldStock;
                            
                            // Update stock
                            $updateStmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
                            $updateStmt->execute([$newStock, $productId]);
                            
                            // Log the change
                            $logMessage = "Bulk update: Stock changed from $oldStock to $newStock (" . 
                                        ($difference >= 0 ? '+' : '') . "$difference). Reason: $reason";
                            
                            logAdminActivity('update', 'products', $productId, $logMessage);
                            $updatedCount++;
                        }
                    }
                }
                
                $pdo->commit();
                $success = "Successfully updated stock for $updatedCount products!";
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error updating stock: ' . $e->getMessage();
            }
        }
    }
}

// Get inventory data with filters
$categoryFilter = $_GET['category'] ?? '';
$stockFilter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';

$whereConditions = [];
$params = [];

if (!empty($categoryFilter)) {
    $whereConditions[] = "p.category_id = ?";
    $params[] = $categoryFilter;
}

if (!empty($search)) {
    $whereConditions[] = "(p.name LIKE ? OR p.brand LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

switch ($stockFilter) {
    case 'low_stock':
        $whereConditions[] = "p.stock < 5 AND p.stock > 0";
        break;
    case 'out_of_stock':
        $whereConditions[] = "p.stock = 0";
        break;
    case 'overstocked':
        $whereConditions[] = "p.stock > 50";
        break;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name,
           COALESCE(SUM(oi.quantity), 0) as total_sold
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON oi.order_id = o.id AND o.status != 'cancelled'
    $whereClause
    GROUP BY p.id
    ORDER BY p.stock ASC, p.name
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for filter
$categoriesStmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $categoriesStmt->fetchAll();

// Get inventory statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_products,
        SUM(stock) as total_stock_units,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock,
        SUM(CASE WHEN stock < 5 AND stock > 0 THEN 1 ELSE 0 END) as low_stock,
        SUM(CASE WHEN stock > 50 THEN 1 ELSE 0 END) as overstocked,
        SUM(stock * price) as total_inventory_value
    FROM products
");
$stats = $statsStmt->fetch();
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

<!-- Inventory Statistics -->
<div class="row mb-4">
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-primary"><?php echo number_format($stats['total_products']); ?></h4>
                <small class="text-muted">Total Products</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-info"><?php echo number_format($stats['total_stock_units']); ?></h4>
                <small class="text-muted">Total Units</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-danger"><?php echo number_format($stats['out_of_stock']); ?></h4>
                <small class="text-muted">Out of Stock</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-warning"><?php echo number_format($stats['low_stock']); ?></h4>
                <small class="text-muted">Low Stock</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-secondary"><?php echo number_format($stats['overstocked']); ?></h4>
                <small class="text-muted">Overstocked</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-success"><?php echo formatCurrency($stats['total_inventory_value']); ?></h4>
                <small class="text-muted">Total Value</small>
            </div>
        </div>
    </div>
</div>

<!-- Inventory Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-boxes me-2"></i>Inventory</h5>
        <div>
            <button type="button" class="btn btn-success me-2" onclick="showBulkUpdateModal()">
                <i class="bi bi-pencil-square me-2"></i>Bulk Update
            </button>
            <a href="/clothes/admin/products.php?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle me-2"></i>Add Product
            </a>
        </div>
    </div>
    
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" placeholder="Search products..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo ($categoryFilter == $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="filter" class="form-select">
                    <option value="">All Stock Levels</option>
                    <option value="out_of_stock" <?php echo ($stockFilter === 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
                    <option value="low_stock" <?php echo ($stockFilter === 'low_stock') ? 'selected' : ''; ?>>Low Stock (< 5)</option>
                    <option value="overstocked" <?php echo ($stockFilter === 'overstocked') ? 'selected' : ''; ?>>Overstocked (> 50)</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
            <div class="col-md-1">
                <a href="?" class="btn btn-outline-secondary w-100" title="Clear Filters">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
        
        <!-- Inventory Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Current Stock</th>
                        <th>Status</th>
                        <th>Price</th>
                        <th>Total Value</th>
                        <th>Total Sold</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="bi bi-boxes text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No products found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($products as $product): ?>
                    <tr class="<?php echo ($product['stock'] == 0) ? 'table-danger' : (($product['stock'] < 5) ? 'table-warning' : ''); ?>">
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     class="img-thumbnail me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                <div>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                    <?php if ($product['featured']): ?>
                                    <span class="badge bg-warning ms-1">Featured</span>
                                    <?php endif; ?>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($product['brand']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'No Category'); ?></td>
                        <td>
                            <span class="h5 mb-0"><?php echo $product['stock']; ?></span>
                            <small class="text-muted d-block">units</small>
                        </td>
                        <td>
                            <span class="badge <?php echo getStockStatusBadge($product['stock']); ?>">
                                <?php 
                                if ($product['stock'] == 0) {
                                    echo 'Out of Stock';
                                } elseif ($product['stock'] < 5) {
                                    echo 'Low Stock';
                                } elseif ($product['stock'] > 50) {
                                    echo 'Overstocked';
                                } else {
                                    echo 'In Stock';
                                }
                                ?>
                            </span>
                        </td>
                        <td><?php echo formatCurrency($product['price']); ?></td>
                        <td><?php echo formatCurrency($product['price'] * $product['stock']); ?></td>
                        <td>
                            <span class="badge bg-info">
                                <?php echo number_format($product['total_sold']); ?> sold
                            </span>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        onclick="updateStock(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['stock']; ?>)" 
                                        title="Update Stock">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="/clothes/admin/products.php?action=edit&id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-outline-secondary" title="Edit Product">
                                    <i class="bi bi-gear"></i>
                                </a>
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

<!-- Update Stock Modal -->
<div class="modal fade" id="stockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="product_id" id="stockProductId">
                    <div class="mb-3">
                        <label class="form-label">Product</label>
                        <p class="form-control-plaintext" id="stockProductName"></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Current Stock</label>
                        <p class="form-control-plaintext" id="stockCurrentValue"></p>
                    </div>
                    <div class="mb-3">
                        <label for="newStock" class="form-label">New Stock Quantity</label>
                        <input type="number" class="form-control" id="newStock" name="new_stock" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason for Change</label>
                        <select class="form-select" id="reason" name="reason" required>
                            <option value="">Select reason...</option>
                            <option value="New stock received">New stock received</option>
                            <option value="Stock correction">Stock correction</option>
                            <option value="Damaged items removed">Damaged items removed</option>
                            <option value="Returned items">Returned items</option>
                            <option value="Manual adjustment">Manual adjustment</option>
                            <option value="Inventory count">Inventory count</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_stock" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Update Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Update Modal -->
<div class="modal fade" id="bulkUpdateModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Stock Update</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="bulkReason" class="form-label">Reason for Changes</label>
                        <select class="form-select" id="bulkReason" name="bulk_reason" required>
                            <option value="">Select reason...</option>
                            <option value="Bulk stock received">Bulk stock received</option>
                            <option value="Inventory count adjustment">Inventory count adjustment</option>
                            <option value="Seasonal stock update">Seasonal stock update</option>
                            <option value="Bulk correction">Bulk correction</option>
                        </select>
                    </div>
                    
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-sm">
                            <thead class="sticky-top bg-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Current Stock</th>
                                    <th>New Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <small>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong><br>
                                            <span class="text-muted"><?php echo htmlspecialchars($product['category_name'] ?? 'No Category'); ?></span>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStockStatusBadge($product['stock']); ?>">
                                            <?php echo $product['stock']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm" 
                                               name="stock_updates[<?php echo $product['id']; ?>]" 
                                               value="<?php echo $product['stock']; ?>" 
                                               min="0" style="width: 80px;">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="bulk_update" class="btn btn-success">
                        <i class="bi bi-check-circle me-2"></i>Update All
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateStock(productId, productName, currentStock) {
    document.getElementById('stockProductId').value = productId;
    document.getElementById('stockProductName').textContent = productName;
    document.getElementById('stockCurrentValue').textContent = currentStock + ' units';
    document.getElementById('newStock').value = currentStock;
    new bootstrap.Modal(document.getElementById('stockModal')).show();
}

function showBulkUpdateModal() {
    new bootstrap.Modal(document.getElementById('bulkUpdateModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>