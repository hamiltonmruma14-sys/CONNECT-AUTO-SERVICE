<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    // Check in service providers table first
    $stmt = $conn->prepare("SELECT * FROM service_providers WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $provider = $result->fetch_assoc();
        
        if (password_verify($password, $provider['password'])) {
            // Provider login successful
            $_SESSION['user_type'] = 'service_provider';
            $_SESSION['provider_id'] = $provider['id'];
            $_SESSION['business_name'] = $provider['business_name'];
            
            header("Location: ../provider/dashboard.php");
            exit();
        }
    }
    
    // If not a provider, check regular users table (if you have one)
    // ... your existing user login code ...
    
    // If neither matches
    $_SESSION['error'] = "Invalid credentials";
    header("Location: login.php");
    exit();
}
?>