<?php
/*require_once '../auth/admin-auth.php';*/
require_once '../config/db.php';

$pageTitle = "Manage Customers";
include '../includes/header.php';

// Get all customers
$customers = $conn->query("SELECT * FROM users WHERE role = 'customer' ORDER BY created_at DESC");
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Customers</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="add-customer.php" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-plus me-1"></i> Add Customer
                    </a>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Registered</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($customer = $customers->fetch_assoc()): ?>
                        <tr>
                            <td><?= $customer['id'] ?></td>
                            <td><?= htmlspecialchars($customer['username']) ?></td>
                            <td><?= htmlspecialchars($customer['email']) ?></td>
                            <td><?= date('M j, Y', strtotime($customer['created_at'])) ?></td>
                            <td>
                                <span class="badge bg-success">Active</span>
                            </td>
                            <td>
                                <a href="view-customer.php?id=<?= $customer['id'] ?>" class="btn btn-sm btn-primary">View</a>
                                <a href="edit-customer.php?id=<?= $customer['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                                <a href="delete-customer.php?id=<?= $customer['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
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