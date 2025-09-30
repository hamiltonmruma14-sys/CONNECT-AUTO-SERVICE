<?php
/*require_once '../auth/admin-auth.php';*/
require_once '../config/db.php';

$pageTitle = "Payment Records";
include '../includes/header.php';

// Get all payments with related info
$query = "SELECT p.*, u.username as customer, sp.business_name as provider, s.name as service
          FROM payments p
          LEFT JOIN users u ON p.user_id = u.id
          LEFT JOIN service_providers sp ON p.provider_id = sp.id
          LEFT JOIN services s ON p.service_id = s.id
          ORDER BY p.payment_date DESC";
$payments = $conn->query($query);
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Payment Records</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle">
                        <span data-feather="calendar"></span>
                        Filter
                    </button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Provider</th>
                            <th>Service</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($payment = $payments->fetch_assoc()): ?>
                        <tr>
                            <td><?= $payment['id'] ?></td>
                            <td><?= date('M j, Y', strtotime($payment['payment_date'])) ?></td>
                            <td><?= htmlspecialchars($payment['customer'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($payment['provider'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($payment['service'] ?? 'N/A') ?></td>
                            <td><?= number_format($payment['amount'], 2) ?></td>
                            <td><?= ucfirst(str_replace('_', ' ', $payment['payment_method'])) ?></td>
                            <td>
                                <span class="badge bg-<?= 
                                    $payment['status'] == 'completed' ? 'success' : 
                                    ($payment['status'] == 'pending' ? 'warning' : 'danger') 
                                ?>">
                                    <?= ucfirst($payment['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if($payment['status'] == 'completed'): ?>
                                    <a href="#" class="btn btn-sm btn-outline-primary">View</a>
                                <?php endif; ?>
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