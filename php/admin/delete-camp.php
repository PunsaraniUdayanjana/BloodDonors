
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
    header("Location: manage-system-records.php");
    exit();
}


// =========================================
// VALIDATE CSRF TOKEN
// =========================================

$csrfToken = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $csrfToken)
) {
    header("Location: manage-system-records.php?status=invalid");
    exit();
}


// =========================================
// VALIDATE DONATION CAMP ID
// =========================================

$campId = filter_input(INPUT_POST, "camp_id", FILTER_VALIDATE_INT);

if (!$campId || $campId <= 0) {
    header("Location: manage-system-records.php?status=invalid");
    exit();
}


// =========================================
// GET CAMP POSTER IMAGE FROM DATABASE
// =========================================

$checkStmt = $conn->prepare(
    "SELECT poster_image FROM donation_camps WHERE camp_id = ?"
);

if (!$checkStmt) {
    header("Location: manage-system-records.php?status=error");
    exit();
}

$checkStmt->bind_param("i", $campId);
$checkStmt->execute();

$result = $checkStmt->get_result();


// Check Whether the Camp Exists
if ($result->num_rows === 0) {
    $checkStmt->close();
    $conn->close();

    header("Location: manage-system-records.php?status=notfound");
    exit();
}


// Get the Camp Poster Path
$camp = $result->fetch_assoc();
$posterImage = $camp["poster_image"] ?? "";

$checkStmt->close();


// =========================================
// DELETE DONATION CAMP FROM DATABASE
// =========================================

$conn->begin_transaction();

try {

    // Prepare Camp Deletion Query
    $deleteStmt = $conn->prepare(
        "DELETE FROM donation_camps WHERE camp_id = ?"
    );

    if (!$deleteStmt) {
        throw new Exception("Delete query preparation failed.");
    }

    // Execute Camp Deletion
    $deleteStmt->bind_param("i", $campId);

    if (!$deleteStmt->execute()) {
        throw new Exception("Camp deletion failed.");
    }

    $deleteStmt->close();


    // Commit Database Transaction
    $conn->commit();


    // =========================================
    // DELETE CAMP POSTER IMAGE SAFELY
    // =========================================

    if ($posterImage !== "") {

        // Get the Upload Directory Path
        $uploadDirectory = realpath(
            __DIR__ . '/../../uploads/camps'
        );

        // Get the Actual Poster Image Path
        $imagePath = realpath(
            __DIR__ . '/../../' . $posterImage
        );

        // Verify Image Location Before Deletion
        if (
            $uploadDirectory !== false &&
            $imagePath !== false &&
            strpos(
                $imagePath,
                $uploadDirectory . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_file($imagePath)
        ) {
            unlink($imagePath);
        }
    }


    // =========================================
    // CLOSE DATABASE CONNECTION AND REDIRECT
    // =========================================

    $conn->close();

    header("Location: manage-system-records.php?status=deleted");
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
    header("Location: manage-system-records.php?status=error");
    exit();
}

?>
