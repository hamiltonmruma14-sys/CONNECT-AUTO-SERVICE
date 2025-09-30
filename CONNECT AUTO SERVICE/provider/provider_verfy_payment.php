<?php
// provider_verify_payment.php
require_once 'config.php';
session_start();

// Check if provider is logged in
if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

// Handle payment verification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_payment'])) {
    $request_id = $_POST['request_id'];
    $provider_id = $_SESSION['provider_id'];
    
    // Verify the payment
    $stmt = $conn->prepare("UPDATE contact_requests 
                           SET payment_status = 'paid', status = 'completed' 
                           WHERE id = ? AND provider_id = ?");
    $stmt->bind_param("ii", $request_id, $provider_id);
    
    if ($stmt->execute()) {
        // Record the payment
        $conn->query("INSERT INTO payments (contact_request_id, booking_id, user_id, provider_id, service_id, amount, payment_method, status, payment_date)
                     SELECT cr.id, b.id, cr.user_id, cr.provider_id, cr.service_id, b.total_amount, 'mobile_money', 'completed', NOW()
                     FROM contact_requests cr
                     JOIN bookings b ON cr.booking_id = b.id
                     WHERE cr.id = $request_id");
        
        $success = "Payment verified successfully!";
    } else {
        $error = "Failed to verify payment";
    }
}

// Fetch quoted but unpaid requests
$provider_id = $_SESSION['provider_id'];
$requests = $conn->query("SELECT cr.*, u.username, s.name as service_name, b.total_amount
                         FROM contact_requests cr
                         JOIN users u ON cr.user_id = u.id
                         JOIN services s ON cr.service_id = s.id
                         JOIN bookings b ON cr.booking_id = b.id
                         WHERE cr.provider_id = $provider_id 
                         AND cr.payment_status = 'quoted'");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify Customer Payments</title>
    <style>
        .request-card { border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 5px; }
        .paid { background-color: #e6ffe6; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
    <h1>Pending Payments Verification</h1>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($requests->num_rows > 0): ?>
        <?php while ($request = $requests->fetch_assoc()): ?>
            <div class="request-card <?php echo $request['payment_status'] == 'paid' ? 'paid' : ''; ?>">
                <h3>Request #<?php echo $request['id']; ?></h3>
                <p><strong>Service:</strong> <?php echo $request['service_name']; ?></p>
                <p><strong>Customer:</strong> <?php echo $request['username']; ?></p>
                <p><strong>Quoted Amount:</strong> TZS <?php echo number_format($request['total_amount'], 2); ?></p>
                
                <?php if ($request['payment_status'] == 'quoted'): ?>
                    <form method="post">
                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                        <button type="submit" name="verify_payment">Confirm Payment Received</button>
                    </form>
                <?php else: ?>
                    <p><em>Payment already verified</em></p>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No pending payments to verify.</p>
    <?php endif; ?>
</body>
</html>