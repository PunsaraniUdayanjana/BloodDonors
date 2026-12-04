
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

$current_user_id = (int) $_SESSION["user_id"];


// ========================================
// 2. GET USER CONVERSATIONS
// ========================================

$sql = "
    SELECT
        c.conversation_id,

        other_user.id AS other_user_id,

        COALESCE(d.full_name, other_user.username) AS other_user_name,

        COALESCE(
            NULLIF(d.profile_image, ''),
            NULLIF(other_user.profile_image, '')
        ) AS profile_image,

        last_message.message_text AS last_message,

        last_message.sent_at AS last_message_time,

        (
            SELECT COUNT(*)
            FROM messages unread
            WHERE unread.conversation_id = c.conversation_id
              AND unread.sender_id != ?
              AND unread.is_read = 0
        ) AS unread_count,

        EXISTS (
            SELECT 1
            FROM blocked_users bu
            WHERE bu.blocker_user_id = ?
              AND bu.blocked_user_id = other_user.id
        ) AS blocked_by_me,

        EXISTS (
            SELECT 1
            FROM blocked_users bu
            WHERE bu.blocker_user_id = other_user.id
              AND bu.blocked_user_id = ?
        ) AS blocked_me

    FROM conversations c

    JOIN users other_user
        ON other_user.id = CASE
            WHEN c.user_one_id = ? THEN c.user_two_id
            ELSE c.user_one_id
        END

    LEFT JOIN donors d
        ON d.user_id = other_user.id

    LEFT JOIN messages last_message
        ON last_message.message_id = (
            SELECT m.message_id
            FROM messages m
            WHERE m.conversation_id = c.conversation_id
            ORDER BY m.sent_at DESC, m.message_id DESC
            LIMIT 1
        )

    WHERE c.user_one_id = ?
       OR c.user_two_id = ?

    ORDER BY
        COALESCE(c.last_message_at, c.created_at) DESC,
        c.conversation_id DESC
";


// ========================================
// 3. PREPARE DATABASE QUERY
// ========================================

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database query preparation failed."
    ]);

    exit;
}


// ========================================
// 4. BIND PARAMETERS AND EXECUTE QUERY
// ========================================

$stmt->bind_param(
    "iiiiii",
    $current_user_id,
    $current_user_id,
    $current_user_id,
    $current_user_id,
    $current_user_id,
    $current_user_id
);

$stmt->execute();

$result = $stmt->get_result();


// ========================================
// 5. FETCH AND PROCESS CONVERSATIONS
// ========================================

$conversations = [];

while ($row = $result->fetch_assoc()) {

    // Convert Unread Count to Integer
    $row["unread_count"] = (int) $row["unread_count"];

    // Convert Block Status Values to Boolean
    $row["blocked_by_me"] = (bool) $row["blocked_by_me"];

    $row["blocked_me"] = (bool) $row["blocked_me"];

    $conversations[] = $row;
}


// ========================================
// 6. CLOSE QUERY STATEMENT
// ========================================

$stmt->close();


// ========================================
// 7. RETURN CONVERSATION DATA AS JSON
// ========================================

echo json_encode([
    "success" => true,
    "conversations" => $conversations
]);


// ========================================
// 8. CLOSE DATABASE CONNECTION
// ========================================

$conn->close();

?>
