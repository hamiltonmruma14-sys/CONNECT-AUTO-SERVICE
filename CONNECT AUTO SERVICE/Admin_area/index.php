<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
require_once '../includes/config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/admin.css">
    
    <style>
        .admin_image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #fff;
        }
        .dashboard-nav {
            min-height: 100vh;
        }
        .nav-button {
            transition: all 0.3s;
        }
        .nav-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <div class="container-fluid p-0">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container-fluid">
                <a class="navbar-brand" href="index.php">
                    <img src="../images/logo.png" alt="Logo" height="40">
                </a>
                
                <div class="d-flex align-items-center">
                    <span class="text-white me-3">Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Secondary Header -->
        <div class="bg-light py-2">
            <h3 class="text-center mb-0">Admin Dashboard</h3>
        </div>
    </div>

    <!-- Dashboard Content -->
    <div class="row g-0">
        <!-- Sidebar -->
        <div class="col-md-3 bg-dark text-white dashboard-nav p-3">
            <div class="text-center mb-4">
                <img src="../images/admin_profile.jpg" class="admin_image mb-2" alt="Admin Profile">
                <p class="mb-1 fw-bold"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
                <p class="small text-muted">Administrator</p>
            </div>
            
            <hr class="bg-light">
            
            <ul class="nav flex-column">
                <li class="nav-item mb-2">
                    <a href="?dashboard" class="nav-link text-white">
                        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="?insert_service" class="nav-link text-white">
                        <i class="fas fa-plus-circle me-2"></i> Insert Service
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="?view_services" class="nav-link text-white">
                        <i class="fas fa-list me-2"></i> View Services
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="?insert_categories" class="nav-link text-white">
                        <i class="fas fa-tags me-2"></i> Categories
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="?view_brands" class="nav-link text-white">
                        <i class="fas fa-copyright me-2"></i> Brands
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="?orders" class="nav-link text-white">
                        <i class="fas fa-shopping-cart me-2"></i> Orders
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="?payments" class="nav-link text-white">
                        <i class="fas fa-money-bill-wave me-2"></i> Payments
                    </a>
                </li>
                <li class="nav-item mb-2">
                    <a href="?users" class="nav-link text-white">
                        <i class="fas fa-users me-2"></i> Users
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Main Content Area -->
        <div class="col-md-9 p-4">
            <?php
            // Dynamic content loading based on URL parameters
            if (isset($_GET['insert_service'])) {
                include 'insert_service.php';
            } elseif (isset($_GET['view_services'])) {
                include 'view_services.php';
            } elseif (isset($_GET['insert_categories'])) {
                include 'insert_categories.php';
            } elseif (isset($_GET['view_brands'])) {
                include 'view_brands.php';
            } elseif (isset($_GET['orders'])) {
                include 'orders.php';
            } elseif (isset($_GET['payments'])) {
                include 'payments.php';
            } elseif (isset($_GET['users'])) {
                include 'users.php';
            } else {
                // Default dashboard view
                include 'dashboard_stats.php';
            }
            ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Activate current nav item
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link');
            const currentUrl = window.location.href;
            
            navLinks.forEach(link => {
                if (currentUrl.includes(link.getAttribute('href'))) {
                    link.classList.add('active');
                    link.classList.add('bg-info');
                }
            });
        });
    </script>
</body>
</html>