<?php
/**
 * Database Connection Configuration
 * 
 * This file handles the connection to the MySQL database.
 * It uses the MySQLi extension and includes error handling.
 */

// Database credentials
$host = "localhost";
$username = "root";
$password = "";
$database = "hotel_base_donnees";

// Enable error reporting for MySQLi to throw exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Create a new MySQLi connection
    $conn = new mysqli($host, $username, $password, $database);

    // Set the character set to UTF-8 for proper text encoding
    $conn->set_charset("utf8");

} catch (Exception $e) {
    // Log the actual error for the administrator
    error_log("Connection Error: " . $e->getMessage());
    
    // Stop execution and show a friendly message to the user
    die("Désolé, une erreur de connexion à la base de données est survenue.");
}
?>
