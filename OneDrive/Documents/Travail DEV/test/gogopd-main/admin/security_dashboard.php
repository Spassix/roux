<?php
/**
 * Dashboard de Sécurité en Temps Réel
 * Affiche les statistiques de sécurité, tentatives d'attaque, IPs bloquées, etc.
 */

require_once __DIR__ . '/config.php';
checkAuth();

// Définir les fonctions JSON si nécessaire
if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

// Récupérer les logs de sécurité
$logFile = __DIR__ . '/../logs/security.log';
$logs = [];
if (file_exists($logFile)) {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $logs = array_slice(array_reverse($lines), 0, 100); // 100 dernières entrées
}

// Analyser les logs
$stats = [
    'total_attempts' => 0,
    'blocked_ips' => [],
    'rate_limit_exceeded' => 0,
    'csrf_failed' => 0,
    'auth_failed' => 0,
    'last_24h' => 0,
    'last_hour' => 0
];

$oneHourAgo = time() - 3600;
$oneDayAgo = time() - 86400;

foreach ($logs as $line) {
    $log = json_decode($line, true);
    if (!$log) continue;
    
    $timestamp = strtotime($log['timestamp'] ?? '');
    if (!$timestamp) continue;
    
    $stats['total_attempts']++;
    
    if ($timestamp > $oneDayAgo) {
        $stats['last_24h']++;
    }
    if ($timestamp > $oneHourAgo) {
        $stats['last_hour']++;
    }
    
    $message = strtolower($log['message'] ?? '');
    $ip = $log['ip'] ?? 'unknown';
    
    if (strpos($message, 'rate limit') !== false) {
        $stats['rate_limit_exceeded']++;
    }
    if (strpos($message, 'csrf') !== false) {
        $stats['csrf_failed']++;
    }
    if (strpos($message, 'authentification') !== false || strpos($message, 'login') !== false) {
        $stats['auth_failed']++;
    }
    
    if (!isset($stats['blocked_ips'][$ip])) {
        $stats['blocked_ips'][$ip] = 0;
    }
    $stats['blocked_ips'][$ip]++;
}

// Trier les IPs par nombre de tentatives
arsort($stats['blocked_ips']);
$topBlockedIPs = array_slice($stats['blocked_ips'], 0, 10, true);

// Récupérer les IPs bloquées actuellement
$blockedIPsFile = __DIR__ . '/../logs/blocked_ips.json';
$blockedIPs = [];
if (file_exists($blockedIPsFile)) {
    $blockedIPs = json_decode(file_get_contents($blockedIPsFile), true) ?? [];
}

$pageTitle = 'Dashboard de Sécurité';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="../shop/assets/css/style.css">
    <style>
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
            background: #000;
        }
        .admin-sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 18rem;
            background: #000;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 50;
            overflow-y: auto;
        }
        .admin-content {
            margin-left: 18rem;
            flex: 1;
            min-height: 100vh;
            padding: 2rem;
            color: #fff;
        }
        .card {
            background: rgba(26, 29, 41, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .card-body {
            padding: 1.5rem;
        }
        .table {
            width: 100%;
            color: #fff;
        }
        .table th, .table td {
            padding: 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.25rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: #667eea; color: #fff; }
        .btn-danger { background: #ef4444; color: #fff; }
        .btn-success { background: #10b981; color: #fff; }
        .btn-info { background: #3b82f6; color: #fff; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
        }
        .bg-danger { background: #ef4444; }
        .bg-warning { background: #f59e0b; }
        .bg-info { background: #3b82f6; }
        .bg-dark { background: #1f2937; }
        @media (max-width: 1024px) {
            .admin-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <?php include __DIR__ . '/components/header.php'; ?>
        <main class="admin-content">
            <div class="container-fluid">
    <h1 class="mb-4">🔒 Dashboard de Sécurité</h1>
    
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h5 class="card-title">Tentatives d'Attaque</h5>
                    <h2 class="mb-0"><?php echo number_format($stats['total_attempts']); ?></h2>
                    <small>Total depuis le début</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Dernières 24h</h5>
                    <h2 class="mb-0"><?php echo number_format($stats['last_24h']); ?></h2>
                    <small>Tentatives récentes</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Dernière Heure</h5>
                    <h2 class="mb-0"><?php echo number_format($stats['last_hour']); ?></h2>
                    <small>Activité actuelle</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-dark text-white">
                <div class="card-body">
                    <h5 class="card-title">IPs Bloquées</h5>
                    <h2 class="mb-0"><?php echo count($blockedIPs); ?></h2>
                    <small>Actuellement bloquées</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">Rate Limiting</h5>
                </div>
                <div class="card-body">
                    <h3><?php echo number_format($stats['rate_limit_exceeded']); ?></h3>
                    <p class="text-muted">Limites dépassées</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-warning text-white">
                    <h5 class="mb-0">CSRF Échouées</h5>
                </div>
                <div class="card-body">
                    <h3><?php echo number_format($stats['csrf_failed']); ?></h3>
                    <p class="text-muted">Tokens invalides</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Authentification</h5>
                </div>
                <div class="card-body">
                    <h3><?php echo number_format($stats['auth_failed']); ?></h3>
                    <p class="text-muted">Tentatives échouées</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">🔴 Top 10 IPs Suspectes</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>IP</th>
                                <th>Tentatives</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topBlockedIPs as $ip => $count): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($ip); ?></code></td>
                                <td><span class="badge bg-danger"><?php echo $count; ?></span></td>
                                <td>
                                    <?php if (in_array($ip, $blockedIPs)): ?>
                                        <span class="badge bg-dark">Bloquée</span>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-danger" onclick="blockIP('<?php echo htmlspecialchars($ip); ?>')">Bloquer</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">📋 Logs Récents</h5>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <?php foreach (array_slice($logs, 0, 20) as $line): ?>
                        <?php $log = json_decode($line, true); ?>
                        <?php if ($log): ?>
                            <div class="mb-2 p-2 border rounded">
                                <small class="text-muted"><?php echo htmlspecialchars($log['timestamp'] ?? ''); ?></small>
                                <div><strong><?php echo htmlspecialchars($log['message'] ?? ''); ?></strong></div>
                                <small>IP: <code><?php echo htmlspecialchars($log['ip'] ?? 'unknown'); ?></code></small>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">🚫 IPs Actuellement Bloquées</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($blockedIPs)): ?>
                        <p class="text-muted">Aucune IP bloquée actuellement</p>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>IP</th>
                                    <th>Date de blocage</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($blockedIPs as $ip => $data): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($ip); ?></code></td>
                                        <td><?php echo htmlspecialchars($data['blocked_at'] ?? 'Unknown'); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="unblockIP('<?php echo htmlspecialchars($ip); ?>')">Débloquer</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function blockIP(ip) {
    if (!confirm('Voulez-vous vraiment bloquer cette IP ?')) return;
    
    fetch('security_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'block', ip: ip })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Erreur: ' + data.error);
        }
    });
}

function unblockIP(ip) {
    if (!confirm('Voulez-vous vraiment débloquer cette IP ?')) return;
    
    fetch('security_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'unblock', ip: ip })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Erreur: ' + data.error);
        }
    });
}

// Rafraîchir automatiquement toutes les 30 secondes
setInterval(() => {
    location.reload();
}, 30000);
</script>
        </main>
    </div>
</body>
</html>

