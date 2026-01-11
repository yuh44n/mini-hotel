<?php
/**
 * Delete Reservation Script (Admin)
 * 
 * Handles the deletion of a reservation.
 */

require_once '../init.php';

// Verify admin access
if (!isAdmin()) {
    header("Location: ../login.html");
    exit();
}

// Validate ID
$id_reservation = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_reservation > 0) {
    // Start transaction to ensure data integrity
    $conn->begin_transaction();

    try {
        // 1. Delete associated payments first (foreign key constraint)
        $sql_paiement = "DELETE FROM paiement WHERE ID_RESERVATION = ?";
        $stmt_paiement = $conn->prepare($sql_paiement);
        $stmt_paiement->bind_param("i", $id_reservation);
        $stmt_paiement->execute();

        // 2. Delete from 'associer' table if exists
        $sql_associer = "DELETE FROM associer WHERE ID_RESERVATION = ?";
        $stmt_associer = $conn->prepare($sql_associer);
        $stmt_associer->bind_param("i", $id_reservation);
        $stmt_associer->execute();

        // 3. Delete the reservation itself
        $sql_res = "DELETE FROM reservation WHERE ID_RESERVATION = ?";
        $stmt_res = $conn->prepare($sql_res);
        $stmt_res->bind_param("i", $id_reservation);
        $stmt_res->execute();

        // Commit changes
        $conn->commit();
        
        // Redirect with success (handled by sessions if we implemented flash messages, otherwise just redirect)
        header('Location: reservations.php?msg=deleted');
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        header('Location: reservations.php?error=' . urlencode($e->getMessage()));
    }
} else {
    header('Location: reservations.php');
}
exit();
