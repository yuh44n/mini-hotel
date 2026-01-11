<?php
/**
 * Registration Processing Script
 * 
 * Handles the registration form submission, validates input,
 * and creates a new user account in the database.
 */

require_once 'connect.php';

// Only process POST requests
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // 1. Sanitize Input
    $nom = trim($_POST['NOM'] ?? '');
    $prenom = trim($_POST['PRENOM'] ?? '');
    $telephone = trim($_POST['TELEPHONE'] ?? '');
    $email = trim($_POST['EMAIL'] ?? '');
    $email_confirm = trim($_POST['EMAIL_CONFIRM'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // 2. Validate Input
    $errors = [];
    
    // Check required fields
    if (empty($nom) || empty($prenom) || empty($email) || empty($password)) {
        $errors[] = "Tous les champs obligatoires doivent être remplis.";
    }

    // Check email match
    if ($email !== $email_confirm) {
        $errors[] = "Les adresses email ne correspondent pas.";
    }
    
    // Check password match
    if ($password !== $password_confirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide.";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT ID_CLIENT FROM client WHERE EMAIL = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = "Cette adresse email est déjà enregistrée.";
        }
        $stmt->close();
    }
    
    // 3. Process Registration or Handle Errors
    if (!empty($errors)) {
        // Display errors via JavaScript alert and go back
        $errorString = implode("\\n", array_map('addslashes', $errors));
        echo "<script>
                alert('$errorString');
                window.history.back();
              </script>";
        exit();
    }
    
    // Hash the password
    $password_hashed = password_hash($password, PASSWORD_DEFAULT);
    $date_inscription = date("Y-m-d");

    // Insert new user
    $insert_stmt = $conn->prepare("INSERT INTO client (NOM, PRENOM, TELEPHONE, EMAIL, password, DATE_INSCRIPTION) VALUES (?, ?, ?, ?, ?, ?)");
    $insert_stmt->bind_param("ssssss", $nom, $prenom, $telephone, $email, $password_hashed, $date_inscription);

    if ($insert_stmt->execute()) {
        // Redirect to success page
        header("Location: success.html");
        exit();
    } else {
        // Log system error and show generic message
        error_log("Registration Error: " . $insert_stmt->error);
        echo "Une erreur est survenue lors de l'inscription. Veuillez réessayer plus tard.";
    }
    
    $insert_stmt->close();
} else {
    // If accessed directly without POST, redirect to login
    header("Location: login.html");
    exit();
}
?>
