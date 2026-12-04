
<?php

// ========================================
// START SESSION
// ========================================

session_start();


// ========================================
// SET JSON RESPONSE HEADER
// ========================================

header('Content-Type: application/json; charset=utf-8');


// ========================================
// CONNECT TO DATABASE
// ========================================

require_once __DIR__ . '/../config/db.php';


// ========================================
// 1. CHECK USER LOGIN
// ========================================

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in first."
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];


// ========================================
// 2. VALIDATE REQUEST METHOD
// ========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}


// ========================================
// 3. GET AND VALIDATE DONOR ID
// ========================================

$donor_id = filter_input(INPUT_POST, "donor_id", FILTER_VALIDATE_INT);

if (!$donor_id || $donor_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid donor ID."
    ]);
    exit;
}


// ========================================
// 4. DELETE DONOR RECORD WITH OWNERSHIP CHECK
// ========================================

// Delete Only the Donor Record Belonging to the Logged-in User
$query = "DELETE FROM donors
          WHERE donor_id = ?
          AND user_id = ?";


// Prepare Database Query
$stmt = $conn->prepare($query);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare delete request."
    ]);
    exit;
}


// Bind Donor ID and User ID
$stmt->bind_param("ii", $donor_id, $user_id);


// ========================================
// 5. EXECUTE DONOR DELETION
// ========================================

if ($stmt->execute()) {

    // Check Whether a Donor Record Was Deleted
    if ($stmt->affected_rows > 0) {

        // Return Success Response
        echo json_encode([
            "success" => true,
            "message" => "Donor deleted successfully."
        ]);

    } else {

        // Return Not Found or Access Denied Response
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Donor not found or access denied."
        ]);
    }

} else {

    // Return Database Operation Failure Response
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Failed to delete donor."
    ]);

}


// ========================================
// 6. CLOSE DATABASE STATEMENT AND CONNECTION
// ========================================

$stmt->close();
$conn->close();

?>
