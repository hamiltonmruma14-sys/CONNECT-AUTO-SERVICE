<?php
// provider_verify_payment.php
require_once 'config.php';
session_start();

// Check if provider is logged in
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

// Handle payment verification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_payment'])) {
    $request_id = $_POST['request_id'];
    
    // Verify the payment using prepared statement
    $stmt = $conn->prepare("UPDATE contact_requests 
                           SET payment_status = 'paid', 
                               status = 'completed' 
                           WHERE id = ? AND provider_id = ?");
    $stmt->bind_param("ii", $request_id, $provider_id);
    
    if ($stmt->execute()) {
        // First check if booking exists
        $check_booking = $conn->prepare("SELECT b.id FROM contact_requests cr 
                                        JOIN bookings b ON cr.booking_id = b.id 
                                        WHERE cr.id = ?");
        $check_booking->bind_param("i", $request_id);
        $check_booking->execute();
        $booking_result = $check_booking->get_result();
        
        if ($booking_result->num_rows > 0) {
            // Record the payment with valid booking_id
            $payment_stmt = $conn->prepare("INSERT INTO payments (booking_id, contact_request_id, user_id, provider_id, service_id, 
                                          amount, payment_method, status, payment_date)
                                          SELECT b.id, cr.id, cr.user_id, cr.provider_id, cr.service_id, 
                                                 b.total_amount, 'mobile_money', 'completed', NOW()
                                          FROM contact_requests cr
                                          JOIN bookings b ON cr.booking_id = b.id
                                          WHERE cr.id = ?");
            $payment_stmt->bind_param("i", $request_id);
            
            if ($payment_stmt->execute()) {
                $_SESSION['success'] = "Payment verified and recorded successfully!";
            } else {
                $_SESSION['error'] = "Payment verified but failed to record payment details: " . $conn->error;
            }
        } else {
            $_SESSION['error'] = "Payment verified but no valid booking found to record payment details";
        }
    } else {
        $_SESSION['error'] = "Failed to verify payment: " . $conn->error;
    }
    
    header("Location: provider_verify_payment.php");
    exit();
}

// Fetch quoted but unpaid requests with proper JOINs
$requests_query = "SELECT cr.*, u.username, u.email, s.name as service_name, 
                  b.total_amount, b.booking_date, b.status as booking_status
                  FROM contact_requests cr
                  JOIN users u ON cr.user_id = u.id
                  JOIN services s ON cr.service_id = s.id
                  JOIN bookings b ON cr.booking_id = b.id
                  WHERE cr.provider_id = ? 
                  AND cr.payment_status = 'quoted'
                  ORDER BY cr.created_at DESC";
$stmt = $conn->prepare($requests_query);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Payments - Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .payment-card {
            border-left: 4px solid #0d6efd;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .payment-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .badge-paid {
            background-color: #198754;
        }
        .badge-quoted {
            background-color: #ffc107;
            color: #000;
        }
    </style>
</head>
<body>
    <?php include 'provider_header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'provider_sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Verify Payments</h1>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <?php if ($requests->num_rows > 0): ?>
                        <?php while ($request = $requests->fetch_assoc()): ?>
                            <div class="col-md-6">
                                <div class="card payment-card mb-4">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <h5 class="card-title"><?php echo htmlspecialchars($request['service_name']); ?></h5>
                                            <span class="badge badge-quoted">Awaiting Payment</span>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <strong>Customer:</strong> <?php echo htmlspecialchars($request['username']); ?>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <strong>Email:</strong> <?php echo htmlspecialchars($request['email']); ?>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <strong>Booking Date:</strong> 
                                            <?php echo date('M j, Y g:i A', strtotime($request['booking_date'])); ?>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <strong>Amount:</strong> 
                                            <span class="fw-bold">TZS <?php echo number_format($request['total_amount'], 2); ?></span>
                                        </div>
                                        
                                        <form method="POST">
                                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                            <button type="submit" name="verify_payment" class="btn btn-success w-100">
                                                <i class="fas fa-check-circle me-2"></i>Confirm Payment Received
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i> No pending payments to verify.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add any necessary JavaScript here
    </script>
</body>
</html>