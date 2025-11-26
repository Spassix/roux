<?php
/**
 * API Catégories
 * GET /api/categories.php - Liste toutes les catégories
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
        $categories = $supabase->request('GET', 'categories?enabled=eq.true&order=sort_order.asc,name.asc', null, false);
        jsonResponse($categories);
    } catch (Exception $e) {
        jsonError('Erreur: ' . $e->getMessage(), 500);
    }
} else {
    jsonError('Méthode non autorisée', 405);
}

