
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


// =====================================
// 1. CHECK USER LOGIN
// =====================================

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login to update a camp post."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =====================================
// 2. GET CAMP FORM DATA
// =====================================

$camp_id = isset($_POST["camp_id"]) ? (int) $_POST["camp_id"] : 0;

$camp_name = trim($_POST["campName"] ?? "");
$organizer_name = trim($_POST["organizerName"] ?? "");
$contact_number = trim($_POST["contactNumber"] ?? "");
$camp_date = trim($_POST["campDate"] ?? "");
$camp_time = trim($_POST["campTime"] ?? "");
$location = trim($_POST["campLocation"] ?? "");
$description = trim($_POST["campDescription"] ?? "");


// =====================================
// 3. VALIDATE REQUIRED FIELDS
// =====================================

if (
    $camp_id <= 0 ||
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
// 4. CHECK CAMP OWNERSHIP
// =====================================

$select = $conn->prepare("
    SELECT poster_image
    FROM donation_camps
    WHERE camp_id = ? AND user_id = ?
");

if (!$select) {
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare camp query."
    ]);
    exit;
}


// Retrieve Camp Details
$select->bind_param("ii", $camp_id, $user_id);
$select->execute();

$result = $select->get_result();


// Verify Camp Ownership
if ($result->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Camp post not found or you do not have permission to edit it."
    ]);

    $select->close();
    $conn->close();
    exit;
}


// Get Existing Poster Image
$camp = $result->fetch_assoc();
$old_poster = $camp["poster_image"];

$select->close();


// =====================================
// 5. HANDLE OPTIONAL NEW POSTER UPLOAD
// =====================================

$new_poster = null;

if (
    isset($_FILES["campPoster"]) &&
    $_FILES["campPoster"]["error"] !== UPLOAD_ERR_NO_FILE
) {

    $poster = $_FILES["campPoster"];


    // Check Poster Upload Errors
    if ($poster["error"] !== UPLOAD_ERR_OK) {
        echo json_encode([
            "success" => false,
            "message" => "Poster upload failed."
        ]);
        exit;
    }


    // Validate Poster File Size
    if ($poster["size"] > 5 * 1024 * 1024) {
        echo json_encode([
            "success" => false,
            "message" => "Poster image must be less than 5MB."
        ]);
        exit;
    }


    // Detect Poster MIME Type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($poster["tmp_name"]);


    // Define Allowed Image Types
    $allowed_types = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];


    // Validate Poster Image Type
    if (!isset($allowed_types[$mime_type])) {
        echo json_encode([
            "success" => false,
            "message" => "Only JPG, PNG and WEBP images are allowed."
        ]);
        exit;
    }


    // Create Poster Upload Directory
    $upload_directory = __DIR__ . "/../../uploads/camps/";

    if (!is_dir($upload_directory)) {
        mkdir($upload_directory, 0755, true);
    }


    // Generate Unique Poster Filename
    $file_name = "camp_" . uniqid("", true) . "." . $allowed_types[$mime_type];

    $destination = $upload_directory . $file_name;


    // Move Uploaded Poster
    if (!move_uploaded_file($poster["tmp_name"], $destination)) {
        echo json_encode([
            "success" => false,
            "message" => "Unable to save the new poster image."
        ]);
        exit;
    }


    // Store New Poster Database Path
    $new_poster = "uploads/camps/" . $file_name;
}


// =====================================
// 6. PREPARE CAMP DETAILS UPDATE
// =====================================

if ($new_poster !== null) {

    // Update Camp Details Including New Poster
    $sql = "
        UPDATE donation_camps
        SET
            camp_name = ?,
            organizer_name = ?,
            contact_number = ?,
            camp_date = ?,
            camp_time = ?,
            location = ?,
            description = ?,
            poster_image = ?
        WHERE camp_id = ? AND user_id = ?
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {

        // Remove Newly Uploaded Poster if Query Preparation Fails
        if (file_exists($destination)) {
            unlink($destination);
        }

        echo json_encode([
            "success" => false,
            "message" => "Unable to prepare camp update."
        ]);
        exit;
    }


    // Bind Camp Details and New Poster Path
    $stmt->bind_param(
        "ssssssssii",
        $camp_name,
        $organizer_name,
        $contact_number,
        $camp_date,
        $camp_time,
        $location,
        $description,
        $new_poster,
        $camp_id,
        $user_id
    );

} else {

    // Update Camp Details Without Changing Existing Poster
    $sql = "
        UPDATE donation_camps
        SET
            camp_name = ?,
            organizer_name = ?,
            contact_number = ?,
            camp_date = ?,
            camp_time = ?,
            location = ?,
            description = ?
        WHERE camp_id = ? AND user_id = ?
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        echo json_encode([
            "success" => false,
            "message" => "Unable to prepare camp update."
        ]);
        exit;
    }


    // Bind Camp Details Without Poster Path
    $stmt->bind_param(
        "sssssssii",
        $camp_name,
        $organizer_name,
        $contact_number,
        $camp_date,
        $camp_time,
        $location,
        $description,
        $camp_id,
        $user_id
    );
}


// =====================================
// 7. EXECUTE CAMP DETAILS UPDATE
// =====================================

if ($stmt->execute()) {

    // ========================================
    // REMOVE OLD POSTER AFTER SUCCESSFUL UPDATE
    // ========================================

    if ($new_poster !== null && $old_poster !== "") {

        $old_image_path = realpath(
            __DIR__ . "/../../" . $old_poster
        );

        $upload_directory = realpath(
            __DIR__ . "/../../uploads/camps"
        );


        // Verify Old Poster Location Before Deleting
        if (
            $old_image_path !== false &&
            $upload_directory !== false &&
            strpos(
                $old_image_path,
                $upload_directory . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_file($old_image_path)
        ) {
            unlink($old_image_path);
        }
    }


    // ========================================
    // RETURN SUCCESS RESPONSE
    // ========================================

    echo json_encode([
        "success" => true,
        "message" => "Donation camp updated successfully."
    ]);

} else {

    // ========================================
    // REMOVE NEW POSTER IF DATABASE UPDATE FAILS
    // ========================================

    if ($new_poster !== null && isset($destination) && file_exists($destination)) {
        unlink($destination);
    }


    // ========================================
    // RETURN FAILURE RESPONSE
    // ========================================

    echo json_encode([
        "success" => false,
        "message" => "Unable to update donation camp."
    ]);
}


// ========================================
// 8. CLOSE DATABASE STATEMENT AND CONNECTION
// ========================================

$stmt->close();
$conn->close();

?>
