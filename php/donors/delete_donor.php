
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

// Check login
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in first."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

// Get donor ID
$donor_id = filter_input(INPUT_POST, "donor_id", FILTER_VALIDATE_INT);

if (!$donor_id || $donor_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid donor ID."
    ]);
    exit;
}

// Check ownership before deleting
$query = "DELETE FROM donors
          WHERE donor_id = ?
          AND user_id = ?";

$stmt = $conn->prepare($query);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare delete request."
    ]);
    exit;
}

$stmt->bind_param("ii", $donor_id, $user_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Donor deleted successfully."
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Donor not found or access denied."
        ]);
    }

} else {

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to delete donor."
    ]);

}

$stmt->close();
$conn->close();

?>
