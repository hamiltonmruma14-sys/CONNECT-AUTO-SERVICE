<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $booking_id = $_POST['id'];
    
    // Check if booking exists and is pending
    $check_query = "SELECT id FROM bookings WHERE id = ? AND status = 'pending' AND user_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Delete booking
        $delete_query = "DELETE FROM bookings WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $booking_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Booking not found or cannot be cancelled']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>