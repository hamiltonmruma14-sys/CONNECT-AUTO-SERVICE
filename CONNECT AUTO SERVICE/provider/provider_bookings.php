<?php
// provider_bookings.php
require_once 'config.php';
session_start();

if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

// Get filter from URL
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Base query
$bookings_query = "SELECT b.*, u.username, s.name as service_name 
                   FROM bookings b
                   JOIN users u ON b.user_id = u.id
                   JOIN services s ON b.service_id = s.id
                   WHERE b.service_id IN (
                       SELECT service_id FROM contact_requests 
                       WHERE provider_id = $provider_id
                   )";

// Apply filter
if ($filter == 'pending') {
    $bookings_query .= " AND b.status = 'pending'";
} elseif ($filter == 'confirmed') {
    $bookings_query .= " AND b.status = 'confirmed'";
} elseif ($filter == 'completed') {
    $bookings_query .= " AND b.status = 'completed'";
}

$bookings_query .= " ORDER BY b.booking_date DESC";
$bookings = $conn->query($bookings_query);

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $status = $_POST['status'];
    
    $update_query = "UPDATE bookings SET status = '$status' WHERE id = $booking_id";
    
    if ($conn->query($update_query)) {
        $_SESSION['success'] = "Booking status updated successfully!";
        header("Location: provider_bookings.php");
        exit();
    } else {
        $_SESSION['error'] = "Error updating booking status: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'provider_header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'provider_sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Bookings</h1>
                    <div class="btn-group">
                        <a href="provider_bookings.php?filter=all" class="btn btn-outline-secondary <?php echo $filter == 'all' ? 'active' : ''; ?>">All</a>
                        <a href="provider_bookings.php?filter=pending" class="btn btn-outline-secondary <?php echo $filter == 'pending' ? 'active' : ''; ?>">Pending</a>
                        <a href="provider_bookings.php?filter=confirmed" class="btn btn-outline-secondary <?php echo $filter == 'confirmed' ? 'active' : ''; ?>">Confirmed</a>
                        <a href="provider_bookings.php?filter=completed" class="btn btn-outline-secondary <?php echo $filter == 'completed' ? 'active' : ''; ?>">Completed</a>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Customer</th>
                                <th>Booking Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($bookings->num_rows > 0): ?>
                                <?php while ($booking = $bookings->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['username']); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($booking['booking_date'])); ?></td>
                                        <td><?php echo $booking['total_amount'] ? 'TZS ' . number_format($booking['total_amount'], 2) : 'N/A'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $booking['status'] == 'pending' ? 'warning' : 
                                                     ($booking['status'] == 'confirmed' ? 'primary' : 'success');
                                            ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $booking['payment_status'] == 'paid' ? 'success' : 
                                                     ($booking['payment_status'] == 'partial' ? 'warning' : 'danger');
                                            ?>">
                                                <?php echo ucfirst($booking['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <select name="status" class="form-select form-select-sm d-inline" style="width: auto;" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                                <input type="submit" name="update_status" class="d-none">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No bookings found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>