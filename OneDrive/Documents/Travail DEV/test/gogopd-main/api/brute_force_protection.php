<?php
/**
 * Protection Renforcée contre les Attaques de Force Brute
 * Verrouillage IP permanent après X tentatives
 */

// Fichier de stockage des tentatives
$attemptsFile = __DIR__ . '/../logs/brute_force_attempts.json';
$blockedIPsFile = __DIR__ . '/../logs/blocked_ips.json';
$logDir = dirname($attemptsFile);

if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Charger les tentatives
$attempts = [];
if (file_exists($attemptsFile)) {
    $attempts = json_decode(file_get_contents($attemptsFile), true) ?? [];
}

// Charger les IPs bloquées
$blockedIPs = [];
if (file_exists($blockedIPsFile)) {
    $blockedIPs = json_decode(file_get_contents($blockedIPsFile), true) ?? [];
}

// S'assurer que security.php est chargé (pour normalizeIP)
if (!function_exists('normalizeIP')) {
    require_once __DIR__ . '/security.php';
}

/**
 * Vérifier si une IP est bloquée
 */
function isIPBlocked($ip) {
    global $blockedIPs;
    
    // Utiliser la fonction normalizeIP de security.php (déjà chargée)
    if (function_exists('normalizeIP')) {
        $ip = normalizeIP($ip);
    } elseif (strpos($ip, ',') !== false) {
        // Fallback simple si security.php n'est pas chargé
        $ips = explode(',', $ip);
        $ip = trim($ips[0]);
    }
    
    if (isset($blockedIPs[$ip])) {
        // Vérifier si le blocage est permanent ou temporaire
        $blockData = $blockedIPs[$ip];
        
        // Si c'est un blocage permanent, toujours bloquer
        if (isset($blockData['permanent']) && $blockData['permanent'] === true) {
            return true;
        }
        
        // Si c'est un blocage temporaire, vérifier l'expiration
        if (isset($blockData['expires_at'])) {
            $expiresAt = strtotime($blockData['expires_at']);
            if ($expiresAt > time()) {
                return true; // Encore bloquée
            } else {
                // Expirée, débloquer
                unset($blockedIPs[$ip]);
                saveBlockedIPs();
                return false;
            }
        }
        
        return true; // Par défaut, bloquer
    }
    
    return false;
}

/**
 * Enregistrer une tentative de connexion échouée
 */
function recordFailedAttempt($ip, $username = null) {
    global $attempts, $blockedIPs;
    
    // Utiliser la fonction normalizeIP de security.php (déjà chargée)
    if (function_exists('normalizeIP')) {
        $ip = normalizeIP($ip);
    } elseif (strpos($ip, ',') !== false) {
        // Fallback simple si security.php n'est pas chargé
        $ips = explode(',', $ip);
        $ip = trim($ips[0]);
    }
    $now = time();
    
    // Initialiser si nécessaire
    if (!isset($attempts[$ip])) {
        $attempts[$ip] = [
            'count' => 0,
            'first_attempt' => $now,
            'last_attempt' => $now,
            'attempts' => []
        ];
    }
    
    // Ajouter la tentative
    $attempts[$ip]['count']++;
    $attempts[$ip]['last_attempt'] = $now;
    $attempts[$ip]['attempts'][] = [
        'timestamp' => $now,
        'username' => $username
    ];
    
    // Nettoyer les tentatives anciennes (plus de 24h)
    $attempts[$ip]['attempts'] = array_filter($attempts[$ip]['attempts'], function($attempt) use ($now) {
        return ($now - $attempt['timestamp']) < 86400;
    });
    $attempts[$ip]['count'] = count($attempts[$ip]['attempts']);
    
    // Seuil de blocage
    $maxAttempts = 10; // Après 10 tentatives, bloquer définitivement
    $tempBlockThreshold = 5; // Après 5 tentatives, bloquer temporairement (1h)
    
    // Bloquer temporairement après 5 tentatives
    if ($attempts[$ip]['count'] >= $tempBlockThreshold && $attempts[$ip]['count'] < $maxAttempts) {
        if (!isset($blockedIPs[$ip]) || !isset($blockedIPs[$ip]['permanent'])) {
            $blockedIPs[$ip] = [
                'blocked_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', $now + 3600), // 1 heure
                'permanent' => false,
                'reason' => 'Trop de tentatives de connexion échouées (temporaire)'
            ];
            saveBlockedIPs();
            
            // Logger (charger security.php si nécessaire)
            if (!function_exists('logSuspiciousActivity')) {
                @require_once __DIR__ . '/security.php';
            }
            if (function_exists('logSuspiciousActivity')) {
                logSuspiciousActivity('IP bloquée temporairement (force brute)', [
                    'ip' => $ip,
                    'attempts' => $attempts[$ip]['count'],
                    'username' => $username
                ]);
            }
        }
    }
    
    // Bloquer définitivement après 10 tentatives
    if ($attempts[$ip]['count'] >= $maxAttempts) {
        $blockedIPs[$ip] = [
            'blocked_at' => date('Y-m-d H:i:s'),
            'permanent' => true,
            'reason' => 'Trop de tentatives de connexion échouées (permanent)',
            'attempts' => $attempts[$ip]['count']
        ];
        saveBlockedIPs();
        
        // Logger (charger security.php si nécessaire)
        if (!function_exists('logSuspiciousActivity')) {
            @require_once __DIR__ . '/security.php';
        }
        if (function_exists('logSuspiciousActivity')) {
            logSuspiciousActivity('IP bloquée définitivement (force brute)', [
                'ip' => $ip,
                'attempts' => $attempts[$ip]['count'],
                'username' => $username
            ]);
        }
        
        // Envoyer une alerte (si système d'alertes configuré)
        if (!function_exists('sendSecurityAlert')) {
            @require_once __DIR__ . '/security_alerts.php';
        }
        if (function_exists('sendSecurityAlert')) {
            sendSecurityAlert('IP bloquée définitivement', [
                'ip' => $ip,
                'attempts' => $attempts[$ip]['count']
            ]);
        }
    }
    
    saveAttempts();
}

