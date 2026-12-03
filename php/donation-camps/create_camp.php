
<?php
session_start();

header("Content-Type: application/json");

require_once "../config/db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login to publish a camp."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// Validate required fields
$camp_name = trim($_POST["campName"] ?? "");
$organizer_name = trim($_POST["organizerName"] ?? "");
$contact_number = trim($_POST["contactNumber"] ?? "");
$camp_date = trim($_POST["campDate"] ?? "");
$camp_time = trim($_POST["campTime"] ?? "");
$location = trim($_POST["campLocation"] ?? "");
$description = trim($_POST["campDescription"] ?? "");

$poster = $_FILES["campPoster"] ?? null;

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
// VALIDATE CAMP POSTER
// =====================================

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

if ($poster["error"] !== UPLOAD_ERR_OK) {

    echo json_encode([
        "success" => false,
        "message" => "Poster upload failed. Error code: " . $poster["error"]
    ]);

    exit;
}

// Validate image MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $finfo->file($poster["tmp_name"]);

$allowed_types = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/webp" => "webp"
];

if (!isset($allowed_types[$mime_type])) {
    echo json_encode([
        "success" => false,
        "message" => "Only JPG, PNG and WEBP images are allowed."
    ]);
    exit;
}

// Create upload directory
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

// Generate a unique filename
$extension = $allowed_types[$mime_type];
$filename = bin2hex(random_bytes(16)) . "." . $extension;

$poster_path = $upload_dir . $filename;

// Move uploaded poster
if (!move_uploaded_file($poster["tmp_name"], $poster_path)) {
    echo json_encode([
        "success" => false,
        "message" => "Poster upload failed."
    ]);
    exit;
}

// Relative path saved in database
$db_poster_path = "uploads/camps/" . $filename;

$conn->begin_transaction();

try {

    // Insert camp post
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

    // Notify EVERY registered user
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

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Donation camp published successfully!",
        "camp_id" => $camp_id
    ]);

} catch (Exception $e) {

    $conn->rollback();

    // Remove uploaded poster if database operation failed
    if (file_exists($poster_path)) {
        unlink($poster_path);
    }

    error_log("Create Camp Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to publish camp. Please try again."
    ]);
}

$conn->close();
?>
