<?php
require_once __DIR__ . '/admin_auth.php';
requireAdminLogin();

$currentAdmin = getCurrentAdmin();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Admin Dashboard'; ?> - Reddy's Shop Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #f2c1b6;
            --secondary-color: #a07f73;
            --accent-color: #5b3a29;
            --light-color: #f8f9fa;
            --dark-color: #2c2c2c;
            --sidebar-width: 250px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-color);
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--accent-color), var(--secondary-color));
            color: white;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s ease;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .nav-item {
            margin: 0.25rem 0;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-link:hover {
            color: white;
            background-color: rgba(255,255,255,0.1);
            border-left-color: var(--primary-color);
        }
        
        .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.2);
            border-left-color: var(--primary-color);
        }
        
        .nav-link i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        
        .top-navbar {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1rem 2rem;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .content-area {
            padding: 2rem;
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-title {
            color: var(--accent-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .breadcrumb {
            background: none;
            padding: 0;
            margin: 0;
        }
        
        .breadcrumb-item a {
            color: var(--secondary-color);
            text-decoration: none;
        }
        
        .breadcrumb-item.active {
            color: var(--accent-color);
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        
        .card-header {
            background: var(--primary-color);
            color: var(--accent-color);
            border-bottom: none;
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .table th {
            background-color: var(--light-color);
            color: var(--accent-color);
            font-weight: 600;
            border-bottom: 2px solid var(--primary-color);
        }
        
        .admin-avatar {
            width: 40px;
            height: 40px;
            background: var(--primary-color);
            color: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .dropdown-menu {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-toggle {
                display: block !important;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4 class="mb-1"><i class="bi bi-shop me-2"></i>Reddy's Shop</h4>
            <small class="opacity-75">Admin Panel</small>
        </div>
        
        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="/clothes/admin/dashboard.php" class="nav-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/clothes/admin/products.php" class="nav-link <?php echo $currentPage === 'products' ? 'active' : ''; ?>">
                        <i class="bi bi-box"></i>
                        Products
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/clothes/admin/categories.php" class="nav-link <?php echo $currentPage === 'categories' ? 'active' : ''; ?>">
                        <i class="bi bi-tags"></i>
                        Categories
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/clothes/admin/orders.php" class="nav-link <?php echo $currentPage === 'orders' ? 'active' : ''; ?>">
                        <i class="bi bi-cart-check"></i>
                        Orders
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/clothes/admin/users.php" class="nav-link <?php echo $currentPage === 'users' ? 'active' : ''; ?>">
                        <i class="bi bi-people"></i>
                        Users
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/clothes/admin/inventory.php" class="nav-link <?php echo $currentPage === 'inventory' ? 'active' : ''; ?>">
                        <i class="bi bi-boxes"></i>
                        Inventory
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/clothes/admin/coupons.php" class="nav-link <?php echo $currentPage === 'coupons' ? 'active' : ''; ?>">
                        <i class="bi bi-ticket-perforated"></i>
                        Coupons
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/clothes/admin/reviews.php" class="nav-link <?php echo $currentPage === 'reviews' ? 'active' : ''; ?>">
                        <i class="bi bi-star"></i>
                        Reviews
                    </a>
                </li>
                <li class="nav-item mt-3">
                    <a href="/clothes/index.php" class="nav-link" target="_blank">
                        <i class="bi bi-globe"></i>
                        View Store
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center">
                <button class="btn btn-link d-md-none mobile-toggle me-3" style="display: none;" onclick="toggleSidebar()">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <h5 class="mb-0 text-muted"><?php echo $pageTitle ?? 'Dashboard'; ?></h5>
            </div>
            
            <div class="d-flex align-items-center">
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="admin-avatar me-2">
                            <?php echo strtoupper(substr($currentAdmin['name'], 0, 1)); ?>
                        </div>
                        <span class="text-dark"><?php echo htmlspecialchars($currentAdmin['name']); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">Signed in as<br><strong><?php echo htmlspecialchars($currentAdmin['email']); ?></strong></h6></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/clothes/admin/profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="/clothes/admin/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Content Area -->
        <div class="content-area">
            <?php if (isset($pageTitle)): ?>
            <div class="page-header">
                <h2 class="page-title"><?php echo htmlspecialchars($pageTitle); ?></h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/clothes/admin/dashboard.php">Dashboard</a></li>
                        <?php if ($currentPage !== 'dashboard'): ?>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($pageTitle); ?></li>
                        <?php endif; ?>
                    </ol>
                </nav>
            </div>
            <?php endif; ?>