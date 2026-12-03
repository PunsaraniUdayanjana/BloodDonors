
<?php

session_start();

header("Content-Type: application/json");

require_once __DIR__ . "/../config/db.php";

// =========================================
// 1. CHECK USER LOGIN
// =========================================

if (!isset($_SESSION["user_id"])) {

    echo json_encode([
        "success" => false,
        "message" => "Please login to cancel this response."
    ]);

    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =========================================
// 2. CHECK REQUEST METHOD
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}


// =========================================
// 3. GET RESPONSE ID
// =========================================

$data = json_decode(file_get_contents("php://input"), true);

$response_id = isset($data["response_id"])
    ? (int) $data["response_id"]
    : 0;

if ($response_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid response ID."
    ]);

    exit;
}


// =========================================
// 4. VERIFY RESPONSE OWNER
// =========================================

$sql = "
    UPDATE emergency_responses resp

    INNER JOIN emergency_requests er
        ON resp.request_id = er.request_id

    SET resp.response_status = 'cancelled'

    WHERE
        resp.response_id = ?
        AND er.requester_user_id = ?
        AND er.status = 'active'
        AND resp.response_status = 'accepted'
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
// 5. EXECUTE UPDATE
// =========================================

$stmt->bind_param("ii", $response_id, $user_id);

if (!$stmt->execute()) {

    echo json_encode([
        "success" => false,
        "message" => "Failed to cancel donor response."
    ]);

    $stmt->close();
    $conn->close();

    exit;
}


// =========================================
// 6. CHECK RESULT
// =========================================

if ($stmt->affected_rows > 0) {

    echo json_encode([
        "success" => true,
        "message" => "Donor response cancelled successfully."
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Response not found or already cancelled."
    ]);

}

$stmt->close();
$conn->close();

?>
