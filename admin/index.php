<?php
/**
 * Admin Dashboard
 * 
 * Displays overview statistics and quick links.
 */

require_once '../init.php';

// Verify admin access
if (!isAdmin()) {
    header("Location: ../login.html");
    exit();
}

$conn->set_charset("utf8");

// -----------------------------------------------------------------------------
// 1. Fetch Dashboard Statistics
// -----------------------------------------------------------------------------

// Total Rooms
$total_chambres = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM chambre");
if ($res) $total_chambres = $res->fetch_assoc()['total'];

// Active Reservations
$total_reservations = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM reservation WHERE STATUT_RESERVATION = 'Confirmée' OR STATUT_RESERVATION = 'En attente'");
if ($res) $total_reservations = $res->fetch_assoc()['total'];

// Occupancy Rate
$chambres_occupees = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM chambre WHERE STATUT_CHAMBRE = 'Occupée'");
if ($res) $chambres_occupees = $res->fetch_assoc()['total'];

$taux_occupation = ($total_chambres > 0) ? round(($chambres_occupees / $total_chambres) * 100) : 0;

// Monthly Revenue (if paiement table exists and has data)
$revenus_mois = 0;
$res = $conn->query("SELECT SUM(MONTANT) as total FROM paiement WHERE MONTH(DATE_PAIEMENT) = MONTH(CURRENT_DATE()) AND YEAR(DATE_PAIEMENT) = YEAR(CURRENT_DATE())");
if ($res) {
    $row = $res->fetch_assoc();
    $revenus_mois = $row['total'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Administration - Hôtel Élégance</title>
    <link rel="stylesheet" href="../main.css" />
    <link rel="stylesheet" href="admin.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
</head>
<body>
    <header>
        <div class="admin-logo">
            <i class="bx bx-hotel"></i>
            <h1>Hôtel Élégance</h1>
        </div>
        <div class="admin-nav-toggle" id="navToggle">
            <i class="bx bx-menu"></i>
        </div>
        <nav class="admin-navbar">
            <ul class="admin-nav-links">
                <li><a href="index.php" class="active">Accueil</a></li>
                <li><a href="chambres.php">Chambres</a></li>
                <li><a href="reservations.php">Réservations</a></li>
            </ul>
            <div class="admin-user-actions">
                <span class="admin-welcome-msg">Admin: <?php echo htmlspecialchars($_SESSION['PRENOM']); ?></span>
                <a href="../logout.php" class="admin-btn admin-logout-btn">Déconnexion</a>
            </div>
        </nav>
    </header>

    <main>
        <section class="admin-page-header">
            <h2>Tableau de Bord</h2>
            <p>Vue d'ensemble de l'activité</p>
        </section>
        
        <section class="admin-dashboard-content">
            <!-- Stats Cards -->
            <div class="admin-dashboard-summary">
                <div class="admin-card">
                    <div class="admin-icon"><i class="bx bx-building-house"></i></div>
                    <div class="admin-info">
                        <h3><?php echo $total_chambres; ?></h3>
                        <p>Chambres</p>
                    </div>
                </div>
                
                <div class="admin-card">
                    <div class="admin-icon"><i class="bx bx-calendar-check"></i></div>
                    <div class="admin-info">
                        <h3><?php echo $total_reservations; ?></h3>
                        <p>Réservations Actives</p>
                    </div>
                </div>
                
                <div class="admin-card">
                    <div class="admin-icon"><i class="bx bx-pie-chart-alt"></i></div>
                    <div class="admin-info">
                        <h3><?php echo $taux_occupation; ?>%</h3>
                        <p>Occupation</p>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="admin-icon"><i class="bx bx-money"></i></div>
                    <div class="admin-info">
                        <h3><?php echo number_format($revenus_mois, 0, ',', ' '); ?> €</h3>
                        <p>Revenus (Mois)</p>
                    </div>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="admin-shortcuts">
                <h3>Actions Rapides</h3>
                <div class="admin-item-grid">
                    <div class="admin-item-card">
                        <div class="admin-item-details">
                            <h4 class="admin-item-title"><i class="bx bx-building"></i> Gérer les Chambres</h4>
                            <p class="admin-item-info">Ajouter ou modifier des chambres.</p>
                            <a href="chambres.php" class="admin-btn">Accéder</a>
                        </div>
                    </div>
                    
                    <div class="admin-item-card">
                        <div class="admin-item-details">
                            <h4 class="admin-item-title"><i class="bx bx-calendar"></i> Gérer les Réservations</h4>
                            <p class="admin-item-info">Voir et modifier les réservations.</p>
                            <a href="reservations.php" class="admin-btn">Accéder</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="admin-footer">
        <p>&copy; 2025 Hôtel Élégance - Administration</p>
    </footer>

    <script src="../main.js"></script>
</body>
</html>
