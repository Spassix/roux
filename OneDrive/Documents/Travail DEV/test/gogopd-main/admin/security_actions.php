<?php
/**
 * Actions de sécurité (bloquer/débloquer IPs)
 */

require_once __DIR__ . '/config.php';
checkAuth();

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$ip = $data['ip'] ?? '';

if (empty($action) || empty($ip)) {
    echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
    exit;
}

$blockedIPsFile = __DIR__ . '/../logs/blocked_ips.json';
$blockedIPs = [];
if (file_exists($blockedIPsFile)) {
    $blockedIPs = json_decode(file_get_contents($blockedIPsFile), true) ?? [];
}

if ($action === 'block') {
    $blockedIPs[$ip] = [
        'blocked_at' => date('Y-m-d H:i:s'),
        'blocked_by' => $_SESSION['admin_username'] ?? 'admin'
    ];
    
    // Logger l'action
    require_once __DIR__ . '/../api/security.php';
    logSuspiciousActivity('IP bloquée manuellement', [
        'ip' => $ip,
        'admin' => $_SESSION['admin_username'] ?? 'admin'
    ]);
    
} elseif ($action === 'unblock') {
    unset($blockedIPs[$ip]);
    
    // Logger l'action
    require_once __DIR__ . '/../api/security.php';
    logSuspiciousActivity('IP débloquée manuellement', [
        'ip' => $ip,
        'admin' => $_SESSION['admin_username'] ?? 'admin'
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Action invalide']);
    exit;
}

// Sauvegarder
$logDir = dirname($blockedIPsFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

file_put_contents($blockedIPsFile, json_encode($blockedIPs, JSON_PRETTY_PRINT), LOCK_EX);

echo json_encode(['success' => true]);


