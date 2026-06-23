<?php
$pageTitle = 'Coupons Management';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_coupon'])) {
        $code = strtoupper(trim($_POST['code']));
        $discountPercent = intval($_POST['discount_percent']);
        $validUntil = $_POST['valid_until'];
        $usageLimit = intval($_POST['usage_limit']);
        $minOrderAmount = floatval($_POST['min_order_amount'] ?? 0);
        $description = sanitizeInput($_POST['description']);
        
        // Validation
        if (empty($code) || strlen($code) < 3) {
            $error = 'Coupon code must be at least 3 characters long.';
        } elseif ($discountPercent < 1 || $discountPercent > 100) {
            $error = 'Discount percentage must be between 1 and 100.';
        } elseif ($usageLimit < 1) {
            $error = 'Usage limit must be at least 1.';
        } elseif (strtotime($validUntil) <= time()) {
            $error = 'Valid until date must be in the future.';
        } else {
            try {
                // Check if code already exists
                $checkStmt = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
                $checkStmt->execute([$code]);
                
                if ($checkStmt->fetch()) {
                    $error = 'Coupon code already exists.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO coupons (code, discount_percent, valid_until, usage_limit, min_order_amount, description, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([$code, $discountPercent, $validUntil, $usageLimit, $minOrderAmount, $description]);
                    
                    logAdminActivity('create', 'coupons', $pdo->lastInsertId(), "Created coupon: $code");
                    $success = 'Coupon created successfully!';
                    $action = 'list';
                }
            } catch (Exception $e) {
                $error = 'Error creating coupon: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['edit_coupon'])) {
        $id = intval($_POST['id']);
        $code = strtoupper(trim($_POST['code']));
        $discountPercent = intval($_POST['discount_percent']);
        $validUntil = $_POST['valid_until'];
        $usageLimit = intval($_POST['usage_limit']);
        $minOrderAmount = floatval($_POST['min_order_amount'] ?? 0);
        $description = sanitizeInput($_POST['description']);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $isExpired = isset($_POST['is_expired']) ? 1 : 0;
        
        // If expired checkbox is checked, set valid_until to yesterday
        if ($isExpired) {
            $validUntil = date('Y-m-d', strtotime('-1 day'));
        }
        
        // Validation
        if (empty($code) || strlen($code) < 3) {
            $error = 'Coupon code must be at least 3 characters long.';
        } elseif ($discountPercent < 1 || $discountPercent > 100) {
            $error = 'Discount percentage must be between 1 and 100.';
        } elseif ($usageLimit < 1) {
            $error = 'Usage limit must be at least 1.';
        } else {
            try {
                // Check if code already exists (excluding current coupon)
                $checkStmt = $pdo->prepare("SELECT id FROM coupons WHERE code = ? AND id != ?");
                $checkStmt->execute([$code, $id]);
                
                if ($checkStmt->fetch()) {
                    $error = 'Coupon code already exists.';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE coupons 
                        SET code = ?, discount_percent = ?, valid_until = ?, usage_limit = ?, 
                            min_order_amount = ?, description = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$code, $discountPercent, $validUntil, $usageLimit, $minOrderAmount, $description, $isActive, $id]);
                    
                    logAdminActivity('update', 'coupons', $id, "Updated coupon: $code");
                    $success = 'Coupon updated successfully!';
                    $action = 'list';
                }
            } catch (Exception $e) {
                $error = 'Error updating coupon: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_coupon'])) {
        $id = intval($_POST['id']);
        
        try {
            // Get coupon details for logging
            $couponStmt = $pdo->prepare("SELECT code FROM coupons WHERE id = ?");
            $couponStmt->execute([$id]);
            $coupon = $couponStmt->fetch();
            
            if ($coupon) {
                $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
                $stmt->execute([$id]);
                
                logAdminActivity('delete', 'coupons', $id, "Deleted coupon: {$coupon['code']}");
                $success = 'Coupon deleted successfully!';
            } else {
                $error = 'Coupon not found.';
            }
        } catch (Exception $e) {
            $error = 'Error deleting coupon: ' . $e->getMessage();
        }
    }
}

// Get coupon for editing
if ($action === 'edit' && isset($_GET['id'])) {
    $couponId = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([$couponId]);
    $editCoupon = $stmt->fetch();
    
    if (!$editCoupon) {
        $error = 'Coupon not found.';
        $action = 'list';
    }
}

