
<?php

session_start();

require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../html/login.html?form=login");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Invalid request.");
}


// ========================================
// GET FORM DATA
// ========================================

$name = trim($_POST['full_name'] ?? '');
$age = $_POST['age'] ?? '';
$contactNumber = trim($_POST['contact_number'] ?? '');
$bloodGroup = trim($_POST['blood_group'] ?? '');
$weight = $_POST['weight'] ?? '';
$nic = trim($_POST['nic'] ?? '');

$donationStatus = $_POST['donated_before'] ?? '';

$date = trim($_POST['last_donated_date'] ?? '');

$town = trim($_POST['town_district'] ?? '');
$illnesses = trim($_POST['illnesses'] ?? '');
$agreement = $_POST['eligibility_agreement'] ?? '';


// ========================================
// ERROR MESSAGE FUNCTION
// ========================================

function showError($message) {

    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Registration Error</title>
    </head>
    <body>
        <h2>Donor Registration Error</h2>
        <p>" . htmlspecialchars($message) . "</p>
        <a href='../../html/donar.html'>Go Back to Registration</a>
    </body>
    </html>";

    exit();
}


// ========================================
// REQUIRED FIELD VALIDATION
// ========================================

if (
    $name === '' ||
    $age === '' ||
    $contactNumber === '' ||
    $bloodGroup === '' ||
    $weight === '' ||
    $nic === '' ||
    $town === '' ||
    $donationStatus === ''
) {
    showError("Please fill in all required fields.");
}


// ========================================
// DONATION STATUS VALIDATION
// ========================================

if (!in_array($donationStatus, ['yes', 'no'], true)) {
    showError("Please select whether you have donated blood before.");
}


// ========================================
// AGREEMENT VALIDATION
// ========================================

if ($agreement !== 'agreed') {
    showError("Please agree to the donor eligibility information.");
}


// ========================================
// AGE VALIDATION
// ========================================

if (
    filter_var($age, FILTER_VALIDATE_INT) === false ||
    $age < 18 ||
    $age > 60
) {
    showError("Age must be between 18 and 60.");
}


// ========================================
// WEIGHT VALIDATION
// ========================================

if (!is_numeric($weight) || $weight < 50 || $weight > 500) {
    showError("Weight must be at least 50 kg.");
}


// ========================================
// BLOOD GROUP VALIDATION
// ========================================

$validGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

if (!in_array($bloodGroup, $validGroups, true)) {
    showError("Invalid blood group.");
}


// ========================================
// NIC VALIDATION
// ========================================

$nicPattern = '/^([0-9]{9}[vVxX]|[0-9]{12})$/';

if (!preg_match($nicPattern, $nic)) {
    showError("Please enter a valid NIC number.");
}


// ========================================
// CONTACT NUMBER VALIDATION
// ========================================

$phonePattern = '/^(?:0|\+94)?7[0-9]{8}$/';

if (!preg_match($phonePattern, $contactNumber)) {
    showError("Please enter a valid Sri Lankan mobile number.");
}


// ========================================
// DONATION DATE VALIDATION
// ========================================

// Default value for first-time donors
$date = null;

if ($donationStatus === 'yes') {

    if (empty($_POST['last_donated_date'])) {
        showError("Please enter your last donated date.");
    }

    $date = trim($_POST['last_donated_date']);

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
        showError("Invalid donation date.");
    }

    $today = new DateTime('today');

    // Check future date
    if ($dateObject > $today) {
        showError("Last donated date cannot be in the future.");
    }

    // Calculate date 3 months ago
    $threeMonthsAgo = (clone $today)->modify('-3 months');

    // Check 3-month gap
    if ($dateObject > $threeMonthsAgo) {
        showError("You must wait at least 3 months after your last blood donation.");
    }

}


// ========================================
// CHECK DUPLICATE NIC
// ========================================

$checkQuery = "SELECT donor_id FROM donors WHERE nic = ?";

$checkStmt = $conn->prepare($checkQuery);

if (!$checkStmt) {
    showError("Database error. Please try again.");
}

$checkStmt->bind_param("s", $nic);

$checkStmt->execute();

$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {

    $checkStmt->close();

    showError("This NIC number is already registered.");

}

$checkStmt->close();


// ========================================
// PROFILE IMAGE UPLOAD
// ========================================

$profileImagePath = null;
$uploadedFilePath = null;

if (
    isset($_FILES['profile_image']) &&
    $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
) {

    $image = $_FILES['profile_image'];

    if ($image['error'] !== UPLOAD_ERR_OK) {
        showError("Image upload failed. Please try again.");
    }

    // Maximum image size: 2 MB
    if ($image['size'] > 2 * 1024 * 1024) {
        showError("Profile image must be smaller than 2 MB.");
    }

    // Check actual image type
    $imageInfo = getimagesize($image['tmp_name']);

    if ($imageInfo === false) {
        showError("Please upload a valid image.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mimeType = $finfo->file($image['tmp_name']);

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedTypes[$mimeType])) {
        showError("Only JPG, PNG and WEBP images are allowed.");
    }

    // Generate unique filename
    $fileName = 'donor_' . bin2hex(random_bytes(16))
              . '.' . $allowedTypes[$mimeType];

    // Upload folder
    $uploadDirectory = dirname(__DIR__, 2) . '/uploads/donors/';

    if (!is_dir($uploadDirectory)) {
        showError("Donor upload folder was not found.");
    }

    $destination = $uploadDirectory . $fileName;

    if (!move_uploaded_file($image['tmp_name'], $destination)) {
        showError("Unable to save the profile image.");
    }

    // Save relative path for database
    $profileImagePath = 'uploads/donors/' . $fileName;

    $uploadedFilePath = $destination;

}


// ========================================
// INSERT DONOR DETAILS INTO DATABASE
// ========================================

$insertQuery = "INSERT INTO donors
    (
        user_id,
        full_name,
        age,
        blood_group,
        weight,
        nic,
        contact_number,
        last_donated_date,
        town_district,
        illnesses,
        profile_image
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";


$stmt = $conn->prepare($insertQuery);

if (!$stmt) {

    if ($uploadedFilePath && file_exists($uploadedFilePath)) {
        unlink($uploadedFilePath);
    }

    showError("Database error. Please try again.");

}


// Bind parameters
$stmt->bind_param(
    "isisdssssss",
    $user_id,
    $name,
    $age,
    $bloodGroup,
    $weight,
    $nic,
    $contactNumber,
    $date,
    $town,
    $illnesses,
    $profileImagePath
);


// ========================================
// EXECUTE INSERT
// ========================================

if ($stmt->execute()) {

    $stmt->close();
    $conn->close();

    header("Location: ../../html/registered-donors.html?registered=success");
    exit();

} else {

    if ($uploadedFilePath && file_exists($uploadedFilePath)) {
        unlink($uploadedFilePath);
    }

    $stmt->close();
    $conn->close();

    showError("Unable to register donor. Please try again.");

}

?>
