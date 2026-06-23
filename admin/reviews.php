<?php
$pageTitle = 'Reviews Management';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $reviewId = intval($_POST['review_id']);
        $status = $_POST['status'];
        $adminResponse = sanitizeInput($_POST['admin_response'] ?? '');
        
        if (!in_array($status, ['pending', 'approved', 'rejected'])) {
            $error = 'Invalid status selected.';
        } else {
            try {
                // Get review details for logging
                $reviewStmt = $pdo->prepare("
                    SELECT r.*, u.name as user_name, p.name as product_name 
                    FROM reviews r 
                    JOIN users u ON r.user_id = u.id 
                    JOIN products p ON r.product_id = p.id 
                    WHERE r.id = ?
                ");
                $reviewStmt->execute([$reviewId]);
                $review = $reviewStmt->fetch();
                
                if (!$review) {
                    $error = 'Review not found.';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE reviews 
                        SET status = ?, admin_response = ?, moderated_at = NOW(), moderated_by = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$status, $adminResponse, $_SESSION['admin_id'], $reviewId]);
                    
                    logAdminActivity('update', 'reviews', $reviewId, 
                        "Review {$status} for product '{$review['product_name']}' by {$review['user_name']}");
                    
                    $success = "Review {$status} successfully!";
                }
            } catch (Exception $e) {
                $error = 'Error updating review: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_review'])) {
        $reviewId = intval($_POST['review_id']);
        
        try {
            // Get review details for logging
            $reviewStmt = $pdo->prepare("
                SELECT r.*, u.name as user_name, p.name as product_name 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                JOIN products p ON r.product_id = p.id 
                WHERE r.id = ?
            ");
            $reviewStmt->execute([$reviewId]);
            $review = $reviewStmt->fetch();
            
            if (!$review) {
                $error = 'Review not found.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
                $stmt->execute([$reviewId]);
                
                logAdminActivity('delete', 'reviews', $reviewId, 
                    "Deleted review for product '{$review['product_name']}' by {$review['user_name']}");
                
                $success = 'Review deleted successfully!';
            }
        } catch (Exception $e) {
            $error = 'Error deleting review: ' . $e->getMessage();
        }
    } elseif (isset($_POST['bulk_action'])) {
        $reviewIds = $_POST['review_ids'] ?? [];
        $bulkAction = $_POST['bulk_action_type'];
        
        if (empty($reviewIds)) {
            $error = 'No reviews selected.';
        } elseif (!in_array($bulkAction, ['approve', 'reject', 'delete'])) {
            $error = 'Invalid bulk action selected.';
        } else {
            try {
                $pdo->beginTransaction();
                $processedCount = 0;
                
                foreach ($reviewIds as $reviewId) {
                    $reviewId = intval($reviewId);
                    
                    if ($bulkAction === 'delete') {
                        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
                        $stmt->execute([$reviewId]);
                    } else {
                        $status = ($bulkAction === 'approve') ? 'approved' : 'rejected';
                        $stmt = $pdo->prepare("
                            UPDATE reviews 
                            SET status = ?, moderated_at = NOW(), moderated_by = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$status, $_SESSION['admin_id'], $reviewId]);
                    }
                    
                    $processedCount++;
                }
                
                $pdo->commit();
                logAdminActivity('bulk_update', 'reviews', 0, 
                    "Bulk {$bulkAction} applied to {$processedCount} reviews");
                
                $success = "Successfully {$bulkAction}d {$processedCount} reviews!";
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Error processing bulk action: ' . $e->getMessage();
            }
        }
    }
}

