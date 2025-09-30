<?php
/*require_once '../auth/admin-auth.php';*/
require_once '../config/db.php';

$pageTitle = "Reports Dashboard";
include '../includes/header.php';

// Get report data
$revenueQuery = "SELECT 
                    SUM(amount) as total_revenue,
                    COUNT(*) as total_payments,
                    AVG(amount) as avg_payment
                 FROM payments 
                 WHERE status = 'completed'";
$revenueData = $conn->query($revenueQuery)->fetch_assoc();

$bookingsQuery = "SELECT 
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                 FROM bookings";
$bookingsData = $conn->query($bookingsQuery)->fetch_assoc();

// Monthly revenue data for chart
$monthlyRevenue = $conn->query("
    SELECT 
        DATE_FORMAT(payment_date, '%Y-%m') as month,
        SUM(amount) as revenue
    FROM payments
    WHERE payment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY month
");
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Reports Dashboard</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-white bg-primary mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Revenue</h5>
                            <h2 class="card-text"><?= number_format($revenueData['total_revenue'] ?? 0, 2) ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-success mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Bookings</h5>
                            <h2 class="card-text"><?= $bookingsData['total_bookings'] ?? 0 ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-info mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Avg. Payment</h5>
                            <h2 class="card-text"><?= number_format($revenueData['avg_payment'] ?? 0, 2) ?></h2>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5>Monthly Revenue (Last 6 Months)</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="revenueChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5>Bookings Status</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="bookingsChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Recent Payments</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Method</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $recentPayments = $conn->query("
                                            SELECT payment_date, amount, payment_method 
                                            FROM payments 
                                            ORDER BY payment_date DESC 
                                            LIMIT 5
                                        ");
                                        while($payment = $recentPayments->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= date('M j', strtotime($payment['payment_date'])) ?></td>
                                            <td><?= number_format($payment['amount'], 2) ?></td>
                                            <td><?= ucfirst(str_replace('_', ' ', $payment['payment_method'])) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Popular Services</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Service</th>
                                            <th>Bookings</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $popularServices = $conn->query("
                                            SELECT s.name, COUNT(b.id) as bookings, SUM(b.total_amount) as revenue
                                            FROM services s
                                            LEFT JOIN bookings b ON s.id = b.service_id
                                            GROUP BY s.id
                                            ORDER BY bookings DESC
                                            LIMIT 5
                                        ");
                                        while($service = $popularServices->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($service['name']) ?></td>
                                            <td><?= $service['bookings'] ?></td>
                                            <td><?= number_format($service['revenue'] ?? 0, 2) ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: [<?php 
            while($row = $monthlyRevenue->fetch_assoc()) {
                echo '"'.date('M Y', strtotime($row['month'].'-01')).'",';
            }
        ?>],
        datasets: [{
            label: 'Revenue',
            data: [<?php 
                $monthlyRevenue->data_seek(0);
                while($row = $monthlyRevenue->fetch_assoc()) {
                    echo $row['revenue'].',';
                }
            ?>],
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Bookings Chart
const bookingsCtx = document.getElementById('bookingsChart').getContext('2d');
const bookingsChart = new Chart(bookingsCtx, {
    type: 'doughnut',
    data: {
        labels: ['Completed', 'Confirmed', 'Pending'],
        datasets: [{
            data: [
                <?= $bookingsData['completed'] ?? 0 ?>,
                <?= $bookingsData['confirmed'] ?? 0 ?>,
                <?= $bookingsData['pending'] ?? 0 ?>
            ],
            backgroundColor: [
                'rgba(40, 167, 69, 0.8)',
                'rgba(23, 162, 184, 0.8)',
                'rgba(255, 193, 7, 0.8)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>