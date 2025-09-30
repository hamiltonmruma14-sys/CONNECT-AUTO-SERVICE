<?php
require_once '../config/db.php';

// Check if provider ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['action_result'] = 'Invalid provider ID';
    $_SESSION['action_success'] = false;
    header('Location: service_providers.php');
    exit;
}

$providerId = (int)$_GET['id'];

// Verify provider exists first
$stmt = $conn->prepare("SELECT id FROM service_providers WHERE id = ?");
$stmt->bind_param('i', $providerId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['action_result'] = 'Provider not found';
    $_SESSION['action_success'] = false;
    header('Location: service_providers.php');
    exit;
}

// Delete provider
try {
    $stmt = $conn->prepare("DELETE FROM service_providers WHERE id = ?");
    $stmt->bind_param('i', $providerId);
    
    if ($stmt->execute()) {
        $_SESSION['action_result'] = 'Provider deleted successfully';
        $_SESSION['action_success'] = true;
    } else {
        throw new Exception('Database error: ' . $conn->error);
    }
} catch (Exception $e) {
    $_SESSION['action_result'] = 'Error deleting provider: ' . $e->getMessage();
    $_SESSION['action_success'] = false;
}

header('Location: service_providers.php');
exit;