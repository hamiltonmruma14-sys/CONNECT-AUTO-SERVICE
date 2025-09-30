<?php
// mobile_money_payment.php
require_once 'config.php';

function processMobileMoneyPayment($phone, $amount, $request_id) {
    global $conn;
    
    // In a real implementation, this would call the mobile money API
    // This is just a simulation
    
    // Generate a random transaction ID for simulation
    $transaction_id = 'MM' . time() . rand(1000, 9999);
    
    // Record the payment
    $conn->query("INSERT INTO payments (contact_request_id, user_id, provider_id, service_id, amount, 
                  payment_method, transaction_id, status, payment_date)
                 SELECT id, user_id, provider_id, service_id, $amount, 'mobile_money', 
                        '$transaction_id', 'completed', NOW()
                 FROM contact_requests WHERE id = $request_id");
    
    // Update the contact request
    $conn->query("UPDATE contact_requests SET payment_status = 'paid' WHERE id = $request_id");
    
    // Update the booking
    $conn->query("UPDATE bookings SET payment_status = 'paid' WHERE id = 
                 (SELECT booking_id FROM contact_requests WHERE id = $request_id)");
    
    return [
        'success' => true,
        'transaction_id' => $transaction_id
    ];
}

// Example usage (would be called from customer payment interface)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response = processMobileMoneyPayment(
        $_POST['phone'],
        $_POST['amount'],
        $_POST['request_id']
    );
    
    echo json_encode($response);
}
?>