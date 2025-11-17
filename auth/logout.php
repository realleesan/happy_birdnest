<?php
/**
 * Logout - Works for both regular users and admin
 */
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to homepage
header('Location: /Happy_BirdNest/');
exit();
?>
