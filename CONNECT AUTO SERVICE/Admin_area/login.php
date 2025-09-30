<?php
// Database configuration
$host = "localhost";
$user = "root";
$password = "";
$database = "connectautoservicedb";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


// Start session
session_start();

// Initialize variables
$username = '';
$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password";
    } else {
        // Check admin credentials
        $stmt = $conn->prepare("SELECT id, username, password, role FROM Users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();

            // Verify password and check if admin
            // WARNING: Using plain text password for simplicity here is INSECURE.
            // In a real application, ALWAYS use password_hash() and password_verify().
            if ($password == $user['password']) {
                if ($user['role'] === 'admin') {
                    // Set admin session variables
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_role'] = $user['role'];

                    // Redirect to admin dashboard
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Access restricted to administrators only";
                }
            } else {
                $error = "Invalid password";
            }
        } else {
            $error = "Username not found";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --admin-primary: #1a365d;  /* Darker blue for more authority */
        --admin-secondary: #2c5282;  /* Slightly lighter blue */
        --admin-accent: #4299e1;  /* Bright blue for accents */
        --admin-light: #f7fafc;  /* Very light background */
        --admin-dark: #1a202c;  /* Dark text */
        --admin-text-light: #4a5568;  /* Secondary text */
        --admin-danger: #e53e3e;  /* Error color */
        --admin-border: #e2e8f0;  /* Border color */
    }

    body {
        background: var(--admin-light);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        color: var(--admin-dark);
        line-height: 1.5;
    }

    .login-container {
        max-width: 480px;
            width: 100%;
            margin: 0 auto;
            animation: fadeIn 0.5s ease-in-out;
			}
    .login-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08); 
        overflow: hidden; 
        border-top: 4px solid var(--admin-primary); 
    }

    .login-header {
        padding: 1.5rem;
        text-align: center;
        background: white;
        border-bottom: 1px solid var(--admin-border);
    }

    .login-header img {
        height: 60px;  /* Smaller logo */
        margin-bottom: 1rem;
    }

    .login-header h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--admin-primary);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .login-header p {
        color: var(--admin-text-light);
        font-size: 0.875rem;
        margin-bottom: 0;
    }

    .login-body {
        padding: 1.5rem;
    }

    .form-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--admin-dark);
        margin-bottom: 0.5rem;
        display: block;
    }

    .input-group {
        margin-bottom: 1rem;
    }

    .input-group-text {
        background-color: white;
        border-right: none;
        color: var(--admin-text-light);
    }

    .form-control {
        height: 42px;
        border-left: none;
        font-size: 0.9375rem;
    }

    .form-control:focus {
        box-shadow: none;
        border-color: var(--admin-border);
    }

    #togglePassword {
        background-color: white;
        border-left: none;
    }

    .btn-admin-login {
        background-color: var(--admin-primary);
        border: none;
        padding: 0.625rem;
        font-weight: 500;
        font-size: 0.9375rem;
        margin-top: 0.5rem;
    }

    .btn-admin-login:hover {
        background-color: var(--admin-secondary);
    }

    .forgot-password {
        display: block;
        text-align: center;
        font-size: 0.8125rem;
        color: var(--admin-text-light);
        margin-top: 1rem;
        text-decoration: none;
    }

    .forgot-password:hover {
        color: var(--admin-primary);
        text-decoration: underline;
    }

    .alert-danger {
        font-size: 0.875rem;
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
    }

    .security-note {
        font-size: 0.75rem;
        color: var(--admin-text-light);
        text-align: center;
        margin-top: 1.5rem;
        padding-top: 1rem;
        border-top: 1px solid var(--admin-border);
    }

    @media (max-width: 576px) {
        .login-header {
            padding: 1.25rem;
        }
        .login-body {
            padding: 1.25rem;
        }
    }
</style>
</head>
<body>
    <div class="container pd ">
        <div class="login-card bg-white">
            <div class="login-header"> <img src="../images/logo.png" alt="Connect Auto Service">
                <h2 class="mt-3 admin-login-header">
                    <i class="fas fa-user-shield me-2"></i>Admin Portal
                </h2>
                <p>Enter your credentials to access the admin dashboard</p>
            </div>

            <div class="login-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <div class="mb-3">
                        <label for="username" class="form-label">
                            <i class="fas fa-user me-1"></i> Admin Username
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-cog"></i></span>
                            <input type="text" class="form-control" id="username" name="username"
                                   value="<?php echo htmlspecialchars($username); ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock me-1"></i> Password
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-admin-login text-white">
                            <i class="fas fa-sign-in-alt me-1"></i> Login
                        </button>
                    </div>

                    <div class="text-center">
                        <a href="forgot_password.php" class="forgot-password">
                            <i class="fas fa-question-circle me-1"></i>Forgot Password?
                        </a>
                    </div>
                </form>

                <div class="security-indicator">
                    <i class="fas fa-shield-alt"></i>
                    <span>Secure Admin Login</span>
                </div>
            </div> </div> </div> <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>
</body>
</html>