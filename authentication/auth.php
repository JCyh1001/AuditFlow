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

    if (!in_array($_SESSION["role"] ?? "", (array)$allowedRoles, true)) {

        http_response_code(403);

        exit("
            <h1>403 - Access Denied</h1>
            <p>You do not have permission to access this page.</p>
            <a href='/AuditFlow/index.php'>Back to Dashboard</a>
        ");
    }
}

// Get current user role
function currentRole() {

    return $_SESSION["role"] ?? null;
}

// Get current user ID
function currentUserId() {

    return $_SESSION["user_id"] ?? null;
}

// Check whether user has permission
function hasRole($roles) {

    return in_array(
        currentRole(),
        (array)$roles,
        true
    );
}

?>