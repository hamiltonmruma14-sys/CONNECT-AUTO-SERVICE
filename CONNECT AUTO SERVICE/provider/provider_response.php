<?php
session_start();
require_once 'config.php';

// Check if provider is logged in
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

// Get request ID from URL
$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch request details
$request_query = "SELECT cr.*, u.username as customer_name, u.email as customer_email, 
                 s.name as service_name, sp.business_name as provider_name
          FROM contact_requests cr
          JOIN users u ON cr.user_id = u.id
          JOIN services s ON cr.service_id = s.id
          JOIN service_providers sp ON cr.provider_id = sp.id
          WHERE cr.id = ? AND cr.provider_id = ?";
$stmt = $conn->prepare($request_query);
$stmt->bind_param("ii", $request_id, $provider_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    $_SESSION['error'] = "Request not found or you don't have permission to respond to it";
    header("Location: provider_dashboard.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response_message = trim($_POST['response_message']);
    $suggested_date = isset($_POST['suggested_date']) ? trim($_POST['suggested_date']) : null;
    
    // Validate inputs
    $errors = [];
    
    if (empty($response_message)) {
        $errors['response_message'] = "Response message is required";
    }
    
    if (empty($errors)) {
        // Update request with response
        $update_query = "UPDATE contact_requests 
                        SET response_message = ?, 
                            status = 'responded', 
                            updated_at = NOW() 
                        WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("si", $response_message, $request_id);
        
        if ($stmt->execute()) {
            // If suggested date is provided, create a booking
            if ($suggested_date) {
                $booking_query = "INSERT INTO bookings 
                                (user_id, service_id, provider_id, booking_date, status) 
                                VALUES (?, ?, ?, ?, 'pending')";
                $stmt = $conn->prepare($booking_query);
                $stmt->bind_param("iiss", 
                    $request['user_id'], 
                    $request['service_id'], 
                    $provider_id, 
                    $suggested_date
                );
                $stmt->execute();
            }
            
            // Send email notification to customer (pseudo-code)
            // $to = $request['customer_email'];
            // $subject = "Response to your service request";
            // $message = "Dear {$request['customer_name']},\n\n" .
            //            "Here is the response to your request:\n\n" .
            //            $response_message . "\n\n" .
            //            "Best regards,\n" .
            //            $request['provider_name'];
            // mail($to, $subject, $message);
            
            $_SESSION['success'] = "Response sent successfully!";
            header("Location: provider_dashboard.php");
            exit();
        } else {
            $errors['database'] = "Failed to save response. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Respond to Customer Request</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .response-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-top: 30px;
        }
        .request-details {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .form-label {
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="response-container">
            <h2 class="mb-4"><i class="fas fa-reply"></i> Respond to Customer Request</h2>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($errors['database'])): ?>
                <div class="alert alert-danger"><?php echo $errors['database']; ?></div>
            <?php endif; ?>
            
            <div class="request-details">
                <h4>Request Details</h4>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Customer:</strong> <?php echo htmlspecialchars($request['customer_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($request['customer_email']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Service:</strong> <?php echo htmlspecialchars($request['service_name']); ?></p>
                        <p><strong>Status:</strong> <span class="badge bg-warning"><?php echo ucfirst($request['status']); ?></span></p>
                    </div>
                </div>
                <div class="mb-3">
                    <p><strong>Original Message:</strong></p>
                    <div class="alert alert-light"><?php echo nl2br(htmlspecialchars($request['message'])); ?></div>
                </div>
            </div>
            
            <form method="POST">
                <div class="mb-3">
                    <label for="response_message" class="form-label">Your Response*</label>
                    <textarea class="form-control <?php echo isset($errors['response_message']) ? 'is-invalid' : ''; ?>" 
                              id="response_message" name="response_message" rows="6" required><?php echo htmlspecialchars($_POST['response_message'] ?? ''); ?></textarea>
                    <?php if (isset($errors['response_message'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['response_message']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-4">
                    <label for="suggested_date" class="form-label">Suggested Booking Date & Time (Optional)</label>
                    <input type="datetime-local" class="form-control" id="suggested_date" name="suggested_date">
                    <small class="text-muted">If you want to suggest a specific date/time for the service</small>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="provider_dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Send Response
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum datetime for suggested date (today)
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const timezoneOffset = now.getTimezoneOffset() * 60000;
            const localISOTime = (new Date(now - timezoneOffset)).toISOString().slice(0, 16);
            document.getElementById('suggested_date').min = localISOTime;
        });
    </script>
</body>
</html>