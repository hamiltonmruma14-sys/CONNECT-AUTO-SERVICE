<?php
// Admin authentication check - restricts to admin only
/*require_once '../auth/admin_auth.php';*/

// Database connection
require_once '../config/db.php';

$pageTitle = "Service Providers Management";
include '../includes/header.php';

// Handle session messages
if (isset($_SESSION['action_result'])): ?>
    <div class="alert alert-<?= $_SESSION['action_success'] ? 'success' : 'danger' ?> alert-dismissible fade show">
        <?= $_SESSION['action_result'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php 
    unset($_SESSION['action_result']);
    unset($_SESSION['action_success']);
    ?>
<?php endif; ?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Service Providers Management</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="add_service_provider.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Provider
                    </a>
                </div>
            </div>

            <!-- Providers Table -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Business Name</th>
                            <th>Email</th>
                            <th>Services</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $providers = $conn->query("
                            SELECT sp.*, GROUP_CONCAT(s.name) as service_names
                            FROM service_providers sp
                            LEFT JOIN services s ON FIND_IN_SET(s.id, sp.services)
                            GROUP BY sp.id
                            ORDER BY sp.id DESC
                        ");
                        
                        if ($providers->num_rows > 0):
                            while ($provider = $providers->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?= $provider['id'] ?></td>
                            <td><?= htmlspecialchars($provider['business_name']) ?></td>
                            <td><?= htmlspecialchars($provider['email']) ?></td>
                            <td><?= htmlspecialchars($provider['service_names'] ?? 'No services') ?></td>
                            <td>
                                <span class="badge bg-<?= $provider['is_active'] ? 'success' : 'danger' ?>">
                                    <?= $provider['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="edit_service_provider.php?id=<?= $provider['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </a>
                                    <a href="delete_service_provider.php?id=<?= $provider['id'] ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this provider?')">
                                        <i class="fas fa-trash me-1"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php 
                            endwhile;
                        else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No service providers found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>