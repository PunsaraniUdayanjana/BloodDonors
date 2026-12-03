<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

// Get logged-in user ID
$user_id = $_SESSION["user_id"] ?? null;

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

if (!$result) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve donors."
    ]);

    exit;
}

$donors = [];

while ($row = $result->fetch_assoc()) {

    // Check whether the donor belongs to logged-in user
    $row["is_owner"] = (
        $user_id !== null &&
        $row["user_id"] !== null &&
        (int)$row["user_id"] === (int)$user_id
    );

    // Remove user_id from public response
    unset($row["user_id"]);

    $donors[] = $row;
}

echo json_encode([
    "success" => true,
    "donors" => $donors
]);

$conn->close();
?>