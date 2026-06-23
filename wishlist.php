<?php
// Include auth functions first
require_once 'includes/auth.php';
require_once 'config/database.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: /clothes/auth/login.php?redirect=' . urlencode('/clothes/wishlist.php'));
    exit();
}

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Handle wishlist actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'remove_item':
                $productId = (int)$_POST['product_id'];
                $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$userId, $productId]);
                break;
                
            case 'move_to_cart':
                $productId = (int)$_POST['product_id'];
                
                // Check if item already in cart
                $checkStmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                $checkStmt->execute([$userId, $productId]);
                $existingItem = $checkStmt->fetch();
                
                if ($existingItem) {
                    // Update quantity
                    $updateStmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
                    $updateStmt->execute([$existingItem['id']]);
                } else {
                    // Add to cart
                    $addStmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
                    $addStmt->execute([$userId, $productId]);
                }
                
                // Remove from wishlist
                $removeStmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
                $removeStmt->execute([$userId, $productId]);
                break;
                
            case 'clear_wishlist':
                $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ?");
                $stmt->execute([$userId]);
                break;
        }
        
        // Redirect to prevent form resubmission
        header('Location: /clothes/wishlist.php');
        exit();
    }
}

// Now include header after processing
$pageTitle = 'Wishlist';
require_once 'includes/header.php';

// Get wishlist items
$stmt = $pdo->prepare("
    SELECT w.*, p.name, p.description, p.price, p.image_url, p.stock, p.size, p.color, p.brand, c.name as category_name
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active">Wishlist</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="display-5 fw-bold" style="color: var(--accent-color);">
                    <i class="bi bi-heart-fill text-danger me-2"></i>My Wishlist
                </h1>
                <?php if (!empty($wishlistItems)): ?>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="clear_wishlist">
                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to clear your entire wishlist?')">
                        <i class="bi bi-trash me-2"></i>Clear Wishlist
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php if (empty($wishlistItems)): ?>
    <div class="row">
        <div class="col-12">
            <div class="text-center py-5">
                <i class="bi bi-heart display-1 text-muted"></i>
                <h3 class="mt-3">Your wishlist is empty</h3>
                <p class="text-muted mb-4">Save items you love to your wishlist and shop them later.</p>
                <a href="/clothes/shop.php" class="btn btn-primary btn-lg">Start Shopping</a>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Saved Items (<?php echo count($wishlistItems); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="row g-0">
                        <?php foreach ($wishlistItems as $item): ?>
                        <div class="col-lg-6 col-xl-4">
                            <div class="border-end border-bottom p-4">
                                <div class="row g-3">
                                    <div class="col-4">
                                        <div class="position-relative">
                                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($item['name']); ?>" style="height: 120px; object-fit: cover; width: 100%;">
                                            <?php if ($item['stock'] <= 0): ?>
                                            <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded" style="background: rgba(0,0,0,0.7);">
                                                <span class="badge bg-danger">Out of Stock</span>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <h6 class="card-title mb-1">
                                            <a href="/clothes/product.php?id=<?php echo $item['product_id']; ?>" class="text-decoration-none text-dark">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </a>
                                        </h6>
                                        <p class="text-muted small mb-2">
                                            <?php echo htmlspecialchars($item['category_name']); ?> • 
                                            <?php echo htmlspecialchars($item['brand']); ?>
                                        </p>
                                        <p class="text-muted small mb-2">
                                            Size: <?php echo htmlspecialchars($item['size']); ?> • 
                                            Color: <?php echo htmlspecialchars($item['color']); ?>
                                        </p>
                                        <div class="mb-3">
                                            <span class="h6 text-primary">$<?php echo number_format($item['price'], 2); ?></span>
                                            <?php if ($item['stock'] > 0): ?>
                                                <small class="text-success d-block">In Stock</small>
                                            <?php else: ?>
                                                <small class="text-danger d-block">Out of Stock</small>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <?php if ($item['stock'] > 0): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="move_to_cart">
                                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="bi bi-bag-plus"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                            
                                            <a href="/clothes/product.php?id=<?php echo $item['product_id']; ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="remove_item">
                                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Remove this item from wishlist?')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Wishlist Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center">
                    <h5 class="card-title">Love Everything in Your Wishlist?</h5>
                    <p class="card-text text-muted">Move all available items to your cart and checkout quickly.</p>
                    <form method="POST" class="d-inline" id="moveAllForm">
                        <input type="hidden" name="action" value="move_all_to_cart">
                        <button type="button" class="btn btn-primary me-2" onclick="moveAllToCart()">
                            <i class="bi bi-bag-plus me-2"></i>Move All to Cart
                        </button>
                    </form>
                    <a href="/clothes/shop.php" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle me-2"></i>Add More Items
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recently Viewed or Recommended Products -->
    <div class="row mt-5">
        <div class="col-12">
            <h3 class="mb-4">You Might Also Like</h3>
            <div class="row g-4">
                <?php
                // Get some random products as recommendations
                $recommendStmt = $pdo->prepare("
                    SELECT p.*, c.name as category_name 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    WHERE p.id NOT IN (SELECT product_id FROM wishlist WHERE user_id = ?) 
                    AND p.stock > 0
                    ORDER BY RAND() 
                    LIMIT 4
                ");
                $recommendStmt->execute([$userId]);
                $recommendations = $recommendStmt->fetchAll();
                
                foreach ($recommendations as $product):
                ?>
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100">
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 200px; object-fit: cover;">
                            <button class="btn btn-outline-light position-absolute top-0 end-0 m-2" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                                <i class="bi bi-heart"></i>
                            </button>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                            <p class="card-text text-muted small"><?php echo htmlspecialchars($product['category_name']); ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <span class="h6 mb-0 text-primary">$<?php echo number_format($product['price'], 2); ?></span>
                                <div>
                                    <a href="/clothes/product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm me-1">View</a>
                                    <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>)">Add</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
function moveAllToCart() {
    if (confirm('Move all available items from wishlist to cart?')) {
        // Create forms for each available item
        const availableItems = document.querySelectorAll('form input[name="product_id"]');
        let moved = 0;
        
        availableItems.forEach(input => {
            const form = input.closest('form');
            if (form && form.querySelector('input[value="move_to_cart"]')) {
                // Check if item is in stock (no "Out of Stock" badge)
                const container = form.closest('.col-lg-6, .col-xl-4');
                const outOfStock = container.querySelector('.badge.bg-danger');
                
                if (!outOfStock) {
                    form.submit();
                    moved++;
                }
            }
        });
        
        if (moved === 0) {
            alert('No items available to move to cart.');
        }
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>