// Get reviews list with filters
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$ratingFilter = $_GET['rating'] ?? '';
$productFilter = $_GET['product'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(r.comment LIKE ? OR u.name LIKE ? OR p.name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($statusFilter)) {
    $whereConditions[] = "r.status = ?";
    $params[] = $statusFilter;
}

if (!empty($ratingFilter)) {
    $whereConditions[] = "r.rating = ?";
    $params[] = intval($ratingFilter);
}

if (!empty($productFilter)) {
    $whereConditions[] = "r.product_id = ?";
    $params[] = intval($productFilter);
}

if (!empty($dateFilter)) {
    switch ($dateFilter) {
        case 'today':
            $whereConditions[] = "DATE(r.created_at) = CURDATE()";
            break;
        case 'week':
            $whereConditions[] = "r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $whereConditions[] = "r.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$stmt = $pdo->prepare("
    SELECT r.*, u.name as user_name, u.email as user_email, 
           p.name as product_name, p.image_url as product_image,
           admin.name as moderator_name
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    JOIN products p ON r.product_id = p.id 
    LEFT JOIN admins admin ON r.moderated_by = admin.id
    $whereClause
    ORDER BY r.created_at DESC
");
$stmt->execute($params);
$reviews = $stmt->fetchAll();

// Get products for filter
$productsStmt = $pdo->query("
    SELECT p.id, p.name, COUNT(r.id) as review_count 
    FROM products p 
    LEFT JOIN reviews r ON p.id = r.product_id 
    GROUP BY p.id, p.name 
    HAVING review_count > 0
    ORDER BY p.name
");
$products = $productsStmt->fetchAll();

// Get review statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_reviews,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_reviews,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_reviews,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_reviews,
        AVG(rating) as average_rating,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recent_reviews
    FROM reviews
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

<!-- Review Statistics -->
<div class="row mb-4">
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-primary"><?php echo number_format($stats['total_reviews']); ?></h4>
                <small class="text-muted">Total Reviews</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-warning"><?php echo number_format($stats['pending_reviews']); ?></h4>
                <small class="text-muted">Pending</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-success"><?php echo number_format($stats['approved_reviews']); ?></h4>
                <small class="text-muted">Approved</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-danger"><?php echo number_format($stats['rejected_reviews']); ?></h4>
                <small class="text-muted">Rejected</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-info"><?php echo number_format($stats['average_rating'], 1); ?></h4>
                <small class="text-muted">Avg Rating</small>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-secondary"><?php echo number_format($stats['recent_reviews']); ?></h4>
                <small class="text-muted">This Week</small>
            </div>
        </div>
    </div>
</div>

<!-- Reviews Management -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-star me-2"></i>Reviews</h5>
        <div>
            <button type="button" class="btn btn-success me-2" onclick="showBulkActionModal()" id="bulkActionBtn" disabled>
                <i class="bi bi-check-square me-2"></i>Bulk Actions
            </button>
        </div>
    </div>
    
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-2">
                <input type="text" class="form-control" name="search" placeholder="Search..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo ($statusFilter === 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo ($statusFilter === 'approved') ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo ($statusFilter === 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="rating" class="form-select">
                    <option value="">All Ratings</option>
                    <option value="5" <?php echo ($ratingFilter === '5') ? 'selected' : ''; ?>>5 Stars</option>
                    <option value="4" <?php echo ($ratingFilter === '4') ? 'selected' : ''; ?>>4 Stars</option>
                    <option value="3" <?php echo ($ratingFilter === '3') ? 'selected' : ''; ?>>3 Stars</option>
                    <option value="2" <?php echo ($ratingFilter === '2') ? 'selected' : ''; ?>>2 Stars</option>
                    <option value="1" <?php echo ($ratingFilter === '1') ? 'selected' : ''; ?>>1 Star</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="product" class="form-select">
                    <option value="">All Products</option>
                    <?php foreach ($products as $product): ?>
                    <option value="<?php echo $product['id']; ?>" <?php echo ($productFilter == $product['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($product['name']); ?> (<?php echo $product['review_count']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="date" class="form-select">
                    <option value="">All Time</option>
                    <option value="today" <?php echo ($dateFilter === 'today') ? 'selected' : ''; ?>>Today</option>
                    <option value="week" <?php echo ($dateFilter === 'week') ? 'selected' : ''; ?>>This Week</option>
                    <option value="month" <?php echo ($dateFilter === 'month') ? 'selected' : ''; ?>>This Month</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i>
                </button>
            </div>
            <div class="col-md-1">
                <a href="?" class="btn btn-outline-secondary w-100" title="Clear Filters">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
        
        <!-- Reviews List -->
        <form id="reviewsForm">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            </th>
                            <th>Review</th>
                            <th>Product</th>
                            <th>Customer</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reviews)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="bi bi-star text-muted" style="font-size: 3rem;"></i>
                                <p class="text-muted mt-2">No reviews found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="review_ids[]" value="<?php echo $review['id']; ?>" 
                                       class="review-checkbox" onchange="updateBulkActionButton()">
                            </td>
                            <td>
                                <div class="mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?php echo ($i <= $review['rating']) ? '-fill text-warning' : ' text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="mb-1"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                <?php if (!empty($review['admin_response'])): ?>
                                <div class="mt-2 p-2 bg-light rounded">
                                    <small class="text-muted"><strong>Admin Response:</strong></small><br>
                                    <small><?php echo nl2br(htmlspecialchars($review['admin_response'])); ?></small>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo htmlspecialchars($review['product_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($review['product_name']); ?>" 
                                         class="img-thumbnail me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                    <div>
                                        <small><strong><?php echo htmlspecialchars($review['product_name']); ?></strong></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($review['user_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($review['user_email']); ?></small>
                                </div>
                            </td>
                            <td>
                                <span class="h5 text-warning"><?php echo $review['rating']; ?></span>
                                <small class="text-muted">/5</small>
                            </td>
                            <td>
                                <span class="badge <?php echo getReviewStatusBadge($review['status']); ?>">
                                    <?php echo ucfirst($review['status']); ?>
                                </span>
                                <?php if ($review['moderated_at']): ?>
                                <br><small class="text-muted">by <?php echo htmlspecialchars($review['moderator_name'] ?? 'Unknown'); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small><?php echo formatDate($review['created_at']); ?></small>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            onclick="moderateReview(<?php echo $review['id']; ?>, '<?php echo htmlspecialchars($review['product_name']); ?>', '<?php echo htmlspecialchars($review['user_name']); ?>', '<?php echo $review['status']; ?>', '<?php echo htmlspecialchars($review['admin_response']); ?>')" 
                                            title="Moderate">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                            onclick="deleteReview(<?php echo $review['id']; ?>, '<?php echo htmlspecialchars($review['product_name']); ?>', '<?php echo htmlspecialchars($review['user_name']); ?>')" 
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
        </form>
    </div>
</div>

<!-- Moderate Review Modal -->
<div class="modal fade" id="moderateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Moderate Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="review_id" id="moderateReviewId">
                    <div class="mb-3">
                        <label class="form-label">Product</label>
                        <p class="form-control-plaintext" id="moderateProductName"></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Customer</label>
                        <p class="form-control-plaintext" id="moderateUserName"></p>
                    </div>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="admin_response" class="form-label">Admin Response (Optional)</label>
                        <textarea class="form-control" id="admin_response" name="admin_response" rows="3" 
                                  placeholder="Optional response to the customer..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Review Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this review?</p>
                <div class="alert alert-info">
                    <strong>Product:</strong> <span id="deleteProductName"></span><br>
                    <strong>Customer:</strong> <span id="deleteUserName"></span>
                </div>
                <p class="text-danger"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="review_id" id="deleteReviewId">
                    <button type="submit" name="delete_review" class="btn btn-danger">
                        <i class="bi bi-trash me-2"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Action Modal -->
<div class="modal fade" id="bulkActionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Actions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="bulk_action_type" class="form-label">Action</label>
                        <select class="form-select" id="bulk_action_type" name="bulk_action_type" required>
                            <option value="">Select action...</option>
                            <option value="approve">Approve Selected</option>
                            <option value="reject">Reject Selected</option>
                            <option value="delete">Delete Selected</option>
                        </select>
                    </div>
                    <p class="text-muted">This action will be applied to <span id="selectedCount">0</span> selected reviews.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="bulk_action" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Apply
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function moderateReview(id, productName, userName, currentStatus, adminResponse) {
    document.getElementById('moderateReviewId').value = id;
    document.getElementById('moderateProductName').textContent = productName;
    document.getElementById('moderateUserName').textContent = userName;
    document.getElementById('status').value = currentStatus;
    document.getElementById('admin_response').value = adminResponse;
    new bootstrap.Modal(document.getElementById('moderateModal')).show();
}

function deleteReview(id, productName, userName) {
    document.getElementById('deleteReviewId').value = id;
    document.getElementById('deleteProductName').textContent = productName;
    document.getElementById('deleteUserName').textContent = userName;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.review-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
    updateBulkActionButton();
}

function updateBulkActionButton() {
    const checkboxes = document.querySelectorAll('.review-checkbox:checked');
    const bulkActionBtn = document.getElementById('bulkActionBtn');
    bulkActionBtn.disabled = checkboxes.length === 0;
}

function showBulkActionModal() {
    const checkboxes = document.querySelectorAll('.review-checkbox:checked');
    if (checkboxes.length === 0) return;
    
    // Add selected review IDs to the form
    const form = document.querySelector('#bulkActionModal form');
    const existingInputs = form.querySelectorAll('input[name="review_ids[]"]');
    existingInputs.forEach(input => input.remove());
    
    checkboxes.forEach(checkbox => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'review_ids[]';
        input.value = checkbox.value;
        form.appendChild(input);
    });
    
    document.getElementById('selectedCount').textContent = checkboxes.length;
    new bootstrap.Modal(document.getElementById('bulkActionModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>