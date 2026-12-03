
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

// Check whether the user is logged in
if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in first."
    ]);

    exit;
}

// Get logged-in user ID
$user_id = $_SESSION["user_id"];

// Get donor ID
$donor_id = filter_input(INPUT_GET, "donor_id", FILTER_VALIDATE_INT);

if (!$donor_id || $donor_id <= 0) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid donor ID."
    ]);

    exit;
}

// Retrieve donor details belonging to the logged-in user
$query = "SELECT
            donor_id,
            full_name,
            age,
            blood_group,
            weight,
            nic,
            contact_number,
            last_donated_date,
            town_district,
            illnesses,
            profile_image
          FROM donors
          WHERE donor_id = ?
          AND user_id = ?";

$stmt = $conn->prepare($query);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare request."
    ]);

    exit;
}

$stmt->bind_param("ii", $donor_id, $user_id);

$stmt->execute();

$result = $stmt->get_result();

$donor = $result->fetch_assoc();

if (!$donor) {

    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Donor not found or access denied."
    ]);

    exit;
}

// Return donor details
echo json_encode([
    "success" => true,
    "donor" => $donor
]);

$stmt->close();
$conn->close();

?>
