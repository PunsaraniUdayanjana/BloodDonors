
<?php

require_once __DIR__ . '/../config/db.php';

// Redirect helper for registration errors
function registerError($message, $username = "", $email = "") {

    $url = "../../html/login.html?form=register";
    $url .= "&error=" . urlencode($message);
    $url .= "&username=" . urlencode($username);
    $url .= "&email=" . urlencode($email);

    header("Location: " . $url);
    exit();
}

// Check request method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../html/login.html");
    exit();
}

// Get form data
$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Validate empty fields
if (empty($username) || empty($email) || empty($password)) {
    registerError("Please fill in all fields.", $username, $email);
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    registerError("Invalid email address.", $username, $email);
}

// Validate password length
if (strlen($password) < 8) {
    registerError(
        "Password must contain at least 8 characters.",
        $username,
        $email
    );
}

// Check existing username or email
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

if ($result->num_rows > 0) {

    $check->close();

    registerError(
        "Username or email already exists.",
        $username,
        $email
    );
}

$check->close();

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert user into database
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

// Execute registration
if ($stmt->execute()) {

    $stmt->close();
    $conn->close();

    // Registration successful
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
