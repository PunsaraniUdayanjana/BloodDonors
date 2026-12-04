
<?php

// ========================================
// START SESSION AND CONNECT TO DATABASE
// ========================================

session_start();

require_once __DIR__ . '/../config/db.php';


// ========================================
// ADMIN ACCESS CHECK
// ========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../../html/login.html?form=login");
    exit();
}


// ========================================
// GENERATE CSRF TOKEN
// ========================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];


// ========================================
// SEARCH EMERGENCY REQUESTS
// ========================================

$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    // Search Requests by ID, Name, Blood Group, Location, Hospital or Contact Number
    $sql = "SELECT
                request_id,
                requester_user_id,
                requester_name,
                age,
                blood_group,
                location,
                hospital,
                contact_number,
                additional_details,
                status,
                created_at
            FROM emergency_requests
            WHERE
                CAST(request_id AS CHAR) LIKE ?
                OR requester_name LIKE ?
                OR blood_group LIKE ?
                OR location LIKE ?
                OR hospital LIKE ?
                OR contact_number LIKE ?
            ORDER BY request_id DESC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Unable to retrieve emergency requests.");
    }

    // Prepare Search Value
    $searchValue = "%" . $search . "%";

    // Bind Search Parameters
    $stmt->bind_param(
        "ssssss",
        $searchValue,
        $searchValue,
        $searchValue,
        $searchValue,
        $searchValue,
        $searchValue
    );

    // Execute Search Query
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    // Retrieve All Emergency Requests
    $sql = "SELECT
                request_id,
                requester_user_id,
                requester_name,
                age,
                blood_group,
                location,
                hospital,
                contact_number,
                additional_details,
                status,
                created_at
            FROM emergency_requests
            ORDER BY request_id DESC";

    $result = $conn->query($sql);
}


// ========================================
// CHECK QUERY RESULT AND COUNT REQUESTS
// ========================================

if (!$result) {
    die("Unable to retrieve emergency requests.");
}

$totalRequests = $result->num_rows;


// ========================================
// DEFINE STATUS MESSAGES
// ========================================

$status = $_GET["status"] ?? "";

$statusMessages = [
    "deleted"  => "Emergency request deleted successfully.",
    "notfound" => "Emergency request was not found.",
    "invalid"  => "Invalid emergency request.",
    "error"    => "Unable to delete emergency request. Please try again."
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

<!-- ======================================== -->
<!-- PAGE META INFORMATION -->
<!-- ======================================== -->

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Emergency Requests | BloodDonors</title>


<!-- ======================================== -->
<!-- PAGE STYLES -->
<!-- ======================================== -->

<style>

/* Reset Default Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* Main Page Styles */
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #333;
}


/* ========================================
   HEADER SECTION
======================================== */

.header {
    background: #b51224;
    color: white;
    padding: 22px 35px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    font-size: 25px;
}

.header a {
    color: white;
    text-decoration: none;
    background: rgba(255,255,255,0.15);
    padding: 10px 17px;
    border-radius: 6px;
}


/* ========================================
   MAIN CONTENT CONTAINER
======================================== */

.container {
    padding: 35px;
}

/* Page Heading */
.page-title {
    font-size: 27px;
    margin-bottom: 10px;
}

/* Page Description */
.description {
    color: #666;
    margin-bottom: 25px;
}


/* ========================================
   EMERGENCY REQUEST SUMMARY
======================================== */

.summary {
    background: white;
    padding: 20px;
    border-radius: 10px;
    border-left: 5px solid #b51224;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
}

.summary h3 {
    color: #b51224;
    margin-bottom: 8px;
}


/* ========================================
   EMERGENCY REQUEST SEARCH FORM
======================================== */

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

/* Search Input */
.search-form input {
    flex: 1;
    padding: 12px 15px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
}

/* Search Button */
.search-form button {
    padding: 12px 22px;
    border: none;
    background: #b51224;
    color: white;
    border-radius: 6px;
    cursor: pointer;
}

