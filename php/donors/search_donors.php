
<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/db.php";

// Read JSON data from frontend
$data = json_decode(file_get_contents("php://input"), true);

$blood_group = trim($data["blood_group"] ?? "");
$district = trim($data["district"] ?? "");
$town = trim($data["town"] ?? "");


// Validate input
if ($blood_group === "" || $district === "" || $town === "") {

    echo json_encode([
        "success" => false,
        "message" => "Blood group, district and town are required."
    ]);

    exit;
}


try {

    // ---------------------------------------
    // 1. Find matching donors
    // Blood group + Town + District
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

    $matching_stmt = $conn->prepare($matching_sql);

    if (!$matching_stmt) {
        throw new Exception("Matching query preparation failed.");
    }

    $town_pattern = "%" . $town . "%";
    $district_pattern = "%" . $district . "%";

    $matching_stmt->bind_param(
        "sss",
        $blood_group,
        $town_pattern,
        $district_pattern
    );

    $matching_stmt->execute();

    $matching_result = $matching_stmt->get_result();

    $matching_donors = [];

    while ($row = $matching_result->fetch_assoc()) {

        $matching_donors[] = $row;

    }

    $matching_stmt->close();


     // ---------------------------------------
    // 2. Find other donors in selected district
    // Same blood group + district
    // Exclude matching donors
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

    $other_stmt = $conn->prepare($other_sql);

    if (!$other_stmt) {
        throw new Exception("Other donors query preparation failed.");
    }

    $other_stmt->bind_param(
        "ss",
        $blood_group,
        $district_pattern
    );

    $other_stmt->execute();

    $other_result = $other_stmt->get_result();

    $other_donors = [];

    // Matching donor IDs
    $matching_ids = array_column($matching_donors, "donor_id");

    while ($row = $other_result->fetch_assoc()) {

        // Exclude matching donors already displayed
        if (!in_array($row["donor_id"], $matching_ids)) {

            $other_donors[] = $row;

        }

    }

    $other_stmt->close();


    // ---------------------------------------
    // 3. Send results to frontend
    // ---------------------------------------

    echo json_encode([
        "success" => true,
        "matching_donors" => $matching_donors,
        "other_donors" => $other_donors
    ]);

} catch (Exception $e) {

    error_log("Donor search error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to search donors at the moment."
    ]);

}

?>
