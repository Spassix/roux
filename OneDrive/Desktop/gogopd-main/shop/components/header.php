<?php
// Inclure la configuration pour avoir accès aux fonctions
require_once __DIR__ . '/../config.php';

// Gestion du panier en session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cartCount = count($_SESSION['cart']);
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentPath = $_SERVER['REQUEST_URI'] ?? '';

// Déterminer si la page est active
function isActive($page, $currentPage, $currentPath) {
    if ($page === 'index' && ($currentPage === 'index' || $currentPath === '/shop/' || $currentPath === '/shop/index.php')) {
        return true;
    }
    return $currentPage === $page;
}

?>
<header class="event-header" style="position: fixed; top: 0; left: 0; right: 0; z-index: 100; background: rgba(0, 0, 0, 0.3); backdrop-filter: blur(20px) saturate(180%); -webkit-backdrop-filter: blur(20px) saturate(180%); border-bottom: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);">
    <!-- Navigation horizontale -->
    <nav class="main-nav" style="max-width: 100%; margin: 0 auto; padding: 0.75rem 1rem;">
        <div style="display: flex; align-items: center; justify-content: space-around; flex-wrap: wrap; gap: 0.5rem;">
            <a href="index.php" 
               class="nav-item <?php echo isActive('index', $currentPage, $currentPath) ? 'active' : ''; ?>" 
               style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem; text-decoration: none; color: #fff; padding: 0.5rem; transition: all 0.3s; min-width: 60px;">
                <span style="font-size: 1.5rem; transition: all 0.3s; <?php echo isActive('index', $currentPage, $currentPath) ? 'filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.8));' : 'opacity: 0.7;'; ?>">
                    🏠
                </span>
                <span style="font-size: 0.7rem; font-weight: 500; transition: all 0.3s; <?php echo isActive('index', $currentPage, $currentPath) ? 'font-weight: 700;' : ''; ?>">
                    Accueil
                </span>
            </a>
            <a href="products.php" 
               class="nav-item <?php echo isActive('products', $currentPage, $currentPath) ? 'active' : ''; ?>" 
               style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem; text-decoration: none; color: #fff; padding: 0.5rem; transition: all 0.3s; min-width: 60px;">
                <span style="font-size: 1.5rem; transition: all 0.3s; <?php echo isActive('products', $currentPage, $currentPath) ? 'filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.8));' : 'opacity: 0.7;'; ?>">
                    🛍️
                </span>
                <span style="font-size: 0.7rem; font-weight: 500; transition: all 0.3s; <?php echo isActive('products', $currentPage, $currentPath) ? 'font-weight: 700;' : ''; ?>">
                    Produits
                </span>
            </a>
            <a href="reviews.php" 
               class="nav-item <?php echo isActive('reviews', $currentPage, $currentPath) ? 'active' : ''; ?>" 
               style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem; text-decoration: none; color: #fff; padding: 0.5rem; transition: all 0.3s; min-width: 60px;">
                <span style="font-size: 1.5rem; transition: all 0.3s; <?php echo isActive('reviews', $currentPage, $currentPath) ? 'filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.8));' : 'opacity: 0.7;'; ?>">
                    💬
                </span>
                <span style="font-size: 0.7rem; font-weight: 500; transition: all 0.3s; <?php echo isActive('reviews', $currentPage, $currentPath) ? 'font-weight: 700;' : ''; ?>">
                    Avis
                </span>
            </a>
            <a href="contact.php" 
               class="nav-item <?php echo isActive('contact', $currentPage, $currentPath) ? 'active' : ''; ?>" 
               style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem; text-decoration: none; color: #fff; padding: 0.5rem; transition: all 0.3s; min-width: 60px;">
                <span style="font-size: 1.5rem; transition: all 0.3s; <?php echo isActive('contact', $currentPage, $currentPath) ? 'filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.8));' : 'opacity: 0.7;'; ?>">
                    🌐
                </span>
                <span style="font-size: 0.7rem; font-weight: 500; transition: all 0.3s; <?php echo isActive('contact', $currentPage, $currentPath) ? 'font-weight: 700;' : ''; ?>">
                    Réseaux
                </span>
            </a>
            <a href="cart.php" 
               class="nav-item <?php echo isActive('cart', $currentPage, $currentPath) ? 'active' : ''; ?>" 
               style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem; text-decoration: none; color: #fff; padding: 0.5rem; position: relative; transition: all 0.3s; min-width: 60px;">
                <span style="font-size: 1.5rem; position: relative; transition: all 0.3s; <?php echo isActive('cart', $currentPage, $currentPath) ? 'filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.8));' : 'opacity: 0.7;'; ?>">
                    🛒
                    <?php if ($cartCount > 0): ?>
                        <span style="position: absolute; top: -0.25rem; right: -0.5rem; background: #ef4444; color: white; border-radius: 50%; width: 1.25rem; height: 1.25rem; display: flex; align-items: center; justify-content: center; font-size: 0.625rem; font-weight: 700;">
                            <?php echo $cartCount; ?>
                        </span>
                    <?php endif; ?>
                </span>
                <span style="font-size: 0.7rem; font-weight: 500; transition: all 0.3s; <?php echo isActive('cart', $currentPage, $currentPath) ? 'font-weight: 700;' : ''; ?>">
                    Panier
                </span>
            </a>
        </div>
    </nav>
</header>
<style>
.nav-item:hover span:first-child {
    opacity: 1 !important;
    transform: scale(1.1);
}
.nav-item:hover span:last-child {
    color: #fff;
}
/* Navigation responsive - toujours visible */
.main-nav {
    width: 100%;
}
.main-nav > div {
    display: flex;
    align-items: center;
    justify-content: space-around;
    flex-wrap: wrap;
}
/* Sur mobile, réduire la taille des icônes et textes */
@media (max-width: 480px) {
    .nav-item {
        padding: 0.375rem !important;
        min-width: 50px !important;
    }
    .nav-item span:first-child {
        font-size: 1.25rem !important;
    }
    .nav-item span:last-child {
        font-size: 0.625rem !important;
    }
}
/* Sur tablette et desktop */
@media (min-width: 481px) {
    .nav-item span:first-child {
        font-size: 1.75rem;
    }
    .nav-item span:last-child {
        font-size: 0.8rem;
    }
}
@media (min-width: 768px) {
    .nav-item span:first-child {
        font-size: 2rem;
    }
    .nav-item span:last-child {
        font-size: 0.875rem;
    }
}
</style>

