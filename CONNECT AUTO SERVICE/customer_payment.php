<?php
session_start();
require_once 'config.php';

// Check if user is logged in as customer
/*if (!isset($_SESSION['user_id']) {
    header("Location: login.php");
    exit();
}*/

// Validate booking ID
$booking_id = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
if (!$booking_id) {
    die("Invalid booking ID");
}

// Get booking details with service and provider info
$stmt = $conn->prepare("SELECT 
    b.*, 
    s.name as service_name, 
    s.price as service_price,
    sp.business_name,
    sp.id as provider_id
FROM bookings b
JOIN services s ON b.service_id = s.id
JOIN contact_requests cr ON b.id = cr.booking_id
JOIN service_providers sp ON cr.provider_id = sp.id
WHERE b.id = ? AND b.user_id = ?");
if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
if (!$stmt->execute()) {
    die("Error executing query: " . $stmt->error);
}

$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    die("Booking not found or unauthorized access");
}

// Check if booking already paid
if ($booking['payment_status'] == 'paid') {
    die("This booking has already been paid");
}

// Get quoted amount if exists
$quoted_amount = null;
$stmt = $conn->prepare("SELECT quoted_amount FROM contact_requests 
                       WHERE booking_id = ? AND user_id = ? 
                       ORDER BY id DESC LIMIT 1");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $quoted_amount = $result->fetch_assoc()['quoted_amount'];
}

// Determine amount to pay
$amount_to_pay = ($quoted_amount !== null) ? $quoted_amount : $booking['service_price'];

