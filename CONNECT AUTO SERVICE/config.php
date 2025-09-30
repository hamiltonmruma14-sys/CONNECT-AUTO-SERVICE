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

// Mail configuration (for password reset)
define('SITE_NAME', 'Connect Auto Service');
define('SITE_EMAIL', 'noreply@connectautoservice.com');
define('SITE_URL', 'http://localhost/connect-auto-service');
?>