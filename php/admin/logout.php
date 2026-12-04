
<?php

// =========================================
// START SESSION
// =========================================

session_start();


// =========================================
// ALLOW POST REQUESTS ONLY
// =========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit();
}


// =========================================
// VERIFY CSRF TOKEN
// =========================================

if (
    !isset($_POST["csrf_token"]) ||
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    header("Location: dashboard.php");
    exit();
}


// =========================================
// CHECK ADMIN SESSION
// =========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../../html/login.html?form=login");
    exit();
}


// =========================================
// CLEAR SESSION DATA
// =========================================

$_SESSION = [];


// =========================================
// REMOVE SESSION COOKIE
// =========================================

if (ini_get("session.use_cookies")) {

    // Get Current Session Cookie Parameters
    $params = session_get_cookie_params();

    // Expire the Existing Session Cookie
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}


// =========================================
// DESTROY SESSION
// =========================================

session_destroy();


// =========================================
// REDIRECT TO LOGIN PAGE AFTER LOGOUT
// =========================================

header("Location: ../../html/login.html?form=login&logout=success");
exit();

?>
