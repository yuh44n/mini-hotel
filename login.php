<?php
/**
 * Login Processing Script
 * 
 * Handles user authentication and session creation.
 */

require_once 'init.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: indexC.php");
    exit();
}

$error_message = "";

// Process Login Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // Get and sanitize input
    $email = trim($_POST['EMAIL'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error_message = "Veuillez remplir tous les champs.";
    } else {
        // Prepare query to fetch user
        $stmt = $conn->prepare("SELECT ID_CLIENT, NOM, PRENOM, password, role FROM client WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        // Check if user exists
        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $nom, $prenom, $hashed_password, $role);
            $stmt->fetch();
            
            // Verify password
            if (password_verify($password, $hashed_password)) {
                // Log user in
                loginUser($id, $nom, $prenom, $role);
                
                // Redirect based on role
                if ($role == 0) {
                    header("Location: admin/index.php");
                } else {
                    header("Location: indexC.php");
                }
                exit();
            } else {
                $error_message = "Mot de passe incorrect.";
            }
        } else {
            $error_message = "Adresse email non trouvée.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Connexion - Hôtel Élégance</title>
    <link rel="stylesheet" href="login.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
</head>
<body>
    <div class="container">
        <!-- Display Error Messages -->
        <?php if (!empty($error_message)): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 15px; margin-bottom: 20px; border-radius: 8px; text-align: center; border: 1px solid #f5c6cb;">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
      
        <!-- Login Form -->
        <div class="form-box login">
            <form action="login.php" method="POST">
                <h1>Connexion</h1>
                <div class="input-box">
                    <input type="email" name="EMAIL" placeholder="Email" required />
                    <i class="bx bxs-envelope"></i>
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="Mot de passe" required />
                    <i class="bx bxs-lock-alt"></i>
                </div>
                <div class="forgot-link">
                    <a href="#">Mot de passe oublié ?</a>
                </div>
                <button type="submit" class="btn">Se connecter</button>
            </form>
        </div>

        <!-- Registration Form (Hidden by default, toggled via CSS/JS) -->
        <div class="form-box register">
            <form action="register.php" method="POST">
                <h1>Inscription</h1>
                <div class="input-box">
                    <input type="text" name="PRENOM" placeholder="Prénom" required />
                    <i class="bx bxs-user"></i>
                </div>
                <div class="input-box">
                    <input type="text" name="NOM" placeholder="Nom" required />
                    <i class="bx bxs-user"></i>
                </div>
                <div class="input-box">
                    <input type="tel" name="TELEPHONE" placeholder="Téléphone" required />
                    <i class="bx bxs-phone"></i>
                </div>
                <div class="input-box">
                    <input type="email" name="EMAIL" placeholder="Email" required />
                    <i class="bx bxs-envelope"></i>
                </div>
                <div class="input-box">
                    <input type="email" name="EMAIL_CONFIRM" placeholder="Confirmer Email" required />
                    <i class="bx bxs-envelope"></i>
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="Mot de passe" required />
                    <i class="bx bxs-lock-alt"></i>
                </div>
                <div class="input-box">
                    <input type="password" name="password_confirm" placeholder="Confirmer Mot de passe" required />
                    <i class="bx bxs-lock-alt"></i>
                </div>
                <button type="submit" class="btn">S'inscrire</button>
            </form>
        </div>

        <!-- Toggle Panel for Animation -->
        <div class="toggle-box">
            <div class="toggle-panel toggle-left">
                <h1>Bon retour !</h1>
                <p>Vous avez déjà un compte ?</p>
                <button class="btn login-btn">Se connecter</button>
            </div>
            <div class="toggle-panel toggle-right">
                <h1>Bienvenue !</h1>
                <p>Vous n'avez pas de compte ?</p>
                <button class="btn register-btn">S'inscrire</button>
            </div>
        </div>
    </div>
    
    <script src="login.js"></script>
</body>
</html>
