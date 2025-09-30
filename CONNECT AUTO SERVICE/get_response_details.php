<?php
require_once 'config.php';
session_start();

if (!isset($_GET['id']) || !isset($_SESSION['user_id'])) {
    die('<div class="alert alert-danger">Invalid request</div>');
}

$response_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$query = "SELECT cr.*, u.username as customer_name, u.email as customer_email, 
                 s.name as service_name, s.price as service_price,
                 sp.business_name as provider_name, sp.phone as provider_phone,
                 sp.location as provider_location, sp.services as provider_services
          FROM contact_requests cr
          JOIN users u ON cr.user_id = u.id
          JOIN services s ON cr.service_id = s.id
          JOIN service_providers sp ON cr.provider_id = sp.id
          WHERE cr.id = ? AND cr.user_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $response_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $response = $result->fetch_assoc();
    
    // Check if provider still offers this service
    $provider_services = explode(',', $response['provider_services']);
    $service_available = in_array($response['service_id'], $provider_services);
    
    ob_start(); // Start output buffering
    ?>
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <h5>Service Request Details</h5>
                <p><strong>Service:</strong> <?= htmlspecialchars($response['service_name']) ?></p>
                <p><strong>Price Estimate:</strong> TZS <?= number_format($response['service_price'], 2) ?></p>
                <p><strong>Request Date:</strong> <?= date('F j, Y g:i A', strtotime($response['created_at'])) ?></p>
            </div>
            
            <div class="mb-3">
                <h5>Your Original Message</h5>
                <div class="card card-body bg-light">
                    <?= nl2br(htmlspecialchars($response['message'])) ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="mb-3">
                <h5>Provider Information</h5>
                <p><strong>Name:</strong> <?= htmlspecialchars($response['provider_name']) ?></p>
                <p><strong>Location:</strong> <?= htmlspecialchars($response['provider_location']) ?></p>
                <p><strong>Phone:</strong> <a href="tel:<?= htmlspecialchars($response['provider_phone']) ?>"><?= htmlspecialchars($response['provider_phone']) ?></a></p>
            </div>
            
            <div class="mb-3">
                <h5>Provider Response</h5>
                <div class="card card-body bg-info text-white">
                    <?php if ($response['status'] == 'responded' && $response['quoted_amount'] !== null): ?>
                        <p><strong>Quoted Amount:</strong> TZS <?= number_format($response['quoted_amount'], 2) ?></p>
                        <?php if (!empty($response['message'])): ?>
                            <p><strong>Note:</strong> The provider has responded to your request.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>No response yet from the provider.</p>
                    <?php endif; ?>
                </div>
                <p class="mt-2"><strong>Status:</strong> 
                    <span class="badge bg-<?= $response['status'] == 'responded' ? 'info' : ($response['status'] == 'completed' ? 'success' : 'warning') ?>">
                        <?= ucfirst($response['status']) ?>
                    </span>
                </p>
                <p><strong>Last Updated:</strong> <?= date('F j, Y g:i A', strtotime($response['updated_at'] ?? $response['created_at'])) ?></p>
            </div>
        </div>
    </div>
    
    <script>
        $(document).ready(function() {
            // Set data for Book Now button
            $('#bookNowBtn')
                .data('service-id', '<?= $response['service_id'] ?>')
                .data('provider-id', '<?= $response['provider_id'] ?>')
                .toggle(<?= $service_available ? 'true' : 'false' ?>);
            
            <?php if (!$service_available): ?>
                $('#responseDetails').append(
                    '<div class="alert alert-warning mt-3">' +
                    'Note: This provider no longer offers the <?= htmlspecialchars($response['service_name']) ?> service.' +
                    '</div>'
                );
            <?php endif; ?>
        });
    </script>
    <?php
    $output = ob_get_clean(); // Get the buffered output
    echo $output;
} else {
    echo '<div class="alert alert-danger">Response not found or unauthorized access.</div>';
}
?>