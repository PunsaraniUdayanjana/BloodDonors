
<?php

// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header("Content-Type: application/json; charset=UTF-8");


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once "../config/db.php";


// ========================================
// 1. GET SEARCH DATA FROM FRONTEND
// ========================================

// Read JSON data from frontend
$data = json_decode(file_get_contents("php://input"), true);

$blood_group = trim($data["blood_group"] ?? "");
$district = trim($data["district"] ?? "");
$town = trim($data["town"] ?? "");


// ========================================
// 2. VALIDATE SEARCH INPUTS
// ========================================

if ($blood_group === "" || $district === "" || $town === "") {

    echo json_encode([
        "success" => false,
        "message" => "Blood group, district and town are required."
    ]);

    exit;
}


// ========================================
// 3. SEARCH DONORS
// ========================================

try {

    // ---------------------------------------
    // 3.1. FIND MATCHING DONORS
    // Blood Group + Town + District
    // ---------------------------------------

    $matching_sql = "
        SELECT
            donor_id,
            full_name,
            age,
            blood_group,
            weight,
            last_donated_date,
            town_district,
            illnesses,
            profile_image

        FROM donors

        WHERE blood_group = ?
        AND town_district LIKE ?
        AND town_district LIKE ?

        ORDER BY full_name ASC
    ";

    // Prepare matching donors query
    $matching_stmt = $conn->prepare($matching_sql);

    if (!$matching_stmt) {
        throw new Exception("Matching query preparation failed.");
    }

    // Create search patterns for town and district
    $town_pattern = "%" . $town . "%";
    $district_pattern = "%" . $district . "%";

    // Bind search parameters
    $matching_stmt->bind_param(
        "sss",
        $blood_group,
        $town_pattern,
        $district_pattern
    );

    // Execute matching donors query
    $matching_stmt->execute();

    $matching_result = $matching_stmt->get_result();

    // Store matching donor records
    $matching_donors = [];

    while ($row = $matching_result->fetch_assoc()) {

        $matching_donors[] = $row;

    }

    $matching_stmt->close();


    // ---------------------------------------
    // 3.2. FIND OTHER DONORS IN SELECTED DISTRICT
    // Same Blood Group + District
    // Exclude Matching Donors
    // ---------------------------------------

    $other_sql = "
        SELECT
            donor_id,
            full_name,
            age,
            blood_group,
            weight,
            last_donated_date,
            town_district,
            illnesses,
            profile_image

        FROM donors

        WHERE blood_group = ?
        AND town_district LIKE ?

        ORDER BY full_name ASC
    ";

    // Prepare other donors query
    $other_stmt = $conn->prepare($other_sql);

    if (!$other_stmt) {
        throw new Exception("Other donors query preparation failed.");
    }

    // Bind blood group and district parameters
    $other_stmt->bind_param(
        "ss",
        $blood_group,
        $district_pattern
    );

    // Execute other donors query
    $other_stmt->execute();

    $other_result = $other_stmt->get_result();

    // Store other donor records
    $other_donors = [];

    // Get IDs of matching donors
    $matching_ids = array_column($matching_donors, "donor_id");

    while ($row = $other_result->fetch_assoc()) {

        // Exclude matching donors already displayed
        if (!in_array($row["donor_id"], $matching_ids)) {

            $other_donors[] = $row;

        }

    }

    $other_stmt->close();


    // ========================================
    // 4. SEND SEARCH RESULTS TO FRONTEND
    // ========================================

    echo json_encode([
        "success" => true,
        "matching_donors" => $matching_donors,
        "other_donors" => $other_donors
    ]);


// ========================================
// 5. HANDLE SEARCH ERRORS
// ========================================

} catch (Exception $e) {

    // Log error details for debugging
    error_log("Donor search error: " . $e->getMessage());

    http_response_code(500);

    // Return error response to frontend
    echo json_encode([
        "success" => false,
        "message" => "Unable to search donors at the moment."
    ]);

}

?>
