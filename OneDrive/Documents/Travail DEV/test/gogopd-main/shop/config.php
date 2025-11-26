<?php
/**
 * Configuration Boutique
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../supabase_client.php';

// Blocage persistant si utilisation des outils développeur détectée (géré côté client)
// On se base sur un cookie posé par le JavaScript de protection
if (!empty($_COOKIE['webdev_blocked']) && $_COOKIE['webdev_blocked'] === '1') {
    // Rediriger uniquement la boutique (ne pas impacter l'admin)
    header('Location: webdev_blocked.php');
    exit;
}

// Initialiser le client Supabase si ce n'est pas déjà fait
if (!isset($GLOBALS['supabase'])) {
    $GLOBALS['supabase'] = new SupabaseClient();
}
$supabase = $GLOBALS['supabase'];

// Fonction pour récupérer les produits (utilise la clé anonyme pour la boutique publique)
function getProducts($filters = []) {
    global $supabase;
    if (!$supabase) {
        error_log("Erreur: Client Supabase non initialisé");
        return [];
    }
    try {
        $products = $supabase->getProducts($filters);
        return $products;
    } catch (Exception $e) {
        error_log("Erreur récupération produits: " . $e->getMessage());
        return [];
    }
}

// Fonction pour récupérer les catégories (utilise la clé anonyme pour la boutique publique)
function getCategories() {
    global $supabase;
    if (!$supabase) {
        return [];
    }
    try {
        // Récupérer uniquement les catégories activées (enabled=true) triées par position
        return $supabase->request('GET', 'categories?enabled=eq.true&order=sort_order.asc,name.asc', null, false);
    } catch (Exception $e) {
        error_log("Erreur récupération catégories: " . $e->getMessage());
        return [];
    }
}

// Fonction pour récupérer les farms (utilise la clé anonyme pour la boutique publique)
function getFarms() {
    global $supabase;
    if (!$supabase) {
        return [];
    }
    try {
        // Essayer d'abord avec sort_order
        try {
            return $supabase->request('GET', 'farms?enabled=eq.true&order=sort_order.asc,name.asc', null, false);
        } catch (Exception $e) {
            // Si la colonne sort_order n'existe pas, utiliser uniquement le tri par nom
            $errorMsg = $e->getMessage();
            if (stripos($errorMsg, 'sort_order') !== false || 
                stripos($errorMsg, 'column') !== false || 
                stripos($errorMsg, 'schema cache') !== false ||
                stripos($errorMsg, 'could not find') !== false) {
                error_log("Colonne sort_order non trouvée, utilisation du tri par nom uniquement");
                return $supabase->request('GET', 'farms?enabled=eq.true&order=name.asc', null, false);
            }
            throw $e; // Relancer l'erreur si ce n'est pas lié à sort_order
        }
    } catch (Exception $e) {
        error_log("Erreur récupération farms: " . $e->getMessage());
        return [];
    }
}

// Fonction pour récupérer un produit par ID (utilise la clé anonyme pour la boutique publique)
function getProduct($id) {
    global $supabase;
    if (!$supabase) {
        return null;
    }
    try {
        $result = $supabase->getProduct($id);
        return $result;
    } catch (Exception $e) {
        error_log("Erreur récupération produit: " . $e->getMessage());
        return null;
    }
}

// Fonction pour récupérer les settings
function getSettings($key) {
    global $supabase;
    if (!$supabase) {
        return null;
    }
    try {
        $result = $supabase->request('GET', 'settings?key=eq.' . urlencode($key), null, false);
        if (!empty($result) && isset($result[0]['value'])) {
            $value = $result[0]['value'];
            // Si c'est une chaîne JSON, la décoder
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                return $decoded !== null ? $decoded : $value;
            }
            return $value;
        }
        return null;
    } catch (Exception $e) {
        error_log("Erreur récupération settings: " . $e->getMessage());
        return null;
    }
}

// Fonction pour obtenir l'image de fond
function getBackgroundImage() {
    $settings = getSettings('general');
    return $settings['backgroundImage'] ?? '';
}

/**
 * Vérifier si la maintenance est activée et rediriger si nécessaire
 */
function checkMaintenance() {
    try {
        global $supabase;
        if (!$supabase) {
            error_log("checkMaintenance: Client Supabase non disponible");
            return; // Ne pas bloquer si Supabase n'est pas disponible
        }
        
        $maintenanceResult = $supabase->request('GET', 'maintenance?order=created_at.desc&limit=1', null, false);
        
        // Log pour debug (seulement si erreur)
        if (empty($maintenanceResult)) {
            error_log("checkMaintenance: Aucune donnée de maintenance trouvée");
            return; // Ne pas bloquer si pas de données
        }
        
        if (is_array($maintenanceResult) && isset($maintenanceResult[0])) {
            $maintenance = $maintenanceResult[0];
            // Vérifier enabled (peut être boolean true/false ou string "true"/"false")
            $enabled = false;
            if (isset($maintenance['enabled'])) {
                if (is_bool($maintenance['enabled'])) {
                    $enabled = $maintenance['enabled'];
                } elseif (is_string($maintenance['enabled'])) {
                    $enabled = strtolower($maintenance['enabled']) === 'true' || $maintenance['enabled'] === '1';
                } elseif (is_numeric($maintenance['enabled'])) {
                    $enabled = (bool)$maintenance['enabled'];
                }
            }
            
            if ($enabled === true) {
                // Ne pas rediriger si on est déjà sur la page de maintenance
                $currentPage = basename($_SERVER['PHP_SELF']);
                if ($currentPage !== 'maintenance.php') {
                    error_log("checkMaintenance: Redirection vers maintenance.php");
                    header('Location: maintenance.php');
                    exit;
                }
            }
        }
    } catch (Exception $e) {
        // Ne pas bloquer la page en cas d'erreur, juste logger
        error_log("Erreur vérification maintenance: " . $e->getMessage());
        // Ne pas faire exit() pour permettre à la page de s'afficher même en cas d'erreur
    }
}

