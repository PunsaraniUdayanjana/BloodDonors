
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

require_once __DIR__ . "/../config/db.php";


// ========================================
// 1. CHECK USER LOGIN
// ========================================

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];


// =========================================
// 2. CREATE MONTHLY DONOR UPDATE REMINDERS
// =========================================

// Create reminders for donors whose details
// have not been updated for at least one month
$reminder_insert_sql = "
    INSERT IGNORE INTO donor_update_notifications
    (
        donor_id,
        recipient_user_id,
        last_details_updated_at
    )
    SELECT
        donor_id,
        user_id,
        updated_at
    FROM donors
    WHERE user_id IS NOT NULL
      AND updated_at <= DATE_SUB(NOW(), INTERVAL 1 MONTH)
";

$conn->query($reminder_insert_sql);


// =========================================
// 3. GET UNREAD EMERGENCY NOTIFICATION COUNT
// =========================================

$emergency_count_sql = "
    SELECT COUNT(*) AS unread_count
    FROM emergency_notifications
    WHERE recipient_user_id = ?
      AND is_read = 0
";

$stmt = $conn->prepare($emergency_count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$emergency_unread = (int) $stmt->get_result()
    ->fetch_assoc()["unread_count"];

$stmt->close();


// =========================================
// 4. GET UNREAD CAMP NOTIFICATION COUNT
// =========================================

$camp_count_sql = "
    SELECT COUNT(*) AS unread_count
    FROM camp_notifications
    WHERE recipient_user_id = ?
      AND is_read = 0
";

$stmt = $conn->prepare($camp_count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$camp_unread = (int) $stmt->get_result()
    ->fetch_assoc()["unread_count"];

$stmt->close();


// =========================================
// 5. GET UNREAD DONOR UPDATE NOTIFICATION COUNT
// =========================================

$donor_update_count_sql = "
    SELECT COUNT(*) AS unread_count
    FROM donor_update_notifications
    WHERE recipient_user_id = ?
      AND is_read = 0
";

$stmt = $conn->prepare($donor_update_count_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$donor_update_unread = (int) $stmt->get_result()
    ->fetch_assoc()["unread_count"];

$stmt->close();


// =========================================
// 6. GET EMERGENCY NOTIFICATIONS
// =========================================

$emergency_sql = "
    SELECT
        en.notification_id,
        en.request_id,
        en.notification_type,
        en.is_read,
        en.created_at,

        er.requester_name,
        er.blood_group,
        er.location,
        er.hospital,

        0 AS camp_id,
        NULL AS camp_name,
        0 AS donor_id,

        CASE
            WHEN en.notification_type = 'response'
            THEN 'Someone has responded to your emergency request. Go to Available Donors page to view the responded donors.'
            ELSE NULL
        END AS message,

        CASE
            WHEN en.notification_type = 'response'
            THEN '../html/available-donors.html'
            ELSE NULL
        END AS redirect_url

    FROM emergency_notifications en

    INNER JOIN emergency_requests er
        ON en.request_id = er.request_id

    WHERE en.recipient_user_id = ?
";

$stmt = $conn->prepare($emergency_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$emergency_result = $stmt->get_result();

$notifications = [];

while ($row = $emergency_result->fetch_assoc()) {
    $notifications[] = $row;
}

$stmt->close();


// =========================================
// 7. GET CAMP NOTIFICATIONS
// =========================================

$camp_sql = "
    SELECT
        cn.notification_id,
        0 AS request_id,
        'camp' AS notification_type,
        cn.is_read,
        cn.created_at,

        NULL AS requester_name,
        NULL AS blood_group,
        NULL AS location,
        NULL AS hospital,

        dc.camp_id,
        dc.camp_name,
        0 AS donor_id,

        'A new blood donation camp has been announced. Check the details and join!' AS message,

        CONCAT('../html/donation-camps.html#camp-post-', dc.camp_id) AS redirect_url

    FROM camp_notifications cn

    INNER JOIN donation_camps dc
        ON cn.camp_id = dc.camp_id

    WHERE cn.recipient_user_id = ?
";

$stmt = $conn->prepare($camp_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$camp_result = $stmt->get_result();

while ($row = $camp_result->fetch_assoc()) {
    $notifications[] = $row;
}

$stmt->close();


// =========================================
// 8. GET DONOR UPDATE REMINDER NOTIFICATIONS
// =========================================

$donor_update_sql = "
    SELECT
        notification_id,
        0 AS request_id,
        'donor_update' AS notification_type,
        is_read,
        created_at,

        NULL AS requester_name,
        NULL AS blood_group,
        NULL AS location,
        NULL AS hospital,

        0 AS camp_id,
        NULL AS camp_name,
        donor_id,

        'It is time to update your donor details. Please review your weight, location, health conditions and other information.' AS message,

        '../html/registered-donors.html' AS redirect_url

    FROM donor_update_notifications

    WHERE recipient_user_id = ?
";

$stmt = $conn->prepare($donor_update_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$donor_update_result = $stmt->get_result();

while ($row = $donor_update_result->fetch_assoc()) {
    $notifications[] = $row;
}

$stmt->close();


// =========================================
// 9. SORT NOTIFICATIONS BY DATE
// =========================================

// Display the newest notifications first
usort($notifications, function ($a, $b) {
    return strtotime($b["created_at"]) - strtotime($a["created_at"]);
});


// =========================================
// 10. GET LATEST 10 NOTIFICATIONS
// =========================================

$notifications = array_slice($notifications, 0, 10);


// =========================================
// 11. CALCULATE TOTAL UNREAD NOTIFICATION COUNT
// =========================================

$unread_count =
    $emergency_unread +
    $camp_unread +
    $donor_update_unread;


// =========================================
// 12. RETURN NOTIFICATION DATA AS JSON
// =========================================

echo json_encode([
    "success" => true,
    "unread_count" => $unread_count,
    "notifications" => $notifications
]);


// =========================================
// 13. CLOSE DATABASE CONNECTION
// =========================================

$conn->close();

?>
