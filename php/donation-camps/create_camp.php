
<?php

// ========================================
// START SESSION
// ========================================

session_start();


// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header("Content-Type: application/json");


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once "../config/db.php";


// ========================================
// 1. CHECK USER LOGIN
// ========================================

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login to publish a camp."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];


// ========================================
// 2. GET AND VALIDATE CAMP FORM DATA
// ========================================

// Get Camp Details
$camp_name = trim($_POST["campName"] ?? "");
$organizer_name = trim($_POST["organizerName"] ?? "");
$contact_number = trim($_POST["contactNumber"] ?? "");
$camp_date = trim($_POST["campDate"] ?? "");
$camp_time = trim($_POST["campTime"] ?? "");
$location = trim($_POST["campLocation"] ?? "");
$description = trim($_POST["campDescription"] ?? "");

$poster = $_FILES["campPoster"] ?? null;


// Validate Required Fields
if (
    $camp_name === "" ||
    $organizer_name === "" ||
    $contact_number === "" ||
    $camp_date === "" ||
    $camp_time === "" ||
    $location === ""
) {
    echo json_encode([
        "success" => false,
        "message" => "Please fill in all required fields."
    ]);
    exit;
}


// =====================================
// 3. VALIDATE CAMP POSTER
// =====================================

// Check Whether a Poster Was Uploaded
if (
    !isset($_FILES["campPoster"]) ||
    $_FILES["campPoster"]["error"] === UPLOAD_ERR_NO_FILE
) {
    echo json_encode([
        "success" => false,
        "message" => "Please upload a camp poster."
    ]);
    exit;
}

$poster = $_FILES["campPoster"];


// Check Poster Upload Errors
if ($poster["error"] !== UPLOAD_ERR_OK) {

    echo json_encode([
        "success" => false,
        "message" => "Poster upload failed. Error code: " . $poster["error"]
    ]);

    exit;
}


// =====================================
// 4. VALIDATE POSTER IMAGE TYPE
// =====================================

// Detect Image MIME Type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $finfo->file($poster["tmp_name"]);


// Define Allowed Image Types
$allowed_types = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/webp" => "webp"
];


// Check Whether the Image Type Is Allowed
if (!isset($allowed_types[$mime_type])) {
    echo json_encode([
        "success" => false,
        "message" => "Only JPG, PNG and WEBP images are allowed."
    ]);
    exit;
}


// =====================================
// 5. CREATE POSTER UPLOAD DIRECTORY
// =====================================

$upload_dir = __DIR__ . "/../../uploads/camps/";

if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        echo json_encode([
            "success" => false,
            "message" => "Unable to create upload directory."
        ]);
        exit;
    }
}


// =====================================
// 6. GENERATE UNIQUE POSTER FILENAME
// =====================================

$extension = $allowed_types[$mime_type];
$filename = bin2hex(random_bytes(16)) . "." . $extension;

$poster_path = $upload_dir . $filename;


// =====================================
// 7. MOVE UPLOADED POSTER
// =====================================

if (!move_uploaded_file($poster["tmp_name"], $poster_path)) {
    echo json_encode([
        "success" => false,
        "message" => "Poster upload failed."
    ]);
    exit;
}


// Get Relative Poster Path for Database
$db_poster_path = "uploads/camps/" . $filename;


// =====================================
// 8. START DATABASE TRANSACTION
// =====================================

$conn->begin_transaction();

try {

    // ========================================
    // INSERT DONATION CAMP POST
    // ========================================

    $stmt = $conn->prepare("
        INSERT INTO donation_camps
        (
            user_id,
            camp_name,
            organizer_name,
            contact_number,
            camp_date,
            camp_time,
            location,
            description,
            poster_image
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception("Unable to prepare camp query.");
    }

    $stmt->bind_param(
        "issssssss",
        $user_id,
        $camp_name,
        $organizer_name,
        $contact_number,
        $camp_date,
        $camp_time,
        $location,
        $description,
        $db_poster_path
    );

    if (!$stmt->execute()) {
        throw new Exception("Unable to save camp post.");
    }

    $camp_id = $conn->insert_id;
    $stmt->close();


    // ========================================
    // SEND NOTIFICATIONS TO EVERY REGISTERED USER
    // ========================================

    $notification_stmt = $conn->prepare("
        INSERT INTO camp_notifications
        (camp_id, recipient_user_id)
        SELECT ?, id
        FROM users
    ");

    if (!$notification_stmt) {
        throw new Exception("Unable to prepare notifications.");
    }

    $notification_stmt->bind_param("i", $camp_id);

    if (!$notification_stmt->execute()) {
        throw new Exception("Unable to send camp notifications.");
    }

    $notification_stmt->close();


    // ========================================
    // COMMIT DATABASE TRANSACTION
    // ========================================

    $conn->commit();


    // ========================================
    // RETURN SUCCESS RESPONSE
    // ========================================

    echo json_encode([
        "success" => true,
        "message" => "Donation camp published successfully!",
        "camp_id" => $camp_id
    ]);

} catch (Exception $e) {

    // ========================================
    // ROLLBACK DATABASE TRANSACTION
    // ========================================

    $conn->rollback();


    // ========================================
    // REMOVE POSTER IF DATABASE OPERATION FAILED
    // ========================================

    if (file_exists($poster_path)) {
        unlink($poster_path);
    }


    // ========================================
    // LOG ERROR AND RETURN FAILURE RESPONSE
    // ========================================

    error_log("Create Camp Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to publish camp. Please try again."
    ]);
}


// ========================================
// CLOSE DATABASE CONNECTION
// ========================================

$conn->close();

?>
