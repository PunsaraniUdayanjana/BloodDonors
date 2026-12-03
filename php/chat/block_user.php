
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";

// =========================================
// 1. CHECK LOGIN
// =========================================

if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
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
// 3. GET JSON DATA
// =========================================

$input = json_decode(file_get_contents("php://input"), true);

$otherUserId = (int) ($input["other_user_id"] ?? 0);

$action = $input["action"] ?? "";

if ($otherUserId <= 0 || $otherUserId === $currentUserId) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid user."
    ]);

    exit;
}

if (!in_array($action, ["block", "unblock"], true)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid action."
    ]);

    exit;
}


// =========================================
// 4. CHECK OTHER USER
// =========================================

$userSql = "
    SELECT id
    FROM users
    WHERE id = ?
";

$userStmt = $conn->prepare($userSql);

$userStmt->bind_param("i", $otherUserId);

$userStmt->execute();

$userResult = $userStmt->get_result();

if ($userResult->num_rows === 0) {

    $userStmt->close();

    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "User not found."
    ]);

    exit;
}

$userStmt->close();


// =========================================
// 5. BLOCK USER
// =========================================

if ($action === "block") {

    $sql = "
        INSERT IGNORE INTO blocked_users
        (
            blocker_user_id,
            blocked_user_id
        )

        VALUES (?, ?)
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ii",
        $currentUserId,
        $otherUserId
    );

    if ($stmt->execute()) {

        echo json_encode([
            "success" => true,
            "action" => "block",
            "message" => "User blocked successfully."
        ]);

    } else {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Unable to block user."
        ]);
    }

    $stmt->close();
}


// =========================================
// 6. UNBLOCK USER
// =========================================

if ($action === "unblock") {

    $sql = "
        DELETE FROM blocked_users

        WHERE blocker_user_id = ?

        AND blocked_user_id = ?
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ii",
        $currentUserId,
        $otherUserId
    );

    if ($stmt->execute()) {

        echo json_encode([
            "success" => true,
            "action" => "unblock",
            "message" => "User unblocked successfully."
        ]);

    } else {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Unable to unblock user."
        ]);
    }

    $stmt->close();
}

$conn->close();

?>
