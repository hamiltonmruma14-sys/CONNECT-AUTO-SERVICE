<?php
require_once '../config/db.php';
//require_once '../auth/admin-auth.php';

$pageTitle = "View Booking";
include '../includes/header.php';

// Get booking ID from URL
$booking_id = $_GET['id'] ?? 0;

// Get booking details with user and service info
$query = "SELECT b.*, u.username as customer_name, u.email as customer_email,
          s.name as service_name, s.description as service_description
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN services s ON b.service_id = s.id
          WHERE b.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    $_SESSION['error'] = "Booking not found";
    header("Location: manage_bookings.php");
    exit();
}

// Get provider information if exists (from contact_requests)
$provider_query = "SELECT sp.business_name as provider_name, sp.email as provider_email, sp.phone as provider_phone
                   FROM contact_requests cr
                   JOIN service_providers sp ON cr.provider_id = sp.id
                   WHERE cr.booking_id = ?";
$provider_stmt = $conn->prepare($provider_query);
$provider_stmt->bind_param("i", $booking_id);
$provider_stmt->execute();
$provider = $provider_stmt->get_result()->fetch_assoc();

// Get payment history if exists
$payment_query = "SELECT * FROM payments WHERE booking_id = ?";
$payment_stmt = $conn->prepare($payment_query);
$payment_stmt->bind_param("i", $booking_id);
$payment_stmt->execute();
$payments = $payment_stmt->get_result();
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Booking Details</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="manage_bookings.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Bookings
                    </a>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title">Booking Information</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <strong>Booking ID:</strong> <?= $booking['id'] ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Service:</strong> <?= htmlspecialchars($booking['service_name']) ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Booking Date:</strong> <?= date('M j, Y H:i', strtotime($booking['booking_date'])) ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Status:</strong>
                                    <span class="badge bg-<?= 
                                        $booking['status'] == 'confirmed' ? 'success' : 
                                        ($booking['status'] == 'completed' ? 'info' : 'warning') 
                                    ?>">
                                        <?= ucfirst($booking['status']) ?>
                                    </span>
                                </li>
                                <li class="list-group-item">
                                    <strong>Payment Status:</strong>
                                    <span class="badge bg-<?= $booking['payment_status'] == 'paid' ? 'success' : 'danger' ?>">
                                        <?= ucfirst($booking['payment_status']) ?>
                                    </span>
                                </li>
                                <li class="list-group-item">
                                    <strong>Total Amount:</strong> <?= number_format($booking['total_amount'] ?? 0, 2) ?>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title">Customer Information</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <strong>Name:</strong> <?= htmlspecialchars($booking['customer_name']) ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Email:</strong> <?= htmlspecialchars($booking['customer_email']) ?>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <?php if (!empty($provider)): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title">Service Provider Information</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <strong>Business Name:</strong> <?= htmlspecialchars($provider['provider_name']) ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Email:</strong> <?= htmlspecialchars($provider['provider_email']) ?>
                                </li>
                                <li class="list-group-item">
                                    <strong>Phone:</strong> <?= htmlspecialchars($provider['provider_phone']) ?>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Payment History Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title">Payment History</h5>
                </div>
                <div class="card-body">
                    <?php if ($payments->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Payment ID</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($payment = $payments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $payment['id'] ?></td>
                                        <td><?= number_format($payment['amount'], 2) ?></td>
                                        <td><?= ucfirst(str_replace('_', ' ', $payment['payment_method'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $payment['status'] == 'completed' ? 'success' : 'warning' ?>">
                                                <?= ucfirst($payment['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= date('M j, Y H:i', strtotime($payment['payment_date'] ?? 'now')) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No payment records found for this booking.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                <a href="edit_booking.php?id=<?= $booking['id'] ?>" class="btn btn-primary me-md-2">
                    <i class="fas fa-edit"></i> Edit Booking
                </a>
                <a href="manage_bookings.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>