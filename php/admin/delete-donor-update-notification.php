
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
// VALIDATE POST REQUEST
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage-system-records.php?status=invalid");
    exit();
}


// =========================================
// VALIDATE CSRF TOKEN
// =========================================

if (
    !isset($_POST["csrf_token"]) ||
    !hash_equals(
        $_SESSION["csrf_token"] ?? "",
        $_POST["csrf_token"]
    )
) {
    header("Location: manage-system-records.php?status=invalid");
    exit();
}


// =========================================
// GET AND VALIDATE NOTIFICATION ID
// =========================================

$notificationID = filter_input(
    INPUT_POST,
    "notification_id",
    FILTER_VALIDATE_INT
);

if (!$notificationID || $notificationID <= 0) {
    header("Location: manage-system-records.php?status=invalid");
    exit();
}


// =========================================
// CHECK WHETHER NOTIFICATION EXISTS
// =========================================

$checkStmt = $conn->prepare(
    "SELECT notification_id
     FROM donor_update_notifications
     WHERE notification_id = ?"
);

if (!$checkStmt) {
    header("Location: manage-system-records.php?status=error");
    exit();
}

// Execute Notification Existence Check
$checkStmt->bind_param("i", $notificationID);
$checkStmt->execute();

$checkResult = $checkStmt->get_result();


// Handle Notification Not Found
if ($checkResult->num_rows === 0) {

    $checkStmt->close();
    $conn->close();

    header("Location: manage-system-records.php?status=notfound");
    exit();
}

$checkStmt->close();


// =========================================
// DELETE SELECTED NOTIFICATION
// =========================================

$deleteStmt = $conn->prepare(
    "DELETE FROM donor_update_notifications
     WHERE notification_id = ?"
);

if (!$deleteStmt) {
    $conn->close();
    header("Location: manage-system-records.php?status=error");
    exit();
}


// Execute Notification Deletion
$deleteStmt->bind_param("i", $notificationID);


// =========================================
// HANDLE NOTIFICATION DELETION RESULT
// =========================================

if ($deleteStmt->execute() && $deleteStmt->affected_rows === 1) {

    // Close Statement and Database Connection
    $deleteStmt->close();
    $conn->close();

    // Redirect After Successful Deletion
    header("Location: manage-system-records.php?status=notification_deleted");
    exit();

} else {

    // Close Statement and Database Connection
    $deleteStmt->close();
    $conn->close();

    // Redirect When Deletion Fails
    header("Location: manage-system-records.php?status=error");
    exit();
}

?>
