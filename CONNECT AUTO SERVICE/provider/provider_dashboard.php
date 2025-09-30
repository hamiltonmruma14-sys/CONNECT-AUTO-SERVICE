<?php
// provider_dashboard.php
require_once 'config.php';
session_start();

// Check if provider is logged in
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

// Get provider details
$provider_id = $_SESSION['provider_id'];
$provider_query = "SELECT * FROM service_providers WHERE id = $provider_id";
$provider_result = $conn->query($provider_query);
$provider = $provider_result->fetch_assoc();

// Get pending requests count
$pending_requests = $conn->query("SELECT COUNT(*) FROM contact_requests 
                                 WHERE provider_id = $provider_id AND status = 'pending'")->fetch_row()[0];

// Get quoted requests count (awaiting payment)
$quoted_requests = $conn->query("SELECT COUNT(*) FROM contact_requests 
                                WHERE provider_id = $provider_id 
                                AND payment_status = 'quoted'")->fetch_row()[0];

// Get completed requests count
$completed_requests = $conn->query("SELECT COUNT(*) FROM contact_requests 
                                   WHERE provider_id = $provider_id 
                                   AND status = 'completed'")->fetch_row()[0];

// Get recent bookings
$recent_bookings = $conn->query("SELECT b.*, u.username, s.name as service_name 
                                FROM bookings b
                                JOIN users u ON b.user_id = u.id
                                JOIN services s ON b.service_id = s.id
                                WHERE b.service_id IN (
                                    SELECT service_id FROM contact_requests 
                                    WHERE provider_id = $provider_id
                                )
                                ORDER BY b.booking_date DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Dashboard - Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #6c757d;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        body {
            background-color: #f5f5f5;
        }
        
        .sidebar {
            background-color: var(--dark-color);
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 5px;
            border-radius: 5px;
            padding: 10px 15px;
        }
        
        .sidebar .nav-link:hover, 
        .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .dashboard-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            margin-bottom: 20px;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        
        .card-icon {
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .recent-booking {
            border-left: 4px solid var(--primary-color);
            margin-bottom: 15px;
            padding: 10px;
            background-color: white;
            border-radius: 5px;
        }
        
        .badge-pending {
            background-color: #ffc107;
            color: var(--dark-color);
        }
        
        .badge-confirmed {
            background-color: #0d6efd;
        }
        
        .badge-completed {
            background-color: #198754;
        }
        
        .profile-img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="text-center mb-4">
                    <img src="<?php echo !empty($provider['photo']) ? $provider['photo'] : 'assets/default-provider.jpg'; ?>" 
                         alt="Profile" class="profile-img mb-2">
                    <h5><?php echo htmlspecialchars($provider['business_name']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($provider['location']); ?></p>
                </div>
                
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="provider_dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="provider_quote_payment.php">
                            <i class="fas fa-file-invoice-dollar"></i> Quote Payments
                            <?php if ($pending_requests > 0): ?>
                                <span class="badge bg-danger float-end"><?php echo $pending_requests; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="provider_verify_payment.php">
                            <i class="fas fa-check-circle"></i> Verify Payments
                            <?php if ($quoted_requests > 0): ?>
                                <span class="badge bg-warning float-end"><?php echo $quoted_requests; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="provider_bookings.php">
                            <i class="fas fa-calendar-check"></i> Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="provider_services.php">
                            <i class="fas fa-tools"></i> Services
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="provider_profile.php">
                            <i class="fas fa-user-cog"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard Overview</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">Share</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                            <i class="fas fa-calendar"></i> This week
                        </button>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="card text-white bg-primary dashboard-card">
                            <div class="card-body text-center">
                                <i class="fas fa-clock card-icon"></i>
                                <h5 class="card-title">Pending Requests</h5>
                                <h2 class="card-text"><?php echo $pending_requests; ?></h2>
                                <a href="provider_quote_payment.php" class="btn btn-light btn-sm mt-2">View Requests</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card text-white bg-warning dashboard-card">
                            <div class="card-body text-center">
                                <i class="fas fa-dollar-sign card-icon"></i>
                                <h5 class="card-title">Awaiting Payment</h5>
                                <h2 class="card-text"><?php echo $quoted_requests; ?></h2>
                                <a href="provider_verify_payment.php" class="btn btn-light btn-sm mt-2">Verify Payments</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card text-white bg-success dashboard-card">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle card-icon"></i>
                                <h5 class="card-title">Completed Services</h5>
                                <h2 class="card-text"><?php echo $completed_requests; ?></h2>
                                <a href="provider_bookings.php?filter=completed" class="btn btn-light btn-sm mt-2">View History</a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Bookings -->
                <div class="row mt-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Bookings</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($recent_bookings->num_rows > 0): ?>
                                    <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                                        <div class="recent-booking">
                                            <div class="d-flex justify-content-between">
                                                <h6><?php echo htmlspecialchars($booking['service_name']); ?></h6>
                                                <span class="badge <?php 
                                                    echo $booking['status'] == 'pending' ? 'badge-pending' : 
                                                         ($booking['status'] == 'confirmed' ? 'badge-confirmed' : 'badge-completed');
                                                ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </div>
                                            <p class="mb-1">
                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($booking['username']); ?>
                                            </p>
                                            <p class="mb-1">
                                                <i class="fas fa-calendar-alt"></i> 
                                                <?php echo date('M j, Y g:i A', strtotime($booking['booking_date'])); ?>
                                            </p>
                                            <?php if ($booking['total_amount']): ?>
                                                <p class="mb-0">
                                                    <i class="fas fa-money-bill-wave"></i> 
                                                    TZS <?php echo number_format($booking['total_amount'], 2); ?>
                                                    <span class="badge bg-<?php 
                                                        echo $booking['payment_status'] == 'paid' ? 'success' : 
                                                             ($booking['payment_status'] == 'partial' ? 'warning' : 'danger');
                                                    ?> ms-2">
                                                        <?php echo ucfirst($booking['payment_status']); ?>
                                                    </span>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endwhile; ?>
                                    <a href="provider_bookings.php" class="btn btn-primary btn-sm mt-2">View All Bookings</a>
                                <?php else: ?>
                                    <p class="text-muted">No recent bookings found.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="provider_quote_payment.php" class="btn btn-primary">
                                        <i class="fas fa-file-invoice-dollar me-2"></i> Quote Payment
                                    </a>
                                    <a href="provider_verify_payment.php" class="btn btn-success">
                                        <i class="fas fa-check-circle me-2"></i> Verify Payment
                                    </a>
                                    <a href="provider_services.php" class="btn btn-info">
                                        <i class="fas fa-tools me-2"></i> Manage Services
                                    </a>
                                    <a href="provider_profile.php" class="btn btn-secondary">
                                        <i class="fas fa-user-edit me-2"></i> Update Profile
                                    </a>
                                </div>
                                
                                <hr>
                                
                                <h6>Service Statistics</h6>
                                <?php
                                $services_stats = $conn->query("SELECT s.name, COUNT(cr.id) as request_count 
                                                              FROM services s
                                                              LEFT JOIN contact_requests cr ON s.id = cr.service_id AND cr.provider_id = $provider_id
                                                              WHERE FIND_IN_SET(s.id, (SELECT services FROM service_providers WHERE id = $provider_id))
                                                              GROUP BY s.id");
                                ?>
                                <ul class="list-group">
                                    <?php while ($stat = $services_stats->fetch_assoc()): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <?php echo htmlspecialchars($stat['name']); ?>
                                            <span class="badge bg-primary rounded-pill"><?php echo $stat['request_count']; ?></span>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple notification system
        document.addEventListener('DOMContentLoaded', function() {
            // Check for pending payments to verify
            const pendingPayments = <?php echo $quoted_requests; ?>;
            if (pendingPayments > 0) {
                showNotification(`You have ${pendingPayments} payments awaiting verification`, 'warning');
            }
            
            // Check for new requests
            const newRequests = <?php echo $pending_requests; ?>;
            if (newRequests > 0) {
                showNotification(`You have ${newRequests} new service requests`, 'info');
            }
        });
        
        function showNotification(message, type) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
            alert.style.zIndex = '1000';
            alert.role = 'alert';
            alert.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            document.body.appendChild(alert);
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 5000);
        }
    </script>
</body>
</html>