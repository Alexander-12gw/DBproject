<?php
session_start();

// Database configuration
$serverName = "DESKTOP-F31PIH2\ALEXKHIM";
$connectionInfo = array(
    "Database" => "ComputerStore",
    "UID" => "sa",
    "PWD" => "1234"
);

// Establish connection
$conn = sqlsrv_connect($serverName, $connectionInfo);

if (!$conn) {
    die("Connection failed: " . print_r(sqlsrv_errors(), true));
}

// Helper function to redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
}

// Flash message system
function flash($name = '', $message = '') {
    if (!empty($name)) {
        if (!empty($message)) {
            $_SESSION[$name] = $message;
        } else {
            echo !empty($_SESSION[$name]) ? $_SESSION[$name] : '';
            unset($_SESSION[$name]);
        }
    }
}
?>