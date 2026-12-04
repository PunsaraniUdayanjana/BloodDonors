
<?php

// ========================================
// START SESSION
// ========================================

session_start();


// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header("Content-Type: application/json; charset=utf-8");


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once __DIR__ . "/../config/db.php";


// ========================================
// 1. CHECK USER LOGIN
// ========================================

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

$user_id = (int) $_SESSION["user_id"];


// ========================================
// 2. VALIDATE REQUEST METHOD
// ========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}


// ========================================
// 3. GET AND VALIDATE NOTIFICATION ID
// ========================================

$notification_id = filter_input(
    INPUT_POST,
    "notification_id",
    FILTER_VALIDATE_INT
);

if (!$notification_id || $notification_id <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid notification ID."
    ]);

    exit;
}


// ========================================
// 4. MARK DONOR UPDATE NOTIFICATION AS READ
// ========================================

// Update Notification Status for the Logged-in User
$sql = "
    UPDATE donor_update_notifications
    SET is_read = 1
    WHERE notification_id = ?
      AND recipient_user_id = ?
";


// Prepare Database Query
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to process notification."
    ]);

    exit;
}


// Bind Notification ID and User ID
$stmt->bind_param("ii", $notification_id, $user_id);


// ========================================
// 5. EXECUTE NOTIFICATION UPDATE
// ========================================

if ($stmt->execute()) {

    // Return Success Response
    echo json_encode([
        "success" => true,
        "message" => "Notification marked as read."
    ]);

} else {

    // Return Failure Response
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Failed to mark notification as read."
    ]);

}


// ========================================
// 6. CLOSE DATABASE STATEMENT AND CONNECTION
// ========================================

$stmt->close();
$conn->close();

?>
