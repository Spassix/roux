<?php
/**
 * API Produits
 * GET /api/products.php - Liste tous les produits
 * GET /api/products.php?id=X - Détail d'un produit
 */

// Interdire l'accès direct à ce fichier (doit passer par api/proxy.php ou api/index.php)
if (!defined('API_PROXY_ENTRY')) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Accès direct interdit']);
    exit;
}

require_once __DIR__ . '/security.php';

global $supabase;
$method = $_SERVER['REQUEST_METHOD'];

// Initialiser la sécurité
initSecurity(['rate_limit' => true, 'cors' => true, 'auth' => false, 'csrf' => false]);

if ($method === 'GET') {
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // Détail d'un produit - valider et sanitizer l'ID
        $id = sanitizeInput($id);
        if (empty($id)) {
            jsonError('ID de produit invalide', 400);
        }
        
        try {
            $product = $supabase->getProduct($id);
            if ($product) {
                // Sanitizer les données avant retour (protection XSS)
                $product = sanitizeOutput($product);
                jsonResponse($product);
            } else {
                jsonError('Produit non trouvé', 404);
            }
        } catch (Exception $e) {
            jsonError('Erreur: ' . $e->getMessage(), 500);
        }
    } else {
        // Liste des produits
        try {
            $filters = [];
            if (isset($_GET['active'])) {
                $active = sanitizeInput($_GET['active']);
                $filters['active'] = $active === 'true' || $active === '1';
            }
            
            $products = $supabase->getProducts($filters);
            
            // Filtrer par catégorie si fourni
            if (!empty($_GET['category'])) {
                $category = sanitizeInput($_GET['category']);
                $products = array_filter($products, function($p) use ($category) {
                    $catId = is_numeric($p['category']) ? $p['category'] : null;
                    $catName = is_string($p['category']) ? $p['category'] : null;
                    return ($catId && $catId == $category) || ($catName && $catName === $category);
                });
            }
            
            // Filtrer par farm si fourni
            if (!empty($_GET['farm'])) {
                $farm = sanitizeInput($_GET['farm']);
                $products = array_filter($products, function($p) use ($farm) {
                    $farmId = is_numeric($p['farm']) ? $p['farm'] : null;
                    $farmName = is_string($p['farm']) ? $p['farm'] : null;
                    return ($farmId && $farmId == $farm) || ($farmName && $farmName === $farm);
                });
            }
            
            // Recherche si fournie
            if (!empty($_GET['search'])) {
                $search = strtolower(sanitizeInput($_GET['search']));
                $products = array_filter($products, function($p) use ($search) {
                    return stripos($p['name'] ?? '', $search) !== false || 
                           stripos($p['description'] ?? '', $search) !== false;
                });
            }
            
            // Sanitizer toutes les données avant retour
            $products = array_map('sanitizeOutput', $products);
            jsonResponse(array_values($products));
        } catch (Exception $e) {
            jsonError('Erreur: ' . $e->getMessage(), 500);
        }
    }
} else {
    jsonError('Méthode non autorisée', 405);
}

