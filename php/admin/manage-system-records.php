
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
// HTML ESCAPE FUNCTION
// ========================================

function escapeHTML($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}


// ========================================
// SEARCH DONATION CAMP RECORDS
// ========================================

$search = trim($_GET["search"] ?? "");

// Build Donation Camp Query
$sql = "SELECT
            camp_id,
            user_id,
            camp_name,
            organizer_name,
            contact_number,
            camp_date,
            camp_time,
            location,
            description,
            poster_image,
            created_at
        FROM donation_camps";

// Add Search Conditions When Search Is Provided
if ($search !== "") {
    $sql .= " WHERE
                CAST(camp_id AS CHAR) LIKE ?
                OR camp_name LIKE ?
                OR organizer_name LIKE ?
                OR location LIKE ?";
}

// Sort Donation Camps by Created Date
$sql .= " ORDER BY created_at DESC";

// Prepare Donation Camp Query
$stmt = $conn->prepare($sql);

// Bind Search Parameters
if ($search !== "") {
    $keyword = "%" . $search . "%";
    $stmt->bind_param(
        "ssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );
}

// Execute Donation Camp Query
$stmt->execute();
$result = $stmt->get_result();


// ========================================
// SEARCH DONOR UPDATE NOTIFICATIONS
// ========================================

$notificationSearch = trim($_GET["notification_search"] ?? "");

// Build Donor Update Notification Query
$notificationSQL = "SELECT
                        n.notification_id,
                        n.donor_id,
                        d.full_name,
                        n.recipient_user_id,
                        u.username,
                        u.email,
                        n.last_details_updated_at,
                        n.is_read,
                        n.created_at
                    FROM donor_update_notifications n
                    LEFT JOIN donors d
                        ON n.donor_id = d.donor_id
                    LEFT JOIN users u
                        ON n.recipient_user_id = u.id";

// Add Search Conditions When Search Is Provided
if ($notificationSearch !== "") {
    $notificationSQL .= " WHERE
                            CAST(n.notification_id AS CHAR) LIKE ?
                            OR CAST(n.donor_id AS CHAR) LIKE ?
                            OR d.full_name LIKE ?
                            OR CAST(n.recipient_user_id AS CHAR) LIKE ?
                            OR u.username LIKE ?
                            OR u.email LIKE ?";
}

// Sort Notifications by Created Date
$notificationSQL .= " ORDER BY n.created_at DESC";

// Prepare Notification Query
$notificationStmt = $conn->prepare($notificationSQL);

// Bind Notification Search Parameters
if ($notificationSearch !== "") {
    $notificationKeyword = "%" . $notificationSearch . "%";

    $notificationStmt->bind_param(
        "ssssss",
        $notificationKeyword,
        $notificationKeyword,
        $notificationKeyword,
        $notificationKeyword,
        $notificationKeyword,
        $notificationKeyword
    );
}

// Execute Notification Query
$notificationStmt->execute();
$notificationResult = $notificationStmt->get_result();


// ========================================
// GET STATUS MESSAGE
// ========================================

$status = $_GET["status"] ?? "";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- ======================================== -->
    <!-- PAGE META INFORMATION -->
    <!-- ======================================== -->

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage System Records | Blood Donors Admin</title>


    <!-- ======================================== -->
    <!-- PAGE STYLES -->
    <!-- ======================================== -->

    <style>

        
/* ========================================
   RESET DEFAULT STYLES
======================================== */

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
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
    flex-wrap: wrap;
    gap: 15px;
}

.header h1 {
    color: white;
    font-size: 25px;
}

/* Back to Dashboard Button */
.back-btn {
    background: rgba(255,255,255,0.15);
    color: white;
    padding: 10px 18px;
    text-decoration: none;
    border-radius: 6px;
}

.back-btn:hover {
    background: rgba(255,255,255,0.25);
}


/* ========================================
   MAIN CONTENT CONTAINER
======================================== */

.container {
    max-width: 1400px;
    margin: auto;
    padding: 35px;
}


/* ========================================
   CONTENT CARDS
======================================== */

.card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
    margin-bottom: 25px;
}

.card h2 {
    color: #b51224;
    margin-bottom: 18px;
    font-size: 21px;
}


