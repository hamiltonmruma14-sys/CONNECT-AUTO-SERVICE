<?php
session_start();
require_once 'config.php'; // Database configuration

// Check if provider is already logged in
if (isset($_SESSION['provider_id'])) {
    header("Location: provider_dashboard.php");
    exit();
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $business_name = trim($_POST['business_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $location = trim($_POST['location']);
    $phone = trim($_POST['phone']);
    $services = isset($_POST['services']) ? $_POST['services'] : [];
    $working_hours = trim($_POST['working_hours']);

    // Validate inputs
    $errors = [];

    if (empty($business_name)) {
        $errors['business_name'] = 'Business name is required';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM service_providers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors['email'] = 'Email already registered';
        }
        $stmt->close();
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters';
    }

    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }

    if (empty($location)) {
        $errors['location'] = 'Location is required';
    }

    if (empty($phone)) {
        $errors['phone'] = 'Phone number is required';
    }

    if (empty($services)) {
        $errors['services'] = 'Please select at least one service';
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Convert services array to comma-separated string
        $services_str = implode(',', $services);

        // Insert into database
        $stmt = $conn->prepare("INSERT INTO service_providers 
                               (business_name, email, password, location, phone, services, working_hours) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $business_name, $email, $hashed_password, $location, $phone, $services_str, $working_hours);
        
        if ($stmt->execute()) {
            // Get the newly created provider ID
            $provider_id = $stmt->insert_id;
            
            // Also create a user role entry if you're using the user_roles table
            $user_type = 'service_provider';
            $role_stmt = $conn->prepare("INSERT INTO user_roles (user_id, role_id, user_type) VALUES (?, 3, ?)");
            $role_stmt->bind_param("is", $provider_id, $user_type);
            $role_stmt->execute();
            $role_stmt->close();
            
            // Set session variables
            $_SESSION['provider_id'] = $provider_id;
            $_SESSION['provider_email'] = $email;
            $_SESSION['provider_name'] = $business_name;
            $_SESSION['provider_role'] = 'service_provider';
            
            // Redirect to dashboard
            header("Location: provider_dashboard.php");
            exit();
        } else {
            $errors['database'] = 'Registration failed. Please try again.';
        }
        $stmt->close();
    }
}

// Fetch available services for the form
$services_query = "SELECT * FROM services";
$services_result = $conn->query($services_query);
$all_services = $services_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Provider Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .register-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
            padding: 30px;
        }
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-header h2 {
            color: #343a40;
            font-weight: 600;
        }
        .register-header i {
            font-size: 2.5rem;
            color: #0d6efd;
            margin-bottom: 15px;
        }
        .form-control {
            height: 45px;
            border-radius: 5px;
        }
        .btn-register {
            background-color: #0d6efd;
            color: white;
            height: 45px;
            border-radius: 5px;
            font-weight: 500;
        }
        .btn-register:hover {
            background-color: #0b5ed7;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        .service-checkbox {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <i class="fas fa-user-tie"></i>
            <h2>Provider Registration</h2>
            <p class="text-muted">Create your service provider account</p>
        </div>

        <?php if (!empty($errors['database'])): ?>
            <div class="alert alert-danger"><?php echo $errors['database']; ?></div>
        <?php endif; ?>

        <form action="provider_register.php" method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="business_name" class="form-label">Business Name*</label>
                    <input type="text" class="form-control <?php echo isset($errors['business_name']) ? 'is-invalid' : ''; ?>" 
                           id="business_name" name="business_name" value="<?php echo htmlspecialchars($_POST['business_name'] ?? ''); ?>">
                    <?php if (isset($errors['business_name'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['business_name']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email Address*</label>
                    <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                           id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label">Password* (min 8 characters)</label>
                    <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" 
                           id="password" name="password">
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password*</label>
                    <input type="password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" 
                           id="confirm_password" name="confirm_password">
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['confirm_password']; ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="location" class="form-label">Location*</label>
                    <input type="text" class="form-control <?php echo isset($errors['location']) ? 'is-invalid' : ''; ?>" 
                           id="location" name="location" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                    <?php if (isset($errors['location'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['location']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="phone" class="form-label">Phone Number*</label>
                    <input type="text" class="form-control <?php echo isset($errors['phone']) ? 'is-invalid' : ''; ?>" 
                           id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    <?php if (isset($errors['phone'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['phone']; ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Services Offered*</label>
                <?php if (isset($errors['services'])): ?>
                    <div class="alert alert-danger py-2"><?php echo $errors['services']; ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <?php foreach ($all_services as $service): ?>
                        <div class="col-md-6 mb-2">
                            <div class="form-check">
                                <input class="form-check-input service-checkbox" type="checkbox" 
                                       name="services[]" value="<?php echo $service['id']; ?>" 
                                       id="service_<?php echo $service['id']; ?>"
                                       <?php echo (isset($_POST['services']) && in_array($service['id'], $_POST['services'])) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="service_<?php echo $service['id']; ?>">
                                    <?php echo htmlspecialchars($service['name']); ?> 
                                    <span class="text-muted">($<?php echo number_format($service['price'], 2); ?>)</span>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="working_hours" class="form-label">Working Hours</label>
                <input type="text" class="form-control" id="working_hours" name="working_hours" 
                       placeholder="e.g., Mon-Fri 8am-6pm" value="<?php echo htmlspecialchars($_POST['working_hours'] ?? ''); ?>">
                <small class="text-muted">Example: Mon-Fri 8am-6pm, Sat 9am-2pm</small>
            </div>
            
            <button type="submit" class="btn btn-register w-100">
                <i class="fas fa-user-plus"></i> Register
            </button>
            
            <div class="login-link">
                <p class="text-muted">Already have an account? <a href="provider_login.php" class="text-decoration-none">Login here</a></p>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>