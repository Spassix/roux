<?php
/**
 * API Farms
 * GET /api/farms.php - Liste toutes les farms
 */

// Interdire l'accès direct à ce fichier (doit passer par api/proxy.php ou api/index.php)
if (!defined('API_PROXY_ENTRY')) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Accès direct interdit']);
    exit;
}

global $supabase;
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        // Essayer d'abord avec sort_order
        try {
            $farms = $supabase->request('GET', 'farms?enabled=eq.true&order=sort_order.asc,name.asc', null, false);
        } catch (Exception $e) {
            // Si la colonne sort_order n'existe pas, utiliser uniquement le tri par nom
            $errorMsg = $e->getMessage();
            if (stripos($errorMsg, 'sort_order') !== false || 
                stripos($errorMsg, 'column') !== false || 
                stripos($errorMsg, 'schema cache') !== false ||
                stripos($errorMsg, 'could not find') !== false) {
                $farms = $supabase->request('GET', 'farms?enabled=eq.true&order=name.asc', null, false);
            } else {
                throw $e;
            }
        }
        jsonResponse($farms);
    } catch (Exception $e) {
        jsonError('Erreur: ' . $e->getMessage(), 500);
    }
} else {
    jsonError('Méthode non autorisée', 405);
}

