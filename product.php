<?php
require_once 'includes/header.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    header('Location: /clothes/shop.php');
    exit();
}

// Get product details
$pdo = getConnection();
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /clothes/shop.php');
    exit();
}

$pageTitle = $product['name'];

// Get related products (same category, different product)
$relatedStmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = ? AND p.id != ? LIMIT 4");
$relatedStmt->execute([$product['category_id'], $productId]);
$relatedProducts = $relatedStmt->fetchAll();

// Check if product is in wishlist
$inWishlist = false;
if (isLoggedIn()) {
    $wishlistStmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $wishlistStmt->execute([$_SESSION['user_id'], $productId]);
    $inWishlist = $wishlistStmt->fetch() !== false;
}
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="/clothes/shop.php" class="text-decoration-none">Shop</a></li>
                <li class="breadcrumb-item"><a href="/clothes/shop.php?category=<?php echo $product['category_id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
            </ol>
        </nav>
    </div>
</div>

<!-- Product Details -->
<div class="container my-5">
    <div class="row">
        <!-- Product Image -->
        <div class="col-lg-6 mb-4">
            <div class="position-relative">
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($product['name']); ?>" id="mainImage" style="width: 100%; height: 500px; object-fit: cover;">
                <?php if ($product['stock'] <= 0): ?>
                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded" style="background: rgba(0,0,0,0.7);">
                    <span class="badge bg-danger fs-4">Out of Stock</span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Thumbnail Images (placeholder for multiple images) -->
            <div class="row g-2 mt-3">
                <div class="col-3">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="img-fluid rounded border" alt="Thumbnail 1" style="height: 80px; object-fit: cover; cursor: pointer;" onclick="changeMainImage(this.src)">
                </div>
                <div class="col-3">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="img-fluid rounded border" alt="Thumbnail 2" style="height: 80px; object-fit: cover; cursor: pointer;" onclick="changeMainImage(this.src)">
                </div>
                <div class="col-3">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="img-fluid rounded border" alt="Thumbnail 3" style="height: 80px; object-fit: cover; cursor: pointer;" onclick="changeMainImage(this.src)">
                </div>
                <div class="col-3">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="img-fluid rounded border" alt="Thumbnail 4" style="height: 80px; object-fit: cover; cursor: pointer;" onclick="changeMainImage(this.src)">
                </div>
            </div>
        </div>
        
        <!-- Product Info -->
        <div class="col-lg-6">
            <h1 class="display-6 fw-bold mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
            <p class="text-muted mb-3"><?php echo htmlspecialchars($product['category_name']); ?> • <?php echo htmlspecialchars($product['brand']); ?></p>
            
            <div class="mb-4">
                <span class="display-5 fw-bold text-primary">$<?php echo number_format($product['price'], 2); ?></span>
            </div>
            
            <div class="mb-4">
                <h5>Description</h5>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <h6>Size</h6>
                    <span class="badge bg-light text-dark border fs-6 px-3 py-2"><?php echo htmlspecialchars($product['size']); ?></span>
                </div>
                <div class="col-md-6">
                    <h6>Color</h6>
                    <span class="badge bg-light text-dark border fs-6 px-3 py-2"><?php echo htmlspecialchars($product['color']); ?></span>
                </div>
            </div>
            
            <div class="mb-4">
                <h6>Stock Status</h6>
                <?php if ($product['stock'] > 0): ?>
                    <span class="badge bg-success fs-6">In Stock (<?php echo $product['stock']; ?> available)</span>
                <?php else: ?>
                    <span class="badge bg-danger fs-6">Out of Stock</span>
                <?php endif; ?>
            </div>
            
            <?php if ($product['stock'] > 0): ?>
            <div class="mb-4">
                <label for="quantity" class="form-label">Quantity</label>
                <div class="input-group" style="width: 150px;">
                    <button class="btn btn-outline-secondary" type="button" onclick="changeQuantity(-1)">-</button>
                    <input type="number" class="form-control text-center" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    <button class="btn btn-outline-secondary" type="button" onclick="changeQuantity(1)">+</button>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="d-flex gap-3 mb-4">
                <?php if ($product['stock'] > 0): ?>
                    <?php if (isLoggedIn()): ?>
                    <button class="btn btn-primary btn-lg" onclick="addToCartWithQuantity(<?php echo $product['id']; ?>)">
                        <i class="bi bi-bag-plus me-2"></i>Add to Cart
                    </button>
                    <?php else: ?>
                    <a href="/clothes/auth/login.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-bag-plus me-2"></i>Login to Buy
                    </a>
                    <?php endif; ?>
                <?php else: ?>
                <button class="btn btn-secondary btn-lg" disabled>
                    <i class="bi bi-bag-x me-2"></i>Out of Stock
                </button>
                <?php endif; ?>
                
                <?php if (isLoggedIn()): ?>
                <button class="btn btn-outline-primary btn-lg" onclick="toggleWishlist(<?php echo $product['id']; ?>)" id="wishlistBtn">
                    <i class="bi bi-heart<?php echo $inWishlist ? '-fill' : ''; ?>" id="wishlistIcon"></i>
                    <span id="wishlistText"><?php echo $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist'; ?></span>
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Product Features -->
            <div class="border-top pt-4">
                <h6 class="mb-3">Product Features</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>High-quality materials</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Comfortable fit</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Easy care instructions</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Free shipping on orders over $50</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>30-day return policy</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5">You Might Also Like</h2>
        <div class="row g-4">
            <?php foreach ($relatedProducts as $relatedProduct): ?>
            <div class="col-lg-3 col-md-6">
                <div class="card h-100">
                    <div class="position-relative">
                        <img src="<?php echo htmlspecialchars($relatedProduct['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($relatedProduct['name']); ?>" style="height: 250px; object-fit: cover;">
                        <?php if (isLoggedIn()): ?>
                        <button class="btn btn-outline-light position-absolute top-0 end-0 m-2" onclick="addToWishlist(<?php echo $relatedProduct['id']; ?>)">
                            <i class="bi bi-heart"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title"><?php echo htmlspecialchars($relatedProduct['name']); ?></h6>
                        <p class="card-text text-muted small"><?php echo htmlspecialchars($relatedProduct['category_name']); ?></p>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <span class="h6 mb-0 text-primary">$<?php echo number_format($relatedProduct['price'], 2); ?></span>
                            <a href="/clothes/product.php?id=<?php echo $relatedProduct['id']; ?>" class="btn btn-outline-primary btn-sm">View</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
function changeMainImage(src) {
    document.getElementById('mainImage').src = src;
}

function changeQuantity(delta) {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    const newValue = currentValue + delta;
    const maxValue = parseInt(quantityInput.max);
    
    if (newValue >= 1 && newValue <= maxValue) {
        quantityInput.value = newValue;
    }
}

function addToCartWithQuantity(productId) {
    const quantity = document.getElementById('quantity').value;
    addToCart(productId, quantity);
}

function toggleWishlist(productId) {
    fetch('/clothes/actions/toggle_wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const icon = document.getElementById('wishlistIcon');
            const text = document.getElementById('wishlistText');
            
            if (data.action === 'added') {
                icon.className = 'bi bi-heart-fill';
                text.textContent = 'Remove from Wishlist';
            } else {
                icon.className = 'bi bi-heart';
                text.textContent = 'Add to Wishlist';
            }
        } else {
            alert(data.message || 'Error updating wishlist');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating wishlist');
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>