/* ========================================
   SEARCH FORM
======================================== */

.search-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* Search Input */
.search-form input {
    flex: 1;
    min-width: 220px;
    padding: 12px 15px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
}

.search-form input:focus {
    border-color: #b51224;
}

/* Search Button */
.search-btn {
    background: #b51224;
    color: white;
    border: none;
    padding: 12px 22px;
    border-radius: 6px;
    cursor: pointer;
}

.search-btn:hover {
    background: #920e1d;
}

/* Clear Search Button */
.clear-btn {
    background: #666;
    color: white;
    padding: 12px 18px;
    text-decoration: none;
    border-radius: 6px;
}

.clear-btn:hover {
    background: #444;
}


/* ========================================
   STATUS MESSAGES
======================================== */

.message {
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

/* Success Message */
.success {
    background: #d4edda;
    color: #155724;
}

/* Error Message */
.error {
    background: #f8d7da;
    color: #721c24;
}


/* ========================================
   TABLE STYLES
======================================== */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1100px;
    border-collapse: collapse;
}

/* Table Cells */
th, td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
    vertical-align: middle;
    font-size: 14px;
}

/* Table Header */
th {
    background: #b51224;
    color: white;
    white-space: nowrap;
}

/* Table Row Hover Effect */
tbody tr:hover {
    background: #fff7f7;
}


/* ========================================
   DONATION CAMP POSTER
======================================== */

.poster {
    width: 90px;
    height: 75px;
    object-fit: cover;
    border-radius: 6px;
}

/* No Poster Message */
.no-poster {
    color: #888;
    font-size: 12px;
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
    background: #b02a37;
}


/* ========================================
   EMPTY RESULTS MESSAGE
======================================== */

.empty {
    text-align: center;
    padding: 30px;
    color: #777;
}


/* ========================================
   DETAILS COLUMN
======================================== */

.details {
    max-width: 220px;
    white-space: normal;
    overflow-wrap: anywhere;
}


/* ========================================
   NOTIFICATION READ STATUS
======================================== */

.status-read {
    color: #198754;
    font-weight: bold;
}

.status-unread {
    color: #dc3545;
    font-weight: bold;
}


/* ========================================
   RESPONSIVE DESIGN
======================================== */

@media (max-width: 768px) {

    /* Responsive Header */
    .header {
        flex-direction: column;
        text-align: center;
    }

    /* Responsive Main Container */
    .container {
        padding: 20px 12px;
    }

    /* Responsive Search Form */
    .search-form {
        flex-direction: column;
    }

    .search-form input {
        min-width: 100%;
    }

    /* Responsive Search Buttons */
    .search-btn,
    .clear-btn {
        text-align: center;
    }

}


    </style>

</head>

<body>


<!-- ======================================== -->
<!-- MAIN PAGE CONTAINER -->
<!-- ======================================== -->

