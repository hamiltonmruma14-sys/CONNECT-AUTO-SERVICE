<?php
session_start();
require_once 'config.php';

$email = '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = "Please enter your email address";
    } else {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Generate token
            $token = bin2hex(random_bytes(50));
            $expires = date("Y-m-d H:i:s", time() + 3600); // 1 hour expiration
            
            // Store token in database
            $update = $conn->prepare("UPDATE users SET reset_token = ?, token_expires = ? WHERE id = ?");
            $update->bind_param("ssi", $token, $expires, $user['id']);
            $update->execute();
            
            // Send email (in real app, use PHPMailer or similar)
            $reset_link = SITE_URL . "/reset-password.php?token=$token";
            $subject = "Password Reset Request";
            $body = "Hello {$user['username']},\n\n";
            $body .= "You requested a password reset. Click this link to reset your password:\n";
            $body .= "$reset_link\n\n";
            $body .= "This link will expire in 1 hour.\n";
            $body .= "If you didn't request this, please ignore this email.\n\n";
            $body .= "Thanks,\n" . SITE_NAME;
            
            // In production, use proper mail() function or SMTP
            // mail($email, $subject, $body);
            
            // For demo, we'll just show the link
            $message = "Password reset link has been sent to your email. For demo purposes: <a href='$reset_link'>$reset_link</a>";
        } else {
            $error = "No account found with that email address";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Connect Auto Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .password-card {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .error { color: #dc3545; }
        .message { color: #28a745; }
    </style>
</head>
<body>
    <div class="container">
        <div class="password-card bg-white">
            <div class="text-center mb-4">
                <img src="images/logo.png" alt="Connect Auto Service" style="height: 80px;">
                <h2 class="mt-3">Reset Your Password</h2>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-success"><?= $message ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope me-1"></i> Email Address
                    </label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?= htmlspecialchars($email) ?>" required>
                    <div class="form-text">Enter the email associated with your account</div>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-1"></i> Send Reset Link
                    </button>
                </div>

                <div class="text-center">
                    <a href="login.php" class="text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Back to Login
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>