/**
 * Main Application Script
 * Handles navigation menu and general UI interactions.
 */

document.addEventListener('DOMContentLoaded', function() {
    const navToggle = document.getElementById('navToggle');
    const navbar = document.querySelector('.navbar');

    // Toggle mobile menu
    if (navToggle && navbar) {
        navToggle.addEventListener('click', () => {
            navbar.classList.toggle('active');
        });

        // Close menu when clicking outside
        document.addEventListener('click', (event) => {
            const isNavbarClick = navbar.contains(event.target);
            const isNavToggleClick = navToggle.contains(event.target);
            
            if (!isNavbarClick && !isNavToggleClick && navbar.classList.contains('active')) {
                navbar.classList.remove('active');
            }
        });
    }

    // Highlight active link based on current URL
    const currentPath = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('.nav-links a');
    
    navLinks.forEach(link => {
        const linkPath = link.getAttribute('href');
        if (linkPath === currentPath || (currentPath === '' && linkPath === 'indexC.php')) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
});
