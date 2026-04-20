<?php
require_once 'db.php';

startSecureSession();

// Log logout activity if user is logged in AND function exists
if (isLoggedIn()) {
    $user = getCurrentUser();
    // Check if the logging function exists before calling it
    if (function_exists('logUserActivity')) {
        logUserActivity($user['id'], 'logout', "User logged out");
    }
    // Optional: you can still log to a file or error_log as fallback
    else {
        error_log("User {$user['email']} logged out at " . date('Y-m-d H:i:s'));
    }
}

// Destroy session
destroyUserSession();

// Redirect to login page
header('Location: login.php');
exit();
?>