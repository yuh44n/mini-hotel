<?php
/**
 * Rooms Management Page (Client Side)
 * 
 * Displays available rooms and handles the reservation process.
 */

require_once 'init.php';

// Ensure database connection uses UTF-8
$conn->set_charset("utf8");

// Initialize variables
$reservation_message = '';
$reservation_error = '';

// -----------------------------------------------------------------------------
// 1. Handle Reservation Submission
// -----------------------------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'reserve') {
    
    // Check login status first
    if (!isLoggedIn()) {
        header("Location: login.html");
        exit();
    }

    // Get and sanitize input
    $id_chambre = $_POST['id_chambre'];
    $id_client = $_SESSION['ID_CLIENT'];
    $date_reservation = date('Y-m-d');
    $date_arrivee = $_POST['date_arrivee'];
    $date_depart = $_POST['date_depart'];
    $statut_reservation = "En attente";
    
    // Validate dates
    $today = date('Y-m-d');
    
    if ($date_arrivee < $today) {
        $reservation_error = "La date d'arrivée ne peut pas être dans le passé.";
    } elseif ($date_depart <= $date_arrivee) {
        $reservation_error = "La date de départ doit être postérieure à la date d'arrivée.";
    } else {
        // Check availability (prevent overlapping reservations)
        // Overlap logic: (StartA <= EndB) and (EndA >= StartB)
        $sql_check = "SELECT ID_RESERVATION FROM reservation 
                      WHERE ID_CHAMBRE = ? 
                      AND STATUT_RESERVATION != 'Annulée'
                      AND (DATE_ARRIVEE < ? AND DATE_DEPART > ?)";
        
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("iss", $id_chambre, $date_depart, $date_arrivee);
        
        if ($stmt_check->execute()) {
            $result_check = $stmt_check->get_result();
            
            if ($result_check->num_rows > 0) {
                $reservation_error = "Cette chambre est déjà réservée pour la période sélectionnée.";
            } else {
                // Proceed with reservation
                $sql_insert = "INSERT INTO reservation (ID_CLIENT, ID_CHAMBRE, DATE_RESERVATION, DATE_ARRIVEE, DATE_DEPART, STATUT_RESERVATION) 
                               VALUES (?, ?, ?, ?, ?, ?)";
                
                $stmt_insert = $conn->prepare($sql_insert);
                $stmt_insert->bind_param("iissss", $id_client, $id_chambre, $date_reservation, $date_arrivee, $date_depart, $statut_reservation);
                
                if ($stmt_insert->execute()) {
                    // Update room status if the reservation starts today
                    if ($date_arrivee == $today) {
                        $sql_update = "UPDATE chambre SET STATUT_CHAMBRE = 'Occupée' WHERE ID_CHAMBRE = ?";
                        $stmt_update = $conn->prepare($sql_update);
                        $stmt_update->bind_param("i", $id_chambre);
                        $stmt_update->execute();
                    }
                    
                    $reservation_message = "Votre réservation a été enregistrée avec succès du " . date('d/m/Y', strtotime($date_arrivee)) . " au " . date('d/m/Y', strtotime($date_depart)) . ".";
                } else {
                    $reservation_error = "Erreur technique lors de la réservation. Veuillez réessayer.";
                }
            }
        } else {
            $reservation_error = "Erreur lors de la vérification de la disponibilité.";
        }
    }
}

// -----------------------------------------------------------------------------
// 2. Fetch Available Rooms
// -----------------------------------------------------------------------------

// Only show rooms that are currently marked as 'Libre'
$sql = "SELECT * FROM chambre WHERE STATUT_CHAMBRE = 'Libre'";
$result = $conn->query($sql);

