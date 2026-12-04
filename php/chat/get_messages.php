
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


// ========================================
// 1. CHECK USER LOGIN
// ========================================

if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login to access your chats."
    ]);

    exit;
}

$currentUserId = (int) $_SESSION["user_id"];


// ========================================
// 2. GET AND VALIDATE CONVERSATION ID
// ========================================

$conversationId = (int) ($_GET["conversation_id"] ?? 0);

if ($conversationId <= 0) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid conversation ID."
    ]);

    exit;
}


// ========================================
// 3. VERIFY CONVERSATION ACCESS AND IDENTIFY OTHER USER
// ========================================

$checkSql = "
    SELECT
        conversation_id,
        CASE
            WHEN user_one_id = ? THEN user_two_id
            ELSE user_one_id
        END AS other_user_id
    FROM conversations
    WHERE conversation_id = ?
    AND (user_one_id = ? OR user_two_id = ?)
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
        "message" => "You are not allowed to access this conversation."
    ]);

    exit;
}


// Get Other User ID
$conversation = $checkResult->fetch_assoc();

$otherUserId = (int) $conversation["other_user_id"];

$checkStmt->close();


// ========================================
// 4. GET CONVERSATION MESSAGES
// ========================================

$sql = "
    SELECT
        m.message_id,
        m.conversation_id,
        m.sender_id,
        m.message_text,
        m.is_read,
        m.sent_at,

        u.username AS sender_name,
        u.profile_image AS sender_profile_image

    FROM messages m

    INNER JOIN users u
        ON m.sender_id = u.id

    WHERE m.conversation_id = ?

    ORDER BY m.sent_at ASC, m.message_id ASC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare messages query."
    ]);

    exit;
}

$stmt->bind_param("i", $conversationId);

$stmt->execute();

$result = $stmt->get_result();


// ========================================
// 5. FETCH AND PROCESS MESSAGES
// ========================================

$messages = [];

while ($row = $result->fetch_assoc()) {

    // Convert Message Details to Integer Values
    $row["message_id"] = (int) $row["message_id"];

    $row["conversation_id"] = (int) $row["conversation_id"];

    $row["sender_id"] = (int) $row["sender_id"];

    $row["is_read"] = (int) $row["is_read"];

    $messages[] = $row;
}

$stmt->close();


// ========================================
// 6. MARK RECEIVED MESSAGES AS READ
// ========================================

$readSql = "
    UPDATE messages
    SET is_read = 1
    WHERE conversation_id = ?
    AND sender_id = ?
    AND is_read = 0
";

$readStmt = $conn->prepare($readSql);

if ($readStmt) {

    $readStmt->bind_param(
        "ii",
        $conversationId,
        $otherUserId
    );

    $readStmt->execute();

    $readStmt->close();
}


// ========================================
// 7. RETURN MESSAGE DATA AS JSON
// ========================================

echo json_encode([

    "success" => true,

    "current_user_id" => $currentUserId,

    "messages" => $messages

]);


// ========================================
// 8. CLOSE DATABASE CONNECTION
// ========================================

$conn->close();

?>
