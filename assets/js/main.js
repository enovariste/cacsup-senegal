/**
 * JavaScript Vanilla pour CACSUP Sénégal
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialisation des éléments interactifs si besoin
    console.log('CACSUP Sénégal - Site Web chargé avec succès.');

    // Auto-fermeture des alertes Bootstrap après 5 secondes
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
