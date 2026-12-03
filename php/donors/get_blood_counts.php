
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

// Initialize all blood groups with zero counts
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

// Get donor counts grouped by blood group
$query = "SELECT blood_group, COUNT(*) AS donor_count
          FROM donors
          GROUP BY blood_group";

$result = $conn->query($query);

if (!$result) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve blood group counts."
    ]);

    exit;
}

while ($row = $result->fetch_assoc()) {

    $blood_group = $row["blood_group"];

    if (isset($counts[$blood_group])) {
        $counts[$blood_group] = (int) $row["donor_count"];
    }

}

echo json_encode([
    "success" => true,
    "counts" => $counts
]);

$conn->close();

?>
