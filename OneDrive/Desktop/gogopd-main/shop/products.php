<?php
// Démarrer la session avant tout output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../telegram_guard.php';
require_once __DIR__ . '/config.php';

// Vérifier si la maintenance est activée
checkMaintenance();

$allProducts = getProducts(['active' => true]);
$categories = getCategories();
$farms = getFarms();

// Récupérer les paramètres pour les menus
$shopSettings = getSettings('general');
if (!is_array($shopSettings)) {
    $shopSettings = [];
}
$enableCategoryMenu = $shopSettings['enableCategoryMenu'] ?? true;
$enableFarmMenu = $shopSettings['enableFarmMenu'] ?? true;

// Normaliser les produits (gère category_id/category et farm_id/farm)
$allProducts = array_map(function($product) {
    // Normaliser category
    if (isset($product['category_id'])) {
        $product['category'] = $product['category_id'];
    } elseif (isset($product['categories']) && is_array($product['categories']) && !empty($product['categories'])) {
        $product['category'] = $product['categories'][0]['id'] ?? null;
    }
    
    // Normaliser farm
    if (isset($product['farm_id'])) {
        $product['farm'] = $product['farm_id'];
    } elseif (isset($product['farms']) && is_array($product['farms']) && !empty($product['farms'])) {
        $product['farm'] = $product['farms'][0]['id'] ?? null;
    }
    
    return $product;
}, $allProducts);

// Filtres
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$farm = $_GET['farm'] ?? '';

// Filtrer les produits
$products = $allProducts;
if ($search) {
    $products = array_filter($products, function($p) use ($search) {
        return stripos($p['name'], $search) !== false || 
               stripos($p['description'] ?? '', $search) !== false;
    });
}
if ($category && $enableCategoryMenu) {
    // Vérifier que la catégorie demandée est bien activée
    $categoryExists = array_filter($categories, fn($c) => (string)$c['id'] === (string)$category);
    if (!empty($categoryExists)) {
        $products = array_filter($products, function($p) use ($category) {
            $productCategory = $p['category'] ?? null;
            if ($productCategory === null) {
                return false;
            }
            // Comparer directement l'ID (UUID sont des strings)
            return (string)$productCategory === (string)$category;
        });
    } else {
        // Si la catégorie est désactivée, ne rien afficher
        $products = [];
    }
} elseif ($category && !$enableCategoryMenu) {
    // Si le menu catégorie est désactivé, ignorer le filtre
    $category = '';
}
if ($farm && $enableFarmMenu) {
    // Vérifier que la farm demandée est bien activée
    $farmExists = array_filter($farms, fn($f) => (string)$f['id'] === (string)$farm);
    if (!empty($farmExists)) {
        $products = array_filter($products, function($p) use ($farm, $farms) {
            $productFarm = $p['farm'] ?? null;
            if ($productFarm === null) {
                return false;
            }
            if (is_numeric($productFarm)) {
                return $productFarm == $farm;
            }
            $f = array_filter($farms, fn($fm) => $fm['id'] == $farm);
            return !empty($f) && $productFarm == reset($f)['name'];
        });
    } else {
        // Si la farm est désactivée, ne rien afficher
        $products = [];
    }
} elseif ($farm && !$enableFarmMenu) {
    // Si le menu farm est désactivé, ignorer le filtre
    $farm = '';
}

