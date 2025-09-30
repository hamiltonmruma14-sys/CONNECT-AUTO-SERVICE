<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_id'])) {
    $request_id = $_POST['request_id'];
    $response_message = $_POST['responseMessage'] ?? '';
    $suggested_date = $_POST['suggested_date'] ?? null;
    $quoted_amount = isset($_POST['quoted_amount']) ? floatval($_POST['quoted_amount']) : null;
    $payment_required = isset($_POST['payment_required']) ? (bool)$_POST['payment_required'] : false;
    
    // Validate required fields
    $errors = [];
    if (empty($response_message)) {
        $errors[] = 'Response message is required';
    }
    
    if ($payment_required && (empty($quoted_amount) || $quoted_amount <= 0)) {
        $errors[] = 'Valid payment amount is required when payment is needed';
    }
    
    if (!empty($errors)) {
        echo json_encode(['success' => false, 'messages' => $errors]);
        exit;
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // First get request details including customer email
        $request_query = "SELECT cr.*, u.email as customer_email, u.username as customer_name, 
                         s.name as service_name, sp.business_name as provider_name
                         FROM contact_requests cr
                         JOIN users u ON cr.user_id = u.id
                         JOIN services s ON cr.service_id = s.id
                         JOIN service_providers sp ON cr.provider_id = sp.id
                         WHERE cr.id = ?";
        $stmt = $conn->prepare($request_query);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        
        if (!$request) {
            throw new Exception('Request not found');
        }
        
        // Update request with response message and payment details
        $update_query = "UPDATE contact_requests 
                        SET response_message = ?, 
                            status = 'responded', 
                            quoted_amount = ?,
                            payment_status = ?,
                            updated_at = NOW() 
                        WHERE id = ?";
        $payment_status = $payment_required ? 'quoted' : $request['payment_status'];
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("sdsi", $response_message, $quoted_amount, $payment_status, $request_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Failed to update request');
        }
        
        // If suggested date is provided, create or update booking
        if ($suggested_date) {
            // Check if booking already exists
            $booking_check = $conn->query("SELECT id FROM bookings 
                                         WHERE user_id = {$request['user_id']} 
                                         AND service_id = {$request['service_id']} 
                                         ORDER BY created_at DESC LIMIT 1");
            
            if ($booking_check->num_rows > 0) {
                // Update existing booking
                $booking = $booking_check->fetch_assoc();
                $booking_query = "UPDATE bookings 
                                SET booking_date = ?, 
                                    status = 'confirmed',
                                    total_amount = ?,
                                    payment_status = ?,
                                    updated_at = NOW()
                                WHERE id = ?";
                $stmt = $conn->prepare($booking_query);
                $new_payment_status = $payment_required ? 'unpaid' : $request['payment_status'];
                $stmt->bind_param("sdsi", $suggested_date, $quoted_amount, $new_payment_status, $booking['id']);
            } else {
                // Create new booking
                $booking_query = "INSERT INTO bookings 
                                 (user_id, service_id, booking_date, status, total_amount, payment_status) 
                                 VALUES (?, ?, ?, 'confirmed', ?, ?)";
                $stmt = $conn->prepare($booking_query);
                $new_payment_status = $payment_required ? 'unpaid' : 'paid';
                $stmt->bind_param("iisds", $request['user_id'], $request['service_id'], $suggested_date, $quoted_amount, $new_payment_status);
            }
            
            if (!$stmt->execute()) {
                throw new Exception('Failed to process booking');
            }
            
            $booking_id = $booking['id'] ?? $conn->insert_id;
            
            // Link booking to contact request
            $conn->query("UPDATE contact_requests SET booking_id = $booking_id WHERE id = $request_id");
        }
        
        // Send email notification to customer
        $to = $request['customer_email'];
        $subject = "Response to Your Service Request from {$request['provider_name']}";
        
        $message = "<html><body>";
        $message .= "<h2>Hello {$request['customer_name']},</h2>";
        $message .= "<p>Here is the response to your service request for <strong>{$request['service_name']}</strong>:</p>";
        $message .= "<div style='background:#f8f9fa; padding:15px; border-left:4px solid #0d6efd; margin:10px 0;'>";
        $message .= nl2br(htmlspecialchars($response_message));
        $message .= "</div>";
        
        if ($suggested_date) {
            $message .= "<p><strong>Suggested booking date:</strong> " . date('F j, Y g:i a', strtotime($suggested_date)) . "</p>";
        }
        
        if ($payment_required && $quoted_amount) {
            $message .= "<p><strong>Payment Required:</strong> TZS " . number_format($quoted_amount, 2) . "</p>";
            $message .= "<p>Please complete your payment to confirm the service:</p>";
            $message .= "<a href='".SITE_URL."/customer/payment.php?request_id=$request_id' style='display:inline-block; background:#0d6efd; color:white; padding:10px 15px; text-decoration:none; border-radius:5px;'>Complete Payment Now</a>";
        }
        
        $message .= "<p style='margin-top:20px;'>Thank you for choosing {$request['provider_name']}!</p>";
        $message .= "</body></html>";
        
        $headers = "From: no-reply@connectautoservice.com\r\n";
        $headers .= "Reply-To: {$request['provider_email']}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        // In production, use a proper email library like PHPMailer
        $mail_sent = mail($to, $subject, $message, $headers);
        
        if (!$mail_sent) {
            error_log("Failed to send email to: $to");
        }
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'payment_required' => $payment_required,
            'amount' => $quoted_amount,
            'booking_created' => isset($booking_id),
            'email_sent' => $mail_sent
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error processing request response: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => $e->getMessage(),
            'error_code' => $e->getCode()
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request method or missing parameters',
        'received_data' => $_POST
    ]);
}