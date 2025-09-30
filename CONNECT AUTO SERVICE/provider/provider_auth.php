<?php
session_start();

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'service_provider') {
    header("Location: ../login.php");
    exit();
}

// Optional: Verify the provider still exists in database
require_once '../config/db.php';

$provider_id = $_SESSION['provider_id'];
$check = $conn->prepare("SELECT id FROM service_providers WHERE id = ? AND is_active = 1");
$check->bind_param("i", $provider_id);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    session_unset();
    session_destroy();
    header("Location: ../login.php?error=provider_not_found");
    exit();
}
?>