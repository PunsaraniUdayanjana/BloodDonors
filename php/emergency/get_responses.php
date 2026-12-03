
<?php

session_start();

header("Content-Type: application/json");

require_once __DIR__ . "/../config/db.php";


// =========================================
// 1. CHECK USER LOGIN
// =========================================

if (!isset($_SESSION["user_id"])) {

    echo json_encode([
        "success" => false,
        "message" => "Please login to view available donors."
    ]);

    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =========================================
// 2. GET RESPONDED DONORS
// =========================================

$sql = "
    SELECT
        er.request_id,
        er.blood_group AS requested_blood_group,
        er.location AS requested_location,
        er.hospital,
        er.created_at AS request_date,

        resp.response_id,
        resp.response_status,
        resp.responded_at,

        d.donor_id,
        d.user_id AS donor_user_id,
        d.full_name,
        d.age,
        d.blood_group,
        d.weight,
        d.last_donated_date,
        d.town_district,
        d.illnesses,
        d.profile_image

    FROM emergency_responses resp

    INNER JOIN emergency_requests er
        ON resp.request_id = er.request_id

    INNER JOIN donors d
        ON resp.donor_id = d.donor_id

    WHERE
        er.requester_user_id = ?
        AND er.status = 'active'
        AND resp.response_status = 'accepted'

    ORDER BY resp.responded_at DESC
";

$stmt = $conn->prepare($sql);


if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Database query preparation failed."
    ]);

    exit;
}


// =========================================
// 3. EXECUTE QUERY
// =========================================

$stmt->bind_param("i", $user_id);

if (!$stmt->execute()) {

    echo json_encode([
        "success" => false,
        "message" => "Failed to retrieve responded donors."
    ]);

    $stmt->close();
    $conn->close();

    exit;
}


// =========================================
// 4. GET RESULTS
// =========================================

$result = $stmt->get_result();

$donors = [];

while ($row = $result->fetch_assoc()) {

    $donors[] = $row;

}


// =========================================
// 5. SEND JSON RESPONSE
// =========================================

echo json_encode([

    "success" => true,

    "count" => count($donors),

    "donors" => $donors

], JSON_UNESCAPED_UNICODE);


$stmt->close();
$conn->close();

?>
