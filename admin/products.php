<?php
$pageTitle = 'Products Management';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';
$productId = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $size = sanitizeInput($_POST['size'] ?? '');
        $color = sanitizeInput($_POST['color'] ?? '');
        $brand = sanitizeInput($_POST['brand'] ?? '');
        $categoryId = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // Handle image upload
        $imageUrl = '';
        if (isset($_FILES['product_image'])) {
            // Check for upload errors
            if ($_FILES['product_image']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['product_image']['error'] === UPLOAD_ERR_FORM_SIZE) {
                $error = 'Image file is too large. Please upload an image smaller than 5MB.';
            } elseif ($_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileInfo = pathinfo($_FILES['product_image']['name']);
            $extension = strtolower($fileInfo['extension']);
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($extension, $allowedExtensions)) {
                // Check file size (5MB limit)
                if ($_FILES['product_image']['size'] > 5 * 1024 * 1024) {
                    $error = 'Image file is too large. Please upload an image smaller than 5MB.';
                } else {
                    $fileName = uniqid('product_') . '.' . $extension;
                    $uploadPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['product_image']['tmp_name'], $uploadPath)) {
                        $imageUrl = 'uploads/products/' . $fileName;
                    } else {
                        $error = 'Failed to upload image.';
                    }
                }
            } else {
                $error = 'Invalid image format. Please use JPG, PNG, GIF, or WebP.';
            }
            }
        }
        
        // Simplified validation - only check required fields
        if (empty($name) || $price <= 0 || $stock < 0) {
            $error = 'Please fill in all required fields: Product Name and Price must be provided, Price must be greater than 0.';
        } elseif (empty($error)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO products (name, description, price, stock, size, color, brand, category_id, image_url, featured) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $description, $price, $stock, $size, $color, $brand, $categoryId, $imageUrl, $featured]);
                
                logAdminActivity('create', 'products', $pdo->lastInsertId(), "Added product: $name");
                $success = 'Product added successfully!';
                $action = 'list';
            } catch (Exception $e) {
                $error = 'Error adding product: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['edit_product'])) {
        $id = intval($_POST['id']);
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $size = sanitizeInput($_POST['size'] ?? '');
        $color = sanitizeInput($_POST['color'] ?? '');
        $brand = sanitizeInput($_POST['brand'] ?? '');
        $categoryId = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $featured = isset($_POST['featured']) ? 1 : 0;
        
        // Get current image URL
        $currentImageStmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
        $currentImageStmt->execute([$id]);
        $currentImage = $currentImageStmt->fetchColumn();
        $imageUrl = $currentImage; // Keep current image by default
        
        // Handle image upload if new image is provided
        if (isset($_FILES['product_image'])) {
            // Check for upload errors
            if ($_FILES['product_image']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['product_image']['error'] === UPLOAD_ERR_FORM_SIZE) {
                $error = 'Image file is too large. Please upload an image smaller than 5MB.';
            } elseif ($_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileInfo = pathinfo($_FILES['product_image']['name']);
            $extension = strtolower($fileInfo['extension']);
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($extension, $allowedExtensions)) {
                // Check file size (5MB limit)
                if ($_FILES['product_image']['size'] > 5 * 1024 * 1024) {
                    $error = 'Image file is too large. Please upload an image smaller than 5MB.';
                } else {
                    $fileName = uniqid('product_') . '.' . $extension;
                    $uploadPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['product_image']['tmp_name'], $uploadPath)) {
                        // Delete old image if it exists and is a local file
                        if ($currentImage && file_exists('../' . $currentImage)) {
                            unlink('../' . $currentImage);
                        }
                        $imageUrl = 'uploads/products/' . $fileName;
                    } else {
                        $error = 'Failed to upload image.';
                    }
                }
            } else {
                $error = 'Invalid image format. Please use JPG, PNG, GIF, or WebP.';
            }
            }
        }
        
        // Simplified validation - only check required fields
        if (empty($name) || $price <= 0 || $stock < 0) {
            $error = 'Please fill in all required fields: Product Name and Price must be provided, Price must be greater than 0.';
        } elseif (empty($error)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE products 
                    SET name = ?, description = ?, price = ?, stock = ?, size = ?, color = ?, brand = ?, category_id = ?, image_url = ?, featured = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $description, $price, $stock, $size, $color, $brand, $categoryId, $imageUrl, $featured, $id]);
                
                logAdminActivity('update', 'products', $id, "Updated product: $name");
                $success = 'Product updated successfully!';
                $action = 'list';
            } catch (Exception $e) {
                $error = 'Error updating product: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_product'])) {
        $id = intval($_POST['id']);
        
        try {
            // Get product name for logging
            $nameStmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
            $nameStmt->execute([$id]);
            $productName = $nameStmt->fetchColumn();
            
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            
            logAdminActivity('delete', 'products', $id, "Deleted product: $productName");
            $success = 'Product deleted successfully!';
        } catch (Exception $e) {
            $error = 'Error deleting product: ' . $e->getMessage();
        }
    }
}