// Grouper par catégorie
$groupedByCategory = [];
foreach ($products as $product) {
    $productCategory = $product['category'] ?? null;
    $catId = null;
    $catData = null;
    
    // Trouver la catégorie correspondante dans la liste depuis le panel admin
    if ($productCategory !== null) {
        // Chercher par ID (UUID sont des strings, pas numériques)
        // On compare toujours en string pour gérer UUID et autres formats
        $catData = array_filter($categories, function($c) use ($productCategory) {
            return (string)$c['id'] === (string)$productCategory;
        });
        
        if (!empty($catData)) {
            $catData = reset($catData);
            $catId = (string)$catData['id'];
        } else {
            // Si pas trouvé par ID, essayer par nom (cas où category serait un nom)
            $catData = array_filter($categories, fn($c) => $c['name'] === $productCategory);
            if (!empty($catData)) {
                $catData = reset($catData);
                $catId = (string)$catData['id'];
            }
        }
    }
    
    // Ne créer le groupe que si on a trouvé une catégorie valide depuis le panel admin
    // ET que la catégorie a un nom valide (pas juste un ID)
    if ($catId !== null && $catData !== null && !empty($catData['name'])) {
        if (!isset($groupedByCategory[$catId])) {
            $groupedByCategory[$catId] = [
                'id' => $catId,
                'name' => $catData['name'], // Toujours utiliser le nom depuis le panel admin
                'icon' => $catData['icon'] ?? '🏷️', // Toujours utiliser l'icône depuis le panel admin
                'products' => []
            ];
        }
        $groupedByCategory[$catId]['products'][] = $product;
    } else {
        // Si pas de catégorie valide trouvée dans le panel admin, NE PAS afficher le produit
        // (ou le mettre dans "Sans catégorie" seulement si vraiment aucune catégorie configurée)
        if ($productCategory === null || empty($productCategory)) {
            $catId = 'sans-categorie';
            if (!isset($groupedByCategory[$catId])) {
                $groupedByCategory[$catId] = [
                    'id' => $catId,
                    'name' => 'Sans catégorie',
                    'icon' => '🏷️',
                    'products' => []
                ];
            }
            $groupedByCategory[$catId]['products'][] = $product;
        }
        // Si le produit a une catégorie mais qu'elle n'existe pas dans le panel admin,
        // on ne l'affiche pas (évite d'afficher des UUIDs)
    }
}

// Récupérer l'image de fond
$backgroundImage = getBackgroundImage();

