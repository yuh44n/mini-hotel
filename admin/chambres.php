<?php
/**
 * Rooms Management Page (Admin)
 * 
 * Manage hotel rooms: Add, Edit, Delete.
 */

require_once '../init.php';

// Verify admin access
if (!isAdmin()) {
    header("Location: ../login.html");
    exit();
}

$conn->set_charset("utf8");

// -----------------------------------------------------------------------------
// 1. Handle Form Actions (Add, Edit, Delete)
// -----------------------------------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    
    // Add Room
    if ($_POST['action'] == 'add') {
        $id_type = $_POST['ID_TYPE_CHAMBRE'];
        $numero = $_POST['NUMERO_CHAMBRE'];
        $tarif = $_POST['TARIF'];
        $statut = $_POST['STATUT_CHAMBRE'];
        
        $sql = "INSERT INTO chambre (ID_TYPE_CHAMBRE, NUMERO_CHAMBRE, TARIF, STATUT_CHAMBRE) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("idds", $id_type, $numero, $tarif, $statut);
        
        if ($stmt->execute()) {
            header("Location: chambres.php?msg=added");
            exit();
        }
    } 
    // Edit Room
    elseif ($_POST['action'] == 'edit') {
        $id = $_POST['ID_CHAMBRE'];
        $id_type = $_POST['ID_TYPE_CHAMBRE'];
        $numero = $_POST['NUMERO_CHAMBRE'];
        $tarif = $_POST['TARIF'];
        $statut = $_POST['STATUT_CHAMBRE'];
        
        $sql = "UPDATE chambre SET ID_TYPE_CHAMBRE=?, NUMERO_CHAMBRE=?, TARIF=?, STATUT_CHAMBRE=? WHERE ID_CHAMBRE=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iddsi", $id_type, $numero, $tarif, $statut, $id);
        
        if ($stmt->execute()) {
            header("Location: chambres.php?msg=updated");
            exit();
        }
    } 
    // Delete Room
    elseif ($_POST['action'] == 'delete') {
        $id = $_POST['ID_CHAMBRE'];
        
        // Check for dependencies (reservations)
        $check_sql = "SELECT COUNT(*) as count FROM reservation WHERE ID_CHAMBRE = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $count = $check_stmt->get_result()->fetch_assoc()['count'];
        
        if ($count > 0) {
            header("Location: chambres.php?error=" . urlencode("Impossible de supprimer : cette chambre a des réservations associées."));
            exit();
        }
        
        $sql = "DELETE FROM chambre WHERE ID_CHAMBRE=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            header("Location: chambres.php?msg=deleted");
            exit();
        }
    }
}

// -----------------------------------------------------------------------------
// 2. Fetch Data
// -----------------------------------------------------------------------------

// Fetch Rooms
$sql = "SELECT c.*, t.TYPE as TYPE_CHAMBRE 
        FROM chambre c 
        LEFT JOIN type_chambre t ON c.ID_TYPE_CHAMBRE = t.ID_TYPE_CHAMBRE
        ORDER BY c.NUMERO_CHAMBRE";
$result = $conn->query($sql);

$chambres = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $chambres[] = $row;
    }
}

