<?php
// Database configuration
require_once 'config.php'; // Use a separate config file for security

// Mail configuration (for password reset)
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'Connect Auto Service');
    define('SITE_EMAIL', 'noreply@connectautoservice.com');
    define('SITE_URL', 'https://connectautoservice.com');
}

session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Fetch user's location if set
$user_location = '';
if (isset($_POST['set_location'])) {
    $_SESSION['user_location'] = htmlspecialchars(trim($_POST['location']));
}
if (isset($_SESSION['user_location'])) {
    $user_location = $_SESSION['user_location'];
}

// Fetch services and providers
$services = [];
$providers = [];
// Modified query (Option 1 solution):
$stmt = $conn->prepare("SELECT id, name, icon_class, description FROM services");
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Rest of your code remains the same...

// Search providers if location is set
if (!empty($user_location)) {
    $stmt = $conn->prepare("SELECT 
        id, business_name, photo, location, phone, working_hours, rating, 
        services
        FROM service_providers 
        WHERE location LIKE ? AND is_active = 1
        ORDER BY rating DESC");
    $search_location = "%$user_location%";
    $stmt->bind_param("s", $search_location);
    $stmt->execute();
    $providers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
// Handle contact request
$contact_success = $contact_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['contact_provider'])) {
    $provider_id = (int)$_POST['provider_id'];
    $service_id = (int)$_POST['service_id'];
    $message = htmlspecialchars(trim($_POST['message']));
    
    // Validate inputs
    if (empty($message) || strlen($message) < 10) {
        $contact_error = "Please provide a detailed message (at least 10 characters)";
    } else {
        // Save contact request
        $stmt = $conn->prepare("INSERT INTO contact_requests 
            (user_id, provider_id, service_id, message, status) 
            VALUES (?, ?, ?, ?, 'pending')");
        $stmt->bind_param("iiis", $_SESSION['user_id'], $provider_id, $service_id, $message);
        
        if ($stmt->execute()) {
            $contact_success = "Your request has been sent to the provider!";
            
            // In a real application, you would send an email notification here
        } else {
            $contact_error = "Failed to send request. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Auto Services | Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
            --success-color: #27ae60;
            --warning-color: #f39c12;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }
        
        .navbar-brand img {
            height: 40px;
            transition: all 0.3s;
        }
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            background-color: white !important;
        }
        
        .navbar-dark .navbar-nav .nav-link {
            color: var(--primary-color);
            font-weight: 500;
            padding: 8px 15px;
            transition: all 0.3s;
        }
        
        .navbar-dark .navbar-nav .nav-link:hover,
        .navbar-dark .navbar-nav .nav-link.active {
            color: var(--secondary-color);
        }
        
        .user-greeting {
            color: var(--primary-color);
            font-weight: 500;
            margin-right: 15px;
        }
        
        .location-picker {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .location-picker h4 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .map-container {
            height: 300px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            margin-bottom: 25px;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            padding: 15px 20px;
            border-radius: 12px 12px 0 0 !important;
        }
        
        .service-card {
            height: 100%;
            border-left: 4px solid var(--secondary-color);
        }
        
        .service-icon {
            font-size: 2.5rem;
            color: var(--secondary-color);
            margin-bottom: 15px;
        }
        
        .provider-card {
            border-left: 4px solid var(--secondary-color);
        }
        
        .provider-photo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .rating {
            color: var(--warning-color);
            margin-bottom: 10px;
        }
        
        .badge-service {
            background-color: var(--secondary-color);
            margin-right: 5px;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .contact-btn {
            transition: all 0.3s;
        }
        
        .contact-btn:hover {
            transform: translateY(-2px);
        }
        
        .alert-location {
            background-color: var(--light-color);
            border-left: 4px solid var(--secondary-color);
        }
        
        .feature-icon {
            width: 50px;
            height: 50px;
            background-color: rgba(52, 152, 219, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--secondary-color);
            font-size: 1.2rem;
        }
        
        footer {
            background-color: var(--primary-color);
            color: white;
            padding: 30px 0;
            margin-top: 50px;
        }
        
        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(0,0,0,0.05);
            background-color: var(--primary-color);
            color: white;
        }
        
        .modal-title {
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            padding: 10px 20px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            border-color: #2980b9;
        }
        
        .btn-outline-primary {
            color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--secondary-color);
            color: white;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .provider-details {
                margin-top: 20px;
            }
            
            .action-buttons {
                margin-top: 20px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="images/logo.png" alt="Connect Auto Service">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="services.php">
                            <i class="fas fa-car me-1"></i> Find Services
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my_bookings.php">
                            <i class="fas fa-calendar-check me-1"></i> My Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="customer_dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center">
                    <span class="user-greeting me-3 d-none d-lg-block">
                        <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-primary">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Location Selection -->
        <div class="location-picker">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4><i class="fas fa-map-marker-alt me-2"></i> Find Auto Services Near You</h4>
                    <form method="POST" class="row g-2">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search-location"></i>
                                </span>
                                <input type="text" class="form-control" name="location" 
                                       value="<?= htmlspecialchars($user_location) ?>" 
                                       placeholder="Enter your city, neighborhood, or ZIP code" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" name="set_location" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <button class="btn btn-outline-secondary" data-bs-toggle="tooltip" 
                            title="Use your current location" id="useCurrentLocation">
                        <i class="fas fa-location-arrow me-1"></i> Use My Location
                    </button>
                </div>
            </div>
            
            <?php if (!empty($user_location)): ?>
                <div class="mt-4">
                    <div class="map-container" id="locationMap"></div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <p class="mb-0">
                            <i class="fas fa-map-pin text-danger me-1"></i> 
                            <strong><?= htmlspecialchars($user_location) ?></strong>
                        </p>
                        <button class="btn btn-sm btn-outline-secondary" id="changeLocation">
                            <i class="fas fa-edit me-1"></i> Change Location
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Services and Providers Section -->
        <?php if (!empty($user_location)): ?>
            <div class="row">
                <!-- Available Services -->
                <div class="col-lg-4 mb-4">
                    <div class="card service-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list-alt me-2"></i> Available Services</h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <?php foreach ($services as $service): ?>
                                    <a href="#service-<?= $service['id'] ?>" 
                                       class="list-group-item list-group-item-action d-flex align-items-center">
                                        <i class="<?= htmlspecialchars($service['icon_class']) ?> me-3"></i>
                                        <div>
                                            <h6 class="mb-0"><?= htmlspecialchars($service['name']) ?></h6>
                                            <small class="text-muted"><?= htmlspecialchars($service['description']) ?></small>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Service Providers -->
                <div class="col-lg-8">
                    <?php if (!empty($contact_success)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <?= $contact_success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php elseif (!empty($contact_error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <?= $contact_error ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <h4 class="mb-4 d-flex align-items-center">
                        <i class="fas fa-user-cog me-2"></i> 
                        <span>Available Service Providers</span>
                        <span class="badge bg-primary ms-2"><?= count($providers) ?> found</span>
                    </h4>
                    
                    <?php if (empty($providers)): ?>
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-map-marked-alt fa-3x text-muted mb-3"></i>
                                <h5>No providers found in your area</h5>
                                <p class="text-muted">Try adjusting your location or search radius</p>
                                <button class="btn btn-primary mt-2" id="adjustSearch">
                                    <i class="fas fa-edit me-1"></i> Adjust Search
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($providers as $provider): ?>
                            <div class="card provider-card mb-4" id="provider-<?= $provider['id'] ?>">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 text-center">
                                            <img src="<?= htmlspecialchars($provider['photo']) ?: 'images/default-provider.jpg' ?>" 
                                                 class="provider-photo mb-3" alt="<?= htmlspecialchars($provider['business_name']) ?>">
                                            <h5><?= htmlspecialchars($provider['business_name']) ?></h5>
                                            <div class="rating mb-2">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?= $i <= $provider['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                                                <?php endfor; ?>
                                                <span class="ms-1">(<?= $provider['rating'] ?>)</span>
                                            </div>
                                           <!-- <?php if ($provider['years_in_business'] > 0): ?>
                                                <div class="text-muted small">
                                                    <i class="fas fa-business-time me-1"></i>
                                                    <?= $provider['years_in_business'] ?> years in business
                                                </div>
                                            <?php endif; ?>-->
                                        </div>
                                        <div class="col-md-6 provider-details">
                                            <div class="d-flex align-items-start mb-3">
                                                <div class="feature-icon">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">Location</h6>
                                                    <p class="mb-0"><?= htmlspecialchars($provider['location']) ?></p>
                                                </div>
                                            </div>
                                            
                                            <div class="d-flex align-items-start mb-3">
                                                <div class="feature-icon">
                                                    <i class="fas fa-clock"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">Working Hours</h6>
                                                    <p class="mb-0"><?= htmlspecialchars($provider['working_hours']) ?></p>
                                                </div>
                                            </div>
                                            
                                            <?php if (!empty($provider['about'])): ?>
                                                <div class="d-flex align-items-start mb-3">
                                                    <div class="feature-icon">
                                                        <i class="fas fa-info-circle"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">About</h6>
                                                        <p class="mb-0"><?= htmlspecialchars($provider['about']) ?></p>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="services-offered mt-3">
                                                <h6>Services Offered:</h6>
                                                <div class="d-flex flex-wrap">
                                                    <?php 
                                                        $provider_services = explode(',', $provider['services']);
                                                        foreach ($provider_services as $service_id):
                                                            foreach ($services as $service):
                                                                if ($service['id'] == $service_id):
                                                    ?>
                                                                    <span class="badge badge-service mb-1">
                                                                        <i class="<?= htmlspecialchars($service['icon_class']) ?> me-1"></i>
                                                                        <?= htmlspecialchars($service['name']) ?>
                                                                    </span>
                                                    <?php       endif;
                                                            endforeach;
                                                        endforeach; 
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 action-buttons">
                                            <button class="btn btn-primary w-100 mb-2 contact-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#contactModal<?= $provider['id'] ?>">
                                                <i class="fas fa-envelope me-1"></i> Contact
                                            </button>
                                            <a href="tel:<?= htmlspecialchars($provider['phone']) ?>" 
                                               class="btn btn-success w-100 mb-2">
                                                <i class="fas fa-phone-alt me-1"></i> Call Now
                                            </a>
                                            <button class="btn btn-outline-secondary w-100 view-details"
                                                    data-provider-id="<?= $provider['id'] ?>">
                                                <i class="fas fa-info-circle me-1"></i> Details
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Contact Modal -->
                            <div class="modal fade" id="contactModal<?= $provider['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">
                                                <i class="fas fa-envelope me-2"></i>
                                                Contact <?= htmlspecialchars($provider['business_name']) ?>
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="provider_id" value="<?= $provider['id'] ?>">
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Service Needed *</label>
                                                        <select name="service_id" class="form-select" required>
                                                            <option value="">Select a service</option>
                                                            <?php 
                                                            $provider_services = explode(',', $provider['services']);
                                                            foreach ($services as $service): 
                                                                if (in_array($service['id'], $provider_services)): 
                                                            ?>
                                                                <option value="<?= $service['id'] ?>">
                                                                    <?= htmlspecialchars($service['name']) ?>
                                                                </option>
                                                            <?php 
                                                                endif;
                                                            endforeach; 
                                                            ?>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Your Location *</label>
                                                        <input type="text" class="form-control" 
                                                               value="<?= htmlspecialchars($user_location) ?>" 
                                                               readonly>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Your Message *</label>
                                                    <textarea name="message" class="form-control" rows="5" 
                                                              placeholder="Please describe your vehicle issue, preferred date/time, and any other details..." 
                                                              required></textarea>
                                                </div>
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle me-2"></i> The provider will contact you 
                                                    within 24 hours to confirm your appointment.
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                    <i class="fas fa-times me-1"></i> Cancel
                                                </button>
                                                <button type="submit" name="contact_provider" class="btn btn-primary">
                                                    <i class="fas fa-paper-plane me-1"></i> Send Request
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card alert-location">
                <div class="card-body text-center py-5">
                    <i class="fas fa-map-marked-alt fa-3x text-primary mb-3"></i>
                    <h3>Find Auto Services Near You</h3>
                    <p class="lead text-muted">Enter your location to discover qualified service providers in your area</p>
                    <div class="d-flex justify-content-center mt-4">
                        <form method="POST" class="w-75">
                            <div class="input-group">
                                <input type="text" class="form-control form-control-lg" 
                                       name="location" placeholder="Enter your city or ZIP code" required>
                                <button type="submit" name="set_location" class="btn btn-primary btn-lg">
                                    <i class="fas fa-search me-1"></i> Search
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5>Connect Auto Service</h5>
                    <p>Connecting vehicle owners with trusted service professionals since 2025.</p>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="services.php" class="text-white">Find Services</a></li>
                        <li><a href="my_bookings.php" class="text-white">My Bookings</a></li>
                        <li><a href="customer_dashboard.php" class="text-white">Dashboard</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-phone me-2"></i> (0756019819</li>
                        <li><i class="fas fa-envelope me-2"></i> support@connectautoservice.com</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4 bg-light">
            <div class="text-center">
                <p class="mb-0">© <?= date('Y') ?> Connect Auto Service. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Initialize map if location is set
            <?php if (!empty($user_location)): ?>
                const map = L.map('locationMap').setView([0, 0], 13);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                
                // In a real application, you would geocode the location to get coordinates
                // This is just a placeholder for the demo
                const marker = L.marker([0, 0]).addTo(map)
                    .bindPopup("Your location: <?= htmlspecialchars($user_location) ?>")
                    .openPopup();
            <?php endif; ?>
            
            // Use current location button
            document.getElementById('useCurrentLocation')?.addEventListener('click', function() {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function(position) {
                        // In a real application, you would reverse geocode the coordinates
                        // and submit the location to your server
                        alert("Location access granted! In a real app, this would set your location.");
                    }, function(error) {
                        alert("Error getting location: " + error.message);
                    });
                } else {
                    alert("Geolocation is not supported by your browser.");
                }
            });
            
            // Change location button
            document.getElementById('changeLocation')?.addEventListener('click', function() {
                document.querySelector('input[name="location"]').focus();
            });
            
            // Adjust search button
            document.getElementById('adjustSearch')?.addEventListener('click', function() {
                document.querySelector('input[name="location"]').focus();
            });
            
            // View provider details
            document.querySelectorAll('.view-details').forEach(button => {
                button.addEventListener('click', function() {
                    const providerId = this.getAttribute('data-provider-id');
                    alert("In a real app, this would show detailed provider information for ID: " + providerId);
                });
            });
        });
    </script>
</body>
</html>