<?php
require_once 'config.php';

if (isset($_GET['id'])) {
    $booking_id = $_GET['id'];
    
    $query = "SELECT b.*, u.username as customer_name, u.email as customer_email, 
                     u.phone as customer_phone, s.name as service_name, 
                     s.description as service_desc, s.price as service_price,
                     cr.quoted_amount, cr.payment_status as request_payment_status,
                     sp.business_name as provider_name, sp.phone as provider_phone
              FROM bookings b
              JOIN users u ON b.user_id = u.id
              JOIN services s ON b.service_id = s.id
              LEFT JOIN contact_requests cr ON b.id = cr.booking_id
              LEFT JOIN service_providers sp ON cr.provider_id = sp.id
              WHERE b.id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        
        // Calculate payment information
        $final_amount = $booking['quoted_amount'] ?? $booking['service_price'];
        $payment_status = $booking['payment_status'] ?? $booking['request_payment_status'] ?? 'unpaid';
        $is_paid = $payment_status === 'paid';
        $is_provider = isset($_SESSION['provider_id']);
        
        echo '<div class="booking-details-container">';
        
        // Service Information
        echo '<div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Service Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Service:</strong> '.htmlspecialchars($booking['service_name']).'</p>
                            <p><strong>Description:</strong> '.htmlspecialchars($booking['service_desc']).'</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Base Price:</strong> TZS '.number_format($booking['service_price'], 2).'</p>
                            <p><strong>Final Amount:</strong> TZS '.number_format($final_amount, 2).'</p>
                        </div>
                    </div>
                </div>
              </div>';
        
        // Customer Information
        echo '<div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Customer Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Name:</strong> '.htmlspecialchars($booking['customer_name']).'</p>
                            <p><strong>Email:</strong> '.htmlspecialchars($booking['customer_email']).'</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Phone:</strong> '.htmlspecialchars($booking['customer_phone'] ?? 'Not provided').'</p>
                            <p><strong>Provider:</strong> '.htmlspecialchars($booking['provider_name'] ?? 'Not assigned').'</p>
                        </div>
                    </div>
                </div>
              </div>';
        
        // Booking & Payment Information
        echo '<div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Booking & Payment</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Date:</strong> '.date('F j, Y g:i A', strtotime($booking['booking_date'])).'</p>
                            <p><strong>Status:</strong> <span class="badge bg-'.getStatusBadgeClass($booking['status']).'">'.ucfirst($booking['status']).'</span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Payment Status:</strong> <span class="badge bg-'.getPaymentBadgeClass($payment_status).'">'.ucfirst($payment_status).'</span></p>
                            <p><strong>Created:</strong> '.date('F j, Y', strtotime($booking['created_at'])).'</p>
                        </div>
                    </div>';
        
        // Payment actions (for providers)
        if ($is_provider && !$is_paid && $booking['status'] !== 'completed') {
            echo '<hr>
                  <div class="payment-actions mt-3">
                    <h6>Payment Management</h6>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success btn-sm" onclick="verifyPayment('.$booking_id.')">
                            <i class="fas fa-check-circle"></i> Verify Payment
                        </button>
                        <button class="btn btn-warning btn-sm" onclick="updateAmount('.$booking_id.')">
                            <i class="fas fa-edit"></i> Update Amount
                        </button>
                    </div>
                  </div>';
        }
        
        // Payment receipt section
        if ($is_paid) {
            echo '<hr>
                  <div class="payment-receipt mt-3">
                    <h6>Payment Receipt</h6>
                    <p><strong>Amount Paid:</strong> TZS '.number_format($final_amount, 2).'</p>
                    <p><strong>Payment Date:</strong> '.date('F j, Y', strtotime($booking['updated_at'])).'</p>
                    <button class="btn btn-primary btn-sm" onclick="viewReceipt('.$booking_id.')">
                        <i class="fas fa-receipt"></i> View Receipt
                    </button>
                  </div>';
        }
        
        echo '</div></div>';
        
        // Service completion controls for providers
        if ($is_provider && $booking['status'] !== 'completed') {
            echo '<div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">Service Completion</h5>
                    </div>
                    <div class="card-body">
                        <button class="btn btn-success" onclick="completeService('.$booking_id.')">
                            <i class="fas fa-check"></i> Mark Service as Completed
                        </button>
                    </div>
                  </div>';
        }
        
        echo '</div>'; // Close container
        
        // JavaScript functions for actions
        echo '<script>
                function verifyPayment(bookingId) {
                    if (confirm("Confirm that you have received payment for this booking?")) {
                        fetch("verify_payment.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ booking_id: bookingId })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert("Error: " + (data.message || "Payment verification failed"));
                            }
                        });
                    }
                }
                
                function updateAmount(bookingId) {
                    const newAmount = prompt("Enter new amount:", "'.$final_amount.'");
                    if (newAmount !== null && !isNaN(newAmount) {
                        fetch("update_amount.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ 
                                booking_id: bookingId,
                                amount: parseFloat(newAmount)
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert("Error: " + (data.message || "Amount update failed"));
                            }
                        });
                    }
                }
                
                function completeService(bookingId) {
                    if (confirm("Mark this service as completed? This cannot be undone.")) {
                        fetch("complete_service.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ booking_id: bookingId })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert("Error: " + (data.message || "Service completion failed"));
                            }
                        });
                    }
                }
                
                function viewReceipt(bookingId) {
                    window.open("receipt.php?id=" + bookingId, "_blank");
                }
              </script>';
        
    } else {
        echo '<div class="alert alert-danger">Booking not found.</div>';
    }
} else {
    echo '<div class="alert alert-danger">Invalid request.</div>';
}

// Helper functions for badge classes
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'pending': return 'warning';
        case 'confirmed': return 'success';
        case 'completed': return 'secondary';
        default: return 'primary';
    }
}

function getPaymentBadgeClass($status) {
    switch ($status) {
        case 'paid': return 'success';
        case 'partial': return 'warning';
        case 'unpaid': return 'danger';
        default: return 'secondary';
    }
}
?>