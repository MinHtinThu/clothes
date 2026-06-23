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
    header('Location: /clothes/auth/login.php?redirect=' . urlencode('/clothes/cart.php'));
    exit();
}

$pdo = getConnection();
$userId = $_SESSION['user_id'];

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_quantity':
                $cartId = (int)$_POST['cart_id'];
                $quantity = (int)$_POST['quantity'];
                
                if ($quantity > 0) {
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$quantity, $cartId, $userId]);
                } else {
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                    $stmt->execute([$cartId, $userId]);
                }
                break;
                
            case 'remove_item':
                $cartId = (int)$_POST['cart_id'];
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cartId, $userId]);
                break;
                
            case 'clear_cart':
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$userId]);
                break;
        }
        
        // Redirect to prevent form resubmission
        header('Location: /clothes/cart.php');
        exit();
    }
}

// Now include header after processing
$pageTitle = 'Shopping Cart';
require_once 'includes/header.php';

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.description, p.price, p.image_url, p.stock, p.size, p.color
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$tax = $subtotal * 0.08; // 8% tax
$shipping = $subtotal > 50 ? 0 : 9.99; // Free shipping over $50
$total = $subtotal + $tax + $shipping;
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active">Shopping Cart</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <div class="col-12">
            <h1 class="display-5 fw-bold mb-4" style="color: var(--accent-color);">Shopping Cart</h1>
        </div>
    </div>
    
    <?php if (empty($cartItems)): ?>
    <div class="row">
        <div class="col-12">
            <div class="text-center py-5">
                <i class="bi bi-bag display-1 text-muted"></i>
                <h3 class="mt-3">Your cart is empty</h3>
                <p class="text-muted mb-4">Looks like you haven't added any items to your cart yet.</p>
                <a href="/clothes/shop.php" class="btn btn-primary btn-lg">Start Shopping</a>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="row">
        <!-- Cart Items -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Cart Items (<?php echo count($cartItems); ?>)</h5>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="clear_cart">
                        <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to clear your cart?')">
                            <i class="bi bi-trash"></i> Clear Cart
                        </button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <?php foreach ($cartItems as $item): ?>
                    <div class="row g-0 border-bottom p-3">
                        <div class="col-md-3">
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($item['name']); ?>" style="height: 150px; object-fit: cover;">
                        </div>
                        <div class="col-md-9">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h5>
                                        <p class="card-text text-muted small">
                                            Size: <?php echo htmlspecialchars($item['size']); ?> • 
                                            Color: <?php echo htmlspecialchars($item['color']); ?>
                                        </p>
                                        <p class="card-text"><?php echo htmlspecialchars(substr($item['description'], 0, 100)) . '...'; ?></p>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label small">Quantity</label>
                                            <div class="input-group input-group-sm">
                                                <button class="btn btn-outline-secondary" type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] - 1; ?>)">
                                                    <i class="bi bi-dash"></i>
                                                </button>
                                                <input type="number" class="form-control text-center" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" onchange="updateQuantity(<?php echo $item['id']; ?>, this.value)">
                                                <button class="btn btn-outline-secondary" type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] + 1; ?>)">
                                                    <i class="bi bi-plus"></i>
                                                </button>
                                            </div>
                                            <?php if ($item['stock'] < 10): ?>
                                            <small class="text-warning">Only <?php echo $item['stock']; ?> left in stock</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-3 text-end">
                                        <div class="mb-2">
                                            <span class="h6">$<?php echo number_format($item['price'], 2); ?></span>
                                            <small class="text-muted d-block">each</small>
                                        </div>
                                        <div class="mb-2">
                                            <span class="h5 text-primary">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                                            <small class="text-muted d-block">total</small>
                                        </div>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Remove this item from cart?')">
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
            
            <!-- Continue Shopping -->
            <div class="mt-3">
                <a href="/clothes/shop.php" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left me-2"></i>Continue Shopping
                </a>
            </div>
        </div>
        
        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Tax (8%):</span>
                        <span>$<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <span>
                            <?php if ($shipping == 0): ?>
                                <span class="text-success">FREE</span>
                            <?php else: ?>
                                $<?php echo number_format($shipping, 2); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php if ($subtotal < 50 && $shipping > 0): ?>
                    <div class="alert alert-info small mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Add $<?php echo number_format(50 - $subtotal, 2); ?> more for free shipping!
                    </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <strong class="text-primary">$<?php echo number_format($total, 2); ?></strong>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="/clothes/checkout.php" class="btn btn-primary btn-lg">
                            <i class="bi bi-credit-card me-2"></i>Proceed to Checkout
                        </a>
                        <a href="/clothes/wishlist.php" class="btn btn-outline-secondary">
                            <i class="bi bi-heart me-2"></i>View Wishlist
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Promo Code -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">Promo Code</h6>
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Enter promo code">
                        <button class="btn btn-outline-primary" type="button">Apply</button>
                    </div>
                </div>
            </div>
            
            <!-- Security Info -->
            <div class="card mt-3">
                <div class="card-body text-center">
                    <i class="bi bi-shield-check text-success fs-3"></i>
                    <h6 class="mt-2">Secure Checkout</h6>
                    <small class="text-muted">Your payment information is protected with SSL encryption.</small>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function updateQuantity(cartId, newQuantity) {
    if (newQuantity < 1) {
        if (confirm('Remove this item from cart?')) {
            newQuantity = 0;
        } else {
            return;
        }
    }
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="update_quantity">
        <input type="hidden" name="cart_id" value="${cartId}">
        <input type="hidden" name="quantity" value="${newQuantity}">
    `;
    document.body.appendChild(form);
    form.submit();
}
</script>

<?php require_once 'includes/footer.php'; ?>