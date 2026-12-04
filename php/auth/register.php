
<?php

// ========================================
// CONNECT TO DATABASE
// ========================================

require_once __DIR__ . '/../config/db.php';


// ========================================
// REGISTRATION ERROR REDIRECT FUNCTION
// ========================================

function registerError($message, $username = "", $email = "") {

    $url = "../../html/login.html?form=register";
    $url .= "&error=" . urlencode($message);
    $url .= "&username=" . urlencode($username);
    $url .= "&email=" . urlencode($email);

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
// GET REGISTRATION FORM DATA
// ========================================

$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";


// ========================================
// VALIDATE EMPTY FIELDS
// ========================================

if (empty($username) || empty($email) || empty($password)) {
    registerError("Please fill in all fields.", $username, $email);
}


// ========================================
// VALIDATE EMAIL ADDRESS
// ========================================

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    registerError("Invalid email address.", $username, $email);
}


// ========================================
// VALIDATE PASSWORD LENGTH
// ========================================

if (strlen($password) < 8) {
    registerError(
        "Password must contain at least 8 characters.",
        $username,
        $email
    );
}


// ========================================
// CHECK EXISTING USERNAME OR EMAIL
// ========================================

$check = $conn->prepare(
    "SELECT id FROM users WHERE username = ? OR email = ?"
);

if (!$check) {
    registerError(
        "Something went wrong. Please try again.",
        $username,
        $email
    );
}

$check->bind_param("ss", $username, $email);
$check->execute();

$result = $check->get_result();


// ========================================
// HANDLE EXISTING USER DETAILS
// ========================================

if ($result->num_rows > 0) {

    $check->close();

    registerError(
        "Username or email already exists.",
        $username,
        $email
    );
}

$check->close();


// ========================================
// HASH USER PASSWORD
// ========================================

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);


// ========================================
// PREPARE USER INSERT QUERY
// ========================================

$stmt = $conn->prepare(
    "INSERT INTO users (username, email, password) VALUES (?, ?, ?)"
);

if (!$stmt) {
    registerError(
        "Registration failed. Please try again.",
        $username,
        $email
    );
}

$stmt->bind_param("sss", $username, $email, $hashedPassword);


// ========================================
// EXECUTE USER REGISTRATION
// ========================================

if ($stmt->execute()) {

    $stmt->close();
    $conn->close();

    // Redirect After Successful Registration
    header("Location: ../../html/login.html?status=registered");
    exit();

} else {

    $stmt->close();

    registerError(
        "Registration failed. Please try again.",
        $username,
        $email
    );
}

?>