// Récupérer l'événement saisonnier actif
$activeEvent = getActiveSeasonalEvent();
$eventName = $activeEvent ? $activeEvent['name'] : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produits - Boutique</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <?php include __DIR__ . '/components/seasonal-head.php'; ?>
    <style>
        .products-page {
            padding-top: 6rem;
            padding-bottom: 4rem;
        }
        @media (max-width: 767px) {
            .products-page {
                padding-top: 5.5rem;
            }
        }
        .page-header {
            text-align: center;
            margin-bottom: 2.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .page-title-container {
            display: inline-block;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border-radius: 1rem;
            padding: 2.5rem 4rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3),
                        inset 0 1px 0 rgba(255, 255, 255, 0.1);
            margin-bottom: 2rem;
        }
        .page-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
            color: #fff;
        }
        .page-subtitle {
            font-size: 1.125rem;
            color: #d1d5db;
        }
        .search-container {
            max-width: 48rem;
            width: 100%;
            margin: 0 auto;
        }
        .search-input-wrapper {
            position: relative;
        }
        .search-input {
            width: 100%;
            padding: 1rem 1.5rem;
            padding-right: 6rem;
            background: #fff;
            border: 1px solid rgba(55, 65, 81, 0.3);
            border-radius: 0.75rem;
            color: #000;
            font-size: 1rem;
        }
        .search-input::placeholder {
            color: #6b7280;
        }
        .search-button {
            position: absolute;
            right: 0.5rem;
            top: 50%;
            transform: translateY(-50%);
            padding: 0.5rem 1rem;
            background: #fff;
            color: #000;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .filters-panel {
            margin-top: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 0.75rem;
            display: none;
            backdrop-filter: blur(10px);
        }
        .filters-panel.show {
            display: block;
        }
        .filters-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            min-width: 200px;
        }
        @media (max-width: 767px) {
            .filter-group {
                min-width: 100%;
            }
        }
        .filter-group label {
            display: block;
            color: #fff;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        .filter-select {
            width: 100%;
            padding: 0.5rem 1rem;
            background: #fff;
            border: 1px solid rgba(55, 65, 81, 0.3);
            border-radius: 0.5rem;
            color: #000;
            font-size: 0.875rem;
        }
        .reset-button {
            width: 100%;
            padding: 0.5rem 1rem;
            background: #dc2626;
            color: #fff;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }
        .reset-button:hover {
            background: #b91c1c;
        }
        .category-section {
            margin-bottom: 3rem;
        }
        .category-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 0.5rem;
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .category-header-content {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .category-icon {
            width: 4rem;
            height: 4rem;
            flex-shrink: 0;
            border-radius: 0.5rem;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
        }
        .category-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .category-info h2 {
            font-size: 1.875rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.25rem;
        }
        .category-info p {
            color: #fff;
            font-size: 0.875rem;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (min-width: 768px) {
            .products-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .products-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        @media (min-width: 1280px) {
            .products-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }
        .product-card {
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            overflow: hidden;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            cursor: pointer;
            transition: transform 0.3s;
        }
        .product-card:hover {
            transform: scale(1.05);
        }
        .product-image-container {
            position: relative;
            height: 12rem;
            overflow: hidden;
            background: rgba(30, 41, 59, 1);
        }
        @media (min-width: 768px) {
            .product-image-container {
                height: 16rem;
            }
        }
        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }
        .product-card:hover .product-image {
            transform: scale(1.1);
        }
        .product-info {
            padding: 1rem 1.5rem;
        }
        .product-name {
            font-size: 1.125rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .product-description {
            color: #9ca3af;
            font-size: 0.75rem;
            margin-bottom: 0.75rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .product-farm {
            margin-bottom: 0.75rem;
        }
        .farm-badge {
            padding: 0.125rem 0.5rem;
            background: rgba(55, 65, 81, 0.3);
            border: 1px solid rgba(75, 85, 99, 0.5);
            border-radius: 9999px;
            color: #9ca3af;
            font-size: 0.75rem;
        }
        .product-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .product-options {
            font-size: 0.75rem;
            color: #9ca3af;
        }
        .view-button {
            padding: 0.375rem 0.75rem;
            background: #000;
            border-radius: 0.5rem;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.875rem;
            transition: background 0.3s;
        }
        .view-button:hover {
            background: rgba(31, 41, 55, 1);
        }
        @media (min-width: 768px) {
            .view-button {
                padding: 0.5rem 1rem;
                font-size: 1rem;
            }
        }
        .empty-state {
            text-align: center;
            padding: 5rem 1rem;
        }
        .empty-state p {
            color: #9ca3af;
            font-size: 1.25rem;
        }
        @media (min-width: 768px) {
            .page-title {
                font-size: 4.5rem;
            }
        }
        <?php if ($backgroundImage): ?>
        body {
            background-image: url('<?php echo htmlspecialchars($backgroundImage); ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }
        .cosmic-bg {
            background-image: url('<?php echo htmlspecialchars($backgroundImage); ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }
        .cosmic-bg::before {
            background: rgba(15, 23, 42, 0.2);
        }
        <?php endif; ?>
    </style>
    <script src="devtools_blocker.js"></script>
    <script src="assets/js/loading.js"></script>
</head>
<body class="<?php echo $eventName ? 'seasonal-' . normalizeEventName($eventName) : ''; ?>" 
      <?php if ($eventName): ?>data-seasonal-event="<?php echo htmlspecialchars($eventName); ?>"<?php endif; ?>>
    <?php include __DIR__ . '/components/header.php'; ?>
    
    <div class="cosmic-bg products-page">
        <div class="max-w-7xl mx-auto px-4">
            <!-- Header -->
            <div class="page-header">
                <div class="page-title-container">
                    <h1 class="page-title">Notre Boutique</h1>
                    <p class="page-subtitle">Découvrez notre sélection de produits choisis avec amour</p>
                </div>

                <!-- Barre de recherche -->
                <div class="search-container">
                    <div class="search-input-wrapper">
                        <input type="text" 
                               id="searchInput"
                               value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="Rechercher un produit..."
                               class="search-input"
                               onkeyup="if(event.key==='Enter') filterProducts()">
                        <button onclick="toggleFilters()" class="search-button">
                            <span>🔍</span>
                            <span class="hidden md:inline">Filtres</span>
                        </button>
                    </div>

                    <!-- Filtres déroulants -->
                    <div id="filtersPanel" class="filters-panel">
                        <form method="GET" class="filters-grid">
                            <?php if ($enableCategoryMenu && !empty($categories)): ?>
                            <div class="filter-group">
                                <label>Catégorie</label>
                                <select name="category" class="filter-select" onchange="this.form.submit()">
                                    <option value="">Toutes les catégories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <?php if ($enableFarmMenu && !empty($farms)): ?>
                            <div class="filter-group">
                                <label>Farm</label>
                                <select name="farm" class="filter-select" onchange="this.form.submit()">
                                    <option value="">Toutes les farms</option>
                                    <?php foreach ($farms as $f): ?>
                                        <option value="<?php echo $f['id']; ?>" <?php echo $farm == $f['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($f['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <?php if ($search || $category || $farm): ?>
                            <div class="filter-group">
                                <label style="opacity: 0;">Reset</label>
                                <button type="button" onclick="clearFilters(event)" class="reset-button">Réinitialiser</button>
                            </div>
                            <?php endif; ?>
                        </form>
                        <?php if ($search || $category || $farm): ?>
                            <div style="margin-top: 0.75rem; font-size: 0.875rem; color: #9ca3af;">
                                <?php echo count($products); ?> produit(s) trouvé(s)
                                <?php if ($search): ?> pour "<?php echo htmlspecialchars($search); ?>"<?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Products grouped by Category -->
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <p>Aucun produit disponible pour le moment</p>
                </div>
            <?php elseif (empty($groupedByCategory)): ?>
                <div class="empty-state">
                    <p>Aucun produit disponible pour le moment</p>
                </div>
            <?php else: ?>
                <div class="space-y-12">
                    <?php foreach ($groupedByCategory as $categoryGroup): ?>
                        <div class="category-section">
                            <!-- Category Header -->
                            <?php if (!$category || count($groupedByCategory) > 1): ?>
                                <div class="category-header">
                                    <div class="category-header-content">
                                        <div class="category-icon" style="display: flex; align-items: center; justify-content: center; font-size: 1.5rem; background-image: url('<?php echo htmlspecialchars($backgroundImage ?? ''); ?>'); background-size: cover; background-position: center; border-radius: 0.5rem; overflow: hidden;">
                                            <?php if (!empty($backgroundImage)): ?>
                                                <img src="<?php echo htmlspecialchars($backgroundImage); ?>" 
                                                     alt="Background"
                                                     style="width: 100%; height: 100%; object-fit: cover; border-radius: 0.5rem;">
                                            <?php endif; ?>
                                        </div>
                                        <div class="category-info">
                                            <?php 
                                            // S'assurer qu'on affiche toujours le nom, jamais l'ID
                                            // Vérifier que le nom n'est pas un UUID (format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx)
                                            $isUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $categoryGroup['name'] ?? '');
                                            
                                            $categoryDisplayName = !empty($categoryGroup['name']) 
                                                && $categoryGroup['name'] !== $categoryGroup['id']
                                                && !$isUUID
                                                ? $categoryGroup['name'] 
                                                : 'Sans catégorie';
                                            ?>
                                            <h2><?php echo htmlspecialchars($categoryDisplayName); ?></h2>
                                            <p><?php echo count($categoryGroup['products']); ?> produit<?php echo count($categoryGroup['products']) > 1 ? 's' : ''; ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Products Grid -->
                            <?php if (!empty($categoryGroup['products'])): ?>
                                <div class="products-grid">
                                    <?php foreach ($categoryGroup['products'] as $product): 
                                        // Trouver les noms de catégorie et farm depuis le panel admin
                                        $productCategory = $product['category'] ?? null;
                                        $productFarm = $product['farm'] ?? null;
                                        
                                        $categoryName = null;
                                        $farmName = null;
                                        
                                        // Chercher la catégorie par ID (UUID sont des strings, pas numériques)
                                        if ($productCategory !== null) {
                                            // Chercher par ID (UUID)
                                            $cat = array_filter($categories, function($c) use ($productCategory) {
                                                return (string)$c['id'] === (string)$productCategory;
                                            });
                                            if (!empty($cat)) {
                                                $catData = reset($cat);
                                                $categoryName = $catData['name'] ?? null;
                                            } else {
                                                // Si pas trouvé par ID, peut-être que category contient déjà le nom
                                                // Chercher par nom exact
                                                $cat = array_filter($categories, fn($c) => $c['name'] === $productCategory);
                                                if (!empty($cat)) {
                                                    $catData = reset($cat);
                                                    $categoryName = $catData['name'] ?? null;
                                                }
                                                // Si toujours pas trouvé, ne pas afficher (évite d'afficher l'UUID)
                                            }
                                        }
                                        
                                        // Chercher la farm par ID
                                        if ($productFarm !== null) {
                                            // Chercher par ID (UUID)
                                            $f = array_filter($farms, function($fm) use ($productFarm) {
                                                return (string)$fm['id'] === (string)$productFarm;
                                            });
                                            if (!empty($f)) {
                                                $farmData = reset($f);
                                                $farmName = $farmData['name'] ?? null;
                                            } else {
                                                // Si pas trouvé par ID, chercher par nom
                                                $f = array_filter($farms, fn($fm) => $fm['name'] === $productFarm);
                                                if (!empty($f)) {
                                                    $farmData = reset($f);
                                                    $farmName = $farmData['name'] ?? null;
                                                }
                                                // Si toujours pas trouvé, ne pas afficher (évite d'afficher l'UUID)
                                            }
                                        }
                                        
                                        // Construire les médias (priorité: photo_url, video_url, puis les autres)
                                        $allMedias = [];
                                        // Priorité 1: photo_url et video_url
                                        if (!empty($product['photo_url'])) {
                                            $allMedias[] = $product['photo_url'];
                                        }
                                        if (!empty($product['video_url'])) {
                                            $allMedias[] = $product['video_url'];
                                        }
                                        // Priorité 2: photo, image, video (anciens champs)
                                        if (!empty($product['photo']) && !in_array($product['photo'], $allMedias)) {
                                            $allMedias[] = $product['photo'];
                                        }
                                        if (!empty($product['image']) && !in_array($product['image'], $allMedias)) {
                                            $allMedias[] = $product['image'];
                                        }
                                        if (!empty($product['video']) && !in_array($product['video'], $allMedias)) {
                                            $allMedias[] = $product['video'];
                                        }
                                        // Priorité 3: media (ancien champ)
                                        if (!empty($product['media']) && !in_array($product['media'], $allMedias)) {
                                            $allMedias[] = $product['media'];
                                        }
                                        // Priorité 4: medias (tableau JSONB)
                                        if (!empty($product['medias']) && is_array($product['medias'])) {
                                            foreach ($product['medias'] as $media) {
                                                if ($media && !in_array($media, $allMedias)) {
                                                    $allMedias[] = $media;
                                                }
                                            }
                                        }
                                        
                                        // Pour la carte, chercher une photo (pas vidéo)
                                        $displayImage = null;
                                        foreach ($allMedias as $media) {
                                            if ($media && !preg_match('/\.(mp4|webm|mov|MOV|avi|mkv|m4v|3gp)$/i', $media)) {
                                                $displayImage = $media;
                                                break;
                                            }
                                        }
                                        if (!$displayImage && !empty($allMedias)) {
                                            $displayImage = $allMedias[0];
                                        }
                                        
                                        // Prix
                                        $variants = is_string($product['variants']) ? json_decode($product['variants'], true) : ($product['variants'] ?? []);
                                        $basePrice = '0€';
                                        if (!empty($variants) && isset($variants[0]['price'])) {
                                            $basePrice = is_numeric($variants[0]['price']) ? $variants[0]['price'] . '€' : $variants[0]['price'];
                                        } elseif (!empty($product['price'])) {
                                            $basePrice = is_numeric($product['price']) ? $product['price'] . '€' : $product['price'];
                                        }
                                        
                                        // Récupérer les avis pour ce produit
                                        $productReviews = [];
                                        try {
                                            require_once __DIR__ . '/../reviews_sqlite.php';
                                            global $reviewsDB;
                                            $productReviews = $reviewsDB->getReviews(['approved' => true, 'product_id' => $product['id']]);
                                        } catch (Exception $e) {
                                            // Ignorer les erreurs
                                        }
                                        
                                        // Calculer la moyenne des notes
                                        $averageRating = 0;
                                        $reviewCount = count($productReviews);
                                        if ($reviewCount > 0) {
                                            $totalRating = 0;
                                            foreach ($productReviews as $rev) {
                                                $totalRating += intval($rev['rating'] ?? 5);
                                            }
                                            $averageRating = round($totalRating / $reviewCount, 1);
                                        }
                                    ?>
                                        <div class="product-card neon-border" onclick="window.location='product.php?id=<?php echo $product['id']; ?>'">
                                            <a href="product.php?id=<?php echo $product['id']; ?>" style="text-decoration: none; color: inherit;">
                                                <div class="product-image-container">
                                                    <?php if ($displayImage): ?>
                                                        <?php if (preg_match('/cloudflarestream\.com.*iframe/i', $displayImage)): ?>
                                                            <iframe src="<?php echo htmlspecialchars($displayImage); ?>" 
                                                                    class="w-full h-full" 
                                                                    allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture;"
                                                                    allowfullscreen
                                                                    style="border: none;"></iframe>
                                                        <?php elseif (preg_match('/\.(mp4|webm|mov|MOV|avi|mkv|m4v|3gp)$/i', $displayImage)): ?>
                                                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: rgba(30, 41, 59, 1);">
                                                                <div style="font-size: 3rem;">🎥</div>
                                                            </div>
                                                        <?php else: ?>
                                                            <img src="<?php echo htmlspecialchars($displayImage); ?>" 
                                                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                                 class="product-image">
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: rgba(30, 41, 59, 1); padding: 1rem;">
                                                            <?php 
                                                            // Afficher le nom de la catégorie si disponible et valide
                                                            $displayCategoryText = null;
                                                            if ($categoryName) {
                                                                // Vérifier si c'est un UUID (format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx)
                                                                $isUUIDPattern = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $categoryName);
                                                                if (!$isUUIDPattern && $categoryName !== $productCategory && $categoryName !== (string)$productCategory) {
                                                                    $displayCategoryText = $categoryName;
                                                                }
                                                            }
                                                            if ($displayCategoryText): ?>
                                                                <div style="color: #fff; font-size: 1.25rem; font-weight: 600; text-align: center; line-height: 1.4;">
                                                                    <?php echo htmlspecialchars($displayCategoryText); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="product-info">
                                                    <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                                    <?php if (!empty($product['description'])): ?>
                                                        <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Avis et étoiles -->
                                                    <?php if ($reviewCount > 0): ?>
                                                        <div style="display: flex; align-items: center; gap: 0.5rem; margin: 0.5rem 0;">
                                                            <div style="color: #fbbf24; font-size: 0.875rem;">
                                                                <?php echo str_repeat('⭐', round($averageRating)); ?><?php echo str_repeat('☆', 5 - round($averageRating)); ?>
                                                            </div>
                                                            <span style="color: #9ca3af; font-size: 0.75rem;">(<?php echo $reviewCount; ?> avis<?php echo $reviewCount > 1 ? 's' : ''; ?>)</span>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($categoryName || $farmName): ?>
                                                        <div class="product-badges" style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 0.5rem 0;">
                                                            <?php if ($categoryName): ?>
                                                                <?php 
                                                                // S'assurer qu'on n'affiche pas l'UUID mais bien le nom
                                                                $displayCategoryName = $categoryName;
                                                                // Vérifier si c'est un UUID (format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx)
                                                                $isUUIDPattern = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $displayCategoryName ?? '');
                                                                if ($isUUIDPattern || $displayCategoryName === $productCategory || $displayCategoryName === (string)$productCategory) {
                                                                    // Si c'est un UUID ou égal à l'ID, ne pas afficher
                                                                    $displayCategoryName = null;
                                                                }
                                                                ?>
                                                                <?php if ($displayCategoryName): ?>
                                                                    <span class="farm-badge" style="padding: 0.125rem 0.5rem; background: rgba(55, 65, 81, 0.3); border: 1px solid rgba(75, 85, 99, 0.5); border-radius: 0.5rem; color: #9ca3af; font-size: 0.75rem;">
                                                                        <?php echo htmlspecialchars($displayCategoryName); ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                            <?php if ($farmName): ?>
                                                                <?php 
                                                                // S'assurer qu'on n'affiche pas l'UUID mais bien le nom
                                                                $displayFarmName = $farmName;
                                                                // Vérifier si c'est un UUID (format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx)
                                                                $isUUIDPattern = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $displayFarmName ?? '');
                                                                if ($isUUIDPattern || $displayFarmName === $productFarm || $displayFarmName === (string)$productFarm) {
                                                                    // Si c'est un UUID ou égal à l'ID, ne pas afficher
                                                                    $displayFarmName = null;
                                                                }
                                                                ?>
                                                                <?php if ($displayFarmName): ?>
                                                                    <span class="farm-badge" style="padding: 0.125rem 0.5rem; background: rgba(55, 65, 81, 0.3); border: 1px solid rgba(75, 85, 99, 0.5); border-radius: 0.5rem; color: #9ca3af; font-size: 0.75rem;">
                                                                        <?php echo htmlspecialchars($displayFarmName); ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="product-footer">
                                                        <?php if (!empty($variants) && count($variants) > 1): ?>
                                                            <p class="product-options"><?php echo count($variants); ?> options</p>
                                                        <?php endif; ?>
                                                        <a href="product.php?id=<?php echo $product['id']; ?>" class="view-button">Voir</a>
                                                    </div>
                                                </div>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleFilters() {
            const panel = document.getElementById('filtersPanel');
            panel.classList.toggle('show');
        }
        
        function clearFilters(event) {
            // Empêcher toute action par défaut
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            // Réinitialiser tous les champs du formulaire
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.value = '';
            }
            
            const categorySelect = document.querySelector('select[name="category"]');
            if (categorySelect) {
                categorySelect.value = '';
            }
            
            const farmSelect = document.querySelector('select[name="farm"]');
            if (farmSelect) {
                farmSelect.value = '';
            }
            
            // Rediriger vers la page sans paramètres (supprime tous les filtres)
            window.location.href = 'products.php';
        }
        
        function filterProducts() {
            const search = document.getElementById('searchInput').value;
            const url = new URL(window.location.href);
            if (search) {
                url.searchParams.set('search', search);
            } else {
                url.searchParams.delete('search');
            }
            window.location.href = url.toString();
        }
    </script>
    <?php include __DIR__ . '/components/seasonal-scripts.php'; ?>
</body>
</html>
