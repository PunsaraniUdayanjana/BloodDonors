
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
// 1. GET LOGGED-IN USER ID
// ========================================

$user_id = $_SESSION["user_id"] ?? null;


// ========================================
// 2. RETRIEVE ALL DONOR RECORDS
// ========================================

// Retrieve Donor Details in Descending Order
$query = "SELECT
            donor_id,
            user_id,
            full_name,
            age,
            blood_group,
            weight,
            last_donated_date,
            town_district,
            illnesses,
            profile_image,
            created_at
          FROM donors
          ORDER BY donor_id DESC";

$result = $conn->query($query);


// Check Database Query Result
if (!$result) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve donors."
    ]);

    exit;
}


// ========================================
// 3. FETCH AND PROCESS DONOR DATA
// ========================================

$donors = [];

while ($row = $result->fetch_assoc()) {

    // Check Whether the Donor Belongs to Logged-in User
    $row["is_owner"] = (
        $user_id !== null &&
        $row["user_id"] !== null &&
        (int)$row["user_id"] === (int)$user_id
    );

    // Remove User ID from Public Response
    unset($row["user_id"]);

    // Add Donor Details to the Result Array
    $donors[] = $row;
}


// ========================================
// 4. RETURN SUCCESS RESPONSE
// ========================================

echo json_encode([
    "success" => true,
    "donors" => $donors
]);


// ========================================
// 5. CLOSE DATABASE CONNECTION
// ========================================

$conn->close();

?>
