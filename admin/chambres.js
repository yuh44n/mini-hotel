/**
 * Chambres Management Script (Admin)
 * Handles modal interactions and table filtering for the rooms management page.
 */

// Modal Functions
function openAddModal() {
    const modal = document.getElementById('addModal');
    if (modal) {
        modal.style.display = 'block';
    }
}

function openEditModal(chambre) {
    const modal = document.getElementById('editModal');
    if (modal) {
        // Populate form fields
        document.getElementById('edit_id').value = chambre.ID_CHAMBRE;
        document.getElementById('edit_type').value = chambre.ID_TYPE_CHAMBRE;
        document.getElementById('edit_numero').value = chambre.NUMERO_CHAMBRE;
        document.getElementById('edit_tarif').value = chambre.TARIF;
        document.getElementById('edit_statut').value = chambre.STATUT_CHAMBRE;
        
        modal.style.display = 'block';
    }
}

function openDeleteModal(id) {
    const modal = document.getElementById('deleteModal');
    if (modal) {
        document.getElementById('delete_id').value = id;
        modal.style.display = 'block';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Table Filter Function
function filterTable() {
    const input = document.getElementById("searchInput");
    const filter = input.value.toUpperCase();
    const table = document.getElementById("chambresTable");
    const tr = table.getElementsByTagName("tr");
    
    // Loop through all table rows, and hide those who don't match the search query
    for (let i = 1; i < tr.length; i++) {
        let rowVisible = false;
        const td = tr[i].getElementsByTagName("td");
        
        if (td.length > 0) {
            // Check all columns
            for (let j = 0; j < td.length - 1; j++) { // Exclude actions column
                if (td[j]) {
                    const txtValue = td[j].textContent || td[j].innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        rowVisible = true;
                        break;
                    }
                }
            }
            
            tr[i].style.display = rowVisible ? "" : "none";
        }
    }
}
