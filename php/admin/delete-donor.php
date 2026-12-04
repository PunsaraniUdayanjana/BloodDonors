
<?php

// ========================================
// START SESSION AND CONNECT TO DATABASE
// ========================================

session_start();

require_once __DIR__ . '/../config/db.php';


// ========================================
// ADMIN ACCESS CHECK
// ========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../../html/login.html?form=login");
    exit();
}


// ========================================
// POST REQUEST CHECK
// ========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage-donors.php");
    exit();
}


// ========================================
// CSRF TOKEN VALIDATION
// ========================================

if (
    !isset($_POST["csrf_token"]) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    die("Invalid request. Please refresh the page and try again.");
}


// ========================================
// VALIDATE DONOR ID
// ========================================

$donorId = filter_input(INPUT_POST, "donor_id", FILTER_VALIDATE_INT);

if (!$donorId || $donorId <= 0) {
    header("Location: manage-donors.php?status=invalid");
    exit();
}


// ========================================
// GET DONOR RECORD FROM DATABASE
// ========================================

$stmt = $conn->prepare(
    "SELECT donor_id, profile_image FROM donors WHERE donor_id = ?"
);

if (!$stmt) {
    header("Location: manage-donors.php?status=error");
    exit();
}

// Execute Donor Record Query
$stmt->bind_param("i", $donorId);
$stmt->execute();

$result = $stmt->get_result();
$donor = $result->fetch_assoc();

$stmt->close();


// Check Whether Donor Record Exists
if (!$donor) {
    $conn->close();
    header("Location: manage-donors.php?status=notfound");
    exit();
}


// Save Image Path Before Deleting Record
$profileImage = $donor["profile_image"];


// ========================================
// DELETE DONOR RECORD
// ========================================

$conn->begin_transaction();

try {

    // Prepare Donor Deletion Query
    $deleteStmt = $conn->prepare(
        "DELETE FROM donors WHERE donor_id = ?"
    );

    if (!$deleteStmt) {
        throw new Exception("Unable to prepare delete query.");
    }

    // Execute Donor Deletion
    $deleteStmt->bind_param("i", $donorId);

    if (!$deleteStmt->execute()) {
        throw new Exception("Unable to delete donor record.");
    }

    // Verify Donor Record Deletion
    if ($deleteStmt->affected_rows !== 1) {
        throw new Exception("Donor record was not deleted.");
    }

    $deleteStmt->close();

    // Commit Database Transaction
    $conn->commit();

} catch (Throwable $e) {

    // Roll Back Transaction When Deletion Fails
    $conn->rollback();
    $conn->close();

    header("Location: manage-donors.php?status=error");
    exit();

}


// ========================================
// DELETE DONOR PROFILE IMAGE SAFELY
// ========================================

if (!empty($profileImage)) {

    // Get Project Root Directory
    $projectRoot = dirname(__DIR__, 2);

    // Get Donor Upload Directory
    $uploadDirectory = realpath(
        $projectRoot . DIRECTORY_SEPARATOR . "uploads" .
        DIRECTORY_SEPARATOR . "donors"
    );

    // Build Donor Profile Image Path
    $imagePath = $projectRoot . DIRECTORY_SEPARATOR .
        str_replace("/", DIRECTORY_SEPARATOR, $profileImage);

    $realImagePath = realpath($imagePath);

    // Delete Only Files Inside uploads/donors
    if (
        $uploadDirectory !== false &&
        $realImagePath !== false &&
        is_file($realImagePath) &&
        strpos(
            $realImagePath,
            $uploadDirectory . DIRECTORY_SEPARATOR
        ) === 0
    ) {
        unlink($realImagePath);
    }
}


// ========================================
// CLOSE DATABASE CONNECTION
// ========================================

$conn->close();


// ========================================
// REDIRECT AFTER SUCCESSFUL DELETION
// ========================================

header("Location: manage-donors.php?status=deleted");
exit();

?>
