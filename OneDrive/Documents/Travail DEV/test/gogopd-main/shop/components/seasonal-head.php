<?php
/**
 * Helper pour intégrer les effets saisonniers dans les pages
 * À inclure dans le <head> de chaque page
 */

// Récupérer l'événement saisonnier actif
$activeEvent = getActiveSeasonalEvent();
$eventName = $activeEvent ? $activeEvent['name'] : null;
?>

<link rel="stylesheet" href="assets/css/ui-guard.min.css">
<script src="assets/js/runtime-guard.min.js"></script>

<script src="assets/js/api-wrapper.min.js"></script>

<?php if ($eventName): ?>
<link rel="stylesheet" href="assets/css/seasonal-themes.min.css">
<?php endif; ?>

