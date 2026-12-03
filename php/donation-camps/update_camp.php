
<?php

session_start();

header("Content-Type: application/json");

require_once "../config/db.php";


// =====================================
// CHECK LOGIN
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
// GET FORM DATA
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
// VALIDATE REQUIRED FIELDS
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
// CHECK CAMP OWNERSHIP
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

$select->bind_param("ii", $camp_id, $user_id);
$select->execute();

$result = $select->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Camp post not found or you do not have permission to edit it."
    ]);

    $select->close();
    $conn->close();
    exit;
}

$camp = $result->fetch_assoc();
$old_poster = $camp["poster_image"];

$select->close();


// =====================================
// HANDLE OPTIONAL NEW POSTER
// =====================================

$new_poster = null;

if (
    isset($_FILES["campPoster"]) &&
    $_FILES["campPoster"]["error"] !== UPLOAD_ERR_NO_FILE
) {

    $poster = $_FILES["campPoster"];

    if ($poster["error"] !== UPLOAD_ERR_OK) {
        echo json_encode([
            "success" => false,
            "message" => "Poster upload failed."
        ]);
        exit;
    }

    if ($poster["size"] > 5 * 1024 * 1024) {
        echo json_encode([
            "success" => false,
            "message" => "Poster image must be less than 5MB."
        ]);
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($poster["tmp_name"]);

    $allowed_types = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($allowed_types[$mime_type])) {
        echo json_encode([
            "success" => false,
            "message" => "Only JPG, PNG and WEBP images are allowed."
        ]);
        exit;
    }

    $upload_directory = __DIR__ . "/../../uploads/camps/";

    if (!is_dir($upload_directory)) {
        mkdir($upload_directory, 0755, true);
    }

    $file_name = "camp_" . uniqid("", true) . "." . $allowed_types[$mime_type];

    $destination = $upload_directory . $file_name;

    if (!move_uploaded_file($poster["tmp_name"], $destination)) {
        echo json_encode([
            "success" => false,
            "message" => "Unable to save the new poster image."
        ]);
        exit;
    }

    $new_poster = "uploads/camps/" . $file_name;
}


// =====================================
// UPDATE CAMP DETAILS
// =====================================

if ($new_poster !== null) {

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
        if (file_exists($destination)) {
            unlink($destination);
        }

        echo json_encode([
            "success" => false,
            "message" => "Unable to prepare camp update."
        ]);
        exit;
    }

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
// EXECUTE UPDATE
// =====================================

if ($stmt->execute()) {

    // Remove old poster only after successful update
    if ($new_poster !== null && $old_poster !== "") {

        $old_image_path = realpath(
            __DIR__ . "/../../" . $old_poster
        );

        $upload_directory = realpath(
            __DIR__ . "/../../uploads/camps"
        );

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

    echo json_encode([
        "success" => true,
        "message" => "Donation camp updated successfully."
    ]);

} else {

    // Remove newly uploaded image if database update fails
    if ($new_poster !== null && isset($destination) && file_exists($destination)) {
        unlink($destination);
    }

    echo json_encode([
        "success" => false,
        "message" => "Unable to update donation camp."
    ]);
}

$stmt->close();
$conn->close();

?>
