<?php
/**
 * Logout Script
 * 
 * Handles user logout by clearing the session and redirecting to the login page.
 */

require_once 'init.php';

// Perform logout
logoutUser();

// Redirect to login page
header("Location: login.html");
exit();
?>
