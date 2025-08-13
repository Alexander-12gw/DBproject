<?php
// includes/auth.php

/**
 * Authentication Helper Functions
 * 
 * Important: This file should be included in any page that requires
 * user authentication or session management.
 */

session_start();

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}
/**
 * Redirect to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: /user/login.php');
        exit();
    }
}

/**
 * Redirect to dashboard if already logged in
 */
function requireGuest() {
    if (isLoggedIn()) {
        header('Location: /user/orders.php');
        exit();
    }
}

/**
 * Check if current user is admin
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

/**
 * Require admin privileges
 */
function requireAdmin() {
    if (!isAdmin()) {
        header('HTTP/1.0 403 Forbidden');
        die('Access denied. Admin privileges required.');
    }
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Password hashing wrapper
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password against hash
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Secure redirect helper
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Flash message system
 */
function flashMessage($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Display flash messages
 */
function displayFlashMessages() {
    if (!empty($_SESSION['flash_messages'])) {
        foreach ($$_SESSION['flash_messages'] as $message) {
            echo '<div class="alert alert-' . htmlspecialchars($message['type']) . '">' 
               . htmlspecialchars($message['message']) 
               . '</div>';
        }
        unset($_SESSION['flash_messages']);
    }
}

/**
 * Secure session regeneration
 */
function regenerateSession() {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Auto-regenerate session ID every 30 minutes for security
if (!isset($_SESSION['last_regeneration']) || 
    time() - $_SESSION['last_regeneration'] > 1800) {
    regenerateSession();
}