<?php
/**
 * Client Dashboard & Profile Management
 * 
 * Allows the user to view and update their profile information.
 */

require_once 'init.php';

// Ensure user is logged in
requireLogin();

// Ensure database connection uses UTF-8
$conn->set_charset("utf8");

$message = '';
$message_type = '';

// -----------------------------------------------------------------------------
// 1. Handle Profile Update
// -----------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_profile') {
    
    // Sanitize input
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $confirm_email = trim($_POST['confirm_email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Basic validation
    if (empty($nom) || empty($prenom) || empty($email)) {
        $errors[] = "Nom, Prénom et Email sont obligatoires.";
    }
    
    if ($email !== $confirm_email) {
        $errors[] = "La confirmation de l'email ne correspond pas.";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide.";
    }
    
    // Check if email is taken by another user
    $sql = "SELECT ID_CLIENT FROM client WHERE EMAIL = ? AND ID_CLIENT != ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $email, $_SESSION['ID_CLIENT']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Cet email est déjà utilisé par un autre compte.";
    }
    
    // Password update logic
    $password_update = false;
    $hashed_password = null;
    
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Le mot de passe actuel est requis pour définir un nouveau mot de passe.";
        } else {
            // Verify current password
            $sql_pass = "SELECT password FROM client WHERE ID_CLIENT = ?";
            $stmt_pass = $conn->prepare($sql_pass);
            $stmt_pass->bind_param("i", $_SESSION['ID_CLIENT']);
            $stmt_pass->execute();
            $result_pass = $stmt_pass->get_result()->fetch_assoc();
            
            if (!password_verify($current_password, $result_pass['password'])) {
                $errors[] = "Le mot de passe actuel est incorrect.";
            } elseif ($new_password !== $confirm_password) {
                $errors[] = "Les nouveaux mots de passe ne correspondent pas.";
            } else {
                $password_update = true;
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            }
        }
    }
    
    // Execute Update
    if (empty($errors)) {
        if ($password_update) {
            $sql = "UPDATE client SET NOM = ?, PRENOM = ?, EMAIL = ?, TELEPHONE = ?, password = ? WHERE ID_CLIENT = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssi", $nom, $prenom, $email, $telephone, $hashed_password, $_SESSION['ID_CLIENT']);
        } else {
            $sql = "UPDATE client SET NOM = ?, PRENOM = ?, EMAIL = ?, TELEPHONE = ? WHERE ID_CLIENT = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $nom, $prenom, $email, $telephone, $_SESSION['ID_CLIENT']);
        }
        
        if ($stmt->execute()) {
            // Update session data
            $_SESSION['NOM'] = $nom;
            $_SESSION['PRENOM'] = $prenom;
            
            $message = "Profil mis à jour avec succès.";
            $message_type = "success";
        } else {
            $message = "Erreur lors de la mise à jour.";
            $message_type = "error";
        }
    } else {
        $message = implode("<br>", $errors);
        $message_type = "error";
    }
}

// -----------------------------------------------------------------------------
// 2. Fetch Client Info
// -----------------------------------------------------------------------------

$sql = "SELECT NOM, PRENOM, EMAIL, TELEPHONE, DATE_INSCRIPTION FROM client WHERE ID_CLIENT = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['ID_CLIENT']);
$stmt->execute();
$client_info = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mon Profil - Hôtel Élégance</title>
    <link rel="stylesheet" href="main.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <style>
        .profile-container {
            max-width: 800px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .message.success { background-color: #d4edda; color: #155724; }
        .message.error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <i class="bx bx-hotel"></i>
            <h1>Hôtel Élégance</h1>
        </div>
        <div class="nav-toggle" id="navToggle">
            <i class="bx bx-menu"></i>
        </div>
        <nav class="navbar">
            <ul class="nav-links">
                <li><a href="indexC.php" class="active">Accueil</a></li>
                <li><a href="chambres.php">Chambres</a></li>
                <li><a href="reservations.php">Réservations</a></li>
            </ul>
            <div class="user-actions">
                <span class="welcome-msg">Bienvenue, <?php echo htmlspecialchars($_SESSION['PRENOM']); ?></span>
                <a href="logout.php" class="btn logout-btn">Déconnexion</a>
            </div>
        </nav>
    </header>

    <main>
        <div class="profile-container">
            <h2>Mon Profil</h2>
            <p>Gérez vos informations personnelles</p>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" value="<?php echo htmlspecialchars($client_info['PRENOM']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" value="<?php echo htmlspecialchars($client_info['NOM']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($client_info['EMAIL']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Confirmer Email</label>
                    <input type="email" name="confirm_email" value="<?php echo htmlspecialchars($client_info['EMAIL']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="telephone" value="<?php echo htmlspecialchars($client_info['TELEPHONE']); ?>">
                </div>
                
                <hr style="margin: 30px 0; border: 0; border-top: 1px solid #eee;">
                <h3>Changer le mot de passe (optionnel)</h3>
                
                <div class="form-group">
                    <label>Mot de passe actuel</label>
                    <input type="password" name="current_password">
                </div>
                
                <div class="form-group">
                    <label>Nouveau mot de passe</label>
                    <input type="password" name="new_password">
                </div>
                
                <div class="form-group">
                    <label>Confirmer le nouveau mot de passe</label>
                    <input type="password" name="confirm_password">
                </div>
                
                <button type="submit" class="btn submit-btn" style="background-color: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">Mettre à jour le profil</button>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; 2025 Hôtel Élégance - Tous droits réservés</p>
    </footer>

    <script src="main.js"></script>
</body>
</html>
