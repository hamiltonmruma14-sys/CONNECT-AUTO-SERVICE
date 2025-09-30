<?php
/*require_once '../auth/admin-auth.php';*/
require_once '../config/db.php';

$pageTitle = "Manage Bookings";
include '../includes/header.php';

// Get all bookings with user and service info
$query = "SELECT b.*, u.username as customer_name, s.name as service_name 
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN services s ON b.service_id = s.id
          ORDER BY b.booking_date DESC";
$bookings = $conn->query($query);
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Bookings</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Booking Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($booking = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?= $booking['id'] ?></td>
                            <td><?= htmlspecialchars($booking['customer_name']) ?></td>
                            <td><?= htmlspecialchars($booking['service_name']) ?></td>
                            <td><?= date('M j, Y H:i', strtotime($booking['booking_date'])) ?></td>
                            <td><?= number_format($booking['total_amount'] ?? 0, 2) ?></td>
                            <td>
                                <span class="badge bg-<?= 
                                    $booking['status'] == 'confirmed' ? 'success' : 
                                    ($booking['status'] == 'completed' ? 'info' : 'warning') 
                                ?>">
                                    <?= ucfirst($booking['status']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= 
                                    $booking['payment_status'] == 'paid' ? 'success' : 'danger' 
                                ?>">
                                    <?= ucfirst($booking['payment_status']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="view_booking.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-primary">View</a>
                                <a href="edit_booking.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>