
<?php

session_start();

header("Content-Type: application/json");

require_once "../config/db.php";


// =====================================
// CHECK DATABASE CONNECTION
// =====================================

if ($conn->connect_error) {

    echo json_encode([
        "success" => false,
        "message" => "Database connection failed."
    ]);

    exit;
}


// =====================================
// GET CURRENT LOGGED-IN USER
// =====================================

$current_user_id = isset($_SESSION["user_id"])
    ? (int) $_SESSION["user_id"]
    : 0;


// =====================================
// GET ALL DONATION CAMP POSTS
// =====================================

$sql = "
    SELECT
        dc.camp_id,
        dc.user_id,
        dc.camp_name,
        dc.organizer_name,
        dc.contact_number,
        dc.camp_date,
        dc.camp_time,
        dc.location,
        dc.description,
        dc.poster_image,
        dc.created_at,

        CASE
            WHEN dc.user_id = ? THEN 1
            ELSE 0
        END AS is_owner

    FROM donation_camps dc

    ORDER BY dc.created_at DESC
";


$stmt = $conn->prepare($sql);


if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare camp query."
    ]);

    exit;
}


$stmt->bind_param("i", $current_user_id);


if (!$stmt->execute()) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve donation camps."
    ]);

    $stmt->close();
    $conn->close();

    exit;
}


$result = $stmt->get_result();

$camps = [];


// =====================================
// FETCH CAMP DATA
// =====================================

while ($row = $result->fetch_assoc()) {

    // Convert owner status to integer
    $row["is_owner"] = (int) $row["is_owner"];

    // Convert camp ID to integer
    $row["camp_id"] = (int) $row["camp_id"];

    // Build image URL relative to html folder
    $row["poster_image"] =
        "../" . ltrim($row["poster_image"], "/");

    $camps[] = $row;
}


// =====================================
// SUCCESS RESPONSE
// =====================================

echo json_encode([

    "success" => true,

    "camps" => $camps

], JSON_UNESCAPED_UNICODE);


$stmt->close();

$conn->close();

?>
