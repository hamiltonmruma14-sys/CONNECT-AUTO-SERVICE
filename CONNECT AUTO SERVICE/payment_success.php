<?php
session_start();
require_once 'config.php';

// Check if payment was successful
if (!isset($_SESSION['payment_success']) || !$_SESSION['payment_success']) {
    header("Location: index.php");
    exit();
}

// Get receipt number from URL
$receipt_number = isset($_GET['receipt']) ? htmlspecialchars($_GET['receipt']) : '';

// Fetch payment details from database
$payment_details = [];
if (!empty($receipt_number)) {
    $stmt = $conn->prepare("SELECT 
        pr.receipt_number,
        p.amount,
        p.payment_method,
        p.payment_date,
        p.transaction_id,
        s.name as service_name,
        sp.business_name as provider_name,
        u.username as customer_name
    FROM payment_receipts pr
    JOIN payments p ON pr.payment_id = p.id
    JOIN services s ON p.service_id = s.id
    JOIN service_providers sp ON p.provider_id = sp.id
    JOIN users u ON p.user_id = u.id
    WHERE pr.receipt_number = ?");
    
    $stmt->bind_param("s", $receipt_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $payment_details = $result->fetch_assoc();
}

// Clear the payment success flag
unset($_SESSION['payment_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .receipt-container {
            max-width: 600px;
            margin: 0 auto;
            border: 1px solid #ddd;
            border-radius: 10px;
            overflow: hidden;
        }
        .receipt-header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .receipt-body {
            padding: 30px;
        }
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #eee;
        }
        .receipt-total {
            font-weight: bold;
            font-size: 1.2rem;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 2px solid #0d6efd;
        }
        .print-button {
            margin-top: 30px;
        }
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="text-center mb-4">
                    <i class="fas fa-check-circle success-icon"></i>
                    <h2>Payment Successful!</h2>
                    <p class="lead">Thank you for your payment. Your service has been confirmed.</p>
                </div>
                
                <div class="receipt-container shadow">
                    <div class="receipt-header">
                        <h3><i class="fas fa-receipt me-2"></i> Payment Receipt</h3>
                        <p class="mb-0">Receipt #<?= $receipt_number ?></p>
                    </div>
                    
                    <div class="receipt-body">
                        <?php if (!empty($payment_details)): ?>
                            <div class="receipt-item">
                                <span>Date:</span>
                                <span><?= date('M j, Y H:i', strtotime($payment_details['payment_date'])) ?></span>
                            </div>
                            <div class="receipt-item">
                                <span>Transaction ID:</span>
                                <span><?= $payment_details['transaction_id'] ?></span>
                            </div>
                            <div class="receipt-item">
                                <span>Customer:</span>
                                <span><?= $payment_details['customer_name'] ?></span>
                            </div>
                            <div class="receipt-item">
                                <span>Service Provider:</span>
                                <span><?= $payment_details['provider_name'] ?></span>
                            </div>
                            <div class="receipt-item">
                                <span>Service:</span>
                                <span><?= $payment_details['service_name'] ?></span>
                            </div>
                            <div class="receipt-item">
                                <span>Payment Method:</span>
                                <span>
                                    <?php 
                                    $method = $payment_details['payment_method'];
                                    $icons = [
                                        'mobile_money' => 'mobile-alt',
                                        'credit_card' => 'credit-card',
                                        'bank_transfer' => 'university',
                                        'cash' => 'money-bill-wave'
                                    ];
                                    ?>
                                    <i class="fas fa-<?= $icons[$method] ?? 'money-bill' ?> me-2"></i>
                                    <?= ucwords(str_replace('_', ' ', $method)) ?>
                                </span>
                            </div>
                            <div class="receipt-item receipt-total">
                                <span>Total Paid:</span>
                                <span>TZS <?= number_format($payment_details['amount'], 2) ?></span>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                Payment details could not be retrieved. Please contact support with receipt #<?= $receipt_number ?>.
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2 print-button">
                            <button onclick="window.print()" class="btn btn-outline-primary">
                                <i class="fas fa-print me-2"></i> Print Receipt
                            </button>
                            <a href="my_bookings.php" class="btn btn-primary">
                                <i class="fas fa-calendar-check me-2"></i> View My Bookings
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4 p-4 bg-light rounded text-center">
                    <h5><i class="fas fa-info-circle text-primary me-2"></i> What's Next?</h5>
                    <p class="mb-1">Your service provider will contact you to confirm your booking details.</p>
                    <p class="mb-0">A receipt has been sent to your email address.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Automatically print if ?print=1 is in URL
        if (window.location.search.includes('print=1')) {
            window.print();
        }
    </script>
</body>
</html>