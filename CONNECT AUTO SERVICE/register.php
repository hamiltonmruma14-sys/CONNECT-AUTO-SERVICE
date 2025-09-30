<?php
session_start();
require_once 'config.php';

// Initialize variables
$username = $email = '';
$error = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate inputs
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif (strlen($username) < 4 || strlen($username) > 20) {
        $error = "Username must be between 4-20 characters!";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = "Username can only contain letters, numbers and underscores!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long!";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter!";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must contain at least one lowercase letter!";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number!";
    } elseif (!preg_match('/[\W_]/', $password)) {
        $error = "Password must contain at least one special character!";
    } else {
        // Check if username/email exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Username or email already exists!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert user with default 'customer' role
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'customer')");
            $stmt->bind_param("sss", $username, $email, $hashed_password);

            if ($stmt->execute()) {
                $_SESSION['registration_success'] = true;
                header("Location: login.php");
                exit();
            } else {
                $error = "Registration failed: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Connect Auto Service</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --primary-color: #2c3e50;
        --secondary-color: #3498db;
        --accent-color: #e74c3c;
        --light-gray: #f8f9fa;
        --dark-gray: #343a40;
        --success-color: #2ecc71;
        --warning-color: #f39c12;
        --danger-color: #e74c3c;
    }
    
    body {
        background-color: var(--light-gray);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        line-height: 1.6;
        color: #333;
    }
    
    .registration-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 2rem;
    }
    
    .registration-card {
        width: 100%;
        max-width: 640px;
        border: none;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .registration-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
    }
    
    .card-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        padding: 2rem;
        text-align: center;
        color: white;
        border-bottom: none;
    }
    
    .card-header h3 {
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .card-header p {
        opacity: 0.9;
        font-weight: 300;
    }
    
    .card-body {
        padding: 2.5rem;
        background-color: white;
    }
    
    .form-label {
        font-weight: 500;
        color: var(--dark-gray);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
    }
    
    .form-label i {
        margin-right: 0.75rem;
        color: var(--secondary-color);
        width: 20px;
        text-align: center;
    }
    
    .form-control {
        padding: 0.75rem 1rem;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        transition: all 0.3s ease;
        height: auto;
    }
    
    .form-control:focus {
        border-color: var(--secondary-color);
        box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.2);
    }
    
    .input-group-text {
        background-color: white;
        border-left: none;
        cursor: pointer;
    }
    
    .input-group .form-control {
        border-right: none;
    }
    
    .input-group .form-control:focus + .input-group-text {
        border-color: var(--secondary-color);
    }
    
    .btn-primary {
        background-color: var(--secondary-color);
        border: none;
        padding: 0.75rem;
        font-weight: 500;
        letter-spacing: 0.5px;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .btn-primary:hover {
        background-color: #2980b9;
        transform: translateY(-2px);
    }
    
    .btn-primary:active {
        transform: translateY(0);
    }
    
    .btn-primary i {
        margin-right: 0.5rem;
    }
    
    .alert {
        border-radius: 8px;
        padding: 1rem;
    }
    
    .password-requirements {
        background-color: #f8fafc;
        border-radius: 8px;
        padding: 1rem;
        margin-top: 1rem;
        border: 1px solid #e9ecef;
    }
    
    .password-requirements small {
        font-weight: 500;
        color: var(--dark-gray);
    }
    
    .password-strength-meter {
        height: 6px;
        margin-top: 0.5rem;
        background-color: #e9ecef;
        border-radius: 3px;
        overflow: hidden;
    }
    
    .strength-bar {
        height: 100%;
        width: 0%;
        transition: width 0.4s ease, background-color 0.4s ease;
    }
    
    .requirement-item {
        margin-bottom: 0.4rem;
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
    }
    
    .requirement-item i {
        margin-right: 0.5rem;
        font-size: 0.8rem;
        transition: all 0.3s ease;
    }
    
    .text-muted {
        font-size: 0.85rem;
        display: block;
        margin-top: 0.25rem;
        color: #6c757d;
    }
    
    #passwordMatch {
        font-size: 0.9rem;
        font-weight: 500;
    }
    
    .text-center a {
        color: var(--secondary-color);
        font-weight: 500;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .text-center a:hover {
        color: var(--primary-color);
        text-decoration: underline;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .registration-container {
            padding: 1rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .card-header {
            padding: 1.5rem;
        }
    }
    
    @media (max-width: 576px) {
        .card-body {
            padding: 1.25rem;
        }
        
        .card-header {
            padding: 1.25rem;
        }
    }
</style>
</head>
<body>
    <div class="container">
        <div class="registration-card">
            <div class="card-header text-white text-center py-3">
                <h3><i class="fas fa-user-plus me-2"></i>Create Your Account</h3>
                <p class="mb-0">Join Connect Auto Service today</p>
            </div>
            
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="registrationForm">
                    <div class="mb-3">
                        <label for="username" class="form-label">
                            <i class="fas fa-user me-1"></i> Username
                        </label>
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?php echo htmlspecialchars($username); ?>" 
                               pattern="[a-zA-Z0-9_]{4,20}"
                               title="4-20 characters, letters, numbers and underscores only"
                               required>
                        <small class="text-muted">4-20 characters, letters, numbers and underscores only</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope me-1"></i> Email
                        </label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($email); ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock me-1"></i> Password
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password" 
                                   pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}"
                                   title="Must contain at least 8 characters including uppercase, lowercase, number and special character"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength-meter mt-2">
                            <div class="strength-bar" id="strengthBar"></div>
                        </div>
                        <div class="password-requirements mt-2">
                            <small>Password must contain:</small>
                            <ul class="list-unstyled">
                                <li class="requirement-item"><span id="req-length"><i class="fas fa-circle"></i> Minimum 8 characters</span></li>
                                <li class="requirement-item"><span id="req-upper"><i class="fas fa-circle"></i> At least 1 uppercase letter</span></li>
                                <li class="requirement-item"><span id="req-lower"><i class="fas fa-circle"></i> At least 1 lowercase letter</span></li>
                                <li class="requirement-item"><span id="req-number"><i class="fas fa-circle"></i> At least 1 number</span></li>
                                <li class="requirement-item"><span id="req-special"><i class="fas fa-circle"></i> At least 1 special character</span></li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">
                            <i class="fas fa-lock me-1"></i> Confirm Password
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="passwordMatch" class="mt-1"></div>
                    </div>
                    
                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-1"></i> Register Now
                        </button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Password Policy Implementation -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const togglePassword = document.getElementById('togglePassword');
            const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
            const strengthBar = document.getElementById('strengthBar');
            const passwordMatch = document.getElementById('passwordMatch');
            const requirements = {
                length: document.getElementById('req-length'),
                upper: document.getElementById('req-upper'),
                lower: document.getElementById('req-lower'),
                number: document.getElementById('req-number'),
                special: document.getElementById('req-special')
            };
            
            // Toggle password visibility
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
            
            toggleConfirmPassword.addEventListener('click', function() {
                const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPasswordInput.setAttribute('type', type);
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
            
            // Password strength checker
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                // Check requirements
                const hasLength = password.length >= 8;
                const hasUpper = /[A-Z]/.test(password);
                const hasLower = /[a-z]/.test(password);
                const hasNumber = /[0-9]/.test(password);
                const hasSpecial = /[\W_]/.test(password);
                
                // Update requirement indicators
                updateRequirement(requirements.length, hasLength);
                updateRequirement(requirements.upper, hasUpper);
                updateRequirement(requirements.lower, hasLower);
                updateRequirement(requirements.number, hasNumber);
                updateRequirement(requirements.special, hasSpecial);
                
                // Calculate strength (more sophisticated)
                if (password.length >= 12) strength += 25;
                else if (password.length >= 8) strength += 15;
                
                if (hasUpper) {
                    const upperCount = (password.match(/[A-Z]/g) || []).length;
                    strength += (upperCount >= 2) ? 20 : 10;
                }
                
                if (hasLower) strength += 10;
                
                if (hasNumber) {
                    const numCount = (password.match(/[0-9]/g) || []).length;
                    strength += (numCount >= 2) ? 20 : 10;
                }
                
                if (hasSpecial) {
                    const specialCount = (password.match(/[\W_]/g) || []).length;
                    strength += (specialCount >= 2) ? 20 : 10;
                }
                
                // Cap at 100%
                strength = Math.min(strength, 100);
                
                // Update strength meter
                strengthBar.style.width = strength + '%';
                if (strength < 40) {
                    strengthBar.style.backgroundColor = '#dc3545'; // Red
                } else if (strength < 70) {
                    strengthBar.style.backgroundColor = '#fd7e14'; // Orange
                } else if (strength < 90) {
                    strengthBar.style.backgroundColor = '#ffc107'; // Yellow
                } else {
                    strengthBar.style.backgroundColor = '#28a745'; // Green
                }
            });
            
            // Confirm password check
            confirmPasswordInput.addEventListener('input', function() {
                if (passwordInput.value !== this.value) {
                    passwordMatch.innerHTML = '<small class="text-danger"><i class="fas fa-times-circle"></i> Passwords do not match</small>';
                } else {
                    passwordMatch.innerHTML = '<small class="text-success"><i class="fas fa-check-circle"></i> Passwords match</small>';
                }
            });
            
            // Form validation
            document.getElementById('registrationForm').addEventListener('submit', function(e) {
                if (passwordInput.value !== confirmPasswordInput.value) {
                    e.preventDefault();
                    passwordMatch.innerHTML = '<small class="text-danger"><i class="fas fa-exclamation-circle"></i> Passwords must match</small>';
                    confirmPasswordInput.focus();
                }
            });
            
            function updateRequirement(element, isValid) {
                const icon = element.querySelector('i');
                if (isValid) {
                    element.style.color = '#28a745';
                    icon.className = 'fas fa-check-circle';
                } else {
                    element.style.color = '#dc3545';
                    icon.className = 'fas fa-circle';
                }
            }
        });
    </script>
</body>
</html>