<?php
/**
 * Système de sécurité pour les API
 */

// Configuration de sécurité
// Ajuster le comportement selon l'environnement :
// - Production : protections complètes (rate limit + DDoS)
// - Développement (localhost) : protections allégées pour éviter les 429 pendant les tests
$isProductionEnv = getenv('APP_ENV') === 'production'
    || getenv('APP_ENV') === 'prod'
    || (isset($_SERVER['HTTP_HOST'])
        && !in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1'])
        && strpos($_SERVER['HTTP_HOST'], 'localhost:') === false);

if (!defined('API_RATE_LIMIT')) {
    define('API_RATE_LIMIT', $isProductionEnv ? 100 : 10000); // Nombre de requêtes par minute
}

if (!defined('API_RATE_LIMIT_WINDOW')) {
    define('API_RATE_LIMIT_WINDOW', 60); // Fenêtre en secondes
}
define('API_ALLOWED_ORIGINS', [
    'http://localhost:8000',
    'http://localhost',
    'https://votre-domaine.com' // Remplacez par votre domaine
]);

// Fonction pour vérifier l'origine (CORS)
function checkOrigin() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    
    // Si pas d'origine, autoriser (requêtes directes)
    if (empty($origin)) {
        return true;
    }
    
    // Extraire le domaine de l'origine
    $parsed = parse_url($origin);
    $domain = ($parsed['scheme'] ?? 'http') . '://' . ($parsed['host'] ?? '');
    
    // Vérifier si le domaine est autorisé
    foreach (API_ALLOWED_ORIGINS as $allowed) {
        if ($domain === $allowed || strpos($domain, $allowed) === 0) {
            return true;
        }
    }
    
    return false;
}

// Fonction pour gérer CORS de manière sécurisée
function handleCORS() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    
    // Si pas d'origine (requête directe), vérifier si on est en développement
    if (empty($origin)) {
        $isLocalhost = isset($_SERVER['HTTP_HOST']) && (
            $_SERVER['HTTP_HOST'] === 'localhost' ||
            $_SERVER['HTTP_HOST'] === '127.0.0.1' ||
            strpos($_SERVER['HTTP_HOST'], 'localhost:') === 0 ||
            strpos($_SERVER['HTTP_HOST'], '127.0.0.1:') === 0
        );
        
        // En développement local uniquement, autoriser toutes les origines
        if ($isLocalhost) {
            header('Access-Control-Allow-Origin: *');
        } else {
            // En production, refuser les requêtes sans origine
            http_response_code(403);
            echo json_encode(['error' => 'Origin requise']);
            exit;
        }
    } elseif (checkOrigin()) {
        // Origine autorisée - utiliser l'origine spécifique (pas de wildcard)
        header('Access-Control-Allow-Origin: ' . $origin);
    } else {
        // Origine non autorisée - logger et refuser
        logSuspiciousActivity('Tentative d\'accès CORS depuis une origine non autorisée', [
            'origin' => $origin,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        http_response_code(403);
        echo json_encode(['error' => 'Origin non autorisée']);
        exit;
    }
    
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-CSRF-Token');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400'); // 24 heures
}

