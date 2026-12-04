
<?php

// =========================================
// START SESSION AND CONNECT TO DATABASE
// =========================================

session_start();

require_once __DIR__ . '/../config/db.php';


// =========================================
// ADMIN ACCESS CHECK
// =========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../../html/login.html?form=login");
    exit();
}


// =========================================
// POST REQUEST CHECK
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage-emergency-requests.php");
    exit();
}


// =========================================
// CSRF TOKEN VALIDATION
// =========================================

$csrfToken = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $csrfToken)
) {
    header("Location: manage-emergency-requests.php?status=invalid");
    exit();
}


// =========================================
// VALIDATE EMERGENCY REQUEST ID
// =========================================

$requestId = filter_input(INPUT_POST, "request_id", FILTER_VALIDATE_INT);

if (!$requestId || $requestId <= 0) {
    header("Location: manage-emergency-requests.php?status=invalid");
    exit();
}


// =========================================
// CHECK WHETHER EMERGENCY REQUEST EXISTS
// =========================================

$checkStmt = $conn->prepare(
    "SELECT request_id FROM emergency_requests WHERE request_id = ?"
);

if (!$checkStmt) {
    header("Location: manage-emergency-requests.php?status=error");
    exit();
}

// Execute Request Existence Check
$checkStmt->bind_param("i", $requestId);
$checkStmt->execute();

$result = $checkStmt->get_result();


// Handle Request Not Found
if ($result->num_rows === 0) {
    $checkStmt->close();
    $conn->close();

    header("Location: manage-emergency-requests.php?status=notfound");
    exit();
}

$checkStmt->close();


// =========================================
// DELETE EMERGENCY REQUEST
// =========================================

$conn->begin_transaction();

try {

    // Prepare Emergency Request Deletion Query
    $deleteStmt = $conn->prepare(
        "DELETE FROM emergency_requests WHERE request_id = ?"
    );

    if (!$deleteStmt) {
        throw new Exception("Delete query preparation failed.");
    }

    // Execute Emergency Request Deletion
    $deleteStmt->bind_param("i", $requestId);

    if (!$deleteStmt->execute()) {
        throw new Exception("Emergency request deletion failed.");
    }

    $deleteStmt->close();


    // =========================================
    // COMMIT TRANSACTION AND CLOSE CONNECTION
    // =========================================

    $conn->commit();

    $conn->close();


    // =========================================
    // REDIRECT AFTER SUCCESSFUL DELETION
    // =========================================

    header("Location: manage-emergency-requests.php?status=deleted");
    exit();


// =========================================
// HANDLE DELETION ERRORS
// =========================================

} catch (Exception $e) {

    // Roll Back Database Transaction
    $conn->rollback();

    // Close Database Connection
    $conn->close();

    // Redirect with Error Status
    header("Location: manage-emergency-requests.php?status=error");
    exit();
}

?>
