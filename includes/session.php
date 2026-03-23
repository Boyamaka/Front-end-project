<?php
session_start();

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Require user to be logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        sendResponse(false, 'Please login to access this resource', null, 401);
    }
}

/**
 * Require specific role
 */
function requireRole($required_role) {
    requireLogin();
    
    if ($_SESSION['role'] !== $required_role) {
        sendResponse(false, 'You do not have permission to access this resource', null, 403);
    }
}

/**
 * Create user session
 */
function createUserSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
}

/**
 * Destroy user session
 */
function destroyUserSession() {
    $_SESSION = array();
    session_destroy();
}
?>