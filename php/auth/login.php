
<?php

// ========================================
// START SESSION AND CONNECT TO DATABASE
// ========================================

session_start();

require_once __DIR__ . '/../config/db.php';


// ========================================
// LOGIN ERROR REDIRECT FUNCTION
// ========================================

function loginError($message, $username = "") {

    $url = "../../html/login.html?form=login";
    $url .= "&error=" . urlencode($message);
    $url .= "&username=" . urlencode($username);

    header("Location: " . $url);
    exit();

}


// ========================================
// CHECK REQUEST METHOD
// ========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../html/login.html");
    exit();
}


// ========================================
// GET LOGIN FORM DATA
// ========================================

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";


// ========================================
// VALIDATE EMPTY FIELDS
// ========================================

if (empty($username)) {
    loginError("Please enter your username.", $username);
}

if (empty($password)) {
    loginError("Please enter your password.", $username);
}


// ========================================
// CHECK USERNAME IN DATABASE
// ========================================

$stmt = $conn->prepare(
    "SELECT id, username, password, role FROM users WHERE username = ?"
);

if (!$stmt) {
    loginError("Something went wrong. Please try again.", $username);
}

$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();


// ========================================
// HANDLE USERNAME NOT FOUND
// ========================================

if ($result->num_rows === 0) {

    $stmt->close();
    $conn->close();

    loginError(
        "Username not found. Please check your username.",
        $username
    );
}


// ========================================
// GET USER DETAILS
// ========================================

$user = $result->fetch_assoc();


// ========================================
// VERIFY USER PASSWORD
// ========================================

if (!password_verify($password, $user["password"])) {

    $stmt->close();
    $conn->close();

    loginError(
        "Incorrect password. Please try again.",
        $username
    );
}


// ========================================
// HANDLE SUCCESSFUL LOGIN
// ========================================

// Regenerate Session ID for Security
session_regenerate_id(true);


// ========================================
// STORE USER DETAILS IN SESSION
// ========================================

$_SESSION["user_id"] = $user["id"];
$_SESSION["username"] = $user["username"];
$_SESSION["role"] = $user["role"];


// ========================================
// CLOSE DATABASE CONNECTION
// ========================================

$stmt->close();
$conn->close();


// ========================================
// REDIRECT ACCORDING TO USER ROLE
// ========================================

if ($user["role"] === "admin") {

    header("Location: ../../php/admin/dashboard.php");
    exit();

}


// ========================================
// REDIRECT NORMAL USER TO HOME PAGE
// ========================================

header("Location: ../../html/home-page.html");
exit();

?>
