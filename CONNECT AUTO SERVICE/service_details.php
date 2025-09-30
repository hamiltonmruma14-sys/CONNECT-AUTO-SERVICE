<?php
require_once 'config.php';
session_start();

// Check if service ID is provided
if (!isset($_GET['id'])) {
    header('Location: services.php');
    exit();
}

$service_id = $_GET['id'];

// Get service details
$service_query = "SELECT s.*, GROUP_CONCAT(sp.business_name) as providers 
                  FROM services s
                  LEFT JOIN service_providers sp ON FIND_IN_SET(s.id, sp.services)
                  WHERE s.id = ?";
$stmt = $conn->prepare($service_query);
$stmt->bind_param("i", $service_id);
$stmt->execute();
$service_result = $stmt->get_result();

if ($service_result->num_rows === 0) {
    header('Location: services.php');
    exit();
}

$service = $service_result->fetch_assoc();

// Get available providers for this service
$providers_query = "SELECT sp.* 
                    FROM service_providers sp
                    WHERE FIND_IN_SET(?, sp.services)";
$providers_stmt = $conn->prepare($providers_query);
$providers_stmt->bind_param("i", $service_id);
$providers_stmt->execute();
$providers_result = $providers_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($service['name']) ?> - Connect Auto Service</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .service-header {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .provider-card {
            transition: all 0.3s ease;
            margin-bottom: 20px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .provider-card:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        }
        .rating {
            color: #ffc107;
        }
        .service-icon {
            font-size: 3rem;
            color: #0d6efd;
            margin-bottom: 1rem;
        }
        .booking-form {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 2rem;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container py-5">
        <!-- Service Header -->
        <div class="service-header text-center">
            <div class="service-icon">
                <i class="<?= htmlspecialchars($service['icon_class'] ?? 'fas fa-car') ?>"></i>
            </div>
            <h1><?= htmlspecialchars($service['name']) ?></h1>
            <p class="lead">TZS <?= number_format($service['price'], 2) ?></p>
        </div>

        <div class="row">
            <!-- Service Details -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle me-2"></i>Service Details</h3>
                    </div>
                    <div class="card-body">
                        <p><?= nl2br(htmlspecialchars($service['description'])) ?></p>
                        
                        <?php if (!empty($service['providers'])): ?>
                            <div class="mt-4">
                                <h5><i class="fas fa-store me-2"></i>Available at:</h5>
                                <p><?= str_replace(',', ', ', htmlspecialchars($service['providers'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Available Providers -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-users me-2"></i>Available Service Providers</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($providers_result->num_rows > 0): ?>
                            <div class="row">
                                <?php while ($provider = $providers_result->fetch_assoc()): ?>
                                    <div class="col-md-6">
                                        <div class="card provider-card mb-3">
                                            <div class="card-body">
                                                <h5 class="card-title"><?= htmlspecialchars($provider['business_name']) ?></h5>
                                                <p class="card-text">
                                                    <i class="fas fa-map-marker-alt me-2"></i>
                                                    <?= htmlspecialchars($provider['location']) ?>
                                                </p>
                                                <p class="card-text">
                                                    <i class="fas fa-phone me-2"></i>
                                                    <a href="tel:<?= htmlspecialchars($provider['phone']) ?>">
                                                        <?= htmlspecialchars($provider['phone']) ?>
                                                    </a>
                                                </p>
                                                <p class="card-text">
                                                    <i class="fas fa-star rating me-2"></i>
                                                    <?= str_repeat('<i class="fas fa-star rating"></i>', $provider['rating']) ?>
                                                    <?= str_repeat('<i class="far fa-star rating"></i>', 5 - $provider['rating']) ?>
                                                </p>
                                                <p class="card-text">
                                                    <i class="fas fa-clock me-2"></i>
                                                    <?= htmlspecialchars($provider['working_hours'] ?? 'Not specified') ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                No providers currently available for this service.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Booking Form -->
            <div class="col-md-4">
                <div class="booking-form sticky-top" style="top: 20px;">
                    <h3 class="mb-4"><i class="fas fa-calendar-plus me-2"></i>Book This Service</h3>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($providers_result->num_rows > 0): ?>
                            <form action="process_booking.php" method="post">
                                <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                <input type="hidden" name="service_name" value="<?= htmlspecialchars($service['name']) ?>">
                                <input type="hidden" name="service_price" value="<?= $service['price'] ?>">
                                
                                <div class="mb-3">
                                    <label for="provider_id" class="form-label">Select Provider</label>
                                    <select class="form-select" id="provider_id" name="provider_id" required>
                                        <option value="">-- Select a provider --</option>
                                        <?php 
                                        // Reset pointer for providers result
                                        $providers_result->data_seek(0);
                                        while ($provider = $providers_result->fetch_assoc()): ?>
                                            <option value="<?= $provider['id'] ?>">
                                                <?= htmlspecialchars($provider['business_name']) ?> - <?= htmlspecialchars($provider['location']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="booking_date" class="form-label">Date & Time</label>
                                    <input type="datetime-local" class="form-control" id="booking_date" name="booking_date" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Special Instructions</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-calendar-check me-2"></i>Book Now
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                This service is currently unavailable for booking.
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Please <a href="login.php" class="alert-link">login</a> to book this service.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum datetime to current time
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            // Format to YYYY-MM-DDTHH:MM (datetime-local input format)
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            const minDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
            document.getElementById('booking_date').min = minDateTime;
        });
    </script>
</body>
</html>