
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
        "message" => "Please login to change your password."
    ]);

    exit;
}

$user_id = $_SESSION["user_id"];


// =========================================
// 2. GET PASSWORD FORM DATA
// =========================================

$current_password = $_POST["current_password"] ?? "";
$new_password = $_POST["new_password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";


// =========================================
// 3. VALIDATE PASSWORD INPUTS
// =========================================

if (
    empty($current_password) ||
    empty($new_password) ||
    empty($confirm_password)
) {

    echo json_encode([
        "success" => false,
        "message" => "Please fill in all password fields."
    ]);

    exit;
}


// =========================================
// 4. VALIDATE NEW PASSWORD LENGTH
// =========================================

if (strlen($new_password) < 8) {

    echo json_encode([
        "success" => false,
        "message" => "New password must contain at least 8 characters."
    ]);

    exit;
}


// =========================================
// 5. CHECK PASSWORD CONFIRMATION
// =========================================

if ($new_password !== $confirm_password) {

    echo json_encode([
        "success" => false,
        "message" => "New password and confirm password do not match."
    ]);

    exit;
}


// =========================================
// 6. CHECK NEW PASSWORD DIFFERENCE
// =========================================

if ($current_password === $new_password) {

    echo json_encode([
        "success" => false,
        "message" => "New password must be different from your current password."
    ]);

    exit;
}


// =========================================
// 7. GET CURRENT PASSWORD FROM DATABASE
// =========================================

$sql = "SELECT password FROM users WHERE id = ? LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Database query failed."
    ]);

    exit;
}

$stmt->bind_param("i", $user_id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    $stmt->close();

    echo json_encode([
        "success" => false,
        "message" => "User account not found."
    ]);

    exit;
}

$user = $result->fetch_assoc();

$stmt->close();


// =========================================
// 8. VERIFY CURRENT PASSWORD
// =========================================

if (!password_verify($current_password, $user["password"])) {

    echo json_encode([
        "success" => false,
        "message" => "Your current password is incorrect."
    ]);

    exit;
}


// =========================================
// 9. HASH NEW PASSWORD
// =========================================

$hashed_password = password_hash(
    $new_password,
    PASSWORD_DEFAULT
);


// =========================================
// 10. UPDATE USER PASSWORD
// =========================================

$update_sql = "UPDATE users SET password = ? WHERE id = ?";

$update_stmt = $conn->prepare($update_sql);

if (!$update_stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to update password."
    ]);

    exit;
}

$update_stmt->bind_param(
    "si",
    $hashed_password,
    $user_id
);

if ($update_stmt->execute()) {

    echo json_encode([
        "success" => true,
        "message" => "Your password has been changed successfully!"
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Password update failed. Please try again."
    ]);

}

$update_stmt->close();


// =========================================
// 11. CLOSE DATABASE CONNECTION
// =========================================

$conn->close();

?>
