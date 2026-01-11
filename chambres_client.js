/**
 * Chambres Client Script
 * Handles room filtering and reservation modal interactions.
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize date inputs if they exist
    const dateArrivee = document.getElementById('date_arrivee');
    const dateDepart = document.getElementById('date_depart');
    
    if (dateArrivee && dateDepart) {
        // Set default dates
        const today = new Date().toISOString().split('T')[0];
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const tomorrowStr = tomorrow.toISOString().split('T')[0];

        if (!dateArrivee.value) dateArrivee.value = today;
        if (!dateDepart.value) dateDepart.value = tomorrowStr;

        dateArrivee.addEventListener('change', function() {
            // Update minimum departure date (at least 1 day after arrival)
            const minDepart = new Date(this.value);
            minDepart.setDate(minDepart.getDate() + 1);
            dateDepart.min = minDepart.toISOString().split('T')[0];
            
            // If departure is before new min, update it
            if (new Date(dateDepart.value) <= new Date(this.value)) {
                dateDepart.value = minDepart.toISOString().split('T')[0];
            }
            
            // Recalculate price if modal is open
            const modal = document.getElementById('reserveModal');
            if (modal && modal.style.display === 'block') {
                const tarif = parseFloat(modal.dataset.tarif || 0);
                if (tarif > 0) calculateTotalPrice(tarif);
            }
        });

        dateDepart.addEventListener('change', function() {
            // Recalculate price if modal is open
            const modal = document.getElementById('reserveModal');
            if (modal && modal.style.display === 'block') {
                const tarif = parseFloat(modal.dataset.tarif || 0);
                if (tarif > 0) calculateTotalPrice(tarif);
            }
        });
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    };
});

/**
 * Opens the reservation modal with room details
 * @param {number} id - Room ID
 * @param {string} idType - Room Type ID
 * @param {string} numero - Room Number
 * @param {number} tarif - Room Price per Night
 */
function openReserveModal(id, idType, numero, tarif) {
    document.getElementById('reserve_id_chambre').value = id;
    
    // Update room info in modal
    const chambreInfo = document.getElementById('chambreInfo');
    chambreInfo.innerHTML = `
        <h4>Chambre n°${numero} (Type ${idType})</h4>
        <p>Tarif: ${tarif} € par nuit</p>
    `;
    
    // Store tarif in modal dataset for recalculation
    const modal = document.getElementById('reserveModal');
    modal.dataset.tarif = tarif;
    
    // Reset dates to defaults
    const today = new Date().toISOString().split('T')[0];
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    const dateArrivee = document.getElementById('date_arrivee');
    const dateDepart = document.getElementById('date_depart');
    
    dateArrivee.value = today;
    dateDepart.value = tomorrow.toISOString().split('T')[0];
    dateDepart.min = tomorrow.toISOString().split('T')[0]; // Ensure min is set
    
    // Calculate initial price
    calculateTotalPrice(tarif);
    
    // Show modal
    modal.style.display = 'block';
}

/**
 * Closes a modal by ID
 * @param {string} modalId 
 */
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

/**
 * Calculates and displays total price based on dates and rate
 * @param {number} tarif - Price per night
 */
function calculateTotalPrice(tarif) {
    const dateArrivee = new Date(document.getElementById('date_arrivee').value);
    const dateDepart = new Date(document.getElementById('date_depart').value);
    const prixDisplay = document.getElementById('prixTotal');
    
    // Calculate difference in days
    const diffTime = dateDepart - dateArrivee;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays > 0) {
        const prixTotal = diffDays * tarif;
        prixDisplay.textContent = prixTotal.toFixed(2);
        prixDisplay.style.color = 'inherit';
    } else {
        prixDisplay.textContent = "0.00";
        prixDisplay.style.color = 'red';
    }
}

/**
 * Filters rooms based on search text, type, and price
 */
function filterRooms() {
    const searchInput = document.getElementById('searchInput').value.toLowerCase();
    const typeFilter = document.getElementById('typeFilter').value;
    const priceFilter = document.getElementById('priceFilter').value;
    
    const cards = document.querySelectorAll('.chambre-card');
    let hasVisible = false;
    
    cards.forEach(card => {
        const type = card.getAttribute('data-type');
        const price = parseFloat(card.getAttribute('data-price'));
        const text = card.textContent.toLowerCase();
        
        let typeMatch = !typeFilter || type === typeFilter;
        let priceMatch = !priceFilter || price < parseFloat(priceFilter);
        let textMatch = !searchInput || text.includes(searchInput);
        
        if (typeMatch && priceMatch && textMatch) {
            card.style.display = '';
            hasVisible = true;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Handle "No rooms found" message
    let noChambres = document.querySelector('.no-chambres');
    
    if (!hasVisible) {
        if (!noChambres) {
            noChambres = document.createElement('div');
            noChambres.className = 'no-chambres';
            noChambres.innerHTML = '<p>Aucune chambre ne correspond à votre recherche.</p>';
            document.getElementById('chambresGrid').appendChild(noChambres);
        }
    } else if (noChambres) {
        noChambres.remove();
    }
}
