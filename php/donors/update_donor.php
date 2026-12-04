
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

$user_id = (int) $_SESSION["user_id"];


// ========================================
// 2. VALIDATE REQUEST METHOD
// ========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}


// ========================================
// 3. GET DONOR FORM DATA
// ========================================

$donor_id = filter_input(INPUT_POST, "donor_id", FILTER_VALIDATE_INT);
$full_name = trim($_POST["full_name"] ?? "");
$age = filter_input(INPUT_POST, "age", FILTER_VALIDATE_INT);
$blood_group = trim($_POST["blood_group"] ?? "");
$weight = filter_input(INPUT_POST, "weight", FILTER_VALIDATE_FLOAT);
$nic = trim($_POST["nic"] ?? "");
$contact_number = trim($_POST["contact_number"] ?? "");
$last_donated_date = trim($_POST["last_donated_date"] ?? "");
$town_district = trim($_POST["town_district"] ?? "");
$illnesses = trim($_POST["illnesses"] ?? "");


// ========================================
// 4. VALIDATE REQUIRED FIELDS
// ========================================

if (
    !$donor_id ||
    $donor_id <= 0 ||
    $full_name === "" ||
    $age === false ||
    $weight === false ||
    $blood_group === "" ||
    $nic === "" ||
    $contact_number === "" ||
    $last_donated_date === "" ||
    $town_district === ""
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please fill in all required fields correctly."
    ]);
    exit;
}


// ========================================
// 5. VALIDATE AGE
// ========================================

if ($age < 18 || $age > 60) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Age must be between 18 and 60."
    ]);
    exit;
}


// ========================================
// 6. VALIDATE WEIGHT
// ========================================

if ($weight < 50) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Weight must be at least 50 kg."
    ]);
    exit;
}


// ========================================
// 7. VALIDATE BLOOD GROUP
// ========================================

$allowed_blood_groups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

if (!in_array($blood_group, $allowed_blood_groups, true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid blood group."
    ]);
    exit;
}


// ========================================
// 8. VALIDATE CONTACT NUMBER
// ========================================

if (!preg_match('/^(?:\+94|0)?7[0-9]{8}$/', $contact_number)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid Sri Lankan mobile number."
    ]);
    exit;
}


// ========================================
// 9. VALIDATE NIC NUMBER
// ========================================

if (!preg_match('/^(?:[0-9]{9}[vVxX]|[0-9]{12})$/', $nic)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid NIC number."
    ]);
    exit;
}


// ========================================
// 10. VALIDATE LAST DONATION DATE
// ========================================

$date_object = DateTime::createFromFormat('Y-m-d', $last_donated_date);

if (!$date_object || $date_object->format('Y-m-d') !== $last_donated_date) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid last donated date."
    ]);
    exit;
}

$today = new DateTime('today');

// Check whether the donation date is in the future
if ($date_object > $today) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Last donated date cannot be in the future."
    ]);
    exit;
}


// ========================================
// 11. CHECK DONOR OWNERSHIP
// ========================================

// Verify that the donor belongs to the logged-in user
$check_query = "SELECT donor_id FROM donors
                WHERE donor_id = ?
                AND user_id = ?";

$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param("ii", $donor_id, $user_id);
$check_stmt->execute();

$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Donor not found or access denied."
    ]);
    $check_stmt->close();
    exit;
}

$check_stmt->close();


// ========================================
// 12. CHECK DUPLICATE NIC NUMBER
// ========================================

// Check whether the NIC belongs to another donor
$nic_query = "SELECT donor_id FROM donors
              WHERE nic = ?
              AND donor_id != ?";

$nic_stmt = $conn->prepare($nic_query);
$nic_stmt->bind_param("si", $nic, $donor_id);
$nic_stmt->execute();

$nic_result = $nic_stmt->get_result();

if ($nic_result->num_rows > 0) {
    http_response_code(409);
    echo json_encode([
        "success" => false,
        "message" => "This NIC number is already registered."
    ]);
    $nic_stmt->close();
    exit;
}

$nic_stmt->close();


// ========================================
// 13. PREPARE DONOR DETAILS UPDATE
// ========================================

$update_query = "UPDATE donors SET
                    full_name = ?,
                    age = ?,
                    blood_group = ?,
                    weight = ?,
                    nic = ?,
                    contact_number = ?,
                    last_donated_date = ?,
                    town_district = ?,
                    illnesses = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE donor_id = ?
                    AND user_id = ?";

$update_stmt = $conn->prepare($update_query);

// Check whether the update query was prepared successfully
if (!$update_stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare update request."
    ]);
    exit;
}


// ========================================
// 14. BIND DONOR DATA AND EXECUTE UPDATE
// ========================================

$update_stmt->bind_param(
    "sisdsssssii",
    $full_name,
    $age,
    $blood_group,
    $weight,
    $nic,
    $contact_number,
    $last_donated_date,
    $town_district,
    $illnesses,
    $donor_id,
    $user_id
);


// ========================================
// 15. RETURN UPDATE RESPONSE
// ========================================

if ($update_stmt->execute()) {

    // Return success response
    echo json_encode([
        "success" => true,
        "message" => "Donor details updated successfully."
    ]);

} else {

    // Return failure response
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to update donor details."
    ]);

}


// ========================================
// 16. CLOSE DATABASE CONNECTIONS
// ========================================

$update_stmt->close();
$conn->close();

?>
