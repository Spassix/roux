<?php


require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config.php';


initSecurity([
    'rate_limit' => true,
    'cors' => true,
    'auth' => false,
    'csrf' => false,
    'ddos_protection' => true
]);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['type'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Type requis']);
        exit;
    }
    
    $type = $data['type'] ?? 'unknown';

    $timestampMs = $data['timestamp'] ?? round(microtime(true) * 1000);
    if (!is_numeric($timestampMs)) {
        $timestampMs = round(microtime(true) * 1000);
    }

    $timestampSeconds = (int) floor(((float) $timestampMs) / 1000);
    $url = $data['url'] ?? $_SERVER['HTTP_REFERER'] ?? 'unknown';
    $userAgent = $data['userAgent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    if (function_exists('normalizeIP')) {
        $ip = normalizeIP($ip);
    }
    

    $allowedTypes = ['copy_attempt', 'inspection_attempt', 'devtools_detected', 'scraper_detected'];
    if (!in_array($type, $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['error' => 'Type invalide']);
        exit;
    }
    
    $logFile = __DIR__ . '/../logs/copy_protection.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s', $timestampSeconds),
        'type' => $type,
        'ip' => $ip,
        'url' => $url,
        'user_agent' => $userAgent,
        'raw_data' => $data
    ];
    

    file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    
 
    if (function_exists('logSuspiciousActivity')) {
        logSuspiciousActivity('Tentative de copie/inspection détectée', [
            'type' => $type,
            'ip' => $ip,
            'url' => $url
        ]);
    }
    
    $attemptsFile = __DIR__ . '/../logs/copy_attempts_' . md5($ip) . '.json';
    $attempts = [];
    
    if (file_exists($attemptsFile)) {
        $attempts = json_decode(file_get_contents($attemptsFile), true) ?? [];
    }
    

    $attempts = array_filter($attempts, function($attempt) {
        return (time() - $attempt) < 3600;
    });
    
    $attempts[] = time();
    file_put_contents($attemptsFile, json_encode($attempts), LOCK_EX);
    

    if (count($attempts) >= 10) {

        $blockedIPsFile = __DIR__ . '/../logs/blocked_ips.json';
        $blockedIPs = [];
        
        if (file_exists($blockedIPsFile)) {
            $blockedIPs = json_decode(file_get_contents($blockedIPsFile), true) ?? [];
        }
        
        $blockedIPs[$ip] = [
            'blocked_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', time() + 3600), // 1 heure
            'permanent' => false,
            'reason' => 'Trop de tentatives de copie/inspection'
        ];
        
        file_put_contents($blockedIPsFile, json_encode($blockedIPs, JSON_PRETTY_PRINT), LOCK_EX);
        

        if (function_exists('sendSecurityAlert')) {
            @require_once __DIR__ . '/security_alerts.php';
            if (function_exists('sendSecurityAlert')) {
                sendSecurityAlert('IP bloquée pour tentatives de copie', [
                    'ip' => $ip,
                    'attempts' => count($attempts),
                    'type' => $type
                ], 'high');
            }
        }
    }
    
    http_response_code(200);
    echo json_encode(['success' => true, 'logged' => true]);
    
} catch (Exception $e) {
    error_log("Security log error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}


