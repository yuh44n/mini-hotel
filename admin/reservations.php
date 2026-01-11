<?php
/**
 * Reservations Management Page (Admin)
 * 
 * Lists all reservations with filtering and management options.
 */

require_once '../init.php';

// Verify admin access
if (!isAdmin()) {
    header("Location: ../login.html");
    exit();
}

$conn->set_charset("utf8");

// -----------------------------------------------------------------------------
// 1. Fetch Reservations
// -----------------------------------------------------------------------------

$sql = "SELECT r.*, c.NUMERO_CHAMBRE, cl.NOM, cl.PRENOM 
        FROM reservation r 
        JOIN chambre c ON r.ID_CHAMBRE = c.ID_CHAMBRE 
        JOIN client cl ON r.ID_CLIENT = cl.ID_CLIENT
        ORDER BY r.DATE_RESERVATION DESC";

$result = $conn->query($sql);
$reservations = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $reservations[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Gestion des Réservations - Admin</title>
    <link rel="stylesheet" href="../main.css" />
    <link rel="stylesheet" href="admin.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
</head>
<body>
    <!-- Header -->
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
                <li><a href="index.php">Accueil</a></li>
                <li><a href="chambres.php">Chambres</a></li>
                <li><a href="reservations.php" class="active">Réservations</a></li>
            </ul>
            <div class="admin-user-actions">
                <span class="admin-welcome-msg">Admin: <?php echo htmlspecialchars($_SESSION['PRENOM']); ?></span>
                <a href="../logout.php" class="admin-btn admin-logout-btn">Déconnexion</a>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main>
        <section class="admin-page-header">
            <h2>Gestion des Réservations</h2>
            <p>Liste complète des réservations</p>
        </section>
        
        <section class="admin-reservations-content">
            <div class="admin-controls">
                <div class="admin-search-filter">
                    <input type="text" placeholder="Rechercher..." class="admin-search-input" id="searchInput" onkeyup="filterReservations()">
                    <select class="admin-filter-select" id="statusFilter" onchange="filterReservations()">
                        <option value="all">Tous les statuts</option>
                        <option value="Confirmée">Confirmée</option>
                        <option value="En attente">En attente</option>
                        <option value="Annulée">Annulée</option>
                    </select>
                </div>
                <button class="admin-btn admin-add-btn" onclick="location.href='ajouter_reservation.php'">
                    <i class="bx bx-plus"></i> Nouvelle réservation
                </button>
            </div>
            
            <div class="admin-data-table">
                <table id="reservationsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Chambre</th>
                            <th>Dates</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                        <tr data-status="<?php echo $res['STATUT_RESERVATION']; ?>">
                            <td>#<?php echo $res['ID_RESERVATION']; ?></td>
                            <td><?php echo htmlspecialchars($res['PRENOM'] . ' ' . $res['NOM']); ?></td>
                            <td>N° <?php echo $res['NUMERO_CHAMBRE']; ?></td>
                            <td>
                                Du <?php echo date('d/m/y', strtotime($res['DATE_ARRIVEE'])); ?><br>
                                Au <?php echo date('d/m/y', strtotime($res['DATE_DEPART'])); ?>
                            </td>
                            <td>
                                <span class="admin-status-badge admin-<?php echo strtolower(str_replace(' ', '-', $res['STATUT_RESERVATION'])); ?>">
                                    <?php echo $res['STATUT_RESERVATION']; ?>
                                </span>
                            </td>
                            <td class="admin-actions">
                                <button class="admin-btn-icon" onclick="location.href='editer_reservation.php?id=<?php echo $res['ID_RESERVATION']; ?>'" title="Modifier">
                                    <i class="bx bx-edit"></i>
                                </button>
                                <button class="admin-btn-icon delete-btn" onclick="confirmerSuppression(<?php echo $res['ID_RESERVATION']; ?>)" title="Supprimer">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($reservations)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px;">Aucune réservation trouvée.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="admin-footer">
        <p>&copy; 2025 Hôtel Élégance - Administration</p>
    </footer>

    <script src="../main.js"></script>
    <script>
        // Filter functionality
        function filterReservations() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            const status = document.getElementById('statusFilter').value;
            const rows = document.querySelectorAll('#reservationsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const rowStatus = row.getAttribute('data-status');
                
                const matchesSearch = text.includes(search);
                const matchesStatus = status === 'all' || rowStatus === status;
                
                row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
            });
        }
        
        // Delete confirmation
        function confirmerSuppression(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cette réservation ? Cette action est irréversible.')) {
                window.location.href = 'supprimer_reservation.php?id=' + id;
            }
        }
    </script>
</body>
</html>