$chambres = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $chambres[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Chambres - Hôtel Élégance</title>
    <link rel="stylesheet" href="main.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="chambres_client.css" />
</head>
<body>
    <!-- Header -->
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
                <li><a href="chambres.php" class="active">Chambres</a></li>
                <li><a href="reservations.php">Réservations</a></li>
            </ul>
            <div class="user-actions">
                <?php if (isLoggedIn()): ?>
                    <span class="welcome-msg">Bienvenue, <?php echo htmlspecialchars($_SESSION['PRENOM']); ?></span>
                    <a href="logout.php" class="btn logout-btn">Déconnexion</a>
                <?php else: ?>
                    <a href="login.html" class="btn login-btn">Connexion</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main>
        <section class="page-header">
            <h2>Chambres Disponibles</h2>
            <p>Découvrez nos chambres disponibles et réservez dès maintenant</p>
        </section>
        
        <!-- Feedback Messages -->
        <?php if ($reservation_message): ?>
            <div class="success-message"><?php echo $reservation_message; ?></div>
        <?php endif; ?>
        
        <?php if ($reservation_error): ?>
            <div class="error-message"><?php echo $reservation_error; ?></div>
        <?php endif; ?>
        
        <!-- Filters -->
        <section class="filtres">
            <div class="search-filter">
                <input type="text" id="searchInput" placeholder="Rechercher une chambre..." class="search-input" onkeyup="filterRooms()">
                <select id="typeFilter" class="filter-select" onchange="filterRooms()">
                    <option value="">Tous les types</option>
                    <?php
                    $types = array_unique(array_column($chambres, 'ID_TYPE_CHAMBRE'));
                    foreach ($types as $type) {
                        echo "<option value=\"$type\">Type $type</option>";
                    }
                    ?>
                </select>
                <select id="priceFilter" class="filter-select" onchange="filterRooms()">
                    <option value="">Tous les prix</option>
                    <option value="100">Moins de 100€</option>
                    <option value="200">Moins de 200€</option>
                    <option value="300">Moins de 300€</option>
                </select>
            </div>
        </section>
        
        <!-- Rooms Grid -->
        <section class="chambres-disponibles">
            <div class="chambres-grid" id="chambresGrid">
                <?php foreach ($chambres as $chambre): ?>
                    <div class="chambre-card" data-type="<?php echo $chambre['ID_TYPE_CHAMBRE']; ?>" data-price="<?php echo $chambre['TARIF']; ?>">
                        <div class="chambre-details">
                            <h3>Type <?php echo htmlspecialchars($chambre['ID_TYPE_CHAMBRE']); ?> - Chambre <?php echo htmlspecialchars($chambre['NUMERO_CHAMBRE']); ?></h3>
                            <p class="chambre-tarif"><?php echo htmlspecialchars($chambre['TARIF']); ?> € / nuit</p>
                            <div class="chambre-status status-libre">Disponible</div>
                            
                            <?php if (isLoggedIn()): ?>
                                <button class="btn reserve-btn" onclick="openReserveModal(<?php echo $chambre['ID_CHAMBRE']; ?>, <?php echo $chambre['ID_TYPE_CHAMBRE']; ?>, <?php echo $chambre['NUMERO_CHAMBRE']; ?>, <?php echo $chambre['TARIF']; ?>)">
                                    <i class="bx bx-calendar-check"></i> Réserver
                                </button>
                            <?php else: ?>
                                <a href="login.html" class="btn reserve-btn"><i class="bx bx-log-in"></i> Connectez-vous pour réserver</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($chambres)): ?>
                    <div class="no-chambres">
                        <p>Aucune chambre disponible pour le moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        
        <!-- Reservation Modal -->
        <div id="reserveModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal('reserveModal')">&times;</span>
                <h3>Réserver une chambre</h3>
                <div id="chambreInfo"></div>
                
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="action" value="reserve">
                    <input type="hidden" name="id_chambre" id="reserve_id_chambre">
                    
                    <div class="form-group">
                        <label for="date_arrivee">Date d'arrivée</label>
                        <input type="date" name="date_arrivee" id="date_arrivee" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_depart">Date de départ</label>
                        <input type="date" name="date_depart" id="date_depart" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>
                    
                    <div class="prix-total">
                        <p>Prix total estimé: <span id="prixTotal">0</span> €</p>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn cancel-btn" onclick="closeModal('reserveModal')">Annuler</button>
                        <button type="submit" class="btn submit-btn">Confirmer la réservation</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <p>&copy; 2025 Hôtel Élégance - Tous droits réservés</p>
    </footer>

    <!-- Scripts -->
    <script src="main.js"></script>
    <script src="chambres_client.js"></script>
</body>
</html>
