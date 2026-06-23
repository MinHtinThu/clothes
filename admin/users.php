<?php
$pageTitle = 'Users Management';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$action = $_GET['action'] ?? 'list';
$userId = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['edit_user'])) {
        $id = intval($_POST['id']);
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $city = sanitizeInput($_POST['city']);
        $postalCode = sanitizeInput($_POST['postal_code']);
        $role = $_POST['role'];
        
        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (!in_array($role, ['user', 'admin'])) {
            $error = 'Invalid role selected.';
        } else {
            try {
                // Check if email is already used by another user
                $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $checkStmt->execute([$email, $id]);
                if ($checkStmt->fetch()) {
                    $error = 'Email address is already in use by another user.';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, phone = ?, address = ?, city = ?, postal_code = ?, role = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $email, $phone, $address, $city, $postalCode, $role, $id]);
                    
                    logAdminActivity('update', 'users', $id, "Updated user: $name ($email)");
                    $success = 'User updated successfully!';
                    $action = 'list';
                }
            } catch (Exception $e) {
                $error = 'Error updating user: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['delete_user'])) {
        $id = intval($_POST['id']);
        
        try {
            // Check if user has orders
            $orderCheckStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
            $orderCheckStmt->execute([$id]);
            $orderCount = $orderCheckStmt->fetchColumn();
            
            if ($orderCount > 0) {
                $error = "Cannot delete user. They have $orderCount orders in the system.";
            } else {
                // Get user name for logging
                $nameStmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
                $nameStmt->execute([$id]);
                $userData = $nameStmt->fetch();
                
                $pdo->beginTransaction();
                
                // Delete related data first
                $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM wishlist WHERE user_id = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM reviews WHERE user_id = ?")->execute([$id]);
                
                // Delete user
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                
                $pdo->commit();
                
                logAdminActivity('delete', 'users', $id, "Deleted user: {$userData['name']} ({$userData['email']})");
                $success = 'User deleted successfully!';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error deleting user: ' . $e->getMessage();
        }
    } elseif (isset($_POST['add_user'])) {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $city = sanitizeInput($_POST['city']);
        $postalCode = sanitizeInput($_POST['postal_code']);
        $role = $_POST['role'];
        
        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Name, email, and password are required.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif (!in_array($role, ['user', 'admin'])) {
            $error = 'Invalid role selected.';
        } else {
            try {
                // Check if email already exists
                $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $checkStmt->execute([$email]);
                if ($checkStmt->fetch()) {
                    $error = 'Email address is already registered.';
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        INSERT INTO users (name, email, password, phone, address, city, postal_code, role) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$name, $email, $hashedPassword, $phone, $address, $city, $postalCode, $role]);
                    
                    logAdminActivity('create', 'users', $pdo->lastInsertId(), "Added user: $name ($email)");
                    $success = 'User added successfully!';
                    $action = 'list';
                }
            } catch (Exception $e) {
                $error = 'Error adding user: ' . $e->getMessage();
            }
        }
    }
}

// Get user for editing
$user = null;
if ($action === 'edit' && $userId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        $error = 'User not found.';
        $action = 'list';
    }
}

