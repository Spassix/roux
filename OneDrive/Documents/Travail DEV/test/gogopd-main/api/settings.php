<?php
/**
 * API Settings
 * GET /api/settings.php?key=X - Récupère un setting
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
    $key = $_GET['key'] ?? null;
    
    if (!$key) {
        jsonError('Paramètre "key" requis', 400);
    }
    
    try {
        $setting = $supabase->getSettings($key);
        if ($setting !== null) {
            jsonResponse(['key' => $key, 'value' => $setting]);
        } else {
            jsonResponse(null);
        }
    } catch (Exception $e) {
        jsonError('Erreur: ' . $e->getMessage(), 500);
    }
} else {
    jsonError('Méthode non autorisée', 405);
}

