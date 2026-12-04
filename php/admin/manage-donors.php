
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
// SEARCH DONOR RECORDS
// ========================================

$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    // Search Donors by ID, Name, Blood Group, Town or Contact Number
    $sql = "SELECT
                donor_id,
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
                profile_image,
                created_at
            FROM donors
            WHERE
                CAST(donor_id AS CHAR) LIKE ?
                OR full_name LIKE ?
                OR blood_group LIKE ?
                OR town_district LIKE ?
                OR contact_number LIKE ?
            ORDER BY donor_id DESC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Unable to retrieve donor records.");
    }

    // Prepare Search Value
    $searchValue = "%" . $search . "%";

    // Bind Search Parameters
    $stmt->bind_param(
        "sssss",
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

    // Retrieve All Donor Records
    $sql = "SELECT
                donor_id,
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
                profile_image,
                created_at
            FROM donors
            ORDER BY donor_id DESC";

    $result = $conn->query($sql);
}


// ========================================
// CHECK QUERY RESULT AND COUNT DONORS
// ========================================

if (!$result) {
    die("Unable to retrieve donor records.");
}

$totalDonors = $result->num_rows;


// ========================================
// DEFINE STATUS MESSAGES
// ========================================

$status = $_GET["status"] ?? "";

$statusMessages = [
    "deleted"  => "Donor record deleted successfully.",
    "notfound" => "Donor record was not found.",
    "invalid"  => "Invalid donor record.",
    "error"    => "Unable to delete donor record. Please try again."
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

<title>Manage Donor Records | BloodDonors</title>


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
   DONOR SUMMARY SECTION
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
   DONOR SEARCH FORM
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
   DONOR RECORDS TABLE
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
    min-width: 1250px;
}

/* Table Cells */
th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 13px;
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
   DONOR PROFILE IMAGE
======================================== */

.donor-image {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #eee;
}

/* Default Image Placeholder */
.no-image {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    background: #f1dfe2;
    color: #b51224;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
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
    <h2 class="page-title">Manage Donor Records</h2>

    <p class="description">
        View, search and manage registered donor information.
    </p>


    <!-- ======================================== -->
    <!-- TOTAL DONOR RECORDS SUMMARY -->
    <!-- ======================================== -->

    <div class="summary">

        <h3>Total Donor Records</h3>

        <p>
            <?php echo $totalDonors; ?> donor record(s) found.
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
    <!-- DONOR SEARCH FORM -->
    <!-- ======================================== -->

    <form class="search-form" method="GET">

        <input
            type="text"
            name="search"
            placeholder="Search by Donor ID, Name, Blood Group, Town or Contact Number"
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">Search</button>

        <a href="manage-donors.php">Clear</a>

    </form>


    <!-- ======================================== -->
    <!-- DONOR RECORDS TABLE -->
    <!-- ======================================== -->

    <div class="table-container">

        <table>

            <!-- Table Column Headings -->
            <thead>

                <tr>
                    <th>Donor ID</th>
                    <th>Profile</th>
                    <th>Full Name</th>
                    <th>Age</th>
                    <th>Blood Group</th>
                    <th>Weight</th>
                    <th>NIC</th>
                    <th>Contact Number</th>
                    <th>Last Donated Date</th>
                    <th>Town / District</th>
                    <th>Registered Date</th>
                    <th>Action</th>
                </tr>

            </thead>


            <!-- Table Body -->
            <tbody>

            <?php if ($totalDonors > 0): ?>

                <!-- Display Each Donor Record -->
                <?php while ($donor = $result->fetch_assoc()): ?>

                    <tr>

                        <!-- Donor ID -->
                        <td>
                            <?php echo (int)$donor["donor_id"]; ?>
                        </td>


                        <!-- Donor Profile Image -->
                        <td>

                            <?php if (!empty($donor["profile_image"])): ?>

                                <img
                                    class="donor-image"
                                    src="../../<?php echo htmlspecialchars($donor["profile_image"]); ?>"
                                    alt="Donor Profile"
                                >

                            <?php else: ?>

                                <div class="no-image">No Image</div>

                            <?php endif; ?>

                        </td>


                        <!-- Donor Full Name -->
                        <td>
                            <?php echo htmlspecialchars($donor["full_name"]); ?>
                        </td>


                        <!-- Donor Age -->
                        <td>
                            <?php echo (int)$donor["age"]; ?>
                        </td>


                        <!-- Donor Blood Group -->
                        <td>
                            <span class="blood-group">
                                <?php echo htmlspecialchars($donor["blood_group"]); ?>
                            </span>
                        </td>


                        <!-- Donor Weight -->
                        <td>
                            <?php echo htmlspecialchars($donor["weight"]); ?> kg
                        </td>


                        <!-- Donor NIC -->
                        <td>
                            <?php echo htmlspecialchars($donor["nic"]); ?>
                        </td>


                        <!-- Donor Contact Number -->
                        <td>
                            <?php echo htmlspecialchars($donor["contact_number"]); ?>
                        </td>


                        <!-- Last Donation Date -->
                        <td>
                            <?php echo !empty($donor["last_donated_date"])
                                ? htmlspecialchars($donor["last_donated_date"])
                                : "Not donated"; ?>
                        </td>


                        <!-- Donor Town and District -->
                        <td>
                            <?php echo htmlspecialchars($donor["town_district"]); ?>
                        </td>


                        <!-- Donor Registration Date -->
                        <td>
                            <?php echo htmlspecialchars($donor["created_at"]); ?>
                        </td>


                        <!-- ======================================== -->
                        <!-- DELETE DONOR RECORD ACTION -->
                        <!-- ======================================== -->

                        <td>

                            <form
                                method="POST"
                                action="delete-donor.php"
                                onsubmit="return confirm('Are you sure you want to delete this donor record? The user account will not be deleted.');"
                            >

                                <!-- Donor ID -->
                                <input
                                    type="hidden"
                                    name="donor_id"
                                    value="<?php echo (int)$donor["donor_id"]; ?>"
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


            <!-- Display Message When No Donors Are Found -->
            <?php else: ?>

                <tr>
                    <td colspan="12" class="empty">
                        No donor records found.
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
