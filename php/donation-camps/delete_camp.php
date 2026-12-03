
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
        "message" => "Please login to delete a camp post."
    ]);

    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =====================================
// GET CAMP ID
// =====================================

$camp_id = isset($_POST["camp_id"])
    ? (int) $_POST["camp_id"]
    : 0;

if ($camp_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid camp post."
    ]);

    exit;
}


// =====================================
// GET POSTER IMAGE
// =====================================

$select = $conn->prepare("
    SELECT poster_image
    FROM donation_camps
    WHERE camp_id = ? AND user_id = ?
");

if (!$select) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare delete request."
    ]);

    exit;
}

$select->bind_param("ii", $camp_id, $user_id);
$select->execute();

$result = $select->get_result();

if ($result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "message" => "Camp post not found or you do not have permission to delete it."
    ]);

    $select->close();
    $conn->close();

    exit;
}

$camp = $result->fetch_assoc();

$poster_image = $camp["poster_image"];

$select->close();


// =====================================
// DELETE CAMP POST
// =====================================

$delete = $conn->prepare("
    DELETE FROM donation_camps
    WHERE camp_id = ? AND user_id = ?
");

if (!$delete) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare delete operation."
    ]);

    exit;
}

$delete->bind_param("ii", $camp_id, $user_id);

if ($delete->execute() && $delete->affected_rows > 0) {

    // Delete associated poster image
    $image_path = realpath(
        __DIR__ . "/../../" . $poster_image
    );

    $upload_directory = realpath(
        __DIR__ . "/../../uploads/camps"
    );

    if (
        $image_path !== false &&
        $upload_directory !== false &&
        strpos(
            $image_path,
            $upload_directory . DIRECTORY_SEPARATOR
        ) === 0 &&
        is_file($image_path)
    ) {
        unlink($image_path);
    }

    echo json_encode([
        "success" => true,
        "message" => "Donation camp post deleted successfully."
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete camp post."
    ]);
}


$delete->close();

$conn->close();

?>
