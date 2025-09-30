<?php
require_once '../config/db.php';
//require_once '../auth/admin-auth.php';

$pageTitle = "Edit Booking";
include '../includes/header.php';

// Get booking ID from URL
$booking_id = $_GET['id'] ?? 0;

// Get booking details
$query = "SELECT b.*, u.username as customer_name, s.name as service_name 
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

// Get all services for dropdown
$services = $conn->query("SELECT id, name FROM services");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $service_id = $_POST['service_id'];
    $booking_date = $_POST['booking_date'];
    $status = $_POST['status'];
    $payment_status = $_POST['payment_status'];
    $total_amount = $_POST['total_amount'];
    $notes = $_POST['notes'];
    
    $update_query = "UPDATE bookings SET 
                    service_id = ?,
                    booking_date = ?,
                    status = ?,
                    payment_status = ?,
                    total_amount = ?,
                    notes = ?
                    WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("isssdsi", $service_id, $booking_date, $status, $payment_status, $total_amount, $notes, $booking_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Booking updated successfully";
        header("Location: view_booking.php?id=" . $booking_id);
        exit();
    } else {
        $_SESSION['error'] = "Error updating booking: " . $conn->error;
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Edit Booking</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="view_booking.php?id=<?= $booking_id ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to View
                    </a>
                </div>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title">Booking Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="customer_name" class="form-label">Customer</label>
                                    <input type="text" class="form-control" id="customer_name" 
                                           value="<?= htmlspecialchars($booking['customer_name']) ?>" readonly>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="service_id" class="form-label">Service</label>
                                    <select class="form-select" id="service_id" name="service_id" required>
                                        <?php while($service = $services->fetch_assoc()): ?>
                                            <option value="<?= $service['id'] ?>" <?= $service['id'] == $booking['service_id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($service['name']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="booking_date" class="form-label">Booking Date & Time</label>
                                    <input type="datetime-local" class="form-control" id="booking_date" 
                                           name="booking_date" value="<?= date('Y-m-d\TH:i', strtotime($booking['booking_date'])) ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="total_amount" class="form-label">Total Amount</label>
                                    <input type="number" step="0.01" class="form-control" id="total_amount" 
                                           name="total_amount" value="<?= $booking['total_amount'] ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title">Status & Notes</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="pending" <?= $booking['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="confirmed" <?= $booking['status'] == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                        <option value="completed" <?= $booking['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                        <option value="cancelled" <?= $booking['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="payment_status" class="form-label">Payment Status</label>
                                    <select class="form-select" id="payment_status" name="payment_status" required>
                                        <option value="pending" <?= $booking['payment_status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="paid" <?= $booking['payment_status'] == 'paid' ? 'selected' : '' ?>>Paid</option>
                                        <option value="refunded" <?= $booking['payment_status'] == 'refunded' ? 'selected' : '' ?>>Refunded</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= htmlspecialchars($booking['notes'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-primary me-md-2">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <a href="view_booking.php?id=<?= $booking_id ?>" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>
            </form>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>