<div class="container">


    <!-- ======================================== -->
    <!-- ADMIN HEADER -->
    <!-- ======================================== -->

    <div class="header">

        <h1>Manage System Records</h1>

        <a href="dashboard.php" class="back-btn">
            Back to Dashboard
        </a>

    </div>


    <!-- ======================================== -->
    <!-- DISPLAY STATUS MESSAGES -->
    <!-- ======================================== -->

    <?php if ($status === "deleted"): ?>

        <div class="message success">
            Donation Camp deleted successfully.
        </div>

    <?php elseif ($status === "notification_deleted"): ?>

        <div class="message success">
            Donor Update Notification deleted successfully.
        </div>

    <?php elseif ($status === "notfound"): ?>

        <div class="message error">
            Record not found.
        </div>

    <?php elseif ($status === "invalid"): ?>

        <div class="message error">
            Invalid request. Please try again.
        </div>

    <?php elseif ($status === "error"): ?>

        <div class="message error">
            Unable to delete the record. Please try again.
        </div>

    <?php endif; ?>


    <!-- ======================================== -->
    <!-- DONATION CAMP RECORDS SEARCH -->
    <!-- ======================================== -->

    <div class="card">

        <h2>Donation Camp Records</h2>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by Camp ID, Name, Organizer or Location..."
                value="<?php echo escapeHTML($search); ?>"
            >

            <button type="submit" class="search-btn">
                Search
            </button>

            <a href="manage-system-records.php" class="clear-btn">
                Clear
            </a>

        </form>

    </div>


    <!-- ======================================== -->
    <!-- DISPLAY ALL DONATION CAMP RECORDS -->
    <!-- ======================================== -->

    <div class="card">

        <h2>All Donation Camps</h2>

        <div class="table-wrapper">

            <table>

                <!-- Donation Camp Table Headings -->
                <thead>

                    <tr>
                        <th>Camp ID</th>
                        <th>Poster</th>
                        <th>Camp Name</th>
                        <th>Organizer</th>
                        <th>Contact Number</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                        <th>Description</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>

                </thead>


                <!-- Donation Camp Table Body -->
                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <!-- Display Each Donation Camp -->
                    <?php while ($camp = $result->fetch_assoc()): ?>

                        <tr>

                            <!-- Camp ID -->
                            <td>
                                <?php echo escapeHTML($camp["camp_id"]); ?>
                            </td>


                            <!-- ======================================== -->
                            <!-- DONATION CAMP POSTER -->
                            <!-- ======================================== -->

                            <td>

                                <?php

                                // Get Poster Image Path
                                $poster = $camp["poster_image"] ?? "";

                                // Verify Poster File Path
                                $posterFile = realpath(
                                    __DIR__ . '/../../' . $poster
                                );

                                // Get Allowed Upload Directory
                                $uploadDirectory = realpath(
                                    __DIR__ . '/../../uploads/camps'
                                );

                                // Check Whether Poster Is Valid
                                $validPoster = (
                                    $poster !== "" &&
                                    $posterFile !== false &&
                                    $uploadDirectory !== false &&
                                    strpos(
                                        $posterFile,
                                        $uploadDirectory . DIRECTORY_SEPARATOR
                                    ) === 0 &&
                                    is_file($posterFile)
                                );

                                ?>

                                <?php if ($validPoster): ?>

                                    <!-- Display Camp Poster -->
                                    <a
                                        href="<?php echo '../../' . escapeHTML($poster); ?>"
                                        target="_blank"
                                    >
                                        <img
                                            src="<?php echo '../../' . escapeHTML($poster); ?>"
                                            class="poster"
                                            alt="Camp Poster"
                                        >
                                    </a>

                                <?php else: ?>

                                    <!-- Display When Poster Is Unavailable -->
                                    <span class="no-poster">
                                        No Poster
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- Camp Name -->
                            <td>
                                <?php echo escapeHTML($camp["camp_name"]); ?>
                            </td>


                            <!-- Organizer Name -->
                            <td>
                                <?php echo escapeHTML($camp["organizer_name"]); ?>
                            </td>


                            <!-- Contact Number -->
                            <td>
                                <?php echo escapeHTML($camp["contact_number"]); ?>
                            </td>


                            <!-- Camp Date -->
                            <td>
                                <?php echo escapeHTML($camp["camp_date"]); ?>
                            </td>


                            <!-- Camp Time -->
                            <td>
                                <?php echo escapeHTML($camp["camp_time"]); ?>
                            </td>


                            <!-- Camp Location -->
                            <td class="details">
                                <?php echo escapeHTML($camp["location"]); ?>
                            </td>


                            <!-- Camp Description -->
                            <td class="details">
                                <?php echo escapeHTML($camp["description"]); ?>
                            </td>


                            <!-- Camp Created Date -->
                            <td>
                                <?php echo escapeHTML($camp["created_at"]); ?>
                            </td>


                            <!-- ======================================== -->
                            <!-- DELETE DONATION CAMP ACTION -->
                            <!-- ======================================== -->

                            <td>

                                <form
                                    method="POST"
                                    action="delete-camp.php"
                                    onsubmit="return confirm('Are you sure you want to delete this Donation Camp? Its related notifications will also be deleted.');"
                                >

                                    <!-- CSRF Security Token -->
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo escapeHTML($csrfToken); ?>"
                                    >

                                    <!-- Donation Camp ID -->
                                    <input
                                        type="hidden"
                                        name="camp_id"
                                        value="<?php echo escapeHTML($camp["camp_id"]); ?>"
                                    >

                                    <!-- Delete Button -->
                                    <button type="submit" class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>


                <!-- Display Message When No Camps Are Found -->
                <?php else: ?>

                    <tr>
                        <td colspan="11" class="empty">
                            No Donation Camp Records Found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- ======================================== -->
    <!-- DONOR UPDATE NOTIFICATION SEARCH -->
    <!-- ======================================== -->

    <div class="card">

        <h2>Donor Update Notifications</h2>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="notification_search"
                placeholder="Search by Notification ID, Donor, Recipient or Email..."
                value="<?php echo escapeHTML($notificationSearch); ?>"
            >

            <button type="submit" class="search-btn">
                Search
            </button>

            <a
                href="manage-system-records.php"
                class="clear-btn"
            >
                Clear
            </a>

        </form>

    </div>


    <!-- ======================================== -->
    <!-- DISPLAY DONOR UPDATE NOTIFICATIONS -->
    <!-- ======================================== -->

    <div class="card">

        <h2>All Donor Update Notifications</h2>

        <div class="table-wrapper">

            <table>

                <!-- Notification Table Headings -->
                <thead>

                    <tr>
                        <th>Notification ID</th>
                        <th>Donor ID</th>
                        <th>Donor Name</th>
                        <th>Recipient User ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Last Details Updated</th>
                        <th>Read Status</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>

                </thead>


                <!-- Notification Table Body -->
                <tbody>

                <?php if ($notificationResult->num_rows > 0): ?>

                    <!-- Display Each Donor Update Notification -->
                    <?php while ($notification = $notificationResult->fetch_assoc()): ?>

                        <tr>

                            <!-- Notification ID -->
                            <td>
                                <?php echo escapeHTML($notification["notification_id"]); ?>
                            </td>


                            <!-- Donor ID -->
                            <td>
                                <?php echo escapeHTML($notification["donor_id"]); ?>
                            </td>


                            <!-- Donor Name -->
                            <td>
                                <?php echo escapeHTML($notification["full_name"] ?? "N/A"); ?>
                            </td>


                            <!-- Recipient User ID -->
                            <td>
                                <?php echo escapeHTML($notification["recipient_user_id"]); ?>
                            </td>


                            <!-- Recipient Username -->
                            <td>
                                <?php echo escapeHTML($notification["username"] ?? "N/A"); ?>
                            </td>


                            <!-- Recipient Email -->
                            <td>
                                <?php echo escapeHTML($notification["email"] ?? "N/A"); ?>
                            </td>


                            <!-- Last Donor Details Updated Date -->
                            <td>
                                <?php echo escapeHTML($notification["last_details_updated_at"]); ?>
                            </td>


                            <!-- ======================================== -->
                            <!-- NOTIFICATION READ STATUS -->
                            <!-- ======================================== -->

                            <td>

                                <?php if ((int)$notification["is_read"] === 1): ?>

                                    <span class="status-read">
                                        Read
                                    </span>

                                <?php else: ?>

                                    <span class="status-unread">
                                        Unread
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- Notification Created Date -->
                            <td>
                                <?php echo escapeHTML($notification["created_at"]); ?>
                            </td>


                            <!-- ======================================== -->
                            <!-- DELETE NOTIFICATION ACTION -->
                            <!-- ======================================== -->

                            <td>

                                <form
                                    method="POST"
                                    action="delete-donor-update-notification.php"
                                    onsubmit="return confirm('Are you sure you want to delete this notification?');"
                                >

                                    <!-- CSRF Security Token -->
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo escapeHTML($csrfToken); ?>"
                                    >

                                    <!-- Notification ID -->
                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?php echo escapeHTML($notification["notification_id"]); ?>"
                                    >

                                    <!-- Delete Button -->
                                    <button
                                        type="submit"
                                        class="delete-btn"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>


                <!-- Display Message When No Notifications Are Found -->
                <?php else: ?>

                    <tr>
                        <td colspan="10" class="empty">
                            No Donor Update Notifications Found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ======================================== -->
<!-- CLOSE HTML DOCUMENT -->
<!-- ======================================== -->

</body>
</html>


<?php

// ========================================
// CLOSE PREPARED STATEMENTS AND DATABASE
// ========================================

$stmt->close();
$notificationStmt->close();
$conn->close();

?>
