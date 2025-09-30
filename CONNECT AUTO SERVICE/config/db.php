<?php
// config/db.php

// Error reporting (only for development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'connectautoservicedb');

// Create connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to utf8mb4 for full Unicode support
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    // Log error to file
    error_log($e->getMessage(), 3, "../logs/db-errors.log");
    
    // Display user-friendly message
    die("We're experiencing technical difficulties. Please try again later.");
}

// Function to safely close connection
function close_db_connection() {
    global $conn;
    if (isset($conn)) {
        $conn->close();
    }
}

// Register shutdown function to ensure connection closes
register_shutdown_function('close_db_connection');
?>