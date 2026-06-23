<!-- Footer -->
    <footer class="bg-light mt-5 py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5 class="fw-bold mb-3" style="color: var(--accent-color);">Reddy's Shop</h5>
                    <p class="text-muted">Your destination for beautiful, comfortable, and stylish women's clothing. We believe every woman deserves to feel confident and beautiful.</p>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-decoration-none" style="color: var(--success-color);"><i class="bi bi-facebook fs-5"></i></a>
                        <a href="#" class="text-decoration-none" style="color: var(--success-color);"><i class="bi bi-instagram fs-5"></i></a>
                        <a href="#" class="text-decoration-none" style="color: var(--success-color);"><i class="bi bi-twitter fs-5"></i></a>
                        <a href="#" class="text-decoration-none" style="color: var(--success-color);"><i class="bi bi-pinterest fs-5"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="fw-bold mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="/clothes/index.php" class="text-muted text-decoration-none">Home</a></li>
                        <li><a href="/clothes/shop.php" class="text-muted text-decoration-none">Shop</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">About Us</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="fw-bold mb-3">Categories</h6>
                    <ul class="list-unstyled">
                        <li><a href="/clothes/shop.php?category=1" class="text-muted text-decoration-none">Dresses</a></li>
                        <li><a href="/clothes/shop.php?category=2" class="text-muted text-decoration-none">Tops</a></li>
                        <li><a href="/clothes/shop.php?category=3" class="text-muted text-decoration-none">Bottoms</a></li>
                        <li><a href="/clothes/shop.php?featured=1" class="text-muted text-decoration-none">Featured</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="fw-bold mb-3">Customer Care</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-muted text-decoration-none">Size Guide</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Shipping Info</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Returns</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">FAQ</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="fw-bold mb-3">Account</h6>
                    <ul class="list-unstyled">
                        <?php if (isLoggedIn()): ?>
                            <li><a href="/clothes/dashboard/index.php" class="text-muted text-decoration-none">My Account</a></li>
                            <li><a href="/clothes/dashboard/orders.php" class="text-muted text-decoration-none">Order History</a></li>
                            <li><a href="/clothes/wishlist.php" class="text-muted text-decoration-none">Wishlist</a></li>
                            <li><a href="/clothes/auth/logout.php" class="text-muted text-decoration-none">Logout</a></li>
                        <?php else: ?>
                            <li><a href="/clothes/auth/login.php" class="text-muted text-decoration-none">Login</a></li>
                            <li><a href="/clothes/auth/register.php" class="text-muted text-decoration-none">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">&copy; 2024 Reddy's Shop. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="d-flex justify-content-md-end gap-3">
                        <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=40&h=25&fit=crop" alt="Visa" class="img-fluid" style="height: 25px;">
                        <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=40&h=25&fit=crop" alt="Mastercard" class="img-fluid" style="height: 25px;">
                        <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=40&h=25&fit=crop" alt="PayPal" class="img-fluid" style="height: 25px;">
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Add to cart functionality
        function addToCart(productId, quantity = 1) {
            fetch('/clothes/actions/add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&quantity=${quantity}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update cart count in navbar
                    location.reload();
                } else {
                    alert(data.message || 'Error adding to cart');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding to cart');
            });
        }
        
        // Add to wishlist functionality
        function addToWishlist(productId) {
            fetch('/clothes/actions/add_to_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Error adding to wishlist');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error adding to wishlist');
            });
        }
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>