
<?php

// ========================================
// START SESSION
// ========================================

session_start();


// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header("Content-Type: application/json");


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once __DIR__ . "/../config/db.php";


// =========================================
// 1. CHECK USER LOGIN
// =========================================

if (!isset($_SESSION["user_id"])) {

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =========================================
// 2. VALIDATE REQUEST METHOD
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}


// =========================================
// 3. GET AND VALIDATE NOTIFICATION ID
// =========================================

$notification_id = (int) ($_POST["notification_id"] ?? 0);

if ($notification_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid notification ID."
    ]);

    exit;
}


// =========================================
// 4. PREPARE NOTIFICATION UPDATE QUERY
// =========================================

// Mark the notification as read only for its recipient
$sql = "
    UPDATE emergency_notifications
    SET is_read = 1
    WHERE notification_id = ?
      AND recipient_user_id = ?
      AND is_read = 0
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Database query preparation failed."
    ]);

    exit;
}


// =========================================
// 5. EXECUTE NOTIFICATION UPDATE
// =========================================

$stmt->bind_param("ii", $notification_id, $user_id);

if ($stmt->execute()) {

    // Return success response
    echo json_encode([
        "success" => true,
        "message" => "Notification marked as read."
    ]);

} else {

    // Return failure response
    echo json_encode([
        "success" => false,
        "message" => "Failed to update notification."
    ]);

}


// =========================================
// 6. CLOSE DATABASE CONNECTIONS
// =========================================

$stmt->close();
$conn->close();

?>
