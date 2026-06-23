<?php
$pageTitle = 'Admin Profile';
require_once 'includes/header.php';

$pdo = getConnection();
$error = '';
$success = '';
$currentAdmin = getCurrentAdmin();

// Get full admin data from database
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$currentAdmin['id']]);
$admin = $stmt->fetch();

if (!$admin) {
    header('Location: /clothes/admin/logout.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        // Validation
        if (empty($name) || strlen($name) < 2) {
            $error = 'Name must be at least 2 characters long.';
        } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                // Check if email is already used by another admin
                $checkStmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
                $checkStmt->execute([$email, $admin['id']]);
                
                if ($checkStmt->fetch()) {
                    $error = 'This email address is already registered to another admin account.';
                } else {
                    // Update admin information
                    $updateStmt = $pdo->prepare("UPDATE admins SET name = ?, email = ? WHERE id = ?");
                    $updateStmt->execute([$name, $email, $admin['id']]);
                    
                    // Update session data
                    $_SESSION['admin_name'] = $name;
                    $_SESSION['admin_email'] = $email;
                    
                    // Log activity
                    logAdminActivity('update', 'admins', $admin['id'], "Updated profile information");
                    
                    $success = 'Profile updated successfully!';
                    
                    // Refresh admin data
                    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
                    $stmt->execute([$admin['id']]);
                    $admin = $stmt->fetch();
                }
            } catch (Exception $e) {
                $error = 'Error updating profile: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($currentPassword)) {
            $error = 'Current password is required.';
        } elseif (!password_verify($currentPassword, $admin['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New passwords do not match.';
        } else {
            try {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                $updateStmt->execute([$hashedPassword, $admin['id']]);
                
                // Log activity
                logAdminActivity('update', 'admins', $admin['id'], "Changed password");
                
                $success = 'Password changed successfully!';
            } catch (Exception $e) {
                $error = 'Error changing password: ' . $e->getMessage();
            }
        }
    }
}

// Get admin activity log
$activityStmt = $pdo->prepare("
    SELECT * FROM admin_activity_log 
    WHERE admin_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$activityStmt->execute([$admin['id']]);
$activities = $activityStmt->fetchAll();
?>

<?php if ($error): ?>
<div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success">
    <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
</div>
<?php endif; ?>

<div class="row">
    <!-- Profile Information -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person me-2"></i>Profile Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" onsubmit="validateProfileForm(this)">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($admin['name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-key me-2"></i>Change Password</h5>
            </div>
            <div class="card-body">
                <form method="POST" onsubmit="validatePasswordForm(this)">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       minlength="6" required>
                                <div class="form-text">Minimum 6 characters</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       minlength="6" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="bi bi-key me-2"></i>Change Password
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
                    <label class="form-label fw-bold">Admin ID</label>
                    <p class="mb-0 font-monospace"><?php echo str_pad($admin['id'], 4, '0', STR_PAD_LEFT); ?></p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Account Created</label>
                    <p class="mb-0"><?php echo date('F j, Y', strtotime($admin['created_at'])); ?></p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Account Status</label>
                    <p class="mb-0"><span class="badge bg-success">Active</span></p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Role</label>
                    <p class="mb-0"><span class="badge bg-danger">Administrator</span></p>
                </div>
                
                <hr>
                
                <div class="d-grid gap-2">
                    <a href="/clothes/admin/dashboard.php" class="btn btn-outline-primary">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                    <a href="/clothes/admin/logout.php" class="btn btn-outline-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Activity</h5>
            </div>
            <div class="card-body">
                <?php if (empty($activities)): ?>
                <p class="text-muted mb-0">No recent activity</p>
                <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($activities as $activity): ?>
                    <div class="activity-item mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong><?php echo ucfirst($activity['action']); ?></strong>
                                <?php if ($activity['table_name']): ?>
                                <span class="text-muted">on <?php echo $activity['table_name']; ?></span>
                                <?php endif; ?>
                                <?php if ($activity['description']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($activity['description']); ?></small>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted"><?php echo date('M j, H:i', strtotime($activity['created_at'])); ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function validateProfileForm(form) {
    const name = form.querySelector('#name').value.trim();
    const email = form.querySelector('#email').value.trim();
    
    if (!name || name.length < 2) {
        alert('Name must be at least 2 characters long.');
        return false;
    }
    
    if (!email || !email.includes('@')) {
        alert('Please enter a valid email address.');
        return false;
    }
    
    return true;
}

function validatePasswordForm(form) {
    const currentPassword = form.querySelector('#current_password').value;
    const newPassword = form.querySelector('#new_password').value;
    const confirmPassword = form.querySelector('#confirm_password').value;
    
    if (!currentPassword) {
        alert('Current password is required.');
        return false;
    }
    
    if (newPassword.length < 6) {
        alert('New password must be at least 6 characters long.');
        return false;
    }
    
    if (newPassword !== confirmPassword) {
        alert('New passwords do not match.');
        return false;
    }
    
    return true;
}
</script>

<style>
.activity-item:last-child {
    border-bottom: none !important;
    margin-bottom: 0 !important;
    padding-bottom: 0 !important;
}

.activity-list {
    max-height: 300px;
    overflow-y: auto;
}
</style>

<?php require_once 'includes/footer.php'; ?>