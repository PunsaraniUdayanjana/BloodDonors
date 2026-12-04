
<?php

// =========================================
// START SESSION
// =========================================

session_start();


// =========================================
// SET JSON RESPONSE HEADER
// =========================================

header("Content-Type: application/json");


// =========================================
// CONNECT TO DATABASE
// =========================================

require_once __DIR__ . "/../config/db.php";


// =========================================
// 1. CHECK USER LOGIN
// =========================================

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login to submit an emergency request."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =========================================
// 2. VALIDATE REQUEST METHOD
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}


// =========================================
// 3. GET EMERGENCY REQUEST FORM DATA
// =========================================

$name = trim($_POST["name"] ?? "");
$age = (int) ($_POST["age"] ?? 0);
$blood_group = trim($_POST["bloodGroup"] ?? "");
$location = trim($_POST["location"] ?? "");
$hospital = trim($_POST["hospital"] ?? "");
$contact_number = trim($_POST["contactNumber"] ?? "");
$additional_details = trim($_POST["additionaldetails"] ?? "");


// =========================================
// 4. VALIDATE REQUIRED FORM FIELDS
// =========================================

$allowed_blood_groups = [
    "A+", "A-", "B+", "B-",
    "AB+", "AB-", "O+", "O-"
];

if (
    $name === "" ||
    $age < 1 ||
    $age > 120 ||
    !in_array($blood_group, $allowed_blood_groups, true) ||
    $location === "" ||
    $hospital === "" ||
    $contact_number === ""
) {
    echo json_encode([
        "success" => false,
        "message" => "Please provide valid information in all required fields."
    ]);
    exit;
}


// =========================================
// 5. INSERT EMERGENCY REQUEST
// =========================================

$sql = "INSERT INTO emergency_requests
        (
            requester_user_id,
            requester_name,
            age,
            blood_group,
            location,
            hospital,
            contact_number,
            additional_details
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Database query preparation failed."
    ]);
    exit;
}

$stmt->bind_param(
    "isisssss",
    $user_id,
    $name,
    $age,
    $blood_group,
    $location,
    $hospital,
    $contact_number,
    $additional_details
);

if (!$stmt->execute()) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to submit emergency request."
    ]);

    $stmt->close();
    $conn->close();
    exit;
}


// =========================================
// 6. GET NEWLY CREATED REQUEST ID
// =========================================

$request_id = $conn->insert_id;

$stmt->close();


// =========================================
// 7. GET ALL REGISTERED DONORS
// =========================================

$donor_sql = "
    SELECT DISTINCT user_id
    FROM donors
    WHERE user_id IS NOT NULL
      AND user_id != ?
";

$donor_stmt = $conn->prepare($donor_sql);

if (!$donor_stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Request saved, but donor notification query failed."
    ]);

    $conn->close();
    exit;
}

$donor_stmt->bind_param("i", $user_id);
$donor_stmt->execute();

$donor_result = $donor_stmt->get_result();


// =========================================
// 8. PREPARE DONOR NOTIFICATION INSERTION
// =========================================

$notification_sql = "
    INSERT IGNORE INTO emergency_notifications
    (request_id, recipient_user_id, notification_type)
    VALUES (?, ?, 'emergency')
";

$notification_stmt = $conn->prepare($notification_sql);

if (!$notification_stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Request saved, but notification creation failed."
    ]);

    $donor_stmt->close();
    $conn->close();
    exit;
}


// =========================================
// 9. SEND NOTIFICATIONS TO ALL REGISTERED DONORS
// =========================================

$notification_count = 0;

while ($donor = $donor_result->fetch_assoc()) {

    $recipient_user_id = (int) $donor["user_id"];

    $notification_stmt->bind_param(
        "ii",
        $request_id,
        $recipient_user_id
    );

    if ($notification_stmt->execute()) {
        $notification_count += $notification_stmt->affected_rows;
    }
}


// =========================================
// 10. RETURN SUCCESS RESPONSE
// =========================================

echo json_encode([
    "success" => true,
    "message" => "Emergency request submitted successfully.",
    "request_id" => $request_id,
    "notifications_created" => $notification_count
]);


// =========================================
// 11. CLOSE DATABASE CONNECTIONS
// =========================================

$notification_stmt->close();
$donor_stmt->close();
$conn->close();

?>
