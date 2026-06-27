<?php
// Authentication check file
// Include this file in pages that require authentication

// Check if session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    // User is not logged in, redirect to login page
    header('Location: index.php');
    exit();
}

// Check session timeout
if (isset($_SESSION['last_activity'])) {
    $inactive_time = time() - $_SESSION['last_activity'];
    
    if ($inactive_time > SESSION_TIMEOUT) {
        // Session has expired
        session_unset();
        session_destroy();
        header('Location: index.php?message=session_expired');
        exit();
    }
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Function to check if user has specific role
function check_user_role($required_role) {
    if ($_SESSION['user_role'] !== $required_role) {
        header('Location: index.php?message=access_denied');
        exit();
    }
}

// Function to check if user has any of the specified roles
function check_user_roles($required_roles) {
    if (!in_array($_SESSION['user_role'], $required_roles)) {
        header('Location: index.php?message=access_denied');
        exit();
    }
}

// Function to get current user ID
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Function to get current user role
function get_current_user_role() {
    return $_SESSION['user_role'] ?? null;
}

// Function to get current user name
function get_current_user_name() {
    return $_SESSION['user_name'] ?? null;
}

// Function to check if current user is trainee
function is_trainee() {
    return $_SESSION['user_role'] === 'trainee';
}

// Function to check if current user is supervisor
function is_supervisor() {
    return $_SESSION['user_role'] === 'supervisor';
}

// Function to check if current user is admin
function is_admin() {
    return $_SESSION['user_role'] === 'admin';
}
?>
