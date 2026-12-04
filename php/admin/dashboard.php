
// =========================================
// START SESSION
// =========================================

<?php

session_start();


// =========================================
// CHECK ADMIN ACCESS AND AUTHENTICATION
// =========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header(
        "Location: ../../html/login.html?form=login&error=" .
        urlencode("Please login as an administrator.")
    );
    exit();
}


// =========================================
// GET AND ESCAPE ADMIN NAME
// =========================================

$adminName = htmlspecialchars(
    $_SESSION["username"] ?? "Administrator",
    ENT_QUOTES,
    "UTF-8"
);


// =========================================
// GENERATE CSRF TOKEN FOR LOGOUT
// =========================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = htmlspecialchars(
    $_SESSION["csrf_token"],
    ENT_QUOTES,
    "UTF-8"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <!-- =========================================
         PAGE META INFORMATION
    ========================================== -->

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | BloodDonors</title>


    <!-- =========================================
         ADMIN DASHBOARD CSS
    ========================================== -->

    <link rel="stylesheet" href="../../css/admin-dashboard.css">

</head>

<body>

<!-- =========================================
     ADMIN DASHBOARD MAIN LAYOUT
========================================== -->

<div class="admin-layout">


    <!-- =========================================
         SIDEBAR
    ========================================== -->

    <aside class="sidebar">


        <!-- Sidebar Brand and Logo -->
        <div class="sidebar-brand">

            <div class="brand-icon">
                <img src="../../images/cropped_circle.png" alt="BloodDonors Logo">
            </div>

            <div>
                <h2>BloodDonors</h2>
                <span>Administration</span>
            </div>

        </div>


        <!-- Sidebar Divider -->
        <div class="sidebar-divider"></div>


        <!-- Sidebar Menu Label -->
        <p class="menu-label">MAIN MENU</p>


        <!-- =========================================
             SIDEBAR NAVIGATION LINKS
        ========================================== -->

        <nav class="sidebar-nav">

            <!-- Dashboard Link -->
            <a href="dashboard.php" class="nav-link active">
                <span class="nav-icon">⌂</span>
                Dashboard
            </a>

            <!-- User Accounts Link -->
            <a href="manage-users.php" class="nav-link">
                <span class="nav-icon">♙</span>
                User Accounts
            </a>

            <!-- Donor Records Link -->
            <a href="manage-donors.php" class="nav-link">
                <span class="nav-icon">♥</span>
                Donor Records
            </a>

            <!-- Emergency Requests Link -->
            <a href="manage-emergency-requests.php" class="nav-link">
                <span class="nav-icon">⚑</span>
                Emergency Requests
            </a>

            <!-- System Records Link -->
            <a href="manage-system-records.php" class="nav-link">
                <span class="nav-icon">⚙</span>
                System Records
            </a>

        </nav>


        <!-- =========================================
             SIDEBAR BOTTOM - ADMIN PROFILE AND LOGOUT
        ========================================== -->

        <div class="sidebar-bottom">


            <!-- Admin Profile Information -->
            <div class="admin-profile">

                <div class="profile-avatar">A</div>

                <div class="profile-info">
                    <strong><?php echo $adminName; ?></strong>
                    <span>System Administrator</span>
                </div>

            </div>


            <!-- =========================================
                 ADMIN LOGOUT FORM
            ========================================== -->

            <form
                action="logout.php"
                method="POST"
                onsubmit="return confirm('Are you sure you want to logout?');"
            >

                <!-- CSRF Token -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo $csrfToken; ?>"
                >

                <!-- Logout Button -->
                <button type="submit" class="logout-btn">
                    <span>↪</span>
                    Logout
                </button>

            </form>

        </div>

    </aside>


    <!-- =========================================
         MAIN CONTENT AREA
    ========================================== -->

    <main class="main-content">


        <!-- =========================================
             TOPBAR - PAGE TITLE AND ADMIN INFORMATION
        ========================================== -->

        <header class="topbar">

            <!-- Dashboard Page Heading -->
            <div>
                <span class="topbar-label">BLOOD DONATION MANAGEMENT SYSTEM</span>
                <h2>Admin Dashboard</h2>
            </div>

            <!-- Logged-in Admin Information -->
            <div class="topbar-admin">
                <div class="topbar-avatar">A</div>

                <div>
                    <strong><?php echo $adminName; ?></strong>
                    <span>Administrator</span>
                </div>
            </div>

        </header>


        <!-- =========================================
             DASHBOARD CONTENT
        ========================================== -->

        <section class="dashboard-content">


            <!-- =========================================
                 WELCOME SECTION
            ========================================== -->

            <div class="welcome-section">

                <div>
                    <h1>Welcome back, <?php echo $adminName; ?>!</h1>

                    <p>
                        Manage and monitor the Blood Donation Management System
                        from your dashboard.
                    </p>
                </div>

                <!-- Welcome Section Logo -->
                <div class="welcome-icon">
                    <img src="../../images/cropped_circle.png" alt="BloodDonors Logo">
                </div>

            </div>


            <!-- =========================================
                 SYSTEM MANAGEMENT SECTION HEADING
            ========================================== -->

            <div class="section-heading">

                <div>
                    <h2>System Management</h2>
                    <p>Select a section to manage the system.</p>
                </div>

            </div>


            <!-- =========================================
                 DASHBOARD MANAGEMENT CARDS
            ========================================== -->

            <section class="dashboard-cards">


                <!-- User Accounts Management Card -->
                <a href="manage-users.php" class="dashboard-card">

                    <div class="card-top">
                        <div class="card-icon users-icon">♙</div>
                        <span class="card-arrow">↗</span>
                    </div>

                    <h3>Manage User Accounts</h3>

                    <p>
                        View, search and manage registered user accounts.
                    </p>

                    <span class="card-link">Manage Users →</span>

                </a>


                <!-- Donor Records Management Card -->
                <a href="manage-donors.php" class="dashboard-card">

                    <div class="card-top">
                        <div class="card-icon donors-icon">♥</div>
                        <span class="card-arrow">↗</span>
                    </div>

                    <h3>Manage Donor Records</h3>

                    <p>
                        View, search and manage registered donor information.
                    </p>

                    <span class="card-link">Manage Donors →</span>

                </a>


                <!-- Emergency Requests Management Card -->
                <a href="manage-emergency-requests.php" class="dashboard-card">

                    <div class="card-top">
                        <div class="card-icon emergency-icon">⚑</div>
                        <span class="card-arrow">↗</span>
                    </div>

                    <h3>Manage Emergency Requests</h3>

                    <p>
                        Monitor, search and manage emergency blood requests.
                    </p>

                    <span class="card-link">Manage Requests →</span>

                </a>


                <!-- System Records Management Card -->
                <a href="manage-system-records.php" class="dashboard-card">

                    <div class="card-top">
                        <div class="card-icon records-icon">⚙</div>
                        <span class="card-arrow">↗</span>
                    </div>

                    <h3>Manage System Records</h3>

                    <p>
                        Manage donation camp records and donor update notifications.
                    </p>

                    <span class="card-link">Manage Records →</span>

                </a>

            </section>


            <!-- =========================================
                 DASHBOARD FOOTER
            ========================================== -->

            <footer class="dashboard-footer">
                <p>BloodDonors Management System</p>
                <span>Admin Panel</span>
            </footer>

        </section>

    </main>

</div>

</body>
</html>