/* Clear Search Link */
.search-form a {
    padding: 12px 18px;
    background: #666;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}


/* ========================================
   STATUS MESSAGE STYLES
======================================== */

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
    background: #e5f5e9;
    color: #176b35;
}

/* Error Status Message */
.error-message {
    background: #fde8e8;
    color: #a11b1b;
}


/* ========================================
   EMERGENCY REQUESTS TABLE
======================================== */

.table-container {
    background: white;
    border-radius: 10px;
    overflow-x: auto;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

/* Table Layout */
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1450px;
}

/* Table Cells */
th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 13px;
    vertical-align: top;
}

/* Table Header */
th {
    background: #b51224;
    color: white;
    white-space: nowrap;
}

/* Table Row Hover Effect */
tr:hover {
    background: #fff7f7;
}


/* ========================================
   BLOOD GROUP BADGE
======================================== */

.blood-group {
    background: #fde8eb;
    color: #b51224;
    padding: 6px 10px;
    border-radius: 15px;
    font-weight: bold;
    white-space: nowrap;
}


/* ========================================
   REQUEST STATUS BADGE
======================================== */

.status {
    display: inline-block;
    background: #e5f5e9;
    color: #176b35;
    padding: 6px 10px;
    border-radius: 15px;
    font-weight: bold;
    text-transform: capitalize;
}

/* Inactive, Closed and Cancelled Statuses */
.status.inactive,
.status.closed,
.status.cancelled {
    background: #eee;
    color: #555;
}


/* ========================================
   DELETE BUTTON
======================================== */

.delete-btn {
    background: #dc3545;
    color: white;
    border: none;
    padding: 9px 13px;
    border-radius: 5px;
    cursor: pointer;
}

.delete-btn:hover {
    background: #b52a37;
}


/* ========================================
   EMPTY TABLE MESSAGE
======================================== */

.empty {
    text-align: center;
    padding: 30px;
    color: #777;
}


/* ========================================
   ADDITIONAL DETAILS COLUMN
======================================== */

.details {
    max-width: 220px;
    overflow-wrap: anywhere;
}


/* ========================================
   RESPONSIVE DESIGN
======================================== */

@media(max-width: 768px) {

    /* Responsive Header */
    .header {
        flex-direction: column;
        gap: 15px;
    }

    /* Responsive Main Container */
    .container {
        padding: 20px 12px;
    }

    /* Responsive Search Form */
    .search-form {
        flex-wrap: wrap;
    }

    .search-form input {
        min-width: 100%;
    }

}

</style>

</head>

<body>


<!-- ======================================== -->
<!-- ADMIN HEADER -->
<!-- ======================================== -->

<header class="header">

    <h1>BloodDonors - Admin</h1>

    <a href="dashboard.php">Back to Dashboard</a>

</header>


<!-- ======================================== -->
<!-- MAIN CONTENT SECTION -->
<!-- ======================================== -->

