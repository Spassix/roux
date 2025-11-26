<?php
/**
 * Helper pour intégrer les scripts saisonniers
 * À inclure avant la fermeture du </body>
 */

// Récupérer l'événement saisonnier actif
$activeEvent = getActiveSeasonalEvent();
$eventName = $activeEvent ? $activeEvent['name'] : null;
?>

<?php if ($eventName): ?>
<script src="assets/js/seasonal-effects.min.js"></script>
<?php endif; ?>

