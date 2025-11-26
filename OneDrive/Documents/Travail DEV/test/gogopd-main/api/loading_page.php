<?php
/**
 * API Loading Page
 * GET /api/loading_page.php - Récupère la configuration de la page de chargement
 */

// Interdire l'accès direct à ce fichier (doit passer par api/proxy.php ou api/index.php)
if (!defined('API_PROXY_ENTRY')) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Accès direct interdit']);
    exit;
}

// Désactiver l'affichage des erreurs pour éviter les erreurs 500
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Fonction de réponse JSON sécurisée (définie avant tout le reste)
if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $statusCode = 200) {
        // S'assurer que les headers ne sont pas déjà envoyés
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            
            // Headers de sécurité
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header_remove('X-Powered-By');
            header_remove('Server');
        }
        
        // Sanitizer les données avant envoi
        if (is_array($data) && function_exists('sanitizeOutput')) {
            $data = sanitizeOutput($data);
        }
        
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    function jsonError($message, $statusCode = 400) {
        $isProduction = getenv('APP_ENV') === 'production' 
            || getenv('APP_ENV') === 'prod'
            || (isset($_SERVER['HTTP_HOST']) && !in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1']) && strpos($_SERVER['HTTP_HOST'], 'localhost:') === false);
        
        if ($isProduction && $statusCode >= 500) {
            $message = 'Erreur serveur';
        }
        
        jsonResponse(['error' => $message], $statusCode);
    }
}

// Gestionnaire d'erreurs personnalisé pour capturer toutes les erreurs (AVANT le chargement des fichiers)
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    error_log("API loading_page: Error [$severity] $message in $file:$line");
    jsonResponse(['enabled' => false, 'error' => 'Erreur serveur'], 200);
    return true;
}, E_ALL);

// Gestionnaire d'exceptions non capturées (AVANT le chargement des fichiers)
set_exception_handler(function($exception) {
    error_log("API loading_page: Uncaught Exception - " . $exception->getMessage());
    error_log("API loading_page: Stack trace - " . $exception->getTraceAsString());
    jsonResponse(['enabled' => false, 'error' => 'Erreur serveur'], 200);
});

// Charger les fichiers de configuration avec gestion d'erreur
try {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../supabase_client.php';
} catch (Exception $e) {
    error_log("API loading_page: Erreur lors du chargement des fichiers - " . $e->getMessage());
    jsonResponse(['enabled' => false], 200);
} catch (Error $e) {
    error_log("API loading_page: Erreur fatale lors du chargement - " . $e->getMessage());
    jsonResponse(['enabled' => false], 200);
}

// Vérifier que Supabase est configuré
if (!defined('SUPABASE_URL') || empty(SUPABASE_URL) || !defined('SUPABASE_ANON_KEY') || empty(SUPABASE_ANON_KEY)) {
    error_log("API loading_page: Configuration Supabase manquante");
    jsonResponse(['enabled' => false], 200); // Retourner disabled plutôt qu'une erreur
}

// Vérifier que le client Supabase est disponible
global $supabase;
if (!isset($supabase) || !$supabase) {
    error_log("API loading_page: Client Supabase non disponible");
    jsonResponse(['enabled' => false], 200);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $result = $supabase->request('GET', 'loading_page?order=created_at.desc&limit=1', null, false);
        
        // Log pour debug
        if ($result === false || $result === null) {
            error_log("API loading_page: Erreur lors de la récupération");
            jsonResponse(['enabled' => false]);
            return;
        }
        
        // Convertir en tableau si ce n'est pas déjà le cas
        if (!is_array($result)) {
            $result = [];
        }
        
        if (!empty($result) && isset($result[0])) {
            error_log("API loading_page: Configuration trouvée - enabled: " . ($result[0]['enabled'] ?? 'false'));
            jsonResponse($result[0]);
        } else {
            error_log("API loading_page: Aucune configuration trouvée");
            jsonResponse(['enabled' => false]);
        }
    } catch (Exception $e) {
        // En cas d'erreur, retourner disabled plutôt qu'une erreur 500
        error_log("API loading_page: Exception - " . $e->getMessage());
        error_log("API loading_page: Stack trace - " . $e->getTraceAsString());
        // Retourner disabled pour ne pas bloquer le site
        jsonResponse(['enabled' => false, 'error' => 'Configuration non disponible'], 200);
    } catch (Error $e) {
        // Gérer aussi les erreurs fatales PHP
        error_log("API loading_page: Fatal Error - " . $e->getMessage());
        error_log("API loading_page: Stack trace - " . $e->getTraceAsString());
        jsonResponse(['enabled' => false, 'error' => 'Erreur de configuration'], 200);
    }
} else {
    jsonError('Méthode non autorisée', 405);
}

