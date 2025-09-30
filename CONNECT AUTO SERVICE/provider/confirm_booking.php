<?php
require_once 'config.php';

header('Content-Type: application/json');

// Verify authentication
if (!isset($_SESSION['provider_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access', 'code' => 401]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $booking_id = $_POST['id'];
    $action = $_POST['action'] ?? 'confirm'; // Possible values: confirm, complete, verify_payment
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : null;
    $provider_id = $_SESSION['provider_id'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Get booking details with verification of provider ownership
        $check_query = "SELECT b.*, cr.provider_id, cr.payment_status 
                       FROM bookings b
                       LEFT JOIN contact_requests cr ON b.id = cr.booking_id
                       WHERE b.id = ?";
        $stmt = $conn->prepare($check_query);
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            throw new Exception('Booking not found', 404);
        }

        $booking = $result->fetch_assoc();

        // Verify provider owns this booking
        if ($booking['provider_id'] != $provider_id) {
            throw new Exception('Unauthorized to modify this booking', 403);
        }

        // Handle different actions
        switch ($action) {
            case 'verify_payment':
                // Verify payment requirements are met
                if ($booking['payment_status'] !== 'paid' && $booking['payment_status'] !== 'partial') {
                    // Update payment status
                    $update_payment = "UPDATE bookings SET payment_status = 'paid', updated_at = NOW() WHERE id = ?";
                    $stmt = $conn->prepare($update_payment);
                    $stmt->bind_param("i", $booking_id);
                    
                    if (!$stmt->execute()) {
                        throw new Exception('Failed to update payment status', 500);
                    }

                    // Record payment transaction
                    $payment_query = "INSERT INTO payments 
                                    (booking_id, user_id, provider_id, service_id, amount, 
                                     payment_method, status, payment_date)
                                    SELECT b.id, b.user_id, ?, b.service_id, b.total_amount,
                                           'cash', 'completed', NOW()
                                    FROM bookings b
                                    WHERE b.id = ?";
                    $stmt = $conn->prepare($payment_query);
                    $stmt->bind_param("ii", $provider_id, $booking_id);
                    
                    if (!$stmt->execute()) {
                        throw new Exception('Failed to record payment', 500);
                    }
                }
                break;

            case 'complete':
                // Verify booking is confirmed before completing
                if ($booking['status'] !== 'confirmed') {
                    throw new Exception('Booking must be confirmed before completion', 400);
                }

                // Verify payment is completed if required
                if ($booking['total_amount'] > 0 && $booking['payment_status'] !== 'paid') {
                    throw new Exception('Payment must be completed before service completion', 402);
                }

                // Update booking status
                $update_query = "UPDATE bookings SET status = 'completed', updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("i", $booking_id);
                
                if (!$stmt->execute()) {
                    throw new Exception('Failed to complete booking', 500);
                }

                // Update related contact request
                $update_contact = "UPDATE contact_requests 
                                 SET status = 'completed', updated_at = NOW()
                                 WHERE booking_id = ?";
                $stmt = $conn->prepare($update_contact);
                $stmt->bind_param("i", $booking_id);
                $stmt->execute();
                break;

            case 'update_amount':
                if (!$amount || $amount <= 0) {
                    throw new Exception('Invalid amount provided', 400);
                }

                // Update amount in both booking and contact request
                $update_amount = "UPDATE bookings SET total_amount = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($update_amount);
                $stmt->bind_param("di", $amount, $booking_id);
                
                if (!$stmt->execute()) {
                    throw new Exception('Failed to update amount', 500);
                }

                $update_contact_amount = "UPDATE contact_requests 
                                        SET quoted_amount = ?, updated_at = NOW()
                                        WHERE booking_id = ?";
                $stmt = $conn->prepare($update_contact_amount);
                $stmt->bind_param("di", $amount, $booking_id);
                $stmt->execute();
                break;

            case 'confirm':
            default:
                // Default action is to confirm booking
                if ($booking['status'] !== 'pending') {
                    throw new Exception('Booking is not in pending state', 400);
                }

                $update_query = "UPDATE bookings SET status = 'confirmed', updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("i", $booking_id);
                
                if (!$stmt->execute()) {
                    throw new Exception('Failed to confirm booking', 500);
                }

                // Update related contact request
                $update_contact = "UPDATE contact_requests 
                                 SET status = 'responded', updated_at = NOW()
                                 WHERE booking_id = ?";
                $stmt = $conn->prepare($update_contact);
                $stmt->bind_param("i", $booking_id);
                $stmt->execute();
                break;
        }

        // Commit transaction if all went well
        $conn->commit();

        // Send notification to customer if needed
        if (in_array($action, ['confirm', 'complete', 'verify_payment'])) {
            sendBookingNotification($booking_id, $action);
        }

        echo json_encode([
            'success' => true,
            'action' => $action,
            'new_status' => $action === 'complete' ? 'completed' : ($action === 'confirm' ? 'confirmed' : 'payment_verified'),
            'booking_id' => $booking_id
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Booking action failed: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'code' => $e->getCode(),
            'action' => $action
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request method or missing parameters',
        'code' => 400
    ]);
}

/**
 * Send notification to customer about booking status change
 */
function sendBookingNotification($booking_id, $action) {
    global $conn;
    
    $query = "SELECT b.*, u.email, u.username, s.name as service_name,
                     sp.business_name as provider_name
              FROM bookings b
              JOIN users u ON b.user_id = u.id
              JOIN services s ON b.service_id = s.id
              JOIN contact_requests cr ON b.id = cr.booking_id
              JOIN service_providers sp ON cr.provider_id = sp.id
              WHERE b.id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    
    if (!$booking) return false;
    
    $subject = '';
    $message = '';
    
    switch ($action) {
        case 'confirm':
            $subject = "Your Booking #$booking_id Has Been Confirmed";
            $message = "Dear {$booking['username']},<br><br>
                       Your booking for {$booking['service_name']} has been confirmed by {$booking['provider_name']}.<br><br>
                       <strong>Booking Details:</strong><br>
                       Date: ".date('F j, Y g:i A', strtotime($booking['booking_date']))."<br>";
            
            if ($booking['total_amount'] > 0) {
                $message .= "Amount: TZS ".number_format($booking['total_amount'], 2)."<br>";
            }
            break;
            
        case 'complete':
            $subject = "Your Service #$booking_id Has Been Completed";
            $message = "Dear {$booking['username']},<br><br>
                       Your service for {$booking['service_name']} has been marked as completed by {$booking['provider_name']}.<br><br>
                       We hope you were satisfied with our service. Please consider leaving a review.";
            break;
            
        case 'verify_payment':
            $subject = "Payment Received for Booking #$booking_id";
            $message = "Dear {$booking['username']},<br><br>
                       We have received your payment of TZS ".number_format($booking['total_amount'], 2)." for {$booking['service_name']}.<br><br>
                       Your booking is now confirmed.";
            break;
    }
    
    $message .= "<br><br>Thank you for choosing our service!";
    
    $headers = "From: no-reply@connectautoservice.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    // In production, use a proper email library
    return mail($booking['email'], $subject, $message, $headers);
}
?>