// Process payment
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate inputs
    $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    
    // Verify amount matches
    if (abs($amount - $amount_to_pay) > 0.01) {
        $error = "Payment amount doesn't match the required amount";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Generate transaction ID
            $transaction_id = 'PAY-' . uniqid();
            
            // Insert payment record
            $stmt = $conn->prepare("INSERT INTO payments (
                booking_id, 
                user_id, 
                provider_id, 
                service_id, 
                amount, 
                payment_method, 
                transaction_id, 
                status, 
                payment_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', NOW())");
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param(
                "iiiidss", 
                $booking_id, 
                $_SESSION['user_id'], 
                $booking['provider_id'], 
                $booking['service_id'], 
                $amount, 
                $payment_method, 
                $transaction_id
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            // Get the payment ID immediately after insertion
            $payment_id = $stmt->insert_id;
            
            // Update booking payment status
            $update_booking = $conn->query("UPDATE bookings SET payment_status = 'paid' WHERE id = $booking_id");
            if (!$update_booking) {
                throw new Exception("Booking update failed: " . $conn->error);
            }
            
            // Update contact request if exists
            if ($quoted_amount !== null) {
                $update_contact = $conn->query("UPDATE contact_requests SET payment_status = 'paid' WHERE booking_id = $booking_id");
                if (!$update_contact) {
                    throw new Exception("Contact request update failed: " . $conn->error);
                }
            }
            
            // Generate receipt
            $receipt_number = 'RCPT-' . strtoupper(uniqid());
            
            $stmt = $conn->prepare("INSERT INTO payment_receipts (
                payment_id, 
                receipt_number
            ) VALUES (?, ?)");
            
            if (!$stmt) {
                throw new Exception("Receipt prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param("is", $payment_id, $receipt_number);
            
            if (!$stmt->execute()) {
                throw new Exception("Receipt creation failed: " . $stmt->error);
            }
            
            // Commit transaction if all queries succeeded
            $conn->commit();
            
            // Store success message in session
            $_SESSION['payment_success'] = true;
            $_SESSION['receipt_number'] = $receipt_number;
            
            // Redirect to success page
            header("Location: payment_success.php?receipt=" . urlencode($receipt_number));
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Payment failed: " . $e->getMessage();
            error_log("Payment Error: " . $e->getMessage()); // Log the error
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Payment - Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .payment-card {
            transition: all 0.3s;
            cursor: pointer;
        }
        .payment-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .payment-card.active {
            border-color: #0d6efd;
            background-color: #f8f9fa;
        }
        .payment-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0"><i class="fas fa-receipt me-2"></i> Payment Details</h3>
                    </div>
                    
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        
                        <div class="mb-4">
                            <h4 class="mb-3">Service Information</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <p><strong><i class="fas fa-store me-2"></i> Provider:</strong> <?= htmlspecialchars($booking['business_name']) ?></p>
                                    <p><strong><i class="fas fa-calendar-alt me-2"></i> Booking Date:</strong> <?= date('M j, Y H:i', strtotime($booking['booking_date'])) ?></p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p><strong><i class="fas fa-tools me-2"></i> Service:</strong> <?= htmlspecialchars($booking['service_name']) ?></p>
                                    <p class="fs-5">
                                        <strong><i class="fas fa-money-bill-wave me-2"></i> Amount Due:</strong> 
                                        <span class="text-primary">TZS <?= number_format($amount_to_pay, 2) ?></span>
                                        <?php if ($quoted_amount !== null): ?>
                                            <span class="badge bg-success ms-2">Quoted Price</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <form method="POST" id="paymentForm">
                            <h4 class="mb-3">Select Payment Method</h4>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="card payment-card h-100" onclick="selectPaymentMethod('mobile_money')">
                                        <div class="card-body text-center">
                                            <i class="payment-icon fas fa-mobile-alt"></i>
                                            <h5>Mobile Money</h5>
                                            <p class="text-muted small">M-Pesa, Tigo Pesa, Airtel Money</p>
                                            <input type="radio" class="d-none" name="payment_method" value="mobile_money" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="card payment-card h-100" onclick="selectPaymentMethod('credit_card')">
                                        <div class="card-body text-center">
                                            <i class="payment-icon fab fa-cc-visa"></i>
                                            <h5>Credit Card</h5>
                                            <p class="text-muted small">Visa, Mastercard</p>
                                            <input type="radio" class="d-none" name="payment_method" value="credit_card">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="card payment-card h-100" onclick="selectPaymentMethod('bank_transfer')">
                                        <div class="card-body text-center">
                                            <i class="payment-icon fas fa-university"></i>
                                            <h5>Bank Transfer</h5>
                                            <p class="text-muted small">Direct bank payment</p>
                                            <input type="radio" class="d-none" name="payment_method" value="bank_transfer">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="card payment-card h-100" onclick="selectPaymentMethod('cash')">
                                        <div class="card-body text-center">
                                            <i class="payment-icon fas fa-money-bill-wave"></i>
                                            <h5>Cash Payment</h5>
                                            <p class="text-muted small">Pay at service center</p>
                                            <input type="radio" class="d-none" name="payment_method" value="cash">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <input type="hidden" name="amount" value="<?= $amount_to_pay ?>">
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg py-3">
                                    <i class="fas fa-lock me-2"></i> Confirm Payment of TZS <?= number_format($amount_to_pay, 2) ?>
                                </button>
                                <a href="booking_details.php?id=<?= $booking_id ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i> Back to Booking
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="mt-4 p-3 bg-light rounded">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-shield-alt fa-2x text-primary me-3"></i>
                        <div>
                            <h6 class="mb-1">Secure Payment</h6>
                            <p class="small text-muted mb-0">All payments are processed securely. We never store your payment details.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPaymentMethod(method) {
            // Remove active class from all cards
            document.querySelectorAll('.payment-card').forEach(card => {
                card.classList.remove('active');
                card.querySelector('input[type="radio"]').checked = false;
            });
            
            // Add active class to selected card
            const selectedCard = document.querySelector(`.payment-card input[value="${method}"]`).parentElement.parentElement;
            selectedCard.classList.add('active');
            selectedCard.querySelector('input[type="radio"]').checked = true;
            
            // Here you could show additional fields based on payment method
            // For example, show mobile number field for mobile money
        }
        
        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            if (!document.querySelector('input[name="payment_method"]:checked')) {
                e.preventDefault();
                alert('Please select a payment method');
                return false;
            }
            return true;
        });
    </script>
</body>
</html>