<main class="container">

    <!-- Page Heading and Description -->
    <h2 class="page-title">Manage Emergency Requests</h2>

    <p class="description">
        View, search and manage emergency blood requests.
    </p>


    <!-- ======================================== -->
    <!-- TOTAL EMERGENCY REQUESTS SUMMARY -->
    <!-- ======================================== -->

    <div class="summary">

        <h3>Total Emergency Requests</h3>

        <p>
            <?php echo $totalRequests; ?> request(s) found.
        </p>

    </div>


    <!-- ======================================== -->
    <!-- DISPLAY STATUS MESSAGES -->
    <!-- ======================================== -->

    <?php if (isset($statusMessages[$status])): ?>

        <div class="message <?php echo $status === 'deleted' ? '' : 'error-message'; ?>">
            <?php echo htmlspecialchars($statusMessages[$status]); ?>
        </div>

    <?php endif; ?>


    <!-- ======================================== -->
    <!-- EMERGENCY REQUEST SEARCH FORM -->
    <!-- ======================================== -->

    <form class="search-form" method="GET">

        <input
            type="text"
            name="search"
            placeholder="Search by Request ID, Name, Blood Group, Location or Hospital"
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">Search</button>

        <a href="manage-emergency-requests.php">Clear</a>

    </form>


    <!-- ======================================== -->
    <!-- EMERGENCY REQUESTS TABLE -->
    <!-- ======================================== -->

    <div class="table-container">

        <table>

            <!-- Table Column Headings -->
            <thead>

                <tr>
                    <th>Request ID</th>
                    <th>Requester Name</th>
                    <th>Age</th>
                    <th>Blood Group</th>
                    <th>Location</th>
                    <th>Hospital</th>
                    <th>Contact Number</th>
                    <th>Additional Details</th>
                    <th>Status</th>
                    <th>Created Date</th>
                    <th>Action</th>
                </tr>

            </thead>


            <!-- Table Body -->
            <tbody>

            <?php if ($totalRequests > 0): ?>

                <!-- Display Each Emergency Request -->
                <?php while ($request = $result->fetch_assoc()): ?>

                    <?php
                    // Get Request Status and Determine Status Class
                    $requestStatus = strtolower(trim($request["status"] ?? ""));
                    $statusClass = in_array(
                        $requestStatus,
                        ["inactive", "closed", "cancelled"],
                        true
                    ) ? "inactive" : "";
                    ?>

                    <tr>

                        <!-- Request ID -->
                        <td>
                            <?php echo (int)$request["request_id"]; ?>
                        </td>


                        <!-- Requester Name -->
                        <td>
                            <?php echo htmlspecialchars($request["requester_name"]); ?>
                        </td>


                        <!-- Requester Age -->
                        <td>
                            <?php echo (int)$request["age"]; ?>
                        </td>


                        <!-- Required Blood Group -->
                        <td>
                            <span class="blood-group">
                                <?php echo htmlspecialchars($request["blood_group"]); ?>
                            </span>
                        </td>


                        <!-- Request Location -->
                        <td>
                            <?php echo htmlspecialchars($request["location"]); ?>
                        </td>


                        <!-- Hospital Name -->
                        <td>
                            <?php echo htmlspecialchars($request["hospital"]); ?>
                        </td>


                        <!-- Requester Contact Number -->
                        <td>
                            <?php echo htmlspecialchars($request["contact_number"]); ?>
                        </td>


                        <!-- Additional Request Details -->
                        <td class="details">
                            <?php
                            echo !empty($request["additional_details"])
                                ? htmlspecialchars($request["additional_details"])
                                : "None";
                            ?>
                        </td>


                        <!-- Emergency Request Status -->
                        <td>
                            <span class="status <?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($request["status"]); ?>
                            </span>
                        </td>


                        <!-- Request Created Date -->
                        <td>
                            <?php echo htmlspecialchars($request["created_at"]); ?>
                        </td>


                        <!-- ======================================== -->
                        <!-- DELETE EMERGENCY REQUEST ACTION -->
                        <!-- ======================================== -->

                        <td>

                            <form
                                method="POST"
                                action="delete-emergency-request.php"
                                onsubmit="return confirm('Are you sure you want to delete this emergency request? The request and its related notifications may also be deleted. The user account will not be deleted.');"
                            >

                                <!-- Emergency Request ID -->
                                <input
                                    type="hidden"
                                    name="request_id"
                                    value="<?php echo (int)$request["request_id"]; ?>"
                                >

                                <!-- CSRF Security Token -->
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo htmlspecialchars($csrfToken); ?>"
                                >

                                <!-- Delete Button -->
                                <button type="submit" class="delete-btn">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endwhile; ?>


            <!-- Display Message When No Requests Are Found -->
            <?php else: ?>

                <tr>
                    <td colspan="11" class="empty">
                        No emergency requests found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>


<!-- ======================================== -->
<!-- CLOSE HTML DOCUMENT -->
<!-- ======================================== -->

</body>
</html>


<?php

// ========================================
// RELEASE QUERY RESULT AND CLOSE DATABASE
// ========================================

$result->free();

// Close Prepared Statement When Available
if (isset($stmt)) {
    $stmt->close();
}

$conn->close();

?>
