<?php
/*require_once '../auth/admin-auth.php';*/
require_once '../config/db.php';

$pageTitle = "Manage Appointments";
include '../includes/header.php';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $appointment_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Appointment status updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating appointment: " . $conn->error;
    }
    
    header("Location: appointments.php");
    exit();
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';

// Build the base query with joins to get all related data
$query = "SELECT b.*, 
          u.username as customer_name, 
          u.email as customer_email,
          s.name as service_name,
          s.price as service_price,
          sp.business_name as provider_name
          FROM bookings b
          JOIN users u ON b.user_id = u.id
          JOIN services s ON b.service_id = s.id
          LEFT JOIN service_providers sp ON (
              SELECT provider_id 
              FROM contact_requests cr 
              WHERE cr.booking_id = b.id 
              LIMIT 1
          )";

// Add filters
$where = [];
$params = [];
$types = '';

if ($status_filter !== 'all') {
    $where[] = "b.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($date_filter)) {
    $where[] = "DATE(b.booking_date) = ?";
    $params[] = $date_filter;
    $types .= 's';
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " ORDER BY b.booking_date DESC";

// Prepare and execute
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$appointments = $result->fetch_all(MYSQLI_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Appointments</h1>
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
            
            <!-- Filter Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="get" class="row g-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select id="status" name="status" class="form-select">
                                <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" value="<?= htmlspecialchars($date_filter) ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">Filter</button>
                            <a href="appointments.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Provider</th>
                            <th>Date & Time</th>
                            <th>Amount (TZS)</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No appointments found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $appt): ?>
                            <tr>
                                <td><?= $appt['id'] ?></td>
                                <td>
                                    <div><?= htmlspecialchars($appt['customer_name']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($appt['customer_email']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($appt['service_name']) ?>
                                    <div class="text-muted small">TZS <?= number_format($appt['service_price'], 2) ?></div>
                                </td>
                                <td><?= htmlspecialchars($appt['provider_name'] ?? 'Not assigned') ?></td>
                                <td>
                                    <?= date('M j, Y', strtotime($appt['booking_date'])) ?>
                                    <div class="text-muted small"><?= date('H:i', strtotime($appt['booking_date'])) ?></div>
                                </td>
                                <td><?= number_format($appt['total_amount'] ?? 0, 2) ?></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $appt['status'] == 'confirmed' ? 'success' : 
                                        ($appt['status'] == 'pending' ? 'warning' : 'info') 
                                    ?>">
                                        <?= ucfirst($appt['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $appt['payment_status'] == 'paid' ? 'success' : 'danger' 
                                    ?>">
                                        <?= ucfirst($appt['payment_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" id="dropdownMenuButton<?= $appt['id'] ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton<?= $appt['id'] ?>">
                                            <li><a class="dropdown-item" href="view-appointment.php?id=<?= $appt['id'] ?>"><i class="fas fa-eye me-2"></i>View Details</a></li>
                                            <li><a class="dropdown-item" href="edit-appointment.php?id=<?= $appt['id'] ?>"><i class="fas fa-edit me-2"></i>Edit</a></li>
                                            <li>
                                                <form method="post" action="appointments.php" class="dropdown-item">
                                                    <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-sync-alt me-2"></i>
                                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                            <option value="pending" <?= $appt['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                            <option value="confirmed" <?= $appt['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                            <option value="completed" <?= $appt['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                                        </select>
                                                    </div>
                                                    <input type="hidden" name="update_status" value="1">
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="delete-appointment.php?id=<?= $appt['id'] ?>" onclick="return confirm('Are you sure you want to delete this appointment?')"><i class="fas fa-trash me-2"></i>Delete</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>