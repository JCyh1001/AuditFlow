<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether user is logged in
function requireLogin() {

    if (!isset($_SESSION["user_id"])) {
        header("Location: /AuditFlow/authentication/login.php");
        exit();
    }
}

// Check user role
function requireRole($allowedRoles) {

    requireLogin();

    if (!in_array($_SESSION["role"], $allowedRoles, true)) {
        http_response_code(403);
        exit("Access Denied. You do not have permission.");
    }
}

?>