
<?php

// ========================================
// START SESSION
// ========================================

session_start();


// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header('Content-Type: application/json; charset=utf-8');


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once __DIR__ . '/../config/db.php';


// ========================================
// 1. CHECK USER LOGIN
// ========================================

if (!isset($_SESSION["user_id"])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in first."
    ]);

    exit;
}


// ========================================
// 2. GET LOGGED-IN USER ID
// ========================================

$user_id = $_SESSION["user_id"];


// ========================================
// 3. GET AND VALIDATE DONOR ID
// ========================================

$donor_id = filter_input(INPUT_GET, "donor_id", FILTER_VALIDATE_INT);

if (!$donor_id || $donor_id <= 0) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid donor ID."
    ]);

    exit;
}


// ========================================
// 4. RETRIEVE DONOR DETAILS
// ========================================

// Retrieve Only the Donor Record Belonging to the Logged-in User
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


// Prepare Database Query
$stmt = $conn->prepare($query);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare request."
    ]);

    exit;
}


// Bind Donor ID and User ID
$stmt->bind_param("ii", $donor_id, $user_id);


// Execute Query and Retrieve Donor Details
$stmt->execute();

$result = $stmt->get_result();

$donor = $result->fetch_assoc();


// ========================================
// 5. CHECK DONOR RECORD AVAILABILITY
// ========================================

if (!$donor) {

    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Donor not found or access denied."
    ]);

    exit;
}


// ========================================
// 6. RETURN DONOR DETAILS
// ========================================

echo json_encode([
    "success" => true,
    "donor" => $donor
]);


// ========================================
// 7. CLOSE DATABASE STATEMENT AND CONNECTION
// ========================================

$stmt->close();
$conn->close();

?>
