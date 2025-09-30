<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: ../login.php?error=admin_required");
    exit();
}

// Additional security checks
require_once '../config/db.php';

// Verify admin still exists in database
if (isset($_SESSION['user_id'])) {
    $admin_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin' AND is_active = 1");
    
    if ($stmt) {
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            // Admin no longer exists or not active
            session_unset();
            session_destroy();
            header("Location: ../login.php?error=admin_access_revoked");
            exit();
        }
        $stmt->close();
    }
}

// Set security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("X-XSS-Protection: 1; mode=block");

// Regenerate session ID to prevent fixation
session_regenerate_id(true);
?>