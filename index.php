<?php
$pageTitle = 'Home';
require_once 'includes/header.php';

// Get featured products
$pdo = getConnection();
$featuredStmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.featured = 1 LIMIT 6");
$featuredStmt->execute();
$featuredProducts = $featuredStmt->fetchAll();

// Get categories
$categoriesStmt = $pdo->prepare("SELECT * FROM categories");
$categoriesStmt->execute();
$categories = $categoriesStmt->fetchAll();
?>

<!-- Hero Carousel -->
<div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="3"></button>
    </div>
    
    <div class="carousel-inner">
        <div class="carousel-item active">
            <div class="position-relative" style="height: 500px; background: linear-gradient(rgba(242, 193, 182, 0.7), rgba(160, 127, 115, 0.7)), url('https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1200&h=500&fit=crop') center/cover;">
                <div class="container h-100 d-flex align-items-center">
                    <div class="row w-100">
                        <div class="col-lg-6">
                            <h1 class="display-4 fw-bold text-white mb-4">New Spring Collection</h1>
                            <p class="lead text-white mb-4">Discover our latest arrivals featuring beautiful dresses, elegant tops, and comfortable essentials for the modern woman.</p>
                            <a href="/clothes/shop.php" class="btn btn-primary btn-lg">Shop Now</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="carousel-item">
            <div class="position-relative" style="height: 500px; background: linear-gradient(rgba(244, 124, 124, 0.7), rgba(91, 58, 41, 0.7)), url('https://images.unsplash.com/photo-1469334031218-e382a71b716b?w=1200&h=500&fit=crop') center/cover;">
                <div class="container h-100 d-flex align-items-center">
                    <div class="row w-100">
                        <div class="col-lg-6">
                            <h1 class="display-4 fw-bold text-white mb-4">Summer Sale</h1>
                            <p class="lead text-white mb-4">Up to 50% off on selected items. Don't miss out on these amazing deals on your favorite pieces.</p>
                            <a href="/clothes/shop.php?sale=1" class="btn btn-primary btn-lg">Shop Sale</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="carousel-item">
            <div class="position-relative" style="height: 500px; background: linear-gradient(rgba(242, 193, 182, 0.7), rgba(160, 127, 115, 0.7)), url('https://images.unsplash.com/photo-1445205170230-053b83016050?w=1200&h=500&fit=crop') center/cover;">
                <div class="container h-100 d-flex align-items-center">
                    <div class="row w-100">
                        <div class="col-lg-6">
                            <h1 class="display-4 fw-bold text-white mb-4">Elegant Evening Wear</h1>
                            <p class="lead text-white mb-4">Perfect for special occasions. Find your dream dress for weddings, parties, and elegant evenings out.</p>
                            <a href="/clothes/shop.php?category=1" class="btn btn-primary btn-lg">Shop Dresses</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="carousel-item">
            <div class="position-relative" style="height: 500px; background: linear-gradient(rgba(244, 124, 124, 0.7), rgba(91, 58, 41, 0.7)), url('https://images.unsplash.com/photo-1483985988355-763728e1935b?w=1200&h=500&fit=crop') center/cover;">
                <div class="container h-100 d-flex align-items-center">
                    <div class="row w-100">
                        <div class="col-lg-6">
                            <h1 class="display-4 fw-bold text-white mb-4">Casual Comfort</h1>
                            <p class="lead text-white mb-4">Comfortable and stylish pieces for everyday wear. Look great while feeling comfortable all day long.</p>
                            <a href="/clothes/shop.php?category=2" class="btn btn-primary btn-lg">Shop Casual</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>

<!-- Featured Products Section -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold" style="color: var(--accent-color);">Featured Products</h2>
            <p class="lead text-muted">Discover our handpicked selection of must-have pieces</p>
        </div>
        
        <div class="row g-4">
            <?php foreach ($featuredProducts as $product): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100">
                    <div class="position-relative">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 300px; object-fit: cover;">
                        <?php if (isLoggedIn()): ?>
                        <button class="btn btn-outline-light position-absolute top-0 end-0 m-2" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                            <i class="bi bi-heart"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="card-text text-muted small"><?php echo htmlspecialchars($product['category_name']); ?></p>
                        <p class="card-text flex-grow-1"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <span class="h5 mb-0 text-primary">$<?php echo number_format($product['price'], 2); ?></span>
                            <div>
                                <a href="/clothes/product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm me-2">View</a>
                                <?php if (isLoggedIn()): ?>
                                <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>)">Add to Cart</button>
                                <?php else: ?>
                                <a href="/clothes/auth/login.php" class="btn btn-primary btn-sm">Login to Buy</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="/clothes/shop.php" class="btn btn-primary btn-lg">View All Products</a>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold" style="color: var(--accent-color);">Shop by Category</h2>
            <p class="lead text-muted">Find exactly what you're looking for</p>
        </div>
        
        <div class="row g-4">
            <?php 
            $categoryImages = [
                'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=400&h=300&fit=crop',
                'https://images.unsplash.com/photo-1551698618-1dfe5d97d256?w=400&h=300&fit=crop',
                'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=400&h=300&fit=crop'
            ];
            foreach ($categories as $index => $category): 
            ?>
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 h-100">
                    <div class="position-relative overflow-hidden">
                        <img src="<?php echo $categoryImages[$index % count($categoryImages)]; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($category['name']); ?>" style="height: 250px; object-fit: cover; transition: transform 0.3s ease;">
                        <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background: rgba(0,0,0,0.4);">
                            <div class="text-center text-white">
                                <h3 class="fw-bold"><?php echo htmlspecialchars($category['name']); ?></h3>
                                <p class="mb-3"><?php echo htmlspecialchars($category['description']); ?></p>
                                <a href="/clothes/shop.php?category=<?php echo $category['id']; ?>" class="btn btn-primary">Shop Now</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Promo Banner -->
<section class="py-5" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h2 class="display-6 fw-bold text-white mb-3">Join Our Newsletter</h2>
                <p class="lead text-white mb-0">Get exclusive offers, style tips, and be the first to know about new arrivals!</p>
            </div>
            <div class="col-lg-4">
                <div class="input-group">
                    <input type="email" class="form-control" placeholder="Enter your email">
                    <button class="btn btn-dark" type="button">Subscribe</button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>