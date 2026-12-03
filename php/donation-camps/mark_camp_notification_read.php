
<?php

session_start();

header("Content-Type: application/json");

require_once __DIR__ . "/../config/db.php";

// 1. Check login
if (!isset($_SESSION["user_id"])) {

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

$user_id = (int) $_SESSION["user_id"];

// 2. Check request method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}

// 3. Get notification ID
$notification_id = (int) ($_POST["notification_id"] ?? 0);

if ($notification_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid notification ID."
    ]);

    exit;
}

// 4. Mark camp notification as read
$sql = "
    UPDATE camp_notifications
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

$stmt->bind_param("ii", $notification_id, $user_id);

if ($stmt->execute()) {

    echo json_encode([
        "success" => true,
        "message" => "Camp notification marked as read."
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Failed to update camp notification."
    ]);

}

$stmt->close();
$conn->close();

?>
