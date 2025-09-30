<?php
require_once 'config.php';
session_start();

if (!isset($_GET['id']) || !isset($_SESSION['user_id'])) {
    die(json_encode(['error' => 'Invalid request']));
}

$booking_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$query = "SELECT b.*, u.username as customer_name, u.email as customer_email, 
                 s.name as service_name, s.description as service_desc, s.price,
                 sp.business_name as provider_name, sp.phone as provider_phone,
                 sp.location as provider_location, p.status as payment_status,
                 p.amount as paid_amount, p.payment_method, p.transaction_id
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN services s ON b.service_id = s.id
          JOIN service_providers sp ON (
              SELECT id FROM service_providers 
              WHERE FIND_IN_SET(s.id, services) > 0
              LIMIT 1
          )
          LEFT JOIN payments p ON p.booking_id = b.id
          WHERE b.id = ? AND b.user_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $booking = $result->fetch_assoc();
    
    $details = '
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <h6>Service Details</h6>
                <p><strong>Service:</strong> '.htmlspecialchars($booking['service_name']).'</p>
                <p><strong>Description:</strong> '.htmlspecialchars($booking['service_desc']).'</p>
                <p><strong>Price:</strong> TZS '.number_format($booking['price'], 2).'</p>
            </div>
            
            <div class="mb-3">
                <h6>Provider Information</h6>
                <p><strong>Name:</strong> '.htmlspecialchars($booking['provider_name']).'</p>
                <p><strong>Location:</strong> '.htmlspecialchars($booking['provider_location']).'</p>
                <p><strong>Phone:</strong> '.htmlspecialchars($booking['provider_phone']).'</p>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="mb-3">
                <h6>Booking Information</h6>
                <p><strong>Date:</strong> '.date('F j, Y g:i A', strtotime($booking['booking_date'])).'</p>
                <p><strong>Status:</strong> <span class="badge bg-'.($booking['status'] == 'pending' ? 'warning' : ($booking['status'] == 'confirmed' ? 'success' : 'secondary')).'">'.ucfirst($booking['status']).'</span></p>
                <p><strong>Created:</strong> '.date('F j, Y', strtotime($booking['created_at'])).'</p>
            </div>
            
            <div class="mb-3">
                <h6>Payment Information</h6>
                <p><strong>Status:</strong> <span class="badge bg-'.($booking['payment_status'] == 'paid' ? 'success' : ($booking['payment_status'] == 'partial' ? 'warning' : 'danger')).'">'.ucfirst($booking['payment_status'] ?: 'unpaid').'</span></p>
                '.($booking['paid_amount'] ? '<p><strong>Amount Paid:</strong> TZS '.number_format($booking['paid_amount'], 2).'</p>' : '').'
                '.($booking['payment_method'] ? '<p><strong>Method:</strong> '.ucfirst(str_replace('_', ' ', $booking['payment_method'])).'</p>' : '').'
                '.($booking['transaction_id'] ? '<p><strong>Transaction ID:</strong> '.htmlspecialchars($booking['transaction_id']).'</p>' : '').'
            </div>
        </div>
    </div>';

    echo json_encode([
        'details' => $details,
        'payment_status' => $booking['payment_status'] ?: 'unpaid',
        'booking_status' => $booking['status']
    ]);
} else {
    echo json_encode(['error' => 'Booking not found or unauthorized access']);
}
?>