
<?php

// =========================================
// START SESSION AND CONNECT TO DATABASE
// =========================================

session_start();

require_once __DIR__ . '/../config/db.php';


// =========================================
// CHECK ADMIN ACCESS
// =========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../../html/login.html?form=login");
    exit();
}


// =========================================
// ALLOW POST REQUESTS ONLY
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage-users.php");
    exit();
}


// =========================================
// VALIDATE CSRF TOKEN
// =========================================

if (
    !isset($_POST["csrf_token"]) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    die("Invalid request. Please refresh the page and try again.");
}


// =========================================
// GET AND VALIDATE USER ID
// =========================================

$userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);

if (!$userId || $userId <= 0) {
    header("Location: manage-users.php?status=invalid");
    exit();
}


// =========================================
// PREVENT DELETING THE CURRENTLY LOGGED-IN ADMIN
// =========================================

if ($userId === (int) $_SESSION["user_id"]) {
    header("Location: manage-users.php?status=self");
    exit();
}


// =========================================
// GET TARGET USER DETAILS FROM DATABASE
// =========================================

$stmt = $conn->prepare(
    "SELECT id, role, profile_image FROM users WHERE id = ?"
);

if (!$stmt) {
    die("Something went wrong. Please try again.");
}

// Execute User Search Query
$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();


// =========================================
// CHECK WHETHER USER EXISTS
// =========================================

if (!$user) {
    header("Location: manage-users.php?status=notfound");
    exit();
}


// =========================================
// PREVENT DELETING ANOTHER ADMIN ACCOUNT
// =========================================

if ($user["role"] === "admin") {
    header("Location: manage-users.php?status=admin");
    exit();
}


// =========================================
// STORE PROFILE IMAGE PATH FOR CLEANUP
// =========================================

// Save Image Path Before Deleting User Record
$profileImage = $user["profile_image"];


// =========================================
// DELETE USER ACCOUNT USING TRANSACTION
// =========================================

$conn->begin_transaction();

try {

    // Prepare User Account Deletion Query
    $deleteStmt = $conn->prepare(
        "DELETE FROM users WHERE id = ? AND role = 'user'"
    );

    if (!$deleteStmt) {
        throw new Exception("Unable to prepare delete query.");
    }

    // Execute User Account Deletion
    $deleteStmt->bind_param("i", $userId);

    if (!$deleteStmt->execute()) {
        throw new Exception("Unable to delete user account.");
    }

    // Verify User Account Deletion
    if ($deleteStmt->affected_rows !== 1) {
        throw new Exception("User account was not deleted.");
    }

    $deleteStmt->close();

    // Commit Database Transaction
    $conn->commit();

} catch (Throwable $e) {

    // Roll Back Transaction When Deletion Fails
    $conn->rollback();
    $conn->close();

    header("Location: manage-users.php?status=error");
    exit();
}


// =========================================
// DELETE USER PROFILE IMAGE SAFELY
// =========================================

// Delete Profile Image Only After Successful Database Deletion
if (!empty($profileImage)) {

    // Get Project Root Directory
    $projectRoot = dirname(__DIR__, 2);

    // Get Profiles Upload Directory
    $profilesDirectory = realpath(
        $projectRoot . DIRECTORY_SEPARATOR . "uploads" .
        DIRECTORY_SEPARATOR . "profiles"
    );

    // Build User Profile Image Path
    $imagePath = $projectRoot . DIRECTORY_SEPARATOR .
        str_replace("/", DIRECTORY_SEPARATOR, $profileImage);

    $realImagePath = realpath($imagePath);

    // Verify Image Location Before Deletion
    if (
        $profilesDirectory !== false &&
        $realImagePath !== false &&
        is_file($realImagePath) &&
        strpos(
            $realImagePath,
            $profilesDirectory . DIRECTORY_SEPARATOR
        ) === 0
    ) {
        unlink($realImagePath);
    }
}


// =========================================
// CLOSE DATABASE CONNECTION
// =========================================

$conn->close();


// =========================================
// REDIRECT AFTER SUCCESSFUL DELETION
// =========================================

header("Location: manage-users.php?status=deleted");
exit();

?>