// Fetch Room Types (for dropdowns)
$sql_types = "SELECT * FROM type_chambre";
$result_types = $conn->query($sql_types);
$types_chambres = [];
if ($result_types) {
    while($row = $result_types->fetch_assoc()) {
        $types_chambres[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Gestion des Chambres - Admin</title>
    <link rel="stylesheet" href="../main.css" />
    <link rel="stylesheet" href="admin.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="chambres.css" />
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
                <li><a href="index.php">Accueil</a></li>
                <li><a href="chambres.php" class="active">Chambres</a></li>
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
            <h2>Gestion des Chambres</h2>
            <p>Administration du parc hôtelier</p>
        </section>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="admin-success-message">
                <?php 
                if ($_GET['msg'] == 'added') echo "Chambre ajoutée avec succès.";
                if ($_GET['msg'] == 'updated') echo "Chambre mise à jour avec succès.";
                if ($_GET['msg'] == 'deleted') echo "Chambre supprimée avec succès.";
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="admin-error-message"><?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>
        
        <section class="chambres-management">
            <div class="admin-controls">
                <button class="admin-btn admin-add-btn" onclick="openAddModal()"><i class="bx bx-plus"></i> Ajouter une chambre</button>
                <div class="admin-search-filter">
                    <input type="text" id="searchInput" placeholder="Rechercher..." class="admin-search-input" onkeyup="filterTable()">
                </div>
            </div>
            
            <div class="admin-data-table">
                <table id="chambresTable">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Type</th>
                            <th>Tarif</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($chambres as $chambre): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($chambre['NUMERO_CHAMBRE']); ?></td>
                            <td><?php echo htmlspecialchars($chambre['TYPE_CHAMBRE'] ?? 'Type ' . $chambre['ID_TYPE_CHAMBRE']); ?></td>
                            <td><?php echo htmlspecialchars($chambre['TARIF']); ?> €</td>
                            <td>
                                <span class="status-badge <?php echo strtolower($chambre['STATUT_CHAMBRE']); ?>">
                                    <?php echo htmlspecialchars($chambre['STATUT_CHAMBRE']); ?>
                                </span>
                            </td>
                            <td class="admin-actions">
                                <button class="admin-btn-icon" onclick='openEditModal(<?php echo json_encode($chambre); ?>)'>
                                    <i class="bx bx-edit"></i>
                                </button>
                                <button class="admin-btn-icon" onclick="openDeleteModal(<?php echo $chambre['ID_CHAMBRE']; ?>)">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        
        <!-- Add Modal -->
        <div id="addModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal('addModal')">&times;</span>
                <h3>Ajouter une chambre</h3>
                <form method="post">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Type de chambre</label>
                        <select name="ID_TYPE_CHAMBRE" required>
                            <?php foreach ($types_chambres as $type): ?>
                            <option value="<?php echo $type['ID_TYPE_CHAMBRE']; ?>">
                                <?php echo htmlspecialchars($type['TYPE'] ?? $type['LIBELLE'] ?? 'Type ' . $type['ID_TYPE_CHAMBRE']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Numéro</label>
                        <input type="number" name="NUMERO_CHAMBRE" required>
                    </div>
                    <div class="form-group">
                        <label>Tarif (€)</label>
                        <input type="number" name="TARIF" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="STATUT_CHAMBRE">
                            <option value="Libre">Libre</option>
                            <option value="Occupée">Occupée</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn submit-btn">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Modal -->
        <div id="editModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal('editModal')">&times;</span>
                <h3>Modifier une chambre</h3>
                <form method="post">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="ID_CHAMBRE" id="edit_id">
                    
                    <div class="form-group">
                        <label>Type de chambre</label>
                        <select name="ID_TYPE_CHAMBRE" id="edit_type" required>
                            <?php foreach ($types_chambres as $type): ?>
                            <option value="<?php echo $type['ID_TYPE_CHAMBRE']; ?>">
                                <?php echo htmlspecialchars($type['TYPE'] ?? $type['LIBELLE'] ?? 'Type ' . $type['ID_TYPE_CHAMBRE']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Numéro</label>
                        <input type="number" name="NUMERO_CHAMBRE" id="edit_numero" required>
                    </div>
                    <div class="form-group">
                        <label>Tarif (€)</label>
                        <input type="number" name="TARIF" id="edit_tarif" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="STATUT_CHAMBRE" id="edit_statut">
                            <option value="Libre">Libre</option>
                            <option value="Occupée">Occupée</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn submit-btn">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Delete Modal -->
        <div id="deleteModal" class="modal">
            <div class="modal-content">
                <h3>Confirmation</h3>
                <p>Voulez-vous vraiment supprimer cette chambre ?</p>
                <form method="post">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="ID_CHAMBRE" id="delete_id">
                    <div class="form-actions">
                        <button type="button" class="btn cancel-btn" onclick="closeModal('deleteModal')">Annuler</button>
                        <button type="submit" class="btn delete-btn">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>

    </main>

    <script src="../main.js"></script>
    <script src="chambres.js"></script>
</body>
</html>
