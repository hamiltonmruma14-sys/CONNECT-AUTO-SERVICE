<?php
require_once 'config.php';

if (isset($_GET['id'])) {
    $request_id = $_GET['id'];
    $is_provider = isset($_SESSION['provider_id']);
    $current_user_id = $_SESSION['provider_id'] ?? $_SESSION['user_id'] ?? null;
    
    $query = "SELECT cr.*, u.username as customer_name, u.email as customer_email, 
                     u.phone as customer_phone, s.name as service_name, s.price as service_price,
                     s.description as service_desc, sp.business_name as provider_name,
                     sp.id as provider_id, sp.phone as provider_phone, b.id as booking_id,
                     b.booking_date, b.status as booking_status, b.payment_status,
                     b.total_amount as booking_amount
              FROM contact_requests cr
              JOIN users u ON cr.user_id = u.id
              JOIN services s ON cr.service_id = s.id
              JOIN service_providers sp ON cr.provider_id = sp.id
              LEFT JOIN bookings b ON cr.booking_id = b.id
              WHERE cr.id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $request = $result->fetch_assoc();
        
        // Check if current user is authorized to view this request
        $is_authorized = $is_provider ? ($current_user_id == $request['provider_id']) : 
                       ($current_user_id == $request['user_id']);
        
        if (!$is_authorized) {
            echo '<div class="alert alert-danger">You are not authorized to view this request.</div>';
            exit;
        }
        
        // Determine payment information
        $quoted_amount = $request['quoted_amount'] ?? $request['service_price'];
        $payment_status = $request['payment_status'] ?? 'unquoted';
        $is_paid = $payment_status === 'paid';
        
        echo '<div class="request-details-container">';
        
        // Service Information Card
        echo '<div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Service Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Service:</strong> '.htmlspecialchars($request['service_name']).'</p>
                            <p><strong>Description:</strong> '.htmlspecialchars($request['service_desc']).'</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Base Price:</strong> TZS '.number_format($request['service_price'], 2).'</p>
                            <p><strong>Quoted Amount:</strong> TZS '.number_format($quoted_amount, 2).'</p>
                        </div>
                    </div>
                </div>
              </div>';
        
        // Customer/Provider Information Card
        echo '<div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">'.($is_provider ? 'Customer' : 'Provider').' Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Name:</strong> '.htmlspecialchars($is_provider ? $request['customer_name'] : $request['provider_name']).'</p>
                            <p><strong>Email:</strong> '.htmlspecialchars($is_provider ? $request['customer_email'] : $request['provider_email'] ?? 'N/A').'</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Phone:</strong> '.htmlspecialchars($is_provider ? $request['customer_phone'] : $request['provider_phone']).'</p>
                            <p><strong>Status:</strong> <span class="badge bg-'.getStatusBadgeClass($request['status']).'">'.ucfirst($request['status']).'</span></p>
                        </div>
                    </div>
                </div>
              </div>';
        
        // Request Details Card
        echo '<div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Request Details</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6>Customer Message</h6>
                        <div class="alert alert-light bg-light border">'.nl2br(htmlspecialchars($request['message'])).'</div>
                    </div>';
        
        // Provider Response Section
        if (!empty($request['response_message'])) {
            echo '<div class="mb-3">
                    <h6>Provider Response</h6>
                    <div class="alert alert-info bg-white border">'.nl2br(htmlspecialchars($request['response_message'])).'</div>
                  </div>';
        }
        
        // Booking Information
        if (!empty($request['booking_id'])) {
            echo '<div class="mb-3">
                    <h6>Booking Information</h6>
                    <p><strong>Date:</strong> '.date('F j, Y g:i A', strtotime($request['booking_date'])).'</p>
                    <p><strong>Status:</strong> <span class="badge bg-'.getBookingBadgeClass($request['booking_status']).'">'.ucfirst($request['booking_status']).'</span></p>
                    <p><strong>Payment:</strong> <span class="badge bg-'.getPaymentBadgeClass($payment_status).'">'.ucfirst($payment_status).'</span></p>
                  </div>';
        }
        
        echo '<p class="text-muted"><small>Request received: '.date('F j, Y g:i A', strtotime($request['created_at'])).'</small></p>';
        
        // Provider Action Buttons
        if ($is_provider && $current_user_id == $request['provider_id']) {
            echo '<hr><div class="provider-actions mt-3">';
            
            if ($request['status'] == 'pending') {
                echo '<button class="btn btn-primary me-2" onclick="showResponseForm('.$request_id.')">
                        <i class="fas fa-reply"></i> Respond to Request
                      </button>';
            }
            
            if ($request['status'] == 'responded' && empty($request['booking_id'])) {
                echo '<button class="btn btn-success me-2" onclick="createBooking('.$request_id.')">
                        <i class="fas fa-calendar-plus"></i> Create Booking
                      </button>';
            }
            
            if ($payment_status != 'paid' && !empty($request['booking_id'])) {
                echo '<button class="btn btn-warning me-2" onclick="updatePayment('.$request_id.')">
                        <i class="fas fa-money-bill-wave"></i> Update Payment
                      </button>';
            }
            
            echo '</div>';
        }
        
        // Customer Payment Button
        if (!$is_provider && $payment_status == 'quoted' && !$is_paid) {
            echo '<hr><div class="customer-actions mt-3">
                    <a href="payment.php?request_id='.$request_id.'" class="btn btn-success">
                        <i class="fas fa-credit-card"></i> Make Payment (TZS '.number_format($quoted_amount, 2).')
                    </a>
                  </div>';
        }
        
        echo '</div></div></div>'; // Close cards and container
        
        // JavaScript for actions
        echo '<script>
                function showResponseForm(requestId) {
                    // Load response form via AJAX or show modal
                    $.get("response_form.php?id=" + requestId, function(data) {
                        $("#modalContainer").html(data).modal("show");
                    });
                }
                
                function createBooking(requestId) {
                    if (confirm("Create a booking for this service request?")) {
                        $.post("create_booking.php", {request_id: requestId}, function(data) {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert("Error: " + (data.message || "Failed to create booking"));
                            }
                        }, "json");
                    }
                }
                
                function updatePayment(requestId) {
                    // Load payment update form
                    $.get("payment_form.php?type=update&id=" + requestId, function(data) {
                        $("#modalContainer").html(data).modal("show");
                    });
                }
              </script>';
        
    } else {
        echo '<div class="alert alert-danger">Request not found.</div>';
    }
} else {
    echo '<div class="alert alert-danger">Invalid request.</div>';
}

// Helper functions for badge classes
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'pending': return 'warning';
        case 'responded': return 'info';
        case 'completed': return 'success';
        default: return 'secondary';
    }
}

function getBookingBadgeClass($status) {
    switch ($status) {
        case 'pending': return 'warning';
        case 'confirmed': return 'primary';
        case 'completed': return 'success';
        case 'cancelled': return 'danger';
        default: return 'secondary';
    }
}

function getPaymentBadgeClass($status) {
    switch ($status) {
        case 'paid': return 'success';
        case 'partial': return 'warning';
        case 'unpaid': return 'danger';
        case 'unquoted': return 'secondary';
        default: return 'info';
    }
}
?>