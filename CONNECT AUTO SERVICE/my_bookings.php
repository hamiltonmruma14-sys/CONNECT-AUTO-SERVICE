<?php
require_once 'config.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle cancel booking if requested
if (isset($_GET['cancel_id'])) {
    $booking_id = $_GET['cancel_id'];
    
    // Verify the booking belongs to the current user
    $verify_stmt = $conn->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $verify_stmt->bind_param("ii", $booking_id, $user_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();
    
    if ($verify_result->num_rows === 1) {
        // Update booking status to cancelled
        $update_stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
        $update_stmt->bind_param("i", $booking_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success_message'] = "Booking #$booking_id has been cancelled successfully.";
        } else {
            $_SESSION['error_message'] = "Failed to cancel booking. Please try again.";
        }
    } else {
        $_SESSION['error_message'] = "Invalid booking or you don't have permission to cancel this booking.";
    }
    
    // Redirect back to avoid form resubmission
    header("Location: my_bookings.php");
    exit();
}

// Get all bookings for the current user
$query = "SELECT b.*, s.name as service_name, s.price as service_price,
                 (SELECT sp.business_name FROM service_providers sp 
                  JOIN contact_requests cr ON cr.provider_id = sp.id 
                  WHERE cr.booking_id = b.id LIMIT 1) as provider_name,
                 (SELECT sp.phone FROM service_providers sp 
                  JOIN contact_requests cr ON cr.provider_id = sp.id 
                  WHERE cr.booking_id = b.id LIMIT 1) as provider_phone,
                 (SELECT sp.location FROM service_providers sp 
                  JOIN contact_requests cr ON cr.provider_id = sp.id 
                  WHERE cr.booking_id = b.id LIMIT 1) as provider_location
          FROM bookings b
          JOIN services s ON b.service_id = s.id
          WHERE b.user_id = ?
          ORDER BY b.booking_date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Connect Auto Service</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .booking-card {
            transition: all 0.3s ease;
            margin-bottom: 20px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .booking-card:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .confirmed {
            background-color: #d4edda;
            color: #155724;
        }
        .completed {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .payment-status {
            font-weight: bold;
        }
        .paid {
            color: #28a745;
        }
        .unpaid {
            color: #dc3545;
        }
        .partial {
            color: #ffc107;
        }
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1100;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <h2 class="mb-4"><i class="fas fa-calendar-check me-2"></i>My Bookings</h2>
                
                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= $_SESSION['success_message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= $_SESSION['error_message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>
                
                <?php if ($result->num_rows > 0): ?>
                    <div class="row">
                        <?php while ($booking = $result->fetch_assoc()): ?>
                            <div class="col-md-6">
                                <div class="card booking-card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><?= htmlspecialchars($booking['service_name']) ?></h5>
                                        <span class="status-badge <?= $booking['status'] ?>">
                                            <?= ucfirst($booking['status']) ?>
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <?php if (!empty($booking['provider_name'])): ?>
                                                    <p><strong><i class="fas fa-store me-2"></i>Provider:</strong><br>
                                                    <?= htmlspecialchars($booking['provider_name']) ?></p>
                                                <?php endif; ?>
                                                <?php if (!empty($booking['provider_location'])): ?>
                                                    <p><strong><i class="fas fa-map-marker-alt me-2"></i>Location:</strong><br>
                                                    <?= htmlspecialchars($booking['provider_location']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-6">
                                                <?php if (!empty($booking['provider_phone'])): ?>
                                                    <p><strong><i class="fas fa-phone me-2"></i>Contact:</strong><br>
                                                    <a href="tel:<?= htmlspecialchars($booking['provider_phone']) ?>">
                                                        <?= htmlspecialchars($booking['provider_phone']) ?>
                                                    </a></p>
                                                <?php endif; ?>
                                                <p><strong><i class="fas fa-money-bill-wave me-2"></i>Amount:</strong><br>
                                                TZS <?= number_format($booking['total_amount'] ?? $booking['service_price'], 2) ?></p>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong><i class="fas fa-calendar-day me-2"></i>Booking Date:</strong><br>
                                                <?= date('F j, Y g:i A', strtotime($booking['booking_date'])) ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong><i class="fas fa-wallet me-2"></i>Payment Status:</strong><br>
                                                <span class="payment-status <?= $booking['payment_status'] ?>">
                                                    <?= ucfirst($booking['payment_status']) ?>
                                                </span></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <div class="d-flex justify-content-between">
                                            <a href="service_details.php?id=<?= $booking['service_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-info-circle me-1"></i> Service Details
                                            </a>
                                            <?php if ($booking['status'] == 'pending' || $booking['status'] == 'confirmed'): ?>
                                                <a href="my_bookings.php?cancel_id=<?= $booking['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to cancel this booking? This action cannot be undone.');">
                                                    <i class="fas fa-times me-1"></i> Cancel
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($booking['payment_status'] == 'unpaid' && $booking['status'] != 'cancelled'): ?>
                                                <a href="customer_payment.php?booking_id=<?= $booking['id'] ?>" class="btn btn-sm btn-success">
                                                    <i class="fas fa-credit-card me-1"></i> Pay Now
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i> You haven't made any bookings yet. 
                        <a href="services.php" class="alert-link">Browse our services</a> to get started.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Bootstrap tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>