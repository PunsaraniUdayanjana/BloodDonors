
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
// 2. GET AND VALIDATE REQUEST ID
// =========================================

$request_id = (int) ($_GET["request_id"] ?? 0);

if ($request_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request ID."
    ]);

    exit;
}


// =========================================
// 3. RETRIEVE ACTIVE EMERGENCY REQUEST DETAILS
// Only the notification recipient can view
// =========================================

$sql = "
    SELECT
        er.request_id,
        er.requester_user_id,
        er.requester_name,
        er.age,
        er.blood_group,
        er.location,
        er.hospital,
        er.contact_number,
        er.additional_details,
        er.status,
        er.created_at

    FROM emergency_requests er

    INNER JOIN emergency_notifications en
        ON en.request_id = er.request_id

    WHERE
        er.request_id = ?
        AND en.recipient_user_id = ?
        AND er.status = 'active'
";


// Prepare database query
$stmt = $conn->prepare($sql);

if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Database query preparation failed."
    ]);

    exit;
}


// Bind request ID and logged-in user ID
$stmt->bind_param("ii", $request_id, $user_id);


// Execute query and retrieve request details
$stmt->execute();

$result = $stmt->get_result();

$request = $result->fetch_assoc();


// Close database resources
$stmt->close();

$conn->close();


// =========================================
// 4. CHECK REQUEST AVAILABILITY AND ACCESS
// =========================================

if (!$request) {

    echo json_encode([
        "success" => false,
        "message" => "Emergency request not found, inactive, or access denied."
    ]);

    exit;
}


// =========================================
// 5. RETURN EMERGENCY REQUEST DETAILS
// =========================================

echo json_encode([
    "success" => true,
    "request" => $request
], JSON_UNESCAPED_UNICODE);

?>