// Rate limiting amélioré (utilise les sessions + fichier pour persistance)
function checkRateLimit($identifier = null) {
    session_start();
    
    // Utiliser l'IP comme identifiant par défaut
    if (!$identifier) {
        $identifier = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    // Normaliser l'IP (gérer les proxies)
    $identifier = normalizeIP($identifier);
    
    $key = 'rate_limit_' . md5($identifier);
    $now = time();
    
    // Récupérer les requêtes précédentes depuis la session
    $requests = $_SESSION[$key] ?? [];
    
    // Nettoyer les requêtes anciennes (hors de la fenêtre)
    $requests = array_filter($requests, function($timestamp) use ($now) {
        return ($now - $timestamp) < API_RATE_LIMIT_WINDOW;
    });
    
    // Vérifier aussi dans un fichier pour persistance entre sessions
    $rateLimitFile = __DIR__ . '/../logs/rate_limit_' . md5($identifier) . '.json';
    $rateLimitDir = dirname($rateLimitFile);
    
    if (!is_dir($rateLimitDir)) {
        @mkdir($rateLimitDir, 0755, true);
    }
    
    $fileRequests = [];
    if (file_exists($rateLimitFile)) {
        $fileData = @json_decode(file_get_contents($rateLimitFile), true);
        if (is_array($fileData) && isset($fileData['requests'])) {
            $fileRequests = array_filter($fileData['requests'], function($timestamp) use ($now) {
                return ($now - $timestamp) < API_RATE_LIMIT_WINDOW;
            });
        }
    }
    
    // Fusionner les requêtes de session et fichier
    $allRequests = array_unique(array_merge($requests, $fileRequests));
    
    // Vérifier la limite
    if (count($allRequests) >= API_RATE_LIMIT) {
        // Logger l'activité suspecte
        logSuspiciousActivity('Rate limit dépassé', [
            'ip' => $identifier,
            'count' => count($allRequests),
            'limit' => API_RATE_LIMIT
        ]);
        
        http_response_code(429);
        echo json_encode([
            'error' => 'Trop de requêtes. Limite: ' . API_RATE_LIMIT . ' requêtes par minute.',
            'retry_after' => API_RATE_LIMIT_WINDOW
        ]);
        exit;
    }
    
    // Ajouter la requête actuelle
    $allRequests[] = $now;
    $_SESSION[$key] = $allRequests;
    
    // Sauvegarder dans le fichier (limiter la taille)
    if (count($allRequests) > API_RATE_LIMIT * 2) {
        $allRequests = array_slice($allRequests, -API_RATE_LIMIT);
    }
    
    @file_put_contents($rateLimitFile, json_encode([
        'ip' => $identifier,
        'requests' => $allRequests,
        'last_update' => $now
    ]), LOCK_EX);
}

// Normaliser l'IP (gérer les proxies et IPv6)
function normalizeIP($ip) {
    // Si l'IP est dans un format de proxy (X-Forwarded-For), prendre la première
    if (strpos($ip, ',') !== false) {
        $ips = explode(',', $ip);
        $ip = trim($ips[0]);
    }
    
    // Normaliser IPv6
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return inet_ntop(inet_pton($ip));
    }
    
    return $ip;
}

// Validation des données d'entrée
function validateInput($data, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        $value = $data[$field] ?? null;
        $required = $rule['required'] ?? false;
        $type = $rule['type'] ?? 'string';
        $min = $rule['min'] ?? null;
        $max = $rule['max'] ?? null;
        $pattern = $rule['pattern'] ?? null;
        
        // Vérifier si requis
        if ($required && ($value === null || $value === '')) {
            $errors[$field] = "Le champ '$field' est requis";
            continue;
        }
        
        // Si non requis et vide, passer
        if (!$required && ($value === null || $value === '')) {
            continue;
        }
        
        // Vérifier le type
        switch ($type) {
            case 'int':
            case 'integer':
                if (!is_numeric($value)) {
                    $errors[$field] = "Le champ '$field' doit être un nombre";
                } else {
                    $value = (int)$value;
                    if ($min !== null && $value < $min) {
                        $errors[$field] = "Le champ '$field' doit être >= $min";
                    }
                    if ($max !== null && $value > $max) {
                        $errors[$field] = "Le champ '$field' doit être <= $max";
                    }
                }
                break;
                
            case 'float':
            case 'number':
                if (!is_numeric($value)) {
                    $errors[$field] = "Le champ '$field' doit être un nombre";
                } else {
                    $value = (float)$value;
                    if ($min !== null && $value < $min) {
                        $errors[$field] = "Le champ '$field' doit être >= $min";
                    }
                    if ($max !== null && $value > $max) {
                        $errors[$field] = "Le champ '$field' doit être <= $max";
                    }
                }
                break;
                
            case 'string':
                $value = (string)$value;
                if ($min !== null && strlen($value) < $min) {
                    $errors[$field] = "Le champ '$field' doit contenir au moins $min caractères";
                }
                if ($max !== null && strlen($value) > $max) {
                    $errors[$field] = "Le champ '$field' doit contenir au maximum $max caractères";
                }
                if ($pattern && !preg_match($pattern, $value)) {
                    $errors[$field] = "Le champ '$field' a un format invalide";
                }
                break;
                
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = "Le champ '$field' doit être un email valide";
                }
                break;
                
            case 'url':
                if (!filter_var($value, FILTER_VALIDATE_URL)) {
                    $errors[$field] = "Le champ '$field' doit être une URL valide";
                }
                break;
                
            case 'array':
                if (!is_array($value)) {
                    $errors[$field] = "Le champ '$field' doit être un tableau";
                }
                break;
        }
    }
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['error' => 'Erreurs de validation', 'details' => $errors]);
        exit;
    }
    
    return true;
}

