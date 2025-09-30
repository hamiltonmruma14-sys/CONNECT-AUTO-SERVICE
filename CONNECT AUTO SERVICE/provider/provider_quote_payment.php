<?php
// provider_quote_payment.php
require_once 'config.php';
session_start();

// Check if provider is logged in
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quote_amount'])) {
    $request_id = (int)$_POST['request_id'];
    $amount = (float)$_POST['amount'];
    $message = $conn->real_escape_string($_POST['message']);

    // Validate amount
    if (!is_numeric($amount) || $amount <= 0) {
        $_SESSION['error'] = "Please enter a valid amount";
    } else {
        // Start transaction for atomic operations
        $conn->begin_transaction();
        
        try {
            // Update the contact request with quoted amount
            $stmt = $conn->prepare("UPDATE contact_requests 
                                  SET quoted_amount = ?, 
                                      payment_status = 'quoted', 
                                      status = 'responded',
                                      message = ?
                                  WHERE id = ? AND provider_id = ?");
            $stmt->bind_param("dsii", $amount, $message, $request_id, $provider_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to update payment amount: " . $conn->error);
            }
            
            // Create a booking record
            $stmt = $conn->prepare("INSERT INTO bookings (user_id, service_id, booking_date, status, total_amount, payment_status) 
                                   SELECT user_id, service_id, NOW(), 'confirmed', ?, 'unpaid'
                                   FROM contact_requests WHERE id = ?");
            $stmt->bind_param("di", $amount, $request_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to create booking: " . $conn->error);
            }
            
            $booking_id = $conn->insert_id;
            
            // Link booking to contact request
            $stmt = $conn->prepare("UPDATE contact_requests SET booking_id = ? WHERE id = ?");
            $stmt->bind_param("ii", $booking_id, $request_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to link booking to request: " . $conn->error);
            }
            
            $conn->commit();
            $_SESSION['success'] = "Quote submitted successfully!";
            header("Location: provider_quote_payment.php");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = $e->getMessage();
            header("Location: provider_quote_payment.php");
            exit();
        }
    }
}

// Fetch pending requests for this provider
$stmt = $conn->prepare("SELECT cr.*, u.username, u.email, s.name as service_name 
                       FROM contact_requests cr
                       JOIN users u ON cr.user_id = u.id
                       JOIN services s ON cr.service_id = s.id
                       WHERE cr.provider_id = ? 
                       AND cr.payment_status = 'unquoted'
                       AND cr.status = 'pending'
                       ORDER BY cr.created_at DESC");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quote Payments - Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .request-card {
            border-left: 4px solid #0d6efd;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .request-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .quote-form {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
        }
        .service-icon {
            font-size: 2rem;
            color: #0d6efd;
            margin-bottom: 10px;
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
                    <h1 class="h2">Quote Payments</h1>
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
                            <div class="col-md-6 mb-4">
                                <div class="card request-card">
                                    <div class="card-body">
                                        <div class="text-center mb-3">
                                            <i class="fas fa-tools service-icon"></i>
                                            <h4><?php echo htmlspecialchars($request['service_name']); ?></h4>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <h5>Request Details</h5>
                                            <p><strong>Customer:</strong> <?php echo htmlspecialchars($request['username']); ?></p>
                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($request['email']); ?></p>
                                            <p><strong>Message:</strong></p>
                                            <div class="alert alert-light">
                                                <?php echo htmlspecialchars($request['message']); ?>
                                            </div>
                                            <p class="text-muted">
                                                <small>Received: <?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></small>
                                            </p>
                                        </div>
                                        
                                        <div class="quote-form">
                                            <form method="POST">
                                                <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                                <div class="mb-3">
                                                    <label for="amount" class="form-label">Service Charge (TZS)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">TZS</span>
                                                        <input type="number" class="form-control" id="amount" name="amount" 
                                                               min="1000" step="1000" required>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="message" class="form-label">Response Message</label>
                                                    <textarea class="form-control" id="message" name="message" rows="3" required></textarea>
                                                </div>
                                                <button type="submit" name="quote_amount" class="btn btn-primary w-100">
                                                    <i class="fas fa-paper-plane me-2"></i>Submit Quote
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i> No pending requests requiring quotes.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add input validation if needed
        document.querySelectorAll('input[name="amount"]').forEach(input => {
            input.addEventListener('change', function() {
                if (this.value < 1000) {
                    this.value = 1000;
                }
            });
        });
    </script>
</body>
</html>