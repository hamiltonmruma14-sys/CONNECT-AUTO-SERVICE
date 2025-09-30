<?php
// Database configuration
$host = "localhost";
$user = "root";
$password = "";
$database = "connectautoservicedb";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

session_start();

// Verify admin access
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

// Get statistics
$services_count = $conn->query("SELECT COUNT(*) FROM services")->fetch_row()[0];
$bookings_count = $conn->query("SELECT COUNT(*) FROM bookings")->fetch_row()[0];
$users_count = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$revenue = $conn->query("SELECT SUM(amount) FROM payments")->fetch_row()[0]; 

// Get recent bookings
$recent_bookings = $conn->query("
    SELECT b.id, b.booking_date, s.name as service_name, u.username 
    FROM bookings b
    JOIN services s ON b.service_id = s.id
    JOIN users u ON b.user_id = u.id
    ORDER BY b.booking_date DESC LIMIT 5
");

// Get recent payments
$recent_payments = $conn->query("
    SELECT p.id, p.amount, p.payment_date, u.username 
    FROM payments p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.payment_date DESC LIMIT 5
");

// Get monthly booking data for chart
$monthly_bookings = $conn->query("
    SELECT MONTH(booking_date) as month, COUNT(*) as count 
    FROM bookings 
    WHERE YEAR(booking_date) = YEAR(CURRENT_DATE())
    GROUP BY MONTH(booking_date)
");
$booking_data = array_fill(0, 12, 0);
while ($row = $monthly_bookings->fetch_assoc()) {
    $booking_data[$row['month'] - 1] = $row['count'];
}

// Get service popularity data for chart
$service_popularity = $conn->query("
    SELECT s.name, COUNT(b.id) as count 
    FROM bookings b
    JOIN services s ON b.service_id = s.id
    GROUP BY s.name
    ORDER BY count DESC LIMIT 5
");
$service_labels = [];
$service_data = [];
while ($row = $service_popularity->fetch_assoc()) {
    $service_labels[] = $row['name'];
    $service_data[] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Connect Auto Service</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --dark-color: #212529;
            --light-color: #f8f9fa;
            --success-color: #4cc9f0;
            --info-color: #4895ef;
            --warning-color: #f8961e;
            --danger-color: #f72585;
            --sidebar-width: 280px;
            --header-height: 70px;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8fafc;
            color: #334155;
            overflow-x: hidden;
        }
        
        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(180deg, var(--dark-color) 0%, #1a1a2e 100%);
            color: white;
            width: var(--sidebar-width);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .sidebar-collapsed {
            left: calc(-1 * var(--sidebar-width));
        }
        
        .admin-profile {
            text-align: center;
            padding: 1.5rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background-color: rgba(0, 0, 0, 0.1);
        }
        
        .admin-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.3);
            transition: all 0.3s ease;
        }
        
        .admin-avatar:hover {
            transform: scale(1.05);
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            margin: 0.25rem 1rem;
            padding: 0.75rem 1rem;
            font-weight: 500;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
        }
        
        .sidebar .nav-link:hover {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            color: white;
            background: linear-gradient(90deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.3);
        }
        
        .sidebar .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }
        
        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            transition: all 0.3s ease;
        }
        
        .main-content-expanded {
            margin-left: 0;
            width: 100%;
        }
        
        /* Header Styles */
        .header {
            height: var(--header-height);
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            padding: 0 2rem;
        }
        
        /* Card Styles */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
            overflow: hidden;
            background-color: white;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 1.25rem 1.5rem;
            font-weight: 600;
        }
        
        /* Stat Card Styles */
        .stat-card {
            position: relative;
            overflow: hidden;
            border-left: 4px solid;
        }
        
        .stat-card .stat-icon {
            font-size: 2.5rem;
            opacity: 0.2;
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
        }
        
        .stat-card .card-body {
            padding: 1.5rem;
            position: relative;
        }
        
        .stat-card .stat-title {
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 0.5rem;
        }
        
        .stat-card .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-card .stat-link {
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
        }
        
        .stat-card .stat-link i {
            margin-left: 5px;
            transition: transform 0.2s;
        }
        
        .stat-card .stat-link:hover i {
            transform: translateX(3px);
        }
        
        /* Activity Item Styles */
        .activity-item {
            padding: 1rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: flex-start;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        
        .activity-content {
            flex-grow: 1;
        }
        
        .activity-title {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .activity-meta {
            font-size: 0.8rem;
            color: #64748b;
        }
        
        .activity-time {
            font-size: 0.75rem;
            color: #94a3b8;
            display: flex;
            align-items: center;
        }
        
        .activity-time i {
            margin-right: 5px;
        }
        
        /* Chart Container */
        .chart-container {
            position: relative;
            height: 300px;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .sidebar {
                left: calc(-1 * var(--sidebar-width));
            }
            
            .sidebar-collapsed {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
        
        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 0.6rem;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Toggle Button */
        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: #334155;
            cursor: pointer;
            margin-right: 1rem;
        }
        
        /* Date Display */
        .current-date {
            font-weight: 500;
            color: #64748b;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="admin-profile">
            <img src="../images/admin_avatar.jpg" alt="Admin Avatar" class="admin-avatar mb-3">
            <h5 class="mb-1"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></h5>
            <p class="text-muted small mb-0">Administrator</p>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="add_service_provider.php">
                    <i class="fas fa-user-plus"></i> Register Provider
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="services.php">
                    <i class="fas fa-car"></i> Services
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="bookings.php">
                    <i class="fas fa-calendar-check"></i> Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="customers.php">
                    <i class="fas fa-users"></i> Customers
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="payments.php">
                    <i class="fas fa-credit-card"></i> Payments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php">
                    <i class="fas fa-chart-pie"></i> Reports
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Header -->
        <header class="header">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="d-flex align-items-center ms-auto">
                <span class="current-date me-4">
                    <i class="fas fa-calendar-day me-2"></i> <?php echo date('l, F j, Y'); ?>
                </span>
                
                <div class="dropdown">
                    <a href="#" class="position-relative text-dark" id="notificationsDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-bell fs-5"></i>
                        <span class="notification-badge bg-danger rounded-circle">3</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow" style="width: 320px;">
                        <li><h6 class="dropdown-header py-2 border-bottom">Notifications</h6></li>
                        <li>
                            <a class="dropdown-item d-flex py-2" href="#">
                                <div class="activity-icon bg-primary text-white">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div class="ms-3">
                                    <div class="fw-bold">New booking received</div>
                                    <small class="text-muted">2 minutes ago</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex py-2" href="#">
                                <div class="activity-icon bg-success text-white">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <div class="ms-3">
                                    <div class="fw-bold">Payment completed</div>
                                    <small class="text-muted">1 hour ago</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex py-2" href="#">
                                <div class="activity-icon bg-info text-white">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="ms-3">
                                    <div class="fw-bold">New customer registered</div>
                                    <small class="text-muted">3 hours ago</small>
                                </div>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-0"></li>
                        <li><a class="dropdown-item text-center py-2 text-primary" href="#">View all notifications</a></li>
                    </ul>
                </div>
            </div>
        </header>
        
        <!-- Dashboard Content -->
        <div class="container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h4 mb-0 fw-bold">Dashboard Overview</h2>
                <div>
                    <button class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card border-left-primary">
                        <div class="card-body">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-car"></i>
                            </div>
                            <h5 class="stat-title">Total Services</h5>
                            <h3 class="stat-value"><?php echo $services_count; ?></h3>
                            <a href="services.php" class="stat-link text-primary">
                                View all services <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card border-left-success">
                        <div class="card-body">
                            <div class="stat-icon text-success">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <h5 class="stat-title">Registered Providers</h5>
                            <h3 class="stat-value"><?php echo $bookings_count; ?></h3>
                            <a href="add_service_provider.php" class="stat-link text-success">
                                Manage providers <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card border-left-info">
                        <div class="card-body">
                            <div class="stat-icon text-info">
                                <i class="fas fa-users"></i>
                            </div>
                            <h5 class="stat-title">Total Customers</h5>
                            <h3 class="stat-value"><?php echo $users_count; ?></h3>
                            <a href="customers.php" class="stat-link text-info">
                                View customers <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card stat-card border-left-warning">
                        <div class="card-body">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <h5 class="stat-title">Total Revenue</h5>
                            <h3 class="stat-value">TZS <?php echo number_format($revenue, 2); ?></h3>
                            <a href="payments.php" class="stat-link text-warning">
                                View payments <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Monthly Bookings Analytics</h5>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-secondary active">Monthly</button>
                                <button class="btn btn-sm btn-outline-secondary">Weekly</button>
                                <button class="btn btn-sm btn-outline-secondary">Daily</button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="bookingsChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Service Popularity</h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="servicesChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Bookings</h5>
                            <a href="bookings.php" class="btn btn-sm btn-outline-primary">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                            <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="activity-icon bg-primary text-white">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div class="activity-content">
                                    <h6 class="activity-title"><?php echo htmlspecialchars($booking['service_name']); ?></h6>
                                    <p class="activity-meta mb-2">
                                        Booked by <?php echo htmlspecialchars($booking['username']); ?>
                                    </p>
                                    <p class="activity-time">
                                        <i class="far fa-clock"></i> 
                                        <?php echo date('M j, Y g:i A', strtotime($booking['booking_date'])); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Payments</h5>
                            <a href="payments.php" class="btn btn-sm btn-outline-primary">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                            <?php while ($payment = $recent_payments->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="activity-icon bg-success text-white">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <div class="activity-content">
                                    <h6 class="activity-title">TZS <?php echo number_format($payment['amount'], 2); ?></h6>
                                    <p class="activity-meta mb-2">
                                        Paid by <?php echo htmlspecialchars($payment['username']); ?>
                                    </p>
                                    <p class="activity-time">
                                        <i class="far fa-clock"></i> 
                                        <?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?>
                                    </p>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Chart.js Scripts -->
    <script>
        // Monthly Bookings Chart
        const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');
        const bookingsChart = new Chart(bookingsCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Bookings',
                    data: <?php echo json_encode($booking_data); ?>,
                    backgroundColor: 'rgba(67, 97, 238, 0.7)',
                    borderColor: 'rgba(67, 97, 238, 1)',
                    borderWidth: 0,
                    borderRadius: 6,
                    hoverBackgroundColor: 'rgba(67, 97, 238, 1)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 12
                        },
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            stepSize: 5
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Services Popularity Chart
        const servicesCtx = document.getElementById('servicesChart').getContext('2d');
        const servicesChart = new Chart(servicesCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($service_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($service_data); ?>,
                    backgroundColor: [
                        'rgba(67, 97, 238, 0.8)',
                        'rgba(76, 201, 240, 0.8)',
                        'rgba(248, 150, 30, 0.8)',
                        'rgba(111, 66, 193, 0.8)',
                        'rgba(247, 37, 133, 0.8)'
                    ],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '75%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 12
                        },
                        padding: 12,
                        cornerRadius: 8
                    }
                }
            }
        });
        
        // Sidebar Toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('sidebar-collapsed');
            document.getElementById('mainContent').classList.toggle('main-content-expanded');
        });
    </script>
</body>
</html>