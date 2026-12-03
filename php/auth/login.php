
<?php

session_start();

require_once __DIR__ . '/../config/db.php';


// Login Error Redirect Function
function loginError($message, $username = "") {

    $url = "../../html/login.html?form=login";
    $url .= "&error=" . urlencode($message);
    $url .= "&username=" . urlencode($username);

    header("Location: " . $url);
    exit();

}


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../html/login.html");
    exit();
}


// Get Form Data
$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";


// Validate Empty Fields
if (empty($username)) {
    loginError("Please enter your username.", $username);
}

if (empty($password)) {
    loginError("Please enter your password.", $username);
}


// Check Username in Database
$stmt = $conn->prepare(
    "SELECT id, username, password FROM users WHERE username = ?"
);

if (!$stmt) {
    loginError("Something went wrong. Please try again.", $username);
}

$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();


// Username Not Found
if ($result->num_rows === 0) {

    $stmt->close();
    $conn->close();

    loginError(
        "Username not found. Please check your username.",
        $username
    );
}


// Get User Details
$user = $result->fetch_assoc();


// Verify Password
if (!password_verify($password, $user["password"])) {

    $stmt->close();
    $conn->close();

    loginError(
        "Incorrect password. Please try again.",
        $username
    );
}


// Login Successful
$_SESSION["user_id"] = $user["id"];
$_SESSION["username"] = $user["username"];

$stmt->close();
$conn->close();


// Redirect to Home Page
header("Location: ../../html/home-page.html");
exit();

?>
