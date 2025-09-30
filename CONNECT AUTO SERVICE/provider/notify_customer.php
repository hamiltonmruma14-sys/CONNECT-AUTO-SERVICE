<?php
// notify_customer.php
function notifyCustomerOfPaymentQuote($request_id) {
    global $conn;
    
    // Get request details
    $request = $conn->query("SELECT cr.*, u.email, u.username, s.name as service_name, 
                            p.business_name as provider_name
                            FROM contact_requests cr
                            JOIN users u ON cr.user_id = u.id
                            JOIN services s ON cr.service_id = s.id
                            JOIN service_providers p ON cr.provider_id = p.id
                            WHERE cr.id = $request_id")->fetch_assoc();
    
    if (!$request) return false;
    
    // Send email notification
    $to = $request['email'];
    $subject = "Payment Quote for Your Auto Service Request";
    $message = "
        <html>
        <head>
            <title>Payment Quote</title>
        </head>
        <body>
            <h2>Hello {$request['username']},</h2>
            <p>Your service request for <strong>{$request['service_name']}</strong> with 
            <strong>{$request['provider_name']}</strong> has been reviewed.</p>
            
            <h3>Payment Details</h3>
            <p>Quoted Amount: TZS " . number_format($request['quoted_amount'], 2) . "</p>
            
            <p>Please log in to your account to complete the payment and confirm your booking:</p>
            <a href='https://yourapp.com/customer/payment.php?request_id=$request_id'>
                Complete Payment Now
            </a>
            
            <p>Thank you for using Connect Auto Service!</p>
        </body>
        </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: no-reply@connectautoservice.com" . "\r\n";
    
    // In production, use a proper email library like PHPMailer
    return mail($to, $subject, $message, $headers);
}
?>