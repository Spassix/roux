<?php
/**
 * Helper pour intégrer les effets saisonniers dans les pages
 * À inclure dans le <head> de chaque page
 */

// Récupérer l'événement saisonnier actif
$activeEvent = getActiveSeasonalEvent();
$eventName = $activeEvent ? $activeEvent['name'] : null;
?>

<?php if ($eventName): ?>
<link rel="stylesheet" href="assets/css/seasonal-themes.css">
<?php endif; ?>

