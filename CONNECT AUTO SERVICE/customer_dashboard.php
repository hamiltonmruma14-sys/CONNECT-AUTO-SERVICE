<?php
session_start();
require_once 'config.php'; // Database connection

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Fetch provider responses to contact requests
$responses_query = "SELECT cr.*, s.name as service_name, sp.business_name as provider_name
                    FROM contact_requests cr
                    JOIN services s ON cr.service_id = s.id
                    JOIN service_providers sp ON cr.provider_id = sp.id
                    WHERE cr.user_id = ? AND cr.status != 'pending'
                    ORDER BY cr.created_at DESC";
$stmt = $conn->prepare($responses_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$responses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - <?php echo htmlspecialchars($user['username']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
            --success-color: #27ae60;
            --info-color: #2980b9;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--success-color), var(--dark-color)); 
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .card {
            margin-bottom: 25px;
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08); 
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        
        .card-header {
            font-weight: 600;
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            border-radius: 10px 10px 0 0 !important;
            padding: 15px 20px;
            color: var(--success-color);
        }
        
        .nav-tabs {
            border-bottom: 2px solid rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: #666;
            font-weight: 500;
            padding: 12px 20px;
            transition: all 0.3s;
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
            background-color: transparent;
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            border-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .table {
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table thead th {
            background-color: var(--light-color);
            color: var(--dark-color);
            font-weight: 600;
            border: none;
            padding: 12px 15px;
        }
        
        .table tbody tr {
            transition: all 0.2s;
        }
        
        .table tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .badge {
            font-weight: 500;
            padding: 6px 10px;
            border-radius: 4px;
        }
        
        .badge-responded {
            background-color: var(--info-color);
        }
        
        .badge-accepted {
            background-color: var(--success-color);
        }
        
        .alert {
            border-radius: 8px;
            padding: 15px 20px;
        }
        
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 20px;
        }
        
        .modal-title {
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .welcome-card {
            background: linear-gradient(135deg, var(--info-color), var(--dark-color)); 
            color: white;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(52, 152, 219, 0.3);
        }
        
        .welcome-card h4 {
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .welcome-card .btn {
            background-color: white;
            color: var(--primary-color);
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 50px;
            margin-top: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .welcome-card .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-user-circle me-2"></i> Welcome, <?php echo htmlspecialchars($user['username']); ?></h1>
                    <p class="mb-0">
                        <i class="fas fa-envelope me-2"></i> <?php echo htmlspecialchars($user['email']); ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="profile.php" class="btn btn-outline-light me-2"><i class="fas fa-user-cog me-2"></i> Profile</a>
                    <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <div class="welcome-card">
                    <h4>Looking for professional services?</h4>
                    <p>Connect with our verified service providers and get the best solutions for your needs</p>
                    <a href="services.php" class="btn btn-lg">
                        <i class="fas fa-search me-2"></i> Find Services
                    </a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-envelope-open-text me-2"></i> Provider Responses</h5>
            </div>
            <div class="card-body">
                <?php if (count($responses) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th>Provider</th>
                                    <th>Status</th>
                                    <th>Received</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($responses as $response): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($response['service_name']); ?></td>
                                        <td><?php echo htmlspecialchars($response['provider_name']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $response['status'] == 'responded' ? 'responded' : 'accepted'; 
                                            ?>">
                                                <?php echo ucfirst($response['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($response['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary view-response" data-id="<?php echo $response['id']; ?>">
                                                <i class="fas fa-eye me-1"></i> View Details
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i> You don't have any provider responses yet. When you contact service providers, their responses will appear here.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Response Details Modal -->
    <div class="modal fade" id="responseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-envelope me-2"></i> Provider Response Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="responseDetails">
                    <!-- Content loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="bookNowBtn">
                        <i class="fas fa-calendar-check me-2"></i> Book Now
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // View response details
            $('.view-response').click(function() {
                var responseId = $(this).data('id');
                $.ajax({
                    url: 'get_response_details.php',
                    type: 'GET',
                    data: {id: responseId},
                    beforeSend: function() {
                        $('#responseDetails').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>');
                    },
                    success: function(response) {
                        $('#responseDetails').html(response);
                        $('#responseModal').modal('show');
                    },
                    error: function() {
                        $('#responseDetails').html('<div class="alert alert-danger">Error loading response details. Please try again.</div>');
                        $('#responseModal').modal('show');
                    }
                });
            });

            // Book Now button in response modal
            $('#bookNowBtn').click(function() {
                var serviceId = $(this).data('service-id');
                var providerId = $(this).data('provider-id');
                if (serviceId && providerId) {
                    window.location.href = 'book_service.php?service_id=' + serviceId + '&provider_id=' + providerId;
                }
            });
            
            // Set service and provider IDs when modal is shown
            $('#responseModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var serviceId = button.data('service-id');
                var providerId = button.data('provider-id');
                $('#bookNowBtn').data('service-id', serviceId).data('provider-id', providerId);
            });
        });
    </script>
</body>
</html>