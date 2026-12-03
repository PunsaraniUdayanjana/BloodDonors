
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";

// Require login
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login to start a conversation."
    ]);

    exit;
}

$current_user_id = (int) $_SESSION["user_id"];

// Read JSON request
$data = json_decode(file_get_contents("php://input"), true);

$donor_id = isset($data["donor_id"])
    ? (int) $data["donor_id"]
    : 0;

if ($donor_id <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid donor."
    ]);

    exit;
}

// Find donor, linked user account and profile images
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

if (!$donor || empty($donor["user_id"])) {
    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "This donor is not linked to a user account."
    ]);

    exit;
}

$target_user_id = (int) $donor["user_id"];

// Prevent chatting with yourself
if ($current_user_id === $target_user_id) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "You cannot start a chat with yourself."
    ]);

    exit;
}

// Check if either user has blocked the other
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

if ($isBlocked) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "A chat cannot be started with this user."
    ]);

    exit;
}

// Normalize user IDs to avoid duplicate conversations
$user_one_id = min($current_user_id, $target_user_id);
$user_two_id = max($current_user_id, $target_user_id);

// Find existing conversation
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

if ($conversation) {

    $conversation_id = (int) $conversation["conversation_id"];

} else {

    // Create a new conversation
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

    // Retrieve conversation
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

// Success
echo json_encode([
    "success" => true,
    "conversation_id" => $conversation_id,
    "other_user_id" => $target_user_id,
    "other_user_name" => $donor["full_name"],
    "profile_image" => $donor["profile_image"],
    "message" => "Conversation opened successfully."
]);

$conn->close();

?>
