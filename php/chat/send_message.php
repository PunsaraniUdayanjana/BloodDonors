
<?php

// ========================================
// START SESSION
// ========================================

session_start();


// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header("Content-Type: application/json; charset=UTF-8");


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once __DIR__ . "/../config/db.php";


// =========================================
// 1. CHECK USER LOGIN
// =========================================

if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login to send messages."
    ]);

    exit;
}

$currentUserId = (int) $_SESSION["user_id"];


// =========================================
// 2. CHECK REQUEST METHOD
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}


// =========================================
// 3. GET AND VALIDATE JSON DATA
// =========================================

$input = json_decode(file_get_contents("php://input"), true);

$conversationId = (int) ($input["conversation_id"] ?? 0);

$messageText = trim($input["message_text"] ?? "");


// Validate Conversation ID and Message
if ($conversationId <= 0 || $messageText === "") {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Conversation and message are required."
    ]);

    exit;
}


// Validate Message Length
if (mb_strlen($messageText) > 2000) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Message cannot exceed 2000 characters."
    ]);

    exit;
}


// =========================================
// 4. VERIFY CONVERSATION ACCESS
// =========================================

$checkSql = "
    SELECT
        conversation_id,

        CASE
            WHEN user_one_id = ? THEN user_two_id
            ELSE user_one_id
        END AS other_user_id

    FROM conversations

    WHERE conversation_id = ?

    AND (
        user_one_id = ?
        OR user_two_id = ?
    )
";

$checkStmt = $conn->prepare($checkSql);

if (!$checkStmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to verify conversation."
    ]);

    exit;
}

$checkStmt->bind_param(
    "iiii",
    $currentUserId,
    $conversationId,
    $currentUserId,
    $currentUserId
);

$checkStmt->execute();

$checkResult = $checkStmt->get_result();


// Handle Unauthorized Conversation Access
if ($checkResult->num_rows === 0) {

    $checkStmt->close();

    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "You are not allowed to send messages in this conversation."
    ]);

    exit;
}


// Get Other User ID
$conversation = $checkResult->fetch_assoc();

$otherUserId = (int) $conversation["other_user_id"];

$checkStmt->close();


// =========================================
// 5. CHECK USER BLOCK STATUS
// =========================================

$blockSql = "
    SELECT block_id

    FROM blocked_users

    WHERE
        (
            blocker_user_id = ?
            AND blocked_user_id = ?
        )

        OR

        (
            blocker_user_id = ?
            AND blocked_user_id = ?
        )

    LIMIT 1
";

$blockStmt = $conn->prepare($blockSql);

if (!$blockStmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to check block status."
    ]);

    exit;
}

$blockStmt->bind_param(
    "iiii",
    $currentUserId,
    $otherUserId,
    $otherUserId,
    $currentUserId
);

$blockStmt->execute();

$blockResult = $blockStmt->get_result();


// Handle Blocked Users
if ($blockResult->num_rows > 0) {

    $blockStmt->close();

    http_response_code(403);

    echo json_encode([
        "success" => false,
        "blocked" => true,
        "message" => "You cannot send messages because one of the users has blocked the other."
    ]);

    exit;
}

$blockStmt->close();


// =========================================
// 6. INSERT MESSAGE INTO DATABASE
// =========================================

$insertSql = "
    INSERT INTO messages
    (
        conversation_id,
        sender_id,
        message_text
    )

    VALUES (?, ?, ?)
";

$insertStmt = $conn->prepare($insertSql);

if (!$insertStmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare message."
    ]);

    exit;
}

$insertStmt->bind_param(
    "iis",
    $conversationId,
    $currentUserId,
    $messageText
);


// Execute Message Insert Query
if (!$insertStmt->execute()) {

    $insertStmt->close();

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to send message."
    ]);

    exit;
}

$messageId = $insertStmt->insert_id;

$insertStmt->close();


// =========================================
// 7. UPDATE LAST MESSAGE TIME
// =========================================

$updateSql = "
    UPDATE conversations

    SET last_message_at = CURRENT_TIMESTAMP

    WHERE conversation_id = ?
";

$updateStmt = $conn->prepare($updateSql);

if ($updateStmt) {

    $updateStmt->bind_param("i", $conversationId);

    $updateStmt->execute();

    $updateStmt->close();
}


// =========================================
// 8. RETURN MESSAGE SENDING SUCCESS
// =========================================

echo json_encode([
    "success" => true,

    "message" => "Message sent successfully.",

    "message_data" => [
        "message_id" => (int) $messageId,
        "conversation_id" => $conversationId,
        "sender_id" => $currentUserId,
        "message_text" => $messageText,
        "is_read" => 0,
        "sent_at" => date("Y-m-d H:i:s")
    ]
]);


// =========================================
// 9. CLOSE DATABASE CONNECTION
// =========================================

$conn->close();

?>
