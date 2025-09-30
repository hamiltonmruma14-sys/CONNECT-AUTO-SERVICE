<?php
// provider_sidebar.php
require_once 'config.php';

// Get counts for the sidebar
$provider_id = $_SESSION['provider_id'];
$pending_requests = $conn->query("SELECT COUNT(*) FROM contact_requests 
                                 WHERE provider_id = $provider_id AND status = 'pending'")->fetch_row()[0];
$quoted_requests = $conn->query("SELECT COUNT(*) FROM contact_requests 
                                WHERE provider_id = $provider_id AND payment_status = 'quoted'")->fetch_row()[0];
?>
<div class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
    <div class="text-center mb-4 pt-3">
        <?php
        $provider = $conn->query("SELECT * FROM service_providers WHERE id = $provider_id")->fetch_assoc();
        ?>
        <img src="<?php echo !empty($provider['photo']) ? $provider['photo'] : 'assets/default-provider.jpg'; ?>" 
             alt="Profile" class="rounded-circle mb-2" style="width: 80px; height: 80px; object-fit: cover;">
        <h6 class="text-white"><?php echo htmlspecialchars($provider['business_name']); ?></h6>
        <small class="text-muted"><?php echo htmlspecialchars($provider['location']); ?></small>
    </div>
    
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link" href="provider_dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="provider_quote_payment.php">
                <i class="fas fa-file-invoice-dollar"></i> Quote Payments
                <?php if ($pending_requests > 0): ?>
                    <span class="badge bg-danger float-end"><?php echo $pending_requests; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="provider_verify_payment.php">
                <i class="fas fa-check-circle"></i> Verify Payments
                <?php if ($quoted_requests > 0): ?>
                    <span class="badge bg-warning float-end"><?php echo $quoted_requests; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="provider_bookings.php">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="provider_services.php">
                <i class="fas fa-tools"></i> Services
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="provider_profile.php">
                <i class="fas fa-user-cog"></i> Profile
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</div>