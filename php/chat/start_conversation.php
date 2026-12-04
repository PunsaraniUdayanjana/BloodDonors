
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

// Require Login
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login to start a conversation."
    ]);

    exit;
}

$current_user_id = (int) $_SESSION["user_id"];


// ========================================
// 2. GET AND VALIDATE JSON REQUEST DATA
// ========================================

// Read JSON Request
$data = json_decode(file_get_contents("php://input"), true);

$donor_id = isset($data["donor_id"])
    ? (int) $data["donor_id"]
    : 0;


// Validate Donor ID
if ($donor_id <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid donor."
    ]);

    exit;
}


// ========================================
// 3. GET DONOR AND LINKED USER DETAILS
// ========================================

// Find Donor, Linked User Account and Profile Images
$stmt = $conn->prepare("
    SELECT
        d.donor_id,
        d.user_id,
        d.full_name,
        COALESCE(
            NULLIF(d.profile_image, ''),
            NULLIF(u.profile_image, '')
        ) AS profile_image
    FROM donors d
    INNER JOIN users u
        ON u.id = d.user_id
    WHERE d.donor_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $donor_id);
$stmt->execute();

$donorResult = $stmt->get_result();
$donor = $donorResult->fetch_assoc();

$stmt->close();


// Handle Donor Without a Linked User Account
if (!$donor || empty($donor["user_id"])) {
    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "This donor is not linked to a user account."
    ]);

    exit;
}

$target_user_id = (int) $donor["user_id"];


// ========================================
// 4. PREVENT USERS FROM CHATTING WITH THEMSELVES
// ========================================

if ($current_user_id === $target_user_id) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "You cannot start a chat with yourself."
    ]);

    exit;
}


// ========================================
// 5. CHECK BLOCK STATUS BETWEEN USERS
// ========================================

// Check if Either User Has Blocked the Other
$blockCheck = $conn->prepare("
    SELECT block_id
    FROM blocked_users
    WHERE (blocker_user_id = ? AND blocked_user_id = ?)
       OR (blocker_user_id = ? AND blocked_user_id = ?)
    LIMIT 1
");

$blockCheck->bind_param(
    "iiii",
    $current_user_id,
    $target_user_id,
    $target_user_id,
    $current_user_id
);

$blockCheck->execute();

$blockResult = $blockCheck->get_result();
$isBlocked = $blockResult->num_rows > 0;

$blockCheck->close();


// Handle Blocked Users
if ($isBlocked) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "A chat cannot be started with this user."
    ]);

    exit;
}


// ========================================
// 6. NORMALIZE USER IDs
// ========================================

// Normalize User IDs to Avoid Duplicate Conversations
$user_one_id = min($current_user_id, $target_user_id);
$user_two_id = max($current_user_id, $target_user_id);


// ========================================
// 7. CHECK EXISTING CONVERSATION
// ========================================

$stmt = $conn->prepare("
    SELECT conversation_id
    FROM conversations
    WHERE user_one_id = ?
      AND user_two_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $user_one_id, $user_two_id);
$stmt->execute();

$result = $stmt->get_result();
$conversation = $result->fetch_assoc();

$stmt->close();


// ========================================
// 8. OPEN OR CREATE CONVERSATION
// ========================================

if ($conversation) {

    // Open Existing Conversation
    $conversation_id = (int) $conversation["conversation_id"];

} else {

    // ========================================
    // CREATE NEW CONVERSATION
    // ========================================

    $stmt = $conn->prepare("
        INSERT IGNORE INTO conversations
        (user_one_id, user_two_id, donor_id, created_by)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iiii",
        $user_one_id,
        $user_two_id,
        $donor_id,
        $current_user_id
    );

    $stmt->execute();
    $stmt->close();


    // ========================================
    // RETRIEVE CREATED CONVERSATION
    // ========================================

    $stmt = $conn->prepare("
        SELECT conversation_id
        FROM conversations
        WHERE user_one_id = ?
          AND user_two_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("ii", $user_one_id, $user_two_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $conversation = $result->fetch_assoc();

    $stmt->close();


    // Handle Conversation Creation Failure
    if (!$conversation) {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Unable to create conversation."
        ]);

        exit;
    }

    $conversation_id = (int) $conversation["conversation_id"];
}


// ========================================
// 9. RETURN CONVERSATION DETAILS
// ========================================

// Send Successful Conversation Response
echo json_encode([
    "success" => true,
    "conversation_id" => $conversation_id,
    "other_user_id" => $target_user_id,
    "other_user_name" => $donor["full_name"],
    "profile_image" => $donor["profile_image"],
    "message" => "Conversation opened successfully."
]);


// ========================================
// 10. CLOSE DATABASE CONNECTION
// ========================================

$conn->close();

?>
