<?php
/**
 * User Reservations Page
 * 
 * Displays the list of reservations for the logged-in user and allows cancellation.
 */

require_once 'init.php';

// Ensure database connection uses UTF-8
$conn->set_charset("utf8");

// Require login to access this page
requireLogin();

$id_client = $_SESSION['ID_CLIENT'];
$annulation_message = '';
$annulation_error = '';

// -----------------------------------------------------------------------------
// 1. Handle Reservation Cancellation
// -----------------------------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'cancel') {
    $id_reservation = $_POST['id_reservation'];
    
    // Check if the reservation belongs to the user
    $sql_check = "SELECT DATE_ARRIVEE FROM reservation WHERE ID_RESERVATION = ? AND ID_CLIENT = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $id_reservation, $id_client);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $reservation = $result_check->fetch_assoc();
        
        // Only allow cancellation for future reservations
        if (strtotime($reservation['DATE_ARRIVEE']) > strtotime(date('Y-m-d'))) {
            $sql_update = "UPDATE reservation SET STATUT_RESERVATION = 'Annulée' WHERE ID_RESERVATION = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("i", $id_reservation);
            
            if ($stmt_update->execute()) {
                $annulation_message = "Votre réservation a été annulée avec succès.";
            } else {
                $annulation_error = "Une erreur est survenue lors de l'annulation.";
            }
        } else {
            $annulation_error = "Impossible d'annuler une réservation passée ou en cours.";
        }
    } else {
        $annulation_error = "Réservation introuvable ou accès refusé.";
    }
}

// -----------------------------------------------------------------------------
// 2. Fetch User Reservations
// -----------------------------------------------------------------------------

$sql = "SELECT r.*, c.NUMERO_CHAMBRE, c.TARIF 
        FROM reservation r 
        JOIN chambre c ON r.ID_CHAMBRE = c.ID_CHAMBRE 
        WHERE r.ID_CLIENT = ? 
        ORDER BY r.DATE_RESERVATION DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_client);
$stmt->execute();
$result = $stmt->get_result();

$reservations = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $reservations[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mes Réservations - Hôtel Élégance</title>
    <link rel="stylesheet" href="main.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="chambres_client.css" />
    <style>
        /* Specific styles for reservations page */
        .reservation-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid #667eea;
        }
        .reservation-header {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .reservation-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .reservation-status {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9em;
            font-weight: bold;
        }
        .status-Confirmée { background: #d4edda; color: #155724; }
        .status-En-attente { background: #fff3cd; color: #856404; }
        .status-Annulée { background: #f8d7da; color: #721c24; }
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
                <li><a href="indexC.php">Accueil</a></li>
                <li><a href="chambres.php">Chambres</a></li>
                <li><a href="reservations.php" class="active">Réservations</a></li>
            </ul>
            <div class="user-actions">
                <span class="welcome-msg">Bienvenue, <?php echo htmlspecialchars($_SESSION['PRENOM']); ?></span>
                <a href="logout.php" class="btn logout-btn">Déconnexion</a>
            </div>
        </nav>
    </header>

    <main>
        <section class="page-header">
            <h2>Mes Réservations</h2>
            <p>Historique et état de vos séjours</p>
        </section>
        
        <?php if ($annulation_message): ?>
            <div class="success-message"><?php echo $annulation_message; ?></div>
        <?php endif; ?>
        
        <?php if ($annulation_error): ?>
            <div class="error-message"><?php echo $annulation_error; ?></div>
        <?php endif; ?>

        <div class="reservations-list">
            <?php if (empty($reservations)): ?>
                <p style="text-align: center; color: #666;">Vous n'avez aucune réservation pour le moment.</p>
            <?php else: ?>
                <?php foreach ($reservations as $res): ?>
                    <div class="reservation-card">
                        <div class="reservation-header">
                            <span class="reservation-id">#<?php echo $res['ID_RESERVATION']; ?></span>
                            <span class="reservation-date">Réservé le <?php echo date('d/m/Y', strtotime($res['DATE_RESERVATION'])); ?></span>
                        </div>
                        <div class="reservation-details">
                            <div class="detail-item">
                                <strong>Chambre:</strong> <?php echo $res['NUMERO_CHAMBRE']; ?>
                            </div>
                            <div class="detail-item">
                                <strong>Arrivée:</strong> <?php echo date('d/m/Y', strtotime($res['DATE_ARRIVEE'])); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Départ:</strong> <?php echo date('d/m/Y', strtotime($res['DATE_DEPART'])); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Statut:</strong> 
                                <span class="reservation-status status-<?php echo str_replace(' ', '-', $res['STATUT_RESERVATION']); ?>">
                                    <?php echo $res['STATUT_RESERVATION']; ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($res['STATUT_RESERVATION'] != 'Annulée' && strtotime($res['DATE_ARRIVEE']) > strtotime(date('Y-m-d'))): ?>
                            <div class="reservation-actions" style="margin-top: 15px; text-align: right;">
                                <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ?');">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="id_reservation" value="<?php echo $res['ID_RESERVATION']; ?>">
                                    <button type="submit" class="btn cancel-btn" style="background: #e74c3c; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer;">
                                        Annuler la réservation
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; 2025 Hôtel Élégance - Tous droits réservés</p>
    </footer>

    <script src="main.js"></script>
</body>
</html>
