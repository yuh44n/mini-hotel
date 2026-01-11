<?php
/**
 * Add Reservation Page (Admin)
 * 
 * Allows administrators to manually create a new reservation.
 */

require_once '../init.php';

// Verify admin access
if (!isAdmin()) {
    header("Location: ../login.html");
    exit();
}

$message = '';
$message_type = '';

// -----------------------------------------------------------------------------
// 1. Handle Form Submission
// -----------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_client = $_POST['id_client'] ?? '';
    $id_chambre = $_POST['id_chambre'] ?? '';
    $date_arrivee = $_POST['date_arrivee'] ?? '';
    $date_depart = $_POST['date_depart'] ?? '';
    $statut_reservation = $_POST['statut_reservation'] ?? 'En attente';

    // Validation
    if (empty($id_client) || empty($id_chambre) || empty($date_arrivee) || empty($date_depart)) {
        $message = "Veuillez remplir tous les champs requis.";
        $message_type = 'error';
    } elseif ($date_depart <= $date_arrivee) {
        $message = "La date de départ doit être postérieure à la date d'arrivée.";
        $message_type = 'error';
    } else {
        // Insert reservation
        $sql = "INSERT INTO reservation (ID_CLIENT, ID_CHAMBRE, DATE_ARRIVEE, DATE_DEPART, STATUT_RESERVATION, DATE_RESERVATION) VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisss", $id_client, $id_chambre, $date_arrivee, $date_depart, $statut_reservation);

        if ($stmt->execute()) {
            // Update room status if necessary (e.g. if arrival is today)
            // Ideally we should check if dates overlap with existing reservations first
            // For now, we keep it simple as requested
            
            header('Location: reservations.php');
            exit();
        } else {
            $message = "Erreur lors de l'ajout : " . $conn->error;
            $message_type = 'error';
        }
    }
}

// -----------------------------------------------------------------------------
// 2. Fetch Data for Dropdowns
// -----------------------------------------------------------------------------

// Fetch clients
$clients = [];
$result = $conn->query("SELECT ID_CLIENT, NOM, PRENOM FROM client ORDER BY NOM, PRENOM");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $clients[] = $row;
    }
}

// Fetch rooms
$chambres = [];
$result = $conn->query("SELECT ID_CHAMBRE, NUMERO_CHAMBRE, TARIF FROM chambre ORDER BY NUMERO_CHAMBRE");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $chambres[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter Réservation - Admin</title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <div class="admin-container">
        <div class="admin-page-header">
            <h1>Ajouter une Réservation</h1>
            <a href="reservations.php" class="admin-btn-back">Retour</a>
        </div>

        <?php if ($message): ?>
            <div class="admin-message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="admin-card">
            <form action="" method="POST">
                <div class="form-group">
                    <label for="id_client">Client :</label>
                    <select id="id_client" name="id_client" required>
                        <option value="">Sélectionner un Client</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['ID_CLIENT']; ?>">
                                <?php echo htmlspecialchars($client['NOM'] . ' ' . $client['PRENOM']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_chambre">Chambre :</label>
                    <select id="id_chambre" name="id_chambre" required>
                        <option value="">Sélectionner une Chambre</option>
                        <?php foreach ($chambres as $chambre): ?>
                            <option value="<?php echo $chambre['ID_CHAMBRE']; ?>">
                                Chambre <?php echo htmlspecialchars($chambre['NUMERO_CHAMBRE']); ?> (<?php echo $chambre['TARIF']; ?>€)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="date_arrivee">Date d'Arrivée :</label>
                        <input type="date" id="date_arrivee" name="date_arrivee" required>
                    </div>

                    <div class="form-group">
                        <label for="date_depart">Date de Départ :</label>
                        <input type="date" id="date_depart" name="date_depart" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="statut_reservation">Statut :</label>
                    <select id="statut_reservation" name="statut_reservation">
                        <option value="En attente">En attente</option>
                        <option value="Confirmée">Confirmée</option>
                        <option value="Annulée">Annulée</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="admin-button">Ajouter la Réservation</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
