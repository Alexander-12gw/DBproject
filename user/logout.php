<?php
require_once '../includes/config.php';

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to home page with logout message
flash('message', 'You have been successfully logged out', 'success');
redirect('/');
?>