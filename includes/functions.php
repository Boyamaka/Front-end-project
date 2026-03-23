<?php
/**
 * Generate a unique booking reference
 * Format: KP + YYYYMMDD + random 4 digits
 */
function generateBookingReference() {
    $date = date('Ymd');
    $random = sprintf("%04d", mt_rand(1, 9999));
    return "KP" . $date . $random;
}

/**
 * Validate email format
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Send JSON response
 */
function sendResponse($success, $message, $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

/**
 * Check if time slot is available
 */
function isTimeSlotAvailable($conn, $route_id, $time_slot_id, $booking_date) {
    $query = "SELECT 
                (SELECT COUNT(*) FROM time_slots WHERE id = :time_slot_id AND route_id = :route_id) as slot_exists,
                (SELECT COUNT(*) FROM bookings 
                 WHERE route_id = :route_id2 
                 AND time_slot_id = :time_slot_id2 
                 AND booking_date = :booking_date 
                 AND status IN ('confirmed', 'pending')) as bookings_count";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':route_id', $route_id);
    $stmt->bindParam(':route_id2', $route_id);
    $stmt->bindParam(':time_slot_id', $time_slot_id);
    $stmt->bindParam(':time_slot_id2', $time_slot_id);
    $stmt->bindParam(':booking_date', $booking_date);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['slot_exists'] == 0) {
        return ['available' => false, 'message' => 'Invalid time slot'];
    }
    
    // Assuming 5 seats per keke
    $total_seats = 5;
    $booked_seats = $result['bookings_count'];
    
    if ($booked_seats >= $total_seats) {
        return ['available' => false, 'message' => 'No seats available for this time slot'];
    }
    
    return ['available' => true, 'available_seats' => $total_seats - $booked_seats];
}

/**
 * Calculate total amount
 */
function calculateTotalAmount($conn, $route_id, $number_of_passengers = 1) {
    $query = "SELECT price FROM routes WHERE id = :route_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':route_id', $route_id);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        return $result['price'] * $number_of_passengers;
    }
    
    return 0;
}

/**
 * Log booking history
 */
function logBookingHistory($conn, $booking_id, $action, $old_value = null, $new_value = null, $changed_by = null) {
    $query = "INSERT INTO booking_history (booking_id, action, old_value, new_value, changed_by) 
              VALUES (:booking_id, :action, :old_value, :new_value, :changed_by)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':booking_id', $booking_id);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':old_value', $old_value);
    $stmt->bindParam(':new_value', $new_value);
    $stmt->bindParam(':changed_by', $changed_by);
    
    return $stmt->execute();
}
?>