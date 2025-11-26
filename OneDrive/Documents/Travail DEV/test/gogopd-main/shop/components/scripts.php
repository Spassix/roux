<?php
/**
 * Scripts communs pour toutes les pages
 * Inclut le wrapper API sécurisé (version minifiée en production)
 */
?>
<script src="assets/js/api-wrapper.min.js"></script>

<?php if (basename($_SERVER['PHP_SELF'], '.php') === 'index' || basename($_SERVER['PHP_SELF'], '.php') === 'products'): ?>
    <script src="assets/js/loading.min.js"></script>
<?php endif; ?>