// Get users list with filters
if ($action === 'list') {
    // First, ensure all users have a role set (fix for missing role values)
    $pdo->exec("UPDATE users SET role = 'user' WHERE role IS NULL OR role = ''");
    
    $roleFilter = $_GET['role'] ?? '';
    $search = $_GET['search'] ?? '';
    
    $whereConditions = [];
    $params = [];
    
    if (!empty($roleFilter)) {
        $whereConditions[] = "u.role = ?";
        $params[] = $roleFilter;
    }
    
    if (!empty($search)) {
        $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    $stmt = $pdo->prepare("
        SELECT u.*, 
               COUNT(DISTINCT o.id) as order_count,
               COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_price ELSE 0 END), 0) as total_spent
        FROM users u 
        LEFT JOIN orders o ON u.id = o.user_id 
        $whereClause
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    // Get user statistics
    $statsStmt = $pdo->query("
        SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as customer_count,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count,
            COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_users_30d
        FROM users
    ");
    $stats = $statsStmt->fetch();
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
<!-- User Statistics -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-primary"><?php echo number_format($stats['total_users']); ?></h4>
                <small class="text-muted">Total Users</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-success"><?php echo number_format($stats['customer_count']); ?></h4>
                <small class="text-muted">Customers</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-warning"><?php echo number_format($stats['admin_count']); ?></h4>
                <small class="text-muted">Admins</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-info"><?php echo number_format($stats['new_users_30d']); ?></h4>
                <small class="text-muted">New (30 days)</small>
            </div>
        </div>
    </div>
</div>

<!-- Users List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-people me-2"></i>Users</h5>
        <a href="?action=add" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Add User
        </a>
    </div>
    
    <div class="card-body">
        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <input type="hidden" name="action" value="list">
            <div class="col-md-6">
                <input type="text" class="form-control" name="search" placeholder="Search users..." 
                       value="<?php echo htmlspecialchars($search ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="user" <?php echo ($roleFilter === 'user') ? 'selected' : ''; ?>>Customers</option>
                    <option value="admin" <?php echo ($roleFilter === 'admin') ? 'selected' : ''; ?>>Admins</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
            <div class="col-md-1">
                <a href="?action=list" class="btn btn-outline-secondary w-100" title="Clear Filters">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
        
        <!-- Users Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No users found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($users as $usr): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($usr['name']); ?></strong>
                            <?php if ($usr['phone']): ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($usr['phone']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($usr['email']); ?></td>
                        <td>
                            <span class="badge <?php echo ($usr['role'] === 'admin') ? 'bg-danger' : 'bg-primary'; ?>">
                                <?php echo ucfirst($usr['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-info">
                                <?php echo $usr['order_count']; ?> orders
                            </span>
                        </td>
                        <td><?php echo formatCurrency($usr['total_spent']); ?></td>
                        <td><?php echo formatDate($usr['created_at']); ?></td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="?action=edit&id=<?php echo $usr['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if ($usr['order_count'] == 0 && $usr['id'] != $_SESSION['admin_id']): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteUser(<?php echo $usr['id']; ?>, '<?php echo htmlspecialchars($usr['name']); ?>')" 
                                        title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary" 
                                        title="<?php echo ($usr['id'] == $_SESSION['admin_id']) ? 'Cannot delete yourself' : 'Cannot delete - has orders'; ?>" disabled>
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

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit User Form -->
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-<?php echo $action === 'add' ? 'plus-circle' : 'pencil'; ?> me-2"></i>
                    <?php echo $action === 'add' ? 'Add New User' : 'Edit User'; ?>
                </h5>
            </div>
            
            <div class="card-body">
                <form method="POST" onsubmit="validateUserForm(this)">
                    <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            </div>
                            
                            <?php if ($action === 'add'): ?>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       minlength="6" required>
                                <div class="form-text">Minimum 6 characters</div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="role" class="form-label">Role *</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="user" <?php echo (isset($user) && $user['role'] === 'user') ? 'selected' : ''; ?>>Customer</option>
                                    <option value="admin" <?php echo (isset($user) && $user['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="city" class="form-label">City</label>
                                        <input type="text" class="form-control" id="city" name="city" 
                                               value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="postal_code" class="form-label">Postal Code</label>
                                        <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                               value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?action=list" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Back to List
                        </a>
                        <button type="submit" name="<?php echo $action; ?>_user" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>
                            <?php echo $action === 'add' ? 'Add User' : 'Update User'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the user <strong id="userName"></strong>?</p>
                <p class="text-danger"><small>This action cannot be undone and will also delete their cart, wishlist, and reviews.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="id" id="deleteUserId">
                    <button type="submit" name="delete_user" class="btn btn-danger">
                        <i class="bi bi-trash me-2"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteUser(id, name) {
    document.getElementById('userName').textContent = name;
    document.getElementById('deleteUserId').value = id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function validateUserForm(form) {
    const name = form.querySelector('#name').value.trim();
    const email = form.querySelector('#email').value.trim();
    const role = form.querySelector('#role').value;
    
    if (!name) {
        alert('Please enter a name.');
        return false;
    }
    
    if (!email) {
        alert('Please enter an email address.');
        return false;
    }
    
    if (!role) {
        alert('Please select a role.');
        return false;
    }
    
    return true;
}
</script>

<?php require_once 'includes/footer.php'; ?>