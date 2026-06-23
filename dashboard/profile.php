<?php
$pageTitle = 'Profile Settings';
require_once '../includes/header.php';

// Redirect if not logged in
requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    
    // Validation
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email is already taken by another user
            $emailCheckStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $emailCheckStmt->execute([$email, $userId]);
            
            if ($emailCheckStmt->fetch()) {
                $error = 'This email address is already registered to another account.';
            } else {
                // Update user information
                $updateStmt = $pdo->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, address = ?, city = ?, postal_code = ? 
                    WHERE id = ?
                ");
                $updateStmt->execute([$name, $email, $phone, $address, $city, $postalCode, $userId]);
                
                // Update session data
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                $success = 'Profile updated successfully!';
            }
        } catch (Exception $e) {
            $error = 'Error updating profile. Please try again.';
        }
    }
}

// Get current user data
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if (!$user) {
    header('Location: /clothes/auth/logout.php');
    exit();
}
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="/clothes/dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active">Profile Settings</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="list-group">
                <a href="/clothes/dashboard/index.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
                <a href="/clothes/dashboard/orders.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-bag me-2"></i>My Orders
                </a>
                <a href="/clothes/dashboard/track-order.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-geo-alt me-2"></i>Track Orders
                </a>
                <a href="/clothes/wishlist.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-heart me-2"></i>Wishlist
                </a>
                <a href="/clothes/dashboard/profile.php" class="list-group-item list-group-item-action active">
                    <i class="bi bi-person me-2"></i>Profile Settings
                </a>
                <a href="/clothes/dashboard/change-password.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-key me-2"></i>Change Password
                </a>
                <a href="/clothes/auth/logout.php" class="list-group-item list-group-item-action text-danger">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-9">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="display-6 fw-bold" style="color: var(--accent-color);">Profile Settings</h1>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Profile Information -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-person me-2"></i>Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="city" class="form-label">City</label>
                                        <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($user['city']); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="postal_code" class="form-label">Postal Code</label>
                                        <input type="text" class="form-control" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($user['postal_code']); ?>">
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-3">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle me-2"></i>Update Profile
                                    </button>
                                    <button type="reset" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-clockwise me-2"></i>Reset
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Account Information -->
                <div class="col-lg-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Account Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Member Since</label>
                                <p class="mb-0"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Account Status</label>
                                <p class="mb-0"><span class="badge bg-success">Active</span></p>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Customer ID</label>
                                <p class="mb-0 font-monospace"><?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></p>
                            </div>
                            
                            <hr>
                            
                            <div class="d-grid gap-2">
                                <a href="/clothes/dashboard/change-password.php" class="btn btn-outline-primary">
                                    <i class="bi bi-key me-2"></i>Change Password
                                </a>
                                <a href="/clothes/dashboard/orders.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-bag me-2"></i>View Orders
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Quick Stats</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get user statistics
                            $statsStmt = $pdo->prepare("
                                SELECT 
                                    COUNT(*) as total_orders,
                                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_price END), 0) as total_spent,
                                    (SELECT COUNT(*) FROM wishlist WHERE user_id = ?) as wishlist_count
                                FROM orders 
                                WHERE user_id = ?
                            ");
                            $statsStmt->execute([$userId, $userId]);
                            $stats = $statsStmt->fetch();
                            ?>
                            
                            <div class="row text-center">
                                <div class="col-4">
                                    <h4 class="text-primary mb-0"><?php echo $stats['total_orders']; ?></h4>
                                    <small class="text-muted">Orders</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-success mb-0">$<?php echo number_format($stats['total_spent'], 0); ?></h4>
                                    <small class="text-muted">Spent</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-danger mb-0"><?php echo $stats['wishlist_count']; ?></h4>
                                    <small class="text-muted">Wishlist</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>