// Protection contre les injections SQL (déjà géré par Supabase, mais on nettoie quand même)
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    
    if (is_null($data) || is_bool($data) || is_numeric($data)) {
        return $data;
    }
    
    // Nettoyer les caractères dangereux
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data = trim($data);
    
    return $data;
}

// Sanitizer les données de sortie (protection XSS dans les réponses JSON)
function sanitizeOutput($data) {
    if (is_array($data)) {
        return array_map('sanitizeOutput', $data);
    }
    
    if (is_null($data) || is_bool($data) || is_numeric($data)) {
        return $data;
    }
    
    // Pour les sorties JSON, on échappe les caractères spéciaux
    // mais on garde le format lisible (pas htmlspecialchars qui double-échappe)
    $data = trim($data);
    
    // Protection contre les injections dans les chaînes JSON
    // json_encode() gère déjà l'échappement, mais on nettoie quand même
    return $data;
}

// Vérifier si une requête nécessite une authentification
function requireAuth() {
    // Vérifier la clé API dans les headers
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? null;
    
    // Clé API secrète (UNIQUEMENT via variable d'environnement ou constante - JAMAIS hardcodée)
    $validApiKey = defined('API_SECRET_KEY') ? API_SECRET_KEY : getenv('API_SECRET_KEY');
    
    // Si aucune clé n'est configurée, refuser l'accès
    if (empty($validApiKey)) {
        error_log("SECURITY: API_SECRET_KEY non configurée");
        http_response_code(500);
        echo json_encode(['error' => 'Configuration serveur invalide']);
        exit;
    }
    
    // Utiliser hash_equals pour prévenir les attaques de timing
    if (!$apiKey || !hash_equals($validApiKey, $apiKey)) {
        // Log des tentatives d'authentification échouées
        logSuspiciousActivity('Tentative d\'authentification API échouée', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        http_response_code(401);
        echo json_encode(['error' => 'Authentification requise. Fournissez une clé API valide dans le header X-API-Key']);
        exit;
    }
}

// Protection CSRF pour les requêtes POST/PUT/DELETE
function checkCSRF() {
    if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE', 'PATCH'])) {
        session_start();
        
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? null;
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        
        // Utiliser hash_equals pour prévenir les attaques de timing
        if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
            http_response_code(403);
            echo json_encode(['error' => 'Token CSRF invalide']);
            exit;
        }
    }
}

// Générer un token CSRF
function generateCSRFToken() {
    session_start();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Log des requêtes suspectes
function logSuspiciousActivity($message, $data = []) {
    $logFile = __DIR__ . '/../logs/security.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'message' => $message,
        'data' => $data
    ];
    
    file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND);
}

// Headers de sécurité HTTP renforcés
function setSecurityHeaders() {
    // Empêcher le MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Empêcher le clickjacking
    header('X-Frame-Options: DENY');
    
    // Protection XSS (ancien navigateurs)
    header('X-XSS-Protection: 1; mode=block');
    
    // Politique de référent
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Permissions Policy (anciennement Feature Policy)
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');
    
    // Strict Transport Security (si HTTPS)
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
    
    // Cache Control pour les réponses API
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

// Initialisation de la sécurité
function initSecurity($options = []) {
    // Adapter automatiquement la sévérité selon l'environnement
    // En développement local, on désactive le rate limiting et la protection DDoS
    // pour éviter les erreurs 429 pendant les tests intensifs.
    global $isProductionEnv;

    $rateLimit = $isProductionEnv
        ? ($options['rate_limit'] ?? true)
        : false;

    $cors = $options['cors'] ?? true;
    $auth = $options['auth'] ?? false;
    $csrf = $options['csrf'] ?? false;
    $securityHeaders = $options['security_headers'] ?? true;

    $ddosProtection = $isProductionEnv
        ? ($options['ddos_protection'] ?? true)
        : false;
    
    // Headers de sécurité HTTP
    if ($securityHeaders) {
        setSecurityHeaders();
    }
    
    // Protection DDoS (en premier pour bloquer rapidement)
    if ($ddosProtection) {
        require_once __DIR__ . '/ddos_protection.php';
        checkDDoSProtection();
    }
    
    // Gérer CORS
    if ($cors) {
        handleCORS();
    }
    
    // Rate limiting
    if ($rateLimit) {
        checkRateLimit();
    }
    
    // Authentification
    if ($auth) {
        requireAuth();
    }
    
    // CSRF
    if ($csrf) {
        checkCSRF();
    }
}