/**
 * Réinitialiser les tentatives après connexion réussie
 */
function resetAttempts($ip) {
    global $attempts;
    
    // Utiliser la fonction normalizeIP de security.php (déjà chargée)
    if (function_exists('normalizeIP')) {
        $ip = normalizeIP($ip);
    } elseif (strpos($ip, ',') !== false) {
        // Fallback simple si security.php n'est pas chargé
        $ips = explode(',', $ip);
        $ip = trim($ips[0]);
    }
    unset($attempts[$ip]);
    saveAttempts();
}

/**
 * Calculer le délai avant prochaine tentative (délai exponentiel)
 */
function getNextAttemptDelay($ip) {
    global $attempts;
    
    // Utiliser la fonction normalizeIP de security.php (déjà chargée)
    if (function_exists('normalizeIP')) {
        $ip = normalizeIP($ip);
    } elseif (strpos($ip, ',') !== false) {
        // Fallback simple si security.php n'est pas chargé
        $ips = explode(',', $ip);
        $ip = trim($ips[0]);
    }
    
    if (!isset($attempts[$ip])) {
        return 0;
    }
    
    $count = $attempts[$ip]['count'] ?? 0;
    
    // Délai exponentiel : 2^count secondes (max 3600s = 1h)
    $delay = min(pow(2, $count), 3600);
    
    return $delay;
}

/**
 * Sauvegarder les tentatives
 */
function saveAttempts() {
    global $attempts, $attemptsFile;
    file_put_contents($attemptsFile, json_encode($attempts, JSON_PRETTY_PRINT), LOCK_EX);
}

/**
 * Sauvegarder les IPs bloquées
 */
function saveBlockedIPs() {
    global $blockedIPs, $blockedIPsFile;
    file_put_contents($blockedIPsFile, json_encode($blockedIPs, JSON_PRETTY_PRINT), LOCK_EX);
}

/**
 * Envoyer une alerte de sécurité
 */
function sendSecurityAlert($message, $data = []) {
    // Charger security_alerts.php si nécessaire
    if (!function_exists('sendSecurityAlert')) {
        @require_once __DIR__ . '/security_alerts.php';
    }
    // Si la fonction existe dans security_alerts.php, l'utiliser
    if (function_exists('sendSecurityAlert') && function_exists('sendSecurityAlert') !== 'brute_force_protection') {
        sendSecurityAlert($message, $data);
    } else {
        // Fallback: juste logger
        if (!function_exists('logSuspiciousActivity')) {
            @require_once __DIR__ . '/security.php';
        }
        if (function_exists('logSuspiciousActivity')) {
            logSuspiciousActivity('ALERTE: ' . $message, $data);
        }
    }
}

