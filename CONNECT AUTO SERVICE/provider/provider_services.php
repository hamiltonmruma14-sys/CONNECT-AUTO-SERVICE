<?php
// provider_services.php
require_once 'config.php';
session_start();

if (!isset($_SESSION['provider_id'])) {
    header("Location: provider_login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

// Get provider's current services
$provider = $conn->query("SELECT * FROM service_providers WHERE id = $provider_id")->fetch_assoc();
$current_services = explode(',', $provider['services']);

// Get all available services
$services = $conn->query("SELECT * FROM services");

// Handle service updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_services'])) {
    $selected_services = isset($_POST['services']) ? $_POST['services'] : [];
    $services_str = implode(',', $selected_services);
    
    $update_query = "UPDATE service_providers SET services = '$services_str' WHERE id = $provider_id";
    
    if ($conn->query($update_query)) {
        $_SESSION['success'] = "Services updated successfully!";
        header("Location: provider_services.php");
        exit();
    } else {
        $_SESSION['error'] = "Error updating services: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services - Connect Auto Service</title>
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
                    <h1 class="h2">Manage Services</h1>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <h5 class="card-title">Select Services You Offer</h5>
                            <p class="text-muted">Check all services you want to offer to customers</p>
                            
                            <div class="row">
                                <?php if ($services->num_rows > 0): ?>
                                    <?php while ($service = $services->fetch_assoc()): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="services[]" 
                                                       value="<?php echo $service['id']; ?>" 
                                                       id="service_<?php echo $service['id']; ?>"
                                                       <?php echo in_array($service['id'], $current_services) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="service_<?php echo $service['id']; ?>">
                                                    <strong><?php echo htmlspecialchars($service['name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($service['description']); ?></small><br>
                                                    <small>TZS <?php echo number_format($service['price'], 2); ?></small>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="col-12">
                                        <div class="alert alert-info">No services available.</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <button type="submit" name="update_services" class="btn btn-primary mt-3">Update Services</button>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>