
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
        "message" => "Please login to view your profile."
    ]);
    exit;
}

$user_id = $_SESSION["user_id"];

// =========================================
// 2. GET USER DETAILS
// =========================================

$sql = "SELECT id, username, email, created_at, profile_image
        FROM users
        WHERE id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "User not found."
    ]);
    exit;
}

$user = $result->fetch_assoc();

$stmt->close();

// =========================================
// 3. CHECK REGISTERED DONOR STATUS
// =========================================

$donor_sql = "SELECT donor_id
              FROM donors
              WHERE user_id = ?
              LIMIT 1";

$donor_stmt = $conn->prepare($donor_sql);
$donor_stmt->bind_param("i", $user_id);
$donor_stmt->execute();

$donor_result = $donor_stmt->get_result();

$is_donor = $donor_result->num_rows > 0;

$donor_stmt->close();

// =========================================
// 4. PROFILE IMAGE PATH
// =========================================

$profile_image = null;

if (!empty($user["profile_image"])) {
    $profile_image = "../" . ltrim($user["profile_image"], "/");
}

// =========================================
// 5. SEND RESPONSE
// =========================================

echo json_encode([
    "success" => true,

    "user" => [
        "id" => $user["id"],
        "username" => $user["username"],
        "email" => $user["email"],
        "created_at" => $user["created_at"],
        "profile_image" => $profile_image,
        "is_donor" => $is_donor
    ]
]);

$conn->close();

?>
