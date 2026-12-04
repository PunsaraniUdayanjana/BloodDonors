
<?php

// ========================================
// START SESSION
// ========================================

session_start();


// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header("Content-Type: application/json");


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once "../config/db.php";


// =====================================
// 1. CHECK DATABASE CONNECTION
// =====================================

if ($conn->connect_error) {

    echo json_encode([
        "success" => false,
        "message" => "Database connection failed."
    ]);

    exit;
}


// =====================================
// 2. GET CURRENT LOGGED-IN USER
// =====================================

$current_user_id = isset($_SESSION["user_id"])
    ? (int) $_SESSION["user_id"]
    : 0;


// =====================================
// 3. GET ALL DONATION CAMP POSTS
// =====================================

// Retrieve Camp Details and Identify Post Owners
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


// Prepare Database Query
$stmt = $conn->prepare($sql);


if (!$stmt) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare camp query."
    ]);

    exit;
}


// Bind Current User ID
$stmt->bind_param("i", $current_user_id);


// Execute Database Query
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
// 4. FETCH AND PROCESS CAMP DATA
// =====================================

while ($row = $result->fetch_assoc()) {

    // Convert Owner Status to Integer
    $row["is_owner"] = (int) $row["is_owner"];

    // Convert Camp ID to Integer
    $row["camp_id"] = (int) $row["camp_id"];

    // Build Image URL Relative to HTML Folder
    $row["poster_image"] =
        "../" . ltrim($row["poster_image"], "/");

    // Add Camp Details to the Result Array
    $camps[] = $row;
}


// =====================================
// 5. RETURN SUCCESS RESPONSE
// =====================================

echo json_encode([

    "success" => true,

    "camps" => $camps

], JSON_UNESCAPED_UNICODE);


// =====================================
// 6. CLOSE DATABASE STATEMENT AND CONNECTION
// =====================================

$stmt->close();

$conn->close();

?>
