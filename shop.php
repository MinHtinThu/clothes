<?php
$pageTitle = 'Shop';
require_once 'includes/header.php';

// Get filter parameters
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$size = isset($_GET['size']) ? $_GET['size'] : '';
$color = isset($_GET['color']) ? $_GET['color'] : '';
$brand = isset($_GET['brand']) ? $_GET['brand'] : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 1000;
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$pdo = getConnection();
$whereConditions = [];
$params = [];

$sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";

if ($category > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}

if (!empty($size)) {
    $sql .= " AND p.size = ?";
    $params[] = $size;
}

if (!empty($color)) {
    $sql .= " AND p.color LIKE ?";
    $params[] = "%$color%";
}

if (!empty($brand)) {
    $sql .= " AND p.brand LIKE ?";
    $params[] = "%$brand%";
}

if ($min_price > 0) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
}

if ($max_price < 1000) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for filter
$categoriesStmt = $pdo->prepare("SELECT * FROM categories");
$categoriesStmt->execute();
$categories = $categoriesStmt->fetchAll();

// Get unique sizes, colors, and brands
$sizesStmt = $pdo->prepare("SELECT DISTINCT size FROM products WHERE size IS NOT NULL ORDER BY FIELD(size, 'XS', 'S', 'M', 'L', 'XL', 'XXL')");
$sizesStmt->execute();
$sizes = $sizesStmt->fetchAll();

$colorsStmt = $pdo->prepare("SELECT DISTINCT color FROM products WHERE color IS NOT NULL ORDER BY color");
$colorsStmt->execute();
$colors = $colorsStmt->fetchAll();

$brandsStmt = $pdo->prepare("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL ORDER BY brand");
$brandsStmt->execute();
$brands = $brandsStmt->fetchAll();
?>

<!-- Page Header -->
<div class="bg-light py-5">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="display-4 fw-bold" style="color: var(--accent-color);">Shop</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active">Shop</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <!-- Search -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Search</label>
                            <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search products...">
                        </div>
                        
                        <!-- Category Filter -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Category</label>
                            <select class="form-select" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Size Filter -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Size</label>
                            <select class="form-select" name="size">
                                <option value="">All Sizes</option>
                                <?php foreach ($sizes as $s): ?>
                                <option value="<?php echo $s['size']; ?>" <?php echo $size == $s['size'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['size']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Color Filter -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Color</label>
                            <select class="form-select" name="color">
                                <option value="">All Colors</option>
                                <?php foreach ($colors as $c): ?>
                                <option value="<?php echo $c['color']; ?>" <?php echo $color == $c['color'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['color']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Brand Filter -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Brand</label>
                            <select class="form-select" name="brand">
                                <option value="">All Brands</option>
                                <?php foreach ($brands as $b): ?>
                                <option value="<?php echo $b['brand']; ?>" <?php echo $brand == $b['brand'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($b['brand']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Price Range -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Price Range</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="min_price" value="<?php echo $min_price; ?>" placeholder="Min" min="0" step="0.01">
                                </div>
                                <div class="col-6">
                                    <input type="number" class="form-control" name="max_price" value="<?php echo $max_price; ?>" placeholder="Max" min="0" step="0.01">
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="/clothes/shop.php" class="btn btn-outline-secondary">Clear Filters</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Products Grid -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0"><?php echo count($products); ?> Products Found</h4>
                <div class="d-flex gap-2">
                    <select class="form-select" style="width: auto;" onchange="sortProducts(this.value)">
                        <option value="newest">Newest First</option>
                        <option value="price_low">Price: Low to High</option>
                        <option value="price_high">Price: High to Low</option>
                        <option value="name">Name A-Z</option>
                    </select>
                </div>
            </div>
            
            <?php if (empty($products)): ?>
            <div class="text-center py-5">
                <i class="bi bi-search display-1 text-muted"></i>
                <h3 class="mt-3">No products found</h3>
                <p class="text-muted">Try adjusting your filters or search terms.</p>
                <a href="/clothes/shop.php" class="btn btn-primary">View All Products</a>
            </div>
            <?php else: ?>
            <div class="row g-4" id="products-grid">
                <?php foreach ($products as $product): ?>
                <div class="col-lg-4 col-md-6 product-item" data-price="<?php echo $product['price']; ?>" data-name="<?php echo htmlspecialchars($product['name']); ?>">
                    <div class="card h-100">
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 300px; object-fit: cover;">
                            <?php if ($product['stock'] <= 0): ?>
                            <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,0.7);">
                                <span class="badge bg-danger fs-6">Out of Stock</span>
                            </div>
                            <?php endif; ?>
                            <?php if (isLoggedIn()): ?>
                            <button class="btn btn-outline-light position-absolute top-0 end-0 m-2" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                                <i class="bi bi-heart"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="card-text text-muted small"><?php echo htmlspecialchars($product['category_name']); ?> • <?php echo htmlspecialchars($product['size']); ?> • <?php echo htmlspecialchars($product['color']); ?></p>
                            <p class="card-text flex-grow-1"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h5 mb-0 text-primary">$<?php echo number_format($product['price'], 2); ?></span>
                                <div>
                                    <a href="/clothes/product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm me-2">View</a>
                                    <?php if ($product['stock'] > 0): ?>
                                        <?php if (isLoggedIn()): ?>
                                        <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>)">Add to Cart</button>
                                        <?php else: ?>
                                        <a href="/clothes/auth/login.php" class="btn btn-primary btn-sm">Login to Buy</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                    <button class="btn btn-secondary btn-sm" disabled>Out of Stock</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function sortProducts(sortBy) {
    const grid = document.getElementById('products-grid');
    const products = Array.from(grid.children);
    
    products.sort((a, b) => {
        switch(sortBy) {
            case 'price_low':
                return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
            case 'price_high':
                return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
            case 'name':
                return a.dataset.name.localeCompare(b.dataset.name);
            default: // newest
                return 0;
        }
    });
    
    products.forEach(product => grid.appendChild(product));
}
</script>

<?php require_once 'includes/footer.php'; ?>