/**
 * Récupérer la configuration de la page de chargement
 */
function getLoadingPageConfig() {
    global $supabase;
    if (!$supabase) {
        error_log("getLoadingPageConfig: Supabase client non disponible");
        return null;
    }
    try {
        $result = $supabase->request('GET', 'loading_page?order=created_at.desc&limit=1', null, false);
        
        // Log pour debug (seulement si erreur)
        if ($result === false || $result === null) {
            error_log("getLoadingPageConfig: Erreur lors de la récupération");
            return null;
        }
        
        // Convertir en tableau si ce n'est pas déjà le cas
        if (!is_array($result)) {
            $result = [];
        }
        
        if (!empty($result) && isset($result[0]) && ($result[0]['enabled'] ?? false) === true) {
            error_log("getLoadingPageConfig: Page de chargement active trouvée");
            return $result[0];
        }
        
        return null;
    } catch (Exception $e) {
        error_log("getLoadingPageConfig: Exception - " . $e->getMessage());
        error_log("getLoadingPageConfig: Stack trace - " . $e->getTraceAsString());
        return null;
    }
}

/**
 * Normaliser le nom d'un événement (cohérent avec JavaScript)
 */
function normalizeEventName($name) {
    $map = [
        'Noël' => 'noel',
        'noel' => 'noel',
        'St-Valentin' => 'saint-valentin',
        'saint-valentin' => 'saint-valentin',
        'Pâques' => 'paques',
        'paques' => 'paques',
        'Nouvel An' => 'nouvel-an',
        'nouvel-an' => 'nouvel-an',
        'Halloween' => 'halloween',
        'halloween' => 'halloween'
    ];
    
    if (isset($map[$name])) {
        return $map[$name];
    }
    
    // Fallback: normalisation basique
    return strtolower(str_replace([' ', 'é', 'à', 'ê'], ['-', 'e', 'a', 'e'], $name));
}

/**
 * Récupérer l'événement saisonnier actif
 */
function getActiveSeasonalEvent() {
    global $supabase;
    if (!$supabase) {
        error_log("getActiveSeasonalEvent: Supabase client non disponible");
        return null;
    }
    try {
        $today = date('Y-m-d');
        
        // D'abord, récupérer tous les événements activés
        $allEnabled = $supabase->request('GET', 
            "season_events?enabled=eq.true&order=start_date.desc", 
            null, 
            false
        );
        
        // Log pour debug (seulement si erreur)
        if ($allEnabled === false || $allEnabled === null) {
            error_log("getActiveSeasonalEvent: Erreur lors de la récupération des événements");
            return null;
        }
        
        // Convertir en tableau si ce n'est pas déjà le cas
        if (!is_array($allEnabled)) {
            $allEnabled = [];
        }
        
        if (empty($allEnabled)) {
            return null;
        }
        
        // Filtrer ceux qui sont dans la plage de dates (si dates définies)
        foreach ($allEnabled as $event) {
            // S'assurer que $event est un tableau
            if (!is_array($event)) {
                continue;
            }
            
            $startDate = $event['start_date'] ?? null;
            $endDate = $event['end_date'] ?? null;
            
            // Si aucune date n'est définie, l'événement est actif
            if (!$startDate && !$endDate) {
                error_log("getActiveSeasonalEvent: Événement actif trouvé (sans dates): " . ($event['name'] ?? 'inconnu'));
                return $event;
            }
            
            // Si seulement start_date est définie, vérifier si on est après
            if ($startDate && !$endDate) {
                if ($today >= $startDate) {
                    error_log("getActiveSeasonalEvent: Événement actif trouvé (après start_date): " . ($event['name'] ?? 'inconnu'));
                    return $event;
                }
                continue;
            }
            
            // Si seulement end_date est définie, vérifier si on est avant
            if (!$startDate && $endDate) {
                if ($today <= $endDate) {
                    error_log("getActiveSeasonalEvent: Événement actif trouvé (avant end_date): " . ($event['name'] ?? 'inconnu'));
                    return $event;
                }
                continue;
            }
            
            // Si les deux dates sont définies, vérifier la plage
            if ($startDate && $endDate) {
                if ($today >= $startDate && $today <= $endDate) {
                    error_log("getActiveSeasonalEvent: Événement actif trouvé (dans la plage): " . ($event['name'] ?? 'inconnu'));
                    return $event;
                }
                continue;
            }
        }
        
        return null;
    } catch (Exception $e) {
        error_log("getActiveSeasonalEvent: Exception - " . $e->getMessage());
        error_log("getActiveSeasonalEvent: Stack trace - " . $e->getTraceAsString());
        return null;
    }
}

