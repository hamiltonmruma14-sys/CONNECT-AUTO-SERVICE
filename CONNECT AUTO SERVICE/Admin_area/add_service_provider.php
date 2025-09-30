<?php
// admin/add-service-provider.php

    /*require_once '../auth/admin-auth.php';*/

     require_once '../config/db.php'; 

$pageTitle = "Add New Service Provider";
include '../includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $business_name = trim($_POST['business_name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $location = trim($_POST['location']);
    $phone = trim($_POST['phone']);
    $services = implode(',', $_POST['services']);
    $working_hours = trim($_POST['working_hours']);
    
    // Validate inputs
    $errors = [];
    if (empty($business_name)) $errors[] = "Business name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($_POST['password'])) $errors[] = "Password is required";
    if (empty($location)) $errors[] = "Location is required";
    if (empty($phone)) $errors[] = "Phone is required";
    if (empty($_POST['services'])) $errors[] = "At least one service must be selected";
    
    if (empty($errors)) {
        // Check if email exists
        $check = $conn->prepare("SELECT id FROM service_providers WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $_SESSION['error'] = "Email already exists!";
        } else {
            // Insert provider
            $stmt = $conn->prepare("INSERT INTO service_providers 
                (business_name, email, password, location, phone, services, working_hours, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $business_name, $email, $password, $location, $phone, $services, $working_hours);
            
            if ($stmt->execute()) {
                $provider_id = $stmt->insert_id;
                
                // Assign service provider role (assuming you have a roles system)
                $role_stmt = $conn->prepare("INSERT INTO user_roles (user_id, role_id, user_type) VALUES (?, 3, 'service_provider')");
                $role_stmt->bind_param("i", $provider_id);
                $role_stmt->execute();
                
                $_SESSION['success'] = "Service provider added successfully!";
                header("Location: service_providers.php");
                exit();
            } else {
                $_SESSION['error'] = "Error adding provider: " . $conn->error;
            }
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Add New Service Provider</h1>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="business_name" class="form-label">Business Name *</label>
                            <input type="text" class="form-control" id="business_name" name="business_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location *</label>
                            <input type="text" class="form-control" id="location" name="location" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone *</label>
                            <input type="text" class="form-control" id="phone" name="phone" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Services Offered *</label><br>
                            <?php
                            $services = $conn->query("SELECT * FROM services");
                            while($service = $services->fetch_assoc()):
                            ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="services[]" 
                                    id="service<?= $service['id'] ?>" value="<?= $service['id'] ?>">
                                <label class="form-check-label" for="service<?= $service['id'] ?>">
                                    <?= htmlspecialchars($service['name']) ?> ($<?= number_format($service['price'], 2) ?>)
                                </label>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="working_hours" class="form-label">Working Hours</label>
                            <input type="text" class="form-control" id="working_hours" name="working_hours" 
                                placeholder="e.g., 9:00 AM - 6:00 PM">
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Add Provider</button>
                <a href="service-providers.php" class="btn btn-secondary">Cancel</a>
            </form>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>