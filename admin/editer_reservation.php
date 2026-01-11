<?php
/**
 * Edit Reservation Page (Admin)
 * 
 * Allows administrators to modify reservation status.
 */

require_once '../init.php';

// Verify admin access
if (!isAdmin()) {
    header("Location: ../login.html");
    exit();
}

// Validate ID
$id_reservation = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id_reservation <= 0) {
    header("Location: reservations.php");
    exit();
}

$message = '';
$error = '';

// -----------------------------------------------------------------------------
// 1. Handle Update
// -----------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statut_reservation = $_POST['statut_reservation'];

    $sql = "UPDATE reservation SET STATUT_RESERVATION = ? WHERE ID_RESERVATION = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $statut_reservation, $id_reservation);

    if ($stmt->execute()) {
        header('Location: reservations.php');
        exit();
    } else {
        $error = "Erreur lors de la mise à jour : " . $conn->error;
    }
}

// -----------------------------------------------------------------------------
// 2. Fetch Reservation Data
// -----------------------------------------------------------------------------

$sql = "SELECT r.*, c.NUMERO_CHAMBRE, cl.NOM, cl.PRENOM 
        FROM reservation r 
        JOIN chambre c ON r.ID_CHAMBRE = c.ID_CHAMBRE 
        JOIN client cl ON r.ID_CLIENT = cl.ID_CLIENT
        WHERE r.ID_RESERVATION = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_reservation);
$stmt->execute();
$reservation = $stmt->get_result()->fetch_assoc();

if (!$reservation) {
    die("Réservation introuvable.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Réservation - Admin</title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="admin.css">
    <style>
        .edit-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .info-group {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .info-label {
            font-weight: bold;
            color: #555;
            display: block;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="edit-container">
        <div class="admin-page-header">
            <h2>Modifier la Réservation #<?php echo $id_reservation; ?></h2>
        </div>

        <?php if ($error): ?>
            <div class="admin-message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="info-group">
            <span class="info-label">Client</span>
            <?php echo htmlspecialchars($reservation['PRENOM'] . ' ' . $reservation['NOM']); ?>
        </div>

        <div class="info-group">
            <span class="info-label">Chambre</span>
            N° <?php echo htmlspecialchars($reservation['NUMERO_CHAMBRE']); ?>
        </div>

        <div class="info-group">
            <span class="info-label">Dates</span>
            Du <?php echo date('d/m/Y', strtotime($reservation['DATE_ARRIVEE'])); ?> 
            au <?php echo date('d/m/Y', strtotime($reservation['DATE_DEPART'])); ?>
        </div>

        <form method="post">
            <div class="form-group">
                <label for="statut_reservation">Statut :</label>
                <select name="statut_reservation" id="statut_reservation" style="width: 100%; padding: 10px; margin-top: 5px;">
                    <option value="En attente" <?php echo ($reservation['STATUT_RESERVATION'] == 'En attente') ? 'selected' : ''; ?>>En attente</option>
                    <option value="Confirmée" <?php echo ($reservation['STATUT_RESERVATION'] == 'Confirmée') ? 'selected' : ''; ?>>Confirmée</option>
                    <option value="Annulée" <?php echo ($reservation['STATUT_RESERVATION'] == 'Annulée') ? 'selected' : ''; ?>>Annulée</option>
                </select>
            </div>
            
            <div class="form-actions" style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="submit" class="admin-button" style="flex: 1;">Enregistrer</button>
                <a href="reservations.php" class="admin-button" style="background: #ccc; text-align: center; flex: 1;">Annuler</a>
            </div>
        </form>
    </div>
</body>
</html>
