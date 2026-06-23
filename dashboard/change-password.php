<?php
$pageTitle = 'Change Password';
require_once '../includes/header.php';

// Redirect if not logged in
requireLogin();

$pdo = getConnection();
$userId = $_SESSION['user_id'];

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = 'All fields are required.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';
    } elseif ($currentPassword === $newPassword) {
        $error = 'New password must be different from current password.';
    } else {
        try {
            // Get current user data
            $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();
            
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                $error = 'Current password is incorrect.';
            } else {
                // Update password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updateStmt->execute([$hashedPassword, $userId]);
                
                $success = 'Password changed successfully!';
                
                // Clear form data
                $currentPassword = $newPassword = $confirmPassword = '';
            }
        } catch (Exception $e) {
            $error = 'Error changing password. Please try again.';
        }
    }
}
?>

<!-- Breadcrumb -->
<div class="bg-light py-3">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/clothes/index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="/clothes/dashboard/index.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active">Change Password</li>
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
                <a href="/clothes/dashboard/profile.php" class="list-group-item list-group-item-action">
                    <i class="bi bi-person me-2"></i>Profile Settings
                </a>
                <a href="/clothes/dashboard/change-password.php" class="list-group-item list-group-item-action active">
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
                <h1 class="display-6 fw-bold" style="color: var(--accent-color);">Change Password</h1>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Update Your Password</h5>
                        </div>
                        <div class="card-body">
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
                            
                            <form method="POST" action="" id="changePasswordForm">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('current_password', 'currentPasswordIcon')">
                                            <i class="bi bi-eye" id="currentPasswordIcon"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password', 'newPasswordIcon')">
                                            <i class="bi bi-eye" id="newPasswordIcon"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">Password must be at least 6 characters long.</div>
                                    <div class="mt-2">
                                        <div class="password-strength" id="passwordStrength">
                                            <div class="progress" style="height: 5px;">
                                                <div class="progress-bar" id="strengthBar" role="progressbar" style="width: 0%"></div>
                                            </div>
                                            <small class="text-muted" id="strengthText">Password strength</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password', 'confirmPasswordIcon')">
                                            <i class="bi bi-eye" id="confirmPasswordIcon"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback" id="confirmPasswordFeedback"></div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="bi bi-check-circle me-2"></i>Change Password
                                    </button>
                                    <a href="/clothes/dashboard/profile.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left me-2"></i>Back to Profile
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Security Tips -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-lightbulb me-2"></i>Password Security Tips</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Use at least 8 characters</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Include uppercase and lowercase letters</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Add numbers and special characters</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Avoid common words or personal information</li>
                                <li class="mb-0"><i class="bi bi-check-circle text-success me-2"></i>Don't reuse passwords from other accounts</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = document.getElementById(iconId);
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.className = 'bi bi-eye-slash';
    } else {
        passwordInput.type = 'password';
        toggleIcon.className = 'bi bi-eye';
    }
}

// Password strength checker
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strength = calculatePasswordStrength(password);
    updatePasswordStrengthUI(strength);
});

function calculatePasswordStrength(password) {
    let score = 0;
    
    if (password.length >= 6) score += 1;
    if (password.length >= 8) score += 1;
    if (/[a-z]/.test(password)) score += 1;
    if (/[A-Z]/.test(password)) score += 1;
    if (/[0-9]/.test(password)) score += 1;
    if (/[^a-zA-Z0-9]/.test(password)) score += 1;
    
    return score;
}

function updatePasswordStrengthUI(strength) {
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    
    const strengthLevels = [
        { width: 0, color: 'bg-danger', text: 'Very Weak' },
        { width: 16, color: 'bg-danger', text: 'Weak' },
        { width: 33, color: 'bg-warning', text: 'Fair' },
        { width: 50, color: 'bg-info', text: 'Good' },
        { width: 66, color: 'bg-primary', text: 'Strong' },
        { width: 83, color: 'bg-success', text: 'Very Strong' },
        { width: 100, color: 'bg-success', text: 'Excellent' }
    ];
    
    const level = strengthLevels[strength] || strengthLevels[0];
    
    strengthBar.style.width = level.width + '%';
    strengthBar.className = 'progress-bar ' + level.color;
    strengthText.textContent = level.text;
}

// Confirm password validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    const feedback = document.getElementById('confirmPasswordFeedback');
    
    if (confirmPassword && newPassword !== confirmPassword) {
        this.classList.add('is-invalid');
        feedback.textContent = 'Passwords do not match';
    } else {
        this.classList.remove('is-invalid');
        feedback.textContent = '';
    }
});

// Form validation
document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match');
        return false;
    }
    
    if (newPassword.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long');
        return false;
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>