// Get categories for dropdown
$categoriesStmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $categoriesStmt->fetchAll();

// Get product for editing
$product = null;
if ($action === 'edit' && $productId) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) {
        $error = 'Product not found.';
        $action = 'list';
    }
}

// Get products list
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $categoryFilter = $_GET['category'] ?? '';
    $stockFilter = $_GET['stock_filter'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($search)) {
        $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ? OR p.brand LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($categoryFilter)) {
        $whereConditions[] = "p.category_id = ?";
        $params[] = $categoryFilter;
    }
    
    if ($stockFilter === 'low') {
        $whereConditions[] = "p.stock < 5";
    } elseif ($stockFilter === 'out') {
        $whereConditions[] = "p.stock = 0";
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        $whereClause
        ORDER BY p.created_at DESC
    ");
    $stmt->execute($params);
    $products = $stmt->fetchAll();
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
<!-- Products List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-box me-2"></i>Products</h5>
        <a href="?action=add" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Add Product
        </a>
    </div>
    
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <input type="hidden" name="action" value="list">
            <div class="col-md-4">
                <input type="text" class="form-control" id="searchInput" name="search" placeholder="Search products..." 
                       value="<?php echo htmlspecialchars($search ?? ''); ?>">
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
                <select name="stock_filter" class="form-select">
                    <option value="">All Stock Levels</option>
                    <option value="low" <?php echo ($stockFilter === 'low') ? 'selected' : ''; ?>>Low Stock (< 5)</option>
                    <option value="out" <?php echo ($stockFilter === 'out') ? 'selected' : ''; ?>>Out of Stock</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
        
        <!-- Products Table -->
        <div class="table-responsive">
            <table class="table table-hover" id="productsTable">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="bi bi-box text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No products found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($products as $prod): ?>
                    <tr>
                        <td>
                            <img src="<?php echo htmlspecialchars($prod['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($prod['name']); ?>" 
                                 class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($prod['name']); ?></strong>
                            <?php if ($prod['featured']): ?>
                            <span class="badge bg-warning ms-1">Featured</span>
                            <?php endif; ?>
                            <br>
                            <small class="text-muted"><?php echo htmlspecialchars($prod['brand']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($prod['category_name'] ?? 'No Category'); ?></td>
                        <td><?php echo formatCurrency($prod['price']); ?></td>
                        <td>
                            <span class="badge <?php echo getStockStatusBadge($prod['stock']); ?>">
                                <?php echo $prod['stock']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($prod['stock'] > 0): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-danger">Out of Stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="?action=edit&id=<?php echo $prod['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteProduct(<?php echo $prod['id']; ?>, '<?php echo htmlspecialchars($prod['name']); ?>')" 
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
<!-- Add/Edit Product Form -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-<?php echo $action === 'add' ? 'plus-circle' : 'pencil'; ?> me-2"></i>
            <?php echo $action === 'add' ? 'Add New Product' : 'Edit Product'; ?>
        </h5>
    </div>
    
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" onsubmit="return validateProductForm(this)">
            <?php if ($action === 'edit'): ?>
            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo (isset($product) && $product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="price" class="form-label">Price *</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="price" name="price" 
                                           step="0.01" min="0" 
                                           value="<?php echo $product['price'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="stock" class="form-label">Stock Quantity *</label>
                                <input type="number" class="form-control" id="stock" name="stock" 
                                       min="0" value="<?php echo $product['stock'] ?? ''; ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="size" class="form-label">Size</label>
                                <select class="form-select" id="size" name="size">
                                    <option value="">Select Size</option>
                                    <option value="XS" <?php echo (isset($product) && $product['size'] === 'XS') ? 'selected' : ''; ?>>XS</option>
                                    <option value="S" <?php echo (isset($product) && $product['size'] === 'S') ? 'selected' : ''; ?>>S</option>
                                    <option value="M" <?php echo (isset($product) && $product['size'] === 'M') ? 'selected' : ''; ?>>M</option>
                                    <option value="L" <?php echo (isset($product) && $product['size'] === 'L') ? 'selected' : ''; ?>>L</option>
                                    <option value="XL" <?php echo (isset($product) && $product['size'] === 'XL') ? 'selected' : ''; ?>>XL</option>
                                    <option value="XXL" <?php echo (isset($product) && $product['size'] === 'XXL') ? 'selected' : ''; ?>>XXL</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="color" class="form-label">Color</label>
                                <input type="text" class="form-control" id="color" name="color" 
                                       value="<?php echo htmlspecialchars($product['color'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="brand" class="form-label">Brand</label>
                        <input type="text" class="form-control" id="brand" name="brand" 
                               value="<?php echo htmlspecialchars($product['brand'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="product_image" class="form-label">Product Image</label>
                        <input type="file" class="form-control" id="product_image" name="product_image" 
                               accept="image/*" onchange="validateFileSize(this)">
                        <div class="form-text">Upload JPG, PNG, GIF, or WebP images (max 5MB)</div>
                        <div id="fileSizeError" class="text-danger" style="display: none;">File size exceeds 5MB limit. Please choose a smaller image.</div>
                        <?php if (isset($product) && !empty($product['image_url'])): ?>
                        <div class="mt-2">
                            <small class="text-muted">Current image:</small><br>
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                 alt="Current product image" 
                                 class="img-thumbnail" style="max-width: 150px; max-height: 150px;">
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="5"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="featured" name="featured" 
                                   <?php echo (isset($product) && $product['featured']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="featured">
                                Featured Product
                            </label>
                            <div class="form-text">Featured products appear on the homepage</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Back to List
                </a>
                <button type="submit" name="<?php echo $action; ?>_product" class="btn btn-primary">
                    <i class="bi bi-check-circle me-2"></i>
                    <?php echo $action === 'add' ? 'Add Product' : 'Update Product'; ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Delete Product Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the product <strong id="productName"></strong>?</p>
                <p class="text-danger"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="id" id="deleteProductId">
                    <button type="submit" name="delete_product" class="btn btn-danger">
                        <i class="bi bi-trash me-2"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteProduct(id, name) {
    document.getElementById('productName').textContent = name;
    document.getElementById('deleteProductId').value = id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Initialize search functionality only on list page
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('productsTable');
    const searchInput = document.querySelector('input[name="search"]');
    if (table && searchInput) {
        searchTable('searchInput', 'productsTable');
    }
});

// File size validation function
function validateFileSize(input) {
    const file = input.files[0];
    const errorDiv = document.getElementById('fileSizeError');
    const maxSize = 5 * 1024 * 1024; // 5MB in bytes
    
    if (file && file.size > maxSize) {
        errorDiv.style.display = 'block';
        input.value = ''; // Clear the file input
        return false;
    } else {
        errorDiv.style.display = 'none';
        return true;
    }
}

// Product form validation
function validateProductForm(form) {
    const name = form.querySelector('#name').value.trim();
    const price = parseFloat(form.querySelector('#price').value);
    const stock = parseInt(form.querySelector('#stock').value);
    const fileInput = form.querySelector('#product_image');
    
    if (!name) {
        alert('Please enter a product name.');
        return false;
    }
    
    if (price <= 0) {
        alert('Please enter a valid price greater than 0.');
        return false;
    }
    
    if (stock < 0) {
        alert('Stock quantity cannot be negative.');
        return false;
    }
    
    // Validate file size if a file is selected
    if (fileInput && fileInput.files[0]) {
        if (!validateFileSize(fileInput)) {
            return false;
        }
    }
    
    return true;
}
</script>

<?php require_once 'includes/footer.php'; ?>