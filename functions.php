
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION["user_id"]);
}

function hasRole($role) {
    return isset($_SESSION["role"])
        && strtolower(trim($_SESSION["role"])) === strtolower(trim($role));
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

function requireRole($role) {
    requireLogin();

    if (!hasRole($role)) {
        http_response_code(403);
        die("Access Denied! Your account does not have permission to access this page.");
    }
}

?>