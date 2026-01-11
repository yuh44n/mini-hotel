<?php
/**
 * Initialization Script
 * 
 * This file sets up the session configuration, connects to the database,
 * and defines common helper functions used throughout the application.
 */

// -----------------------------------------------------------------------------
// 1. Session Configuration
// -----------------------------------------------------------------------------

// Set session security and lifetime parameters
ini_set('session.cookie_lifetime', 86400); // 1 day
ini_set('session.gc_maxlifetime', 86400);  // 1 day
ini_set('session.use_strict_mode', 1);     // Prevent session fixation
ini_set('session.cookie_httponly', 1);     // Prevent JavaScript access to session cookie
ini_set('session.cookie_samesite', 'Lax'); // CSRF protection
ini_set('session.name', 'HOTEL_SESSION');  // Custom session name

// Start the session
session_start();

// Set default character encoding
ini_set('default_charset', 'UTF-8');

// -----------------------------------------------------------------------------
// 2. Database Connection
// -----------------------------------------------------------------------------

require_once 'connect.php';

// -----------------------------------------------------------------------------
// 3. Helper Functions
// -----------------------------------------------------------------------------

/**
 * Check if a user is currently logged in.
 * 
 * @return bool True if logged in, false otherwise.
 */
function isLoggedIn() {
    return isset($_SESSION['ID_CLIENT']) && !empty($_SESSION['ID_CLIENT']);
}

/**
 * Enforce login requirement for a page.
 * Redirects to login page if the user is not authenticated.
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.html");
        exit();
    }
}

/**
 * Check if the current user is an administrator.
 * 
 * @return bool True if admin, false otherwise.
 */
function isAdmin() {
    // Role 0 is typically reserved for Admin
    return isset($_SESSION['ROLE']) && $_SESSION['ROLE'] == 0;
}

/**
 * Log a user into the system by setting session variables.
 * 
 * @param int $userId The user's ID
 * @param string $nom User's last name
 * @param string $prenom User's first name
 * @param int $role User's role ID
 */
function loginUser($userId, $nom, $prenom, $role) {
    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true);
    
    $_SESSION['ID_CLIENT'] = $userId;
    $_SESSION['NOM'] = $nom;
    $_SESSION['PRENOM'] = $prenom;
    $_SESSION['ROLE'] = $role;
    $_SESSION['LOGIN_TIME'] = time();
}

/**
 * Log the user out and destroy the session.
 */
function logoutUser() {
    // Unset all session variables
    $_SESSION = [];
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session storage
    session_destroy();
}
?>
