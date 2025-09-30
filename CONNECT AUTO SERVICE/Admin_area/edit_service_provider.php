<?php
// admin/edit-service-provider.php

/*require_once '../auth/admin-auth.php';*/
require_once '../config/db.php';

if (!isset($_GET['id'])) {
    header("Location: service_providers.php");
    exit();
}

$provider_id = intval($_GET['id']);

// Fetch provider data
$provider = $conn->query("SELECT * FROM service_providers WHERE id = $provider_id")->fetch_assoc();
if (!$provider) {
    $_SESSION['error'] = "Provider not found";
    header("Location: service-providers.php");
    exit();
}

$pageTitle = "Edit Service Provider";
include '../includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $business_name = trim($_POST['business_name']);
    $email = trim($_POST['email']);
    $location = trim($_POST['location']);
    $phone = trim($_POST['phone']);
    $services = implode(',', $_POST['services']);
    $working_hours = trim($_POST['working_hours']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validate inputs
    $errors = [];
    if (empty($business_name)) $errors[] = "Business name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($location)) $errors[] = "Location is required";
    if (empty($phone)) $errors[] = "Phone is required";
    if (empty($_POST['services'])) $errors[] = "At least one service must be selected";
    
    if (empty($errors)) {
        // Check if email exists for another provider
        $check = $conn->prepare("SELECT id FROM service_providers WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $provider_id);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $_SESSION['error'] = "Email already exists for another provider!";
        } else {
            // Update provider
            $stmt = $conn->prepare("UPDATE service_providers SET 
                business_name = ?, email = ?, location = ?, phone = ?, 
                services = ?, working_hours = ?, is_active = ? 
                WHERE id = ?");
            $stmt->bind_param("ssssssii", $business_name, $email, $location, $phone, 
                $services, $working_hours, $is_active, $provider_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Provider updated successfully!";
                header("Location: service_providers.php");
                exit();
            } else {
                $_SESSION['error'] = "Error updating provider: " . $conn->error;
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
                <h1 class="h2">Edit Service Provider</h1>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="business_name" class="form-label">Business Name *</label>
                            <input type="text" class="form-control" id="business_name" name="business_name" 
                                value="<?= htmlspecialchars($provider['business_name']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                value="<?= htmlspecialchars($provider['email']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location *</label>
                            <input type="text" class="form-control" id="location" name="location" 
                                value="<?= htmlspecialchars($provider['location']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone *</label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                value="<?= htmlspecialchars($provider['phone']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Services Offered *</label><br>
                            <?php
                            $selected_services = explode(',', $provider['services']);
                            $services = $conn->query("SELECT * FROM services");
                            while($service = $services->fetch_assoc()):
                            ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="services[]" 
                                    id="service<?= $service['id'] ?>" value="<?= $service['id'] ?>"
                                    <?= in_array($service['id'], $selected_services) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="service<?= $service['id'] ?>">
                                    <?= htmlspecialchars($service['name']) ?> ($<?= number_format($service['price'], 2) ?>)
                                </label>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="working_hours" class="form-label">Working Hours</label>
                            <input type="text" class="form-control" id="working_hours" name="working_hours" 
                                value="<?= htmlspecialchars($provider['working_hours']) ?>">
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                                <?= $provider['is_active'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_active">Active Provider</label>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Update Provider</button>
                <a href="service-providers.php" class="btn btn-secondary">Cancel</a>
            </form>
        </main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>