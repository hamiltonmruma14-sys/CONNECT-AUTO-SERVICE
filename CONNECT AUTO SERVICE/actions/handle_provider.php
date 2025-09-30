<?php
require_once '../config/db.php';
/*require_once '../auth/admin-auth.php';*/

$action = $_GET['action'] ?? '';
$provider_id = $_GET['id'] ?? 0;

switch ($action) {
    case 'add':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Process form data
            $business_name = trim($_POST['business_name']);
            $email = trim($_POST['email']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $services = implode(',', $_POST['services'] ?? []);
            
            $stmt = $conn->prepare("INSERT INTO service_providers 
                (business_name, email, password, services, is_active, created_at) 
                VALUES (?, ?, ?, ?, 1, NOW())");
            $stmt->bind_param("ssss", $business_name, $email, $password, $services);
            
            if ($stmt->execute()) {
                $_SESSION['action_result'] = "Provider added successfully";
                $_SESSION['action_success'] = true;
            } else {
                $_SESSION['action_result'] = "Error adding provider: " . $conn->error;
                $_SESSION['action_success'] = false;
            }
            
            header("Location: ../admin/service_providers.php");
            exit();
        }
        break;
        
    case 'edit':
        // Similar logic for edit
        break;
        
    case 'delete':
        $stmt = $conn->prepare("DELETE FROM service_providers WHERE id = ?");
        $stmt->bind_param("i", $provider_id);
        
        if ($stmt->execute()) {
            $_SESSION['action_result'] = "Provider deleted successfully";
            $_SESSION['action_success'] = true;
        } else {
            $_SESSION['action_result'] = "Error deleting provider";
            $_SESSION['action_success'] = false;
        }
        
        header("Location: ../admin/service_providers.php");
        exit();
        break;
}