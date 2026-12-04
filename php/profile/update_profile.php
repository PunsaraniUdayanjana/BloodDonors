
<?php

// =========================================
// START SESSION
// =========================================

session_start();


// =========================================
// SET JSON RESPONSE HEADER
// =========================================

header("Content-Type: application/json");


// =========================================
// CONNECT TO DATABASE
// =========================================

require_once __DIR__ . "/../config/db.php";


// =========================================
// 1. CHECK USER LOGIN
// =========================================

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =========================================
// 2. GET AND VALIDATE USERNAME
// =========================================

$username = trim($_POST["username"] ?? "");

if ($username === "") {
    echo json_encode([
        "success" => false,
        "message" => "Full name is required."
    ]);
    exit;
}

if (mb_strlen($username) > 100) {
    echo json_encode([
        "success" => false,
        "message" => "Name must not exceed 100 characters."
    ]);
    exit;
}


// =========================================
// 3. VALIDATE AND UPLOAD PROFILE IMAGE
// =========================================

$profile_image = null;
$image_uploaded = false;

if (
    isset($_FILES["profile_image"]) &&
    $_FILES["profile_image"]["error"] !== UPLOAD_ERR_NO_FILE
) {
    $file = $_FILES["profile_image"];

    // Check image upload errors
    if ($file["error"] !== UPLOAD_ERR_OK) {
        echo json_encode([
            "success" => false,
            "message" => "Profile image upload failed."
        ]);
        exit;
    }

    // Validate maximum image size (5MB)
    if ($file["size"] > 5 * 1024 * 1024) {
        echo json_encode([
            "success" => false,
            "message" => "Image size must be less than 5MB."
        ]);
        exit;
    }

    // Validate actual image MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file["tmp_name"]);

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

    // Get valid image file extension
    $extension = $allowed_types[$mime_type];

    // Create profile image upload directory
    $upload_directory = __DIR__ . "/../../uploads/profiles/";

    if (!is_dir($upload_directory)) {
        if (!mkdir($upload_directory, 0755, true)) {
            echo json_encode([
                "success" => false,
                "message" => "Could not create upload directory."
            ]);
            exit;
        }
    }

    // Generate a unique profile image filename
    $filename = "profile_" . $user_id . "_" .
                bin2hex(random_bytes(8)) . "." . $extension;

    $destination = $upload_directory . $filename;

    // Move uploaded image to the destination directory
    if (!move_uploaded_file($file["tmp_name"], $destination)) {
        echo json_encode([
            "success" => false,
            "message" => "Could not save profile image."
        ]);
        exit;
    }

    $profile_image = "uploads/profiles/" . $filename;
    $image_uploaded = true;
}


// =========================================
// 4. UPDATE USER PROFILE IN DATABASE
// =========================================

// Update username and profile image when a new image is uploaded
if ($image_uploaded) {

    $sql = "UPDATE users
            SET username = ?, profile_image = ?
            WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $username, $profile_image, $user_id);

} else {

    // Update username only when no new image is uploaded
    $sql = "UPDATE users
            SET username = ?
            WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $username, $user_id);
}

if (!$stmt || !$stmt->execute()) {

    echo json_encode([
        "success" => false,
        "message" => "Profile update failed. Please try again."
    ]);

    exit;
}

$stmt->close();
$conn->close();


// =========================================
// 5. RETURN SUCCESS RESPONSE
// =========================================

echo json_encode([
    "success" => true,
    "message" => "Profile updated successfully."
]);

?>
