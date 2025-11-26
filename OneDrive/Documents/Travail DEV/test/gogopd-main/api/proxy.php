<?php
/**
 * Proxy API Obfusqué
 * Masque les vrais endpoints et ajoute des couches de sécurité supplémentaires
 */

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../supabase_client.php';

// Point d'entrée contrôlé pour les endpoints API
if (!defined('API_PROXY_ENTRY')) {
    define('API_PROXY_ENTRY', true);
}

// Headers de sécurité renforcés
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header('Content-Type: application/json; charset=utf-8');

// Désactiver l'affichage des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Mapping obfusqué des endpoints (noms aléatoires)
$endpointMap = [
    'a1b2c3' => 'products',
    'd4e5f6' => 'categories',
    'g7h8i9' => 'farms',
    'j0k1l2' => 'settings',
    'm3n4o5' => 'reviews',
    'p6q7r8' => 'promos',
    's9t0u1' => 'cart',
    'v2w3x4' => 'orders',
    'y5z6a7' => 'socials',
    'b8c9d0' => 'loading_page'
];

// Fonction pour générer un token de session unique
function generateRequestToken() {
    session_start();
    if (!isset($_SESSION['api_token'])) {
        $_SESSION['api_token'] = bin2hex(random_bytes(32));
        $_SESSION['api_token_time'] = time();
    }
    
    // Régénérer le token toutes les 30 minutes
    if (time() - $_SESSION['api_token_time'] > 1800) {
        $_SESSION['api_token'] = bin2hex(random_bytes(32));
        $_SESSION['api_token_time'] = time();
    }
    
    return $_SESSION['api_token'];
}

// Vérifier le token de requête
function verifyRequestToken($token) {
    session_start();
    if (!isset($_SESSION['api_token'])) {
        return false;
    }
    
    // Vérifier avec hash_equals pour prévenir les attaques de timing
    if (!hash_equals($_SESSION['api_token'], $token)) {
        return false;
    }
    
    // Vérification supplémentaire : IP et User-Agent (optionnel mais renforce la sécurité)
    $currentIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $currentUA = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Si c'est la première requête, stocker l'IP et UA
    if (!isset($_SESSION['api_token_ip'])) {
        $_SESSION['api_token_ip'] = $currentIP;
        $_SESSION['api_token_ua'] = hash('sha256', $currentUA);
        return true;
    }
    
    // Vérifier que l'IP correspond (tolérance pour les proxies)
    $storedIP = $_SESSION['api_token_ip'];
    if ($currentIP !== $storedIP) {
        // En développement local, autoriser (IP peut changer)
        $isLocalhost = in_array($currentIP, ['127.0.0.1', '::1']) || strpos($currentIP, '192.168.') === 0;
        if (!$isLocalhost) {
            // Logger la tentative suspecte
            logSuspiciousActivity('Token utilisé depuis une IP différente', [
                'stored_ip' => $storedIP,
                'current_ip' => $currentIP,
                'token' => substr($token, 0, 8) . '...'
            ]);
            // En production, on pourrait être plus strict, mais on autorise pour compatibilité
        }
    }
    
    return true;
}

// Initialiser la sécurité
initSecurity([
    'rate_limit' => true, 
    'cors' => true, 
    'auth' => false, 
    'csrf' => false,
    'ddos_protection' => true
]);

$method = $_SERVER['REQUEST_METHOD'];

// Gérer les requêtes OPTIONS (CORS preflight)
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Récupérer l'endpoint obfusqué
$obfuscatedEndpoint = $_GET['e'] ?? $_POST['e'] ?? null;

if (empty($obfuscatedEndpoint) || !isset($endpointMap[$obfuscatedEndpoint])) {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint non trouvé']);
    exit;
}

$realEndpoint = $endpointMap[$obfuscatedEndpoint];

// Récupérer le token depuis les headers
$requestToken = $_SERVER['HTTP_X_REQUEST_TOKEN'] ?? $_SERVER['HTTP_X_API_TOKEN'] ?? null;

// Vérifier le token (sauf pour les requêtes GET publiques sur certains endpoints)
$publicEndpoints = ['loading_page', 'categories', 'socials', 'products']; // Endpoints publics en GET
$isPublicEndpoint = in_array($realEndpoint, $publicEndpoints) && $method === 'GET';

if (!$isPublicEndpoint) {
    if (!$requestToken || !verifyRequestToken($requestToken)) {
        // Logger la tentative d'accès non autorisée
        logSuspiciousActivity('Tentative d\'accès API sans token valide', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'method' => $method,
            'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'endpoint' => $realEndpoint
        ]);
        
        http_response_code(403);
        echo json_encode(['error' => 'Accès refusé']);
        exit;
    }
}

// Router vers le vrai endpoint
try {
    // Inclure le fichier de l'endpoint réel
    $endpointFile = __DIR__ . '/' . $realEndpoint . '.php';
    
    if (!file_exists($endpointFile)) {
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint non trouvé']);
        exit;
    }
    
    // Exécuter l'endpoint réel
    require $endpointFile;
    
} catch (Exception $e) {
    // Ne pas exposer les détails de l'erreur
    error_log("API Proxy Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
    exit;
}