// Get coupons list with usage statistics
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $statusFilter = $_GET['status'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(c.code LIKE ? OR c.description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    switch ($statusFilter) {
        case 'active':
            $whereConditions[] = "c.is_active = 1 AND c.valid_until > NOW()";
            break;
        case 'expired':
            $whereConditions[] = "c.valid_until <= NOW()";
            break;
        case 'inactive':
            $whereConditions[] = "c.is_active = 0";
            break;
        case 'used_up':
            $whereConditions[] = "c.used_count >= c.usage_limit";
            break;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $stmt = $pdo->prepare("
        SELECT c.*, 
               CASE 
                   WHEN c.valid_until <= NOW() THEN 'expired'
                   WHEN c.is_active = 0 THEN 'inactive'
                   WHEN c.used_count >= c.usage_limit THEN 'used_up'
                   ELSE 'active'
               END as status
        FROM coupons c
        $whereClause
        ORDER BY c.created_at DESC
    ");
    $stmt->execute($params);
    $coupons = $stmt->fetchAll();
    
    // Get coupon statistics
    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_coupons,
            SUM(CASE WHEN is_active = 1 AND valid_until > NOW() AND used_count < usage_limit THEN 1 ELSE 0 END) as active_coupons,
            SUM(CASE WHEN valid_until <= NOW() THEN 1 ELSE 0 END) as expired_coupons,
            SUM(CASE WHEN used_count >= usage_limit THEN 1 ELSE 0 END) as used_up_coupons,
            SUM(used_count) as total_uses
        FROM coupons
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
<!-- Coupon Statistics -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-primary"><?php echo number_format($stats['total_coupons']); ?></h4>
                <small class="text-muted">Total Coupons</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-success"><?php echo number_format($stats['active_coupons']); ?></h4>
                <small class="text-muted">Active Coupons</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-warning"><?php echo number_format($stats['expired_coupons']); ?></h4>
                <small class="text-muted">Expired Coupons</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-info"><?php echo number_format($stats['total_uses']); ?></h4>
                <small class="text-muted">Total Uses</small>
            </div>
        </div>
    </div>
</div>

<!-- Coupons List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-ticket-perforated me-2"></i>Coupons</h5>
        <a href="?action=add" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Add Coupon
        </a>
    </div>
    
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <input type="hidden" name="action" value="list">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" placeholder="Search coupons..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo ($statusFilter === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="expired" <?php echo ($statusFilter === 'expired') ? 'selected' : ''; ?>>Expired</option>
                    <option value="inactive" <?php echo ($statusFilter === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    <option value="used_up" <?php echo ($statusFilter === 'used_up') ? 'selected' : ''; ?>>Used Up</option>
                </select>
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
        
        <!-- Coupons Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Discount</th>
                        <th>Valid Until</th>
                        <th>Usage</th>
                        <th>Min Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($coupons)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="bi bi-ticket-perforated text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No coupons found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($coupons as $coupon): ?>
                    <tr>
                        <td>
                            <strong class="text-primary"><?php echo htmlspecialchars($coupon['code']); ?></strong>
                            <?php if (!empty($coupon['description'])): ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($coupon['description']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-success"><?php echo $coupon['discount_percent']; ?>% OFF</span>
                        </td>
                        <td>
                            <?php echo formatDate($coupon['valid_until']); ?>
                            <?php if (strtotime($coupon['valid_until']) <= time()): ?>
                            <br><small class="text-danger">Expired</small>
                            <?php else: ?>
                            <br><small class="text-muted"><?php echo ceil((strtotime($coupon['valid_until']) - time()) / 86400); ?> days left</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="progress" style="height: 20px;">
                                <?php 
                                $usagePercent = ($coupon['usage_limit'] > 0) ? ($coupon['used_count'] / $coupon['usage_limit']) * 100 : 0;
                                $progressClass = $usagePercent >= 100 ? 'bg-danger' : ($usagePercent >= 80 ? 'bg-warning' : 'bg-info');
                                ?>
                                <div class="progress-bar <?php echo $progressClass; ?>" style="width: <?php echo min($usagePercent, 100); ?>%">
                                    <?php echo $coupon['used_count']; ?>/<?php echo $coupon['usage_limit']; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($coupon['min_order_amount'] > 0): ?>
                                <?php echo formatCurrency($coupon['min_order_amount']); ?>
                            <?php else: ?>
                                <span class="text-muted">No minimum</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo getCouponStatusBadge($coupon['status']); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $coupon['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="?action=edit&id=<?php echo $coupon['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteCoupon(<?php echo $coupon['id']; ?>, '<?php echo htmlspecialchars($coupon['code']); ?>')" 
                                        title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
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

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Coupon Form -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-ticket-perforated me-2"></i>
            <?php echo ($action === 'add') ? 'Add New Coupon' : 'Edit Coupon'; ?>
        </h5>
    </div>
    
    <div class="card-body">
        <form method="POST">
            <?php if ($action === 'edit'): ?>
            <input type="hidden" name="id" value="<?php echo $editCoupon['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="code" class="form-label">Coupon Code *</label>
                        <input type="text" class="form-control" id="code" name="code" 
                               value="<?php echo htmlspecialchars($editCoupon['code'] ?? ''); ?>" 
                               placeholder="e.g., SAVE20" style="text-transform: uppercase;" required>
                        <div class="form-text">Use uppercase letters and numbers only</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="discount_percent" class="form-label">Discount Percentage *</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="discount_percent" name="discount_percent" 
                                   value="<?php echo $editCoupon['discount_percent'] ?? ''; ?>" 
                                   min="1" max="100" required>
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="valid_until" class="form-label">Valid Until *</label>
                        <input type="date" class="form-control" id="valid_until" name="valid_until" 
                               value="<?php echo $editCoupon['valid_until'] ?? ''; ?>" 
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="usage_limit" class="form-label">Usage Limit *</label>
                        <input type="number" class="form-control" id="usage_limit" name="usage_limit" 
                               value="<?php echo $editCoupon['usage_limit'] ?? ''; ?>" 
                               min="1" required>
                        <div class="form-text">Maximum number of times this coupon can be used</div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="min_order_amount" class="form-label">Minimum Order Amount</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" id="min_order_amount" name="min_order_amount" 
                                   value="<?php echo $editCoupon['min_order_amount'] ?? '0'; ?>" 
                                   min="0" step="0.01">
                        </div>
                        <div class="form-text">Leave 0 for no minimum order requirement</div>
                    </div>
                </div>
                <?php if ($action === 'edit'): ?>
                <div class="col-md-6">
                    <div class="mb-3">
                        <div class="form-check mt-4">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($editCoupon['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active
                            </label>
                        </div>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="is_expired" name="is_expired" 
                                   <?php echo (strtotime($editCoupon['valid_until']) <= time()) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_expired">
                                Expired
                            </label>
                        </div>
                        <div class="form-text">Uncheck Active to temporarily disable this coupon. Expired shows if the coupon has passed its valid date.</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" 
                          placeholder="Optional description for internal use"><?php echo htmlspecialchars($editCoupon['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" name="<?php echo ($action === 'add') ? 'add_coupon' : 'edit_coupon'; ?>" class="btn btn-primary">
                    <i class="bi bi-check-circle me-2"></i>
                    <?php echo ($action === 'add') ? 'Create Coupon' : 'Update Coupon'; ?>
                </button>
                <a href="?action=list" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Back to List
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the coupon <strong id="deleteCouponCode"></strong>?</p>
                <p class="text-danger"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="id" id="deleteCouponId">
                    <button type="submit" name="delete_coupon" class="btn btn-danger">
                        <i class="bi bi-trash me-2"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteCoupon(id, code) {
    document.getElementById('deleteCouponId').value = id;
    document.getElementById('deleteCouponCode').textContent = code;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Auto-generate coupon code
document.addEventListener('DOMContentLoaded', function() {
    const codeInput = document.getElementById('code');
    if (codeInput && !codeInput.value) {
        const generateBtn = document.createElement('button');
        generateBtn.type = 'button';
        generateBtn.className = 'btn btn-outline-secondary btn-sm mt-1';
        generateBtn.innerHTML = '<i class="bi bi-shuffle"></i> Generate';
        generateBtn.onclick = function() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            let code = '';
            for (let i = 0; i < 8; i++) {
                code += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            codeInput.value = code;
        };
        codeInput.parentNode.appendChild(generateBtn);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>