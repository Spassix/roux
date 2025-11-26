<?php
/**
 * Protection DDoS Avancée au Niveau Application
 * Détection et blocage des patterns d'attaque
 */

// normalizeIP() est définie dans security.php qui est chargé avant ce fichier
// Pas besoin de la redéfinir ici

$ddosLogFile = __DIR__ . '/../logs/ddos_protection.log';
$ddosLogDir = dirname($ddosLogFile);

if (!is_dir($ddosLogDir)) {
    mkdir($ddosLogDir, 0755, true);
}

/**
 * Détecter les patterns d'attaque DDoS
 */
function detectDDoSPattern($ip) {
    // Utiliser la fonction normalizeIP de security.php
    if (function_exists('normalizeIP')) {
        $ip = normalizeIP($ip);
    } else {
        // Fallback si security.php n'est pas chargé
        if (strpos($ip, ',') !== false) {
            $ips = explode(',', $ip);
            $ip = trim($ips[0]);
        }
    }
    $now = time();
    
    // Charger l'historique des requêtes
    $historyFile = __DIR__ . '/../logs/request_history_' . md5($ip) . '.json';
    $history = [];
    
    if (file_exists($historyFile)) {
        $history = json_decode(file_get_contents($historyFile), true) ?? [];
    }
    
    // Nettoyer l'historique (garder seulement les 5 dernières minutes)
    $history = array_filter($history, function($timestamp) use ($now) {
        return ($now - $timestamp) < 300;
    });
    
    // Ajouter la requête actuelle
    $history[] = $now;
    
    // Sauvegarder
    file_put_contents($historyFile, json_encode($history), LOCK_EX);
    
    $requestCount = count($history);
    
    // Seuils de détection
    $thresholds = [
        'normal' => 60,      // 60 requêtes / 5 minutes = normal
        'suspicious' => 120, // 120 requêtes / 5 minutes = suspect
        'attack' => 300      // 300 requêtes / 5 minutes = attaque
    ];
    
    if ($requestCount >= $thresholds['attack']) {
        return ['level' => 'attack', 'count' => $requestCount];
    } elseif ($requestCount >= $thresholds['suspicious']) {
        return ['level' => 'suspicious', 'count' => $requestCount];
    }
    
    return ['level' => 'normal', 'count' => $requestCount];
}

// normalizeIP() est déjà définie dans security.php, pas besoin de la redéfinir

/**
 * Bloquer une IP pour DDoS
 */
function blockDDoSIP($ip, $reason = 'DDoS détecté') {
    // Utiliser la fonction normalizeIP de security.php (déjà chargée)
    if (function_exists('normalizeIP')) {
        $ip = normalizeIP($ip);
    } elseif (strpos($ip, ',') !== false) {
        // Fallback simple si security.php n'est pas chargé
        $ips = explode(',', $ip);
        $ip = trim($ips[0]);
    }
    
    // Ajouter à la liste des IPs bloquées
    $blockedIPsFile = __DIR__ . '/../logs/blocked_ips.json';
    $blockedIPs = [];
    
    if (file_exists($blockedIPsFile)) {
        $blockedIPs = json_decode(file_get_contents($blockedIPsFile), true) ?? [];
    }
    
    $blockedIPs[$ip] = [
        'blocked_at' => date('Y-m-d H:i:s'),
        'reason' => $reason,
        'type' => 'ddos',
        'permanent' => false,
        'expires_at' => date('Y-m-d H:i:s', time() + 3600) // 1 heure
    ];
    
    file_put_contents($blockedIPsFile, json_encode($blockedIPs, JSON_PRETTY_PRINT), LOCK_EX);
    
    // Logger (security.php est déjà chargé via initSecurity)
    if (function_exists('logSuspiciousActivity')) {
        logSuspiciousActivity('IP bloquée pour DDoS', [
            'ip' => $ip,
            'reason' => $reason
        ]);
    }
    
    // Alerte (charger security_alerts.php si nécessaire)
    if (!function_exists('sendSecurityAlert')) {
        @require_once __DIR__ . '/security_alerts.php';
    }
    if (function_exists('sendSecurityAlert')) {
        sendSecurityAlert('DDoS Détecté', "IP $ip bloquée pour activité suspecte", [
            'ip' => $ip,
            'reason' => $reason
        ], 'high');
    }
}

/**
 * Vérifier et protéger contre DDoS
 */
function checkDDoSProtection() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Normaliser l'IP
    if (function_exists('normalizeIP')) {
        $normalizedIP = normalizeIP($ip);
    } else {
        // Fallback
        if (strpos($ip, ',') !== false) {
            $ips = explode(',', $ip);
            $normalizedIP = trim($ips[0]);
        } else {
            $normalizedIP = $ip;
        }
    }
    
    // Vérifier si l'IP est déjà bloquée
    $blockedIPsFile = __DIR__ . '/../logs/blocked_ips.json';
    if (file_exists($blockedIPsFile)) {
        $blockedIPs = json_decode(file_get_contents($blockedIPsFile), true) ?? [];
        
        if (isset($blockedIPs[$normalizedIP])) {
            $blockData = $blockedIPs[$normalizedIP];
            
            // Vérifier l'expiration
            if (isset($blockData['expires_at'])) {
                $expiresAt = strtotime($blockData['expires_at']);
                if ($expiresAt > time()) {
                    http_response_code(429);
                    echo json_encode(['error' => 'Trop de requêtes. Veuillez réessayer plus tard.']);
                    exit;
                }
            } elseif (isset($blockData['permanent']) && $blockData['permanent'] === true) {
                http_response_code(403);
                echo json_encode(['error' => 'Accès refusé']);
                exit;
            }
        }
    }
    
    // Détecter les patterns d'attaque
    $pattern = detectDDoSPattern($ip);
    
    if ($pattern['level'] === 'attack') {
        blockDDoSIP($ip, 'Pattern d\'attaque DDoS détecté (' . $pattern['count'] . ' requêtes/5min)');
        
        http_response_code(429);
        echo json_encode(['error' => 'Trop de requêtes. Votre IP a été temporairement bloquée.']);
        exit;
    } elseif ($pattern['level'] === 'suspicious') {
        // Logger mais ne pas bloquer encore (security.php est déjà chargé)
        if (function_exists('logSuspiciousActivity')) {
            logSuspiciousActivity('Activité suspecte détectée (DDoS potentiel)', [
                'ip' => $ip,
                'count' => $pattern['count']
            ]);
        }
    }
}

