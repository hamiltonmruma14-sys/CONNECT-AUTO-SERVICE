<?php
require_once '../config/db.php';

$error = '';
$service = null;

// Fetch service data
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $query = "SELECT * FROM services WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $service = $result->fetch_assoc();
    
    if (!$service) {
        $_SESSION['message'] = "Service not found";
        header('Location: services.php');
        exit;
    }
} else {
    header('Location: services.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($conn->real_escape_string($_POST['name']));
    $description = trim($conn->real_escape_string($_POST['description']));
    $price = trim($conn->real_escape_string($_POST['price']));
    $icon_class = trim($conn->real_escape_string($_POST['icon_class'] ?? 'fas fa-car'));
    
    // Validation
    if (empty($name) || empty($price)) {
        $error = 'Name and price are required fields.';
    } elseif (!is_numeric($price)) {
        $error = 'Price must be a numeric value.';
    } else {
        $query = "UPDATE services SET name = ?, description = ?, price = ?, icon_class = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssdsi", $name, $description, $price, $icon_class, $id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Service updated successfully!";
            header('Location: services.php');
            exit;
        } else {
            $error = "Error updating service: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Service - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Edit Service</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="services.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Services
                        </a>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="name" class="form-label">Service Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?= htmlspecialchars($service['name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($service['description']) ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="price" class="form-label">Price *</label>
                                <div class="input-group">
                                    <span class="input-group-text">TZS</span>
                                    <input type="text" class="form-control" id="price" name="price" 
                                           value="<?= htmlspecialchars($service['price']) ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="icon_class" class="form-label">Icon Class (Font Awesome)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="<?= htmlspecialchars($service['icon_class']) ?>"></i></span>
                                    <input type="text" class="form-control" id="icon_class" name="icon_class" 
                                           value="<?= htmlspecialchars($service['icon_class']) ?>">
                                </div>
                                <small class="text-muted">Example: fas fa-car, fas fa-wrench, etc.</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Update Service</button>
                            <a href="services.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>