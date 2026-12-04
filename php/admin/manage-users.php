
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
// SEARCH USER ACCOUNTS
// ========================================

$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    // Search Users by Username, Email or User ID
    $sql = "SELECT
                id,
                username,
                email,
                profile_image,
                created_at,
                role
            FROM users
            WHERE
                username LIKE ?
                OR email LIKE ?
                OR CAST(id AS CHAR) LIKE ?
            ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("Unable to retrieve user accounts.");
    }

    // Prepare Search Value
    $searchValue = "%" . $search . "%";

    // Bind Search Parameters
    $stmt->bind_param(
        "sss",
        $searchValue,
        $searchValue,
        $searchValue
    );

    // Execute Search Query
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    // Retrieve All User Accounts
    $sql = "SELECT
                id,
                username,
                email,
                profile_image,
                created_at,
                role
            FROM users
            ORDER BY created_at DESC";

    $result = $conn->query($sql);
}


// ========================================
// CHECK QUERY RESULT AND COUNT USERS
// ========================================

if (!$result) {
    die("Unable to retrieve user accounts.");
}

$totalUsers = $result->num_rows;


// ========================================
// DEFINE STATUS MESSAGES
// ========================================

$status = $_GET["status"] ?? "";

$statusMessages = [
    "deleted"  => "User account deleted successfully.",
    "self"     => "You cannot delete your own account.",
    "admin"    => "Admin accounts cannot be deleted here.",
    "notfound" => "User account was not found.",
    "invalid"  => "Invalid user account.",
    "error"    => "Unable to delete user account. Please try again."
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

<title>Manage User Accounts | BloodDonors</title>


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

/* Dashboard Navigation Link */
.header a {
    color: white;
    text-decoration: none;
    background: rgba(255,255,255,0.15);
    padding: 10px 17px;
    border-radius: 6px;
}

.header a:hover {
    background: rgba(255,255,255,0.25);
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
   USER ACCOUNT SUMMARY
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

.summary strong {
    font-size: 20px;
}


/* ========================================
   USER SEARCH FORM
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
    outline: none;
}

.search-form input:focus {
    border-color: #b51224;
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

.search-form button:hover {
    background: #920e1d;
}

/* Clear Search Link */
.search-form a {
    padding: 12px 18px;
    background: #666;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.search-form a:hover {
    background: #444;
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
   USER ACCOUNTS TABLE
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
    min-width: 1000px;
}

/* Table Cells */
th, td {
    padding: 14px 12px;
    text-align: center;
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
tbody tr:hover {
    background: #fff7f7;
}


/* ========================================
   USER PROFILE IMAGE
======================================== */

.user-image {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #eee;
}

/* Display When Profile Image Is Unavailable */
.no-image {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: #f1dfe2;
    color: #b51224;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
}


/* ========================================
   USER ROLE BADGES
======================================== */

.role {
    background: #eee;
    color: #555;
    padding: 6px 11px;
    border-radius: 15px;
    font-weight: bold;
    white-space: nowrap;
}

/* Admin Role Badge */
.admin-role {
    background: #fde8eb;
    color: #b51224;
}


/* ========================================
   DELETE USER BUTTON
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

/* Protected Account Label */
.protected-btn {
    background: #999;
    color: white;
    padding: 9px 13px;
    border-radius: 5px;
    display: inline-block;
    white-space: nowrap;
}


/* ========================================
   EMPTY SEARCH RESULTS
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
        text-align: center;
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

    /* Responsive Search Buttons */
    .search-form button,
    .search-form a {
        text-align: center;
        flex: 1;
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

    <a href="dashboard.php">
        Back to Dashboard
    </a>

</header>


<!-- ======================================== -->
<!-- MAIN CONTENT SECTION -->
<!-- ======================================== -->

<main class="container">

    <!-- Page Heading -->
    <h2 class="page-title">
        Manage User Accounts
    </h2>

    <!-- Page Description -->
    <p class="description">
        View, search and manage registered user accounts in the system.
    </p>


    <!-- ======================================== -->
    <!-- TOTAL USER ACCOUNTS SUMMARY -->
    <!-- ======================================== -->

    <div class="summary">

        <h3>Total Registered Accounts</h3>

        <p>
            <strong><?php echo $totalUsers; ?></strong>
            user account(s) found.
        </p>

    </div>


    <!-- ======================================== -->
    <!-- DISPLAY STATUS MESSAGES -->
    <!-- ======================================== -->

    <?php if (isset($statusMessages[$status])): ?>

        <div class="message <?php echo $status === 'deleted' ? '' : 'error-message'; ?>">

            <?php echo htmlspecialchars($statusMessages[$status], ENT_QUOTES, 'UTF-8'); ?>

        </div>

    <?php endif; ?>


    <!-- ======================================== -->
    <!-- USER ACCOUNT SEARCH FORM -->
    <!-- ======================================== -->

    <form class="search-form" method="GET" action="manage-users.php">

        <input
            type="text"
            name="search"
            placeholder="Search by User ID, Username or Email"
            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
        >

        <button type="submit">
            Search
        </button>

        <a href="manage-users.php">
            Clear
        </a>

    </form>


    <!-- ======================================== -->
    <!-- USER ACCOUNTS TABLE -->
    <!-- ======================================== -->

    <div class="table-container">

        <table>

            <!-- Table Column Headings -->
            <thead>

                <tr>
                    <th>User ID</th>
                    <th>Profile</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created Date</th>
                    <th>Action</th>
                </tr>

            </thead>


            <!-- Table Body -->
            <tbody>

            <?php if ($totalUsers > 0): ?>

                <!-- Display Each User Account -->
                <?php while ($user = $result->fetch_assoc()): ?>

                    <tr>

                        <!-- User ID -->
                        <td>
                            <?php echo (int)$user["id"]; ?>
                        </td>


                        <!-- ======================================== -->
                        <!-- USER PROFILE IMAGE -->
                        <!-- ======================================== -->

                        <td>

                            <?php if (!empty($user["profile_image"])): ?>

                                <!-- Display User Profile Image -->
                                <img
                                    class="user-image"
                                    src="../../<?php echo htmlspecialchars($user["profile_image"], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="User Profile"
                                >

                            <?php else: ?>

                                <!-- Display When Profile Image Is Unavailable -->
                                <div class="no-image">
                                    No Image
                                </div>

                            <?php endif; ?>

                        </td>


                        <!-- Username -->
                        <td>
                            <?php echo htmlspecialchars($user["username"], ENT_QUOTES, 'UTF-8'); ?>
                        </td>


                        <!-- Email Address -->
                        <td>
                            <?php echo htmlspecialchars($user["email"], ENT_QUOTES, 'UTF-8'); ?>
                        </td>


                        <!-- ======================================== -->
                        <!-- USER ROLE -->
                        <!-- ======================================== -->

                        <td>

                            <?php if ($user["role"] === "admin"): ?>

                                <!-- Admin Account -->
                                <span class="role admin-role">
                                    Admin
                                </span>

                            <?php else: ?>

                                <!-- Regular User Account -->
                                <span class="role">
                                    User
                                </span>

                            <?php endif; ?>

                        </td>


                        <!-- Account Created Date -->
                        <td>
                            <?php echo htmlspecialchars($user["created_at"], ENT_QUOTES, 'UTF-8'); ?>
                        </td>


                        <!-- ======================================== -->
                        <!-- DELETE USER ACCOUNT ACTION -->
                        <!-- ======================================== -->

                        <td>

                            <?php if ($user["role"] === "user"): ?>

                                <!-- Delete Regular User Account -->
                                <form
                                    method="POST"
                                    action="delete-user.php"
                                    onsubmit="return confirm('Are you sure you want to delete this user account? This action will also delete related records such as donor details, emergency requests and chat history.');"
                                >

                                    <!-- User ID -->
                                    <input
                                        type="hidden"
                                        name="user_id"
                                        value="<?php echo (int)$user["id"]; ?>"
                                    >

                                    <!-- CSRF Security Token -->
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"
                                    >

                                    <!-- Delete Button -->
                                    <button type="submit" class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            <?php else: ?>

                                <!-- Protect Admin Accounts -->
                                <span class="protected-btn">
                                    Protected
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>


            <!-- ======================================== -->
            <!-- EMPTY SEARCH RESULTS -->
            <!-- ======================================== -->

            <?php else: ?>

                <tr>

                    <td colspan="7" class="empty">

                        <?php if ($search !== ""): ?>

                            No matching user accounts found.

                        <?php else: ?>

                            No registered users found.

                        <?php endif; ?>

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
