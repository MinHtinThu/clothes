<?php
$pageTitle = 'Categories Management';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';
$categoryId = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            try {
                // Check if category already exists
                $checkStmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                $checkStmt->execute([$name]);
                if ($checkStmt->fetch()) {
                    $error = 'Category with this name already exists.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                    $stmt->execute([$name, $description]);
                    
                    logAdminActivity('create', 'categories', $pdo->lastInsertId(), "Added category: $name");
                    $success = 'Category added successfully!';
                    $action = 'list';
                }
            } catch (Exception $e) {
                $error = 'Error adding category: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['edit_category'])) {
        $id = intval($_POST['id']);
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'Category name is required.';
        } else {
            try {
                // Check if another category with same name exists
                $checkStmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
                $checkStmt->execute([$name, $id]);
                if ($checkStmt->fetch()) {
                    $error = 'Another category with this name already exists.';
                } else {
                    $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                    $stmt->execute([$name, $description, $id]);
                    
                    logAdminActivity('update', 'categories', $id, "Updated category: $name");
                    $success = 'Category updated successfully!';
                    $action = 'list';
                }
            } catch (Exception $e) {
                $error = 'Error updating category: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_category'])) {
        $id = intval($_POST['id']);
        
        try {
            // Check if category has products
            $productCheckStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $productCheckStmt->execute([$id]);
            $productCount = $productCheckStmt->fetchColumn();
            
            if ($productCount > 0) {
                $error = "Cannot delete category. It has $productCount products assigned to it.";
            } else {
                // Get category name for logging
                $nameStmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                $nameStmt->execute([$id]);
                $categoryName = $nameStmt->fetchColumn();
                
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                
                logAdminActivity('delete', 'categories', $id, "Deleted category: $categoryName");
                $success = 'Category deleted successfully!';
            }
        } catch (Exception $e) {
            $error = 'Error deleting category: ' . $e->getMessage();
        }
    }
}

// Get category for editing
$category = null;
if ($action === 'edit' && $categoryId) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch();
    if (!$category) {
        $error = 'Category not found.';
        $action = 'list';
    }
}

// Get categories list with product counts
if ($action === 'list') {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.name
    ");
    $categories = $stmt->fetchAll();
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
<!-- Categories List -->
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-tags me-2"></i>Categories</h5>
                <a href="?action=add" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-2"></i>Add Category
                </a>
            </div>
            
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Products</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <i class="bi bi-tags text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No categories found</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($cat['description'] ?: 'No description'); ?>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $cat['product_count']; ?> products
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="?action=edit&id=<?php echo $cat['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($cat['product_count'] == 0): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="deleteCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name']); ?>')" 
                                                title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                title="Cannot delete - has products" disabled>
                                            <i class="bi bi-trash"></i>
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
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Category Statistics</h5>
            </div>
            <div class="card-body">
                <?php
                $totalCategories = count($categories);
                $totalProducts = array_sum(array_column($categories, 'product_count'));
                $categoriesWithProducts = count(array_filter($categories, function($cat) { return $cat['product_count'] > 0; }));
                $emptycategories = $totalCategories - $categoriesWithProducts;
                ?>
                
                <div class="row text-center">
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-primary mb-1"><?php echo $totalCategories; ?></h4>
                            <small class="text-muted">Total Categories</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-success mb-1"><?php echo $categoriesWithProducts; ?></h4>
                            <small class="text-muted">With Products</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <h4 class="text-warning mb-1"><?php echo $emptycategories; ?></h4>
                            <small class="text-muted">Empty Categories</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <h4 class="text-info mb-1"><?php echo $totalProducts; ?></h4>
                            <small class="text-muted">Total Products</small>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <h6 class="mb-3">Top Categories</h6>
                <?php
                $topCategories = array_slice(
                    array_filter($categories, function($cat) { return $cat['product_count'] > 0; }),
                    0, 5
                );
                usort($topCategories, function($a, $b) { return $b['product_count'] - $a['product_count']; });
                ?>
                
                <?php if (empty($topCategories)): ?>
                <p class="text-muted">No categories with products yet</p>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($topCategories as $topCat): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span><?php echo htmlspecialchars($topCat['name']); ?></span>
                        <span class="badge bg-primary"><?php echo $topCat['product_count']; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Category Form -->
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-<?php echo $action === 'add' ? 'plus-circle' : 'pencil'; ?> me-2"></i>
                    <?php echo $action === 'add' ? 'Add New Category' : 'Edit Category'; ?>
                </h5>
            </div>
            
            <div class="card-body">
                <form method="POST" onsubmit="return validateCategoryForm(this)">
                    <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>" 
                               placeholder="e.g., Dresses, Tops, Bottoms" required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" 
                                  placeholder="Brief description of this category..."><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                        <div class="form-text">Optional: Provide a brief description for this category</div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?action=list" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Back to List
                        </a>
                        <button type="submit" name="<?php echo $action; ?>_category" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>
                            <?php echo $action === 'add' ? 'Add Category' : 'Update Category'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Delete Category Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the category <strong id="categoryName"></strong>?</p>
                <p class="text-danger"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="id" id="deleteCategoryId">
                    <button type="submit" name="delete_category" class="btn btn-danger">
                        <i class="bi bi-trash me-2"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteCategory(id, name) {
    document.getElementById('categoryName').textContent = name;
    document.getElementById('deleteCategoryId').value = id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Validate category form before submission
function validateCategoryForm(form) {
    const name = form.querySelector('input[name="name"]').value.trim();
    
    if (!name) {
        alert('Category name is required.');
        return false;
    }
    
    return true;
}
</script>

<?php require_once 'includes/footer.php'; ?>