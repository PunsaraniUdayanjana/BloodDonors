
<?php

// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header('Content-Type: application/json; charset=utf-8');


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once __DIR__ . '/../config/db.php';


// ========================================
// 1. INITIALIZE BLOOD GROUP COUNTS
// ========================================

// Set All Blood Groups to Zero Initially
$counts = [
    "A+" => 0,
    "A-" => 0,
    "B+" => 0,
    "B-" => 0,
    "AB+" => 0,
    "AB-" => 0,
    "O+" => 0,
    "O-" => 0
];


// ========================================
// 2. GET DONOR COUNTS BY BLOOD GROUP
// ========================================

$query = "SELECT blood_group, COUNT(*) AS donor_count
          FROM donors
          GROUP BY blood_group";

$result = $conn->query($query);


// Check Database Query Result
if (!$result) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve blood group counts."
    ]);

    exit;
}


// ========================================
// 3. UPDATE BLOOD GROUP COUNTS
// ========================================

while ($row = $result->fetch_assoc()) {

    $blood_group = $row["blood_group"];

    // Update Count for Each Available Blood Group
    if (isset($counts[$blood_group])) {
        $counts[$blood_group] = (int) $row["donor_count"];
    }

}


// ========================================
// 4. RETURN SUCCESS RESPONSE
// ========================================

echo json_encode([
    "success" => true,
    "counts" => $counts
]);


// ========================================
// 5. CLOSE DATABASE CONNECTION
// ========================================

$conn->close();

?>
