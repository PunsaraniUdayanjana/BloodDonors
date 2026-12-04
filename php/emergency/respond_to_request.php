
<?php

// =========================================
// START SESSION
// =========================================

session_start();


// =========================================
// SET JSON RESPONSE HEADER
// =========================================

header("Content-Type: application/json");


// =========================================
// CONNECT TO DATABASE
// =========================================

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
// 3. GET AND VALIDATE EMERGENCY REQUEST ID
// =========================================

$request_id = (int) ($_POST["request_id"] ?? 0);

if ($request_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid emergency request."
    ]);

    exit;
}


// =========================================
// 4. CHECK REGISTERED DONOR STATUS
// =========================================

$donor_sql = "
    SELECT donor_id
    FROM donors
    WHERE user_id = ?
    LIMIT 1
";

$donor_stmt = $conn->prepare($donor_sql);

if (!$donor_stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Database query preparation failed."
    ]);

    exit;
}

$donor_stmt->bind_param("i", $user_id);

$donor_stmt->execute();

$donor_result = $donor_stmt->get_result();

$donor = $donor_result->fetch_assoc();

$donor_stmt->close();


if (!$donor) {

    echo json_encode([
        "success" => false,
        "message" => "Only registered donors can respond to emergency requests."
    ]);

    $conn->close();
    exit;
}

$donor_id = (int) $donor["donor_id"];


// =========================================
// 5. VERIFY REQUEST ACCESS AND GET REQUESTER
// =========================================

$request_sql = "
    SELECT
        er.request_id,
        er.requester_user_id

    FROM emergency_requests er

    INNER JOIN emergency_notifications en
        ON en.request_id = er.request_id

    WHERE
        er.request_id = ?
        AND en.recipient_user_id = ?
        AND er.requester_user_id != ?
        AND er.status = 'active'

    LIMIT 1
";

$request_stmt = $conn->prepare($request_sql);

if (!$request_stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to verify emergency request."
    ]);

    $conn->close();
    exit;
}

$request_stmt->bind_param(
    "iii",
    $request_id,
    $user_id,
    $user_id
);

$request_stmt->execute();

$request_result = $request_stmt->get_result();

$valid_request = $request_result->fetch_assoc();

$request_stmt->close();


if (!$valid_request) {

    echo json_encode([
        "success" => false,
        "message" => "Emergency request is unavailable or you are not authorized to respond."
    ]);

    $conn->close();
    exit;
}

$requester_user_id = (int) $valid_request["requester_user_id"];


// =========================================
// 6. START DATABASE TRANSACTION
// =========================================

$conn->begin_transaction();


// =========================================
// 7. INSERT DONOR RESPONSE
// =========================================

$insert_sql = "
    INSERT INTO emergency_responses
    (
        request_id,
        donor_id,
        response_status
    )
    VALUES (?, ?, 'accepted')
";

$insert_stmt = $conn->prepare($insert_sql);

if (!$insert_stmt) {

    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare donor response."
    ]);

    $conn->close();
    exit;
}

$insert_stmt->bind_param(
    "ii",
    $request_id,
    $donor_id
);


if (!$insert_stmt->execute()) {

    $error_number = $insert_stmt->errno;

    $insert_stmt->close();

    $conn->rollback();

    if ($error_number === 1062) {

        echo json_encode([
            "success" => false,
            "message" => "You have already responded to this request."
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Failed to save your response."
        ]);

    }

    $conn->close();
    exit;
}

$insert_stmt->close();


// =========================================
// 8. SEND NOTIFICATION TO REQUESTER
// =========================================

$notification_sql = "
    INSERT INTO emergency_notifications
    (
        request_id,
        recipient_user_id,
        notification_type,
        is_read
    )
    VALUES (?, ?, 'response', 0)

    ON DUPLICATE KEY UPDATE
        notification_type = 'response',
        is_read = 0,
        created_at = CURRENT_TIMESTAMP
";

$notification_stmt = $conn->prepare($notification_sql);

if (!$notification_stmt) {

    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare response notification."
    ]);

    $conn->close();
    exit;
}

$notification_stmt->bind_param(
    "ii",
    $request_id,
    $requester_user_id
);


if (!$notification_stmt->execute()) {

    $notification_stmt->close();

    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => "Failed to send response notification."
    ]);

    $conn->close();
    exit;
}

$notification_stmt->close();


// =========================================
// 9. COMMIT DATABASE TRANSACTION
// =========================================

if ($conn->commit()) {

    echo json_encode([
        "success" => true,
        "message" => "You have successfully responded to this emergency request."
    ]);

} else {

    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => "Failed to complete the response."
    ]);

}


// =========================================
// 10. CLOSE DATABASE CONNECTION
// =========================================

$conn->close();

?>
