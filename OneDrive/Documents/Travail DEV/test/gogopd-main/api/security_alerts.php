<?php
/**
 * Système d'Alertes de Sécurité
 * Envoie des notifications en cas d'événements de sécurité
 */

// Configuration des alertes (peut être dans .env)
$alertsConfig = [
    'email_enabled' => getenv('SECURITY_ALERTS_EMAIL') === 'true',
    'email_to' => getenv('SECURITY_ALERTS_EMAIL_TO') ?: '',
    'webhook_enabled' => getenv('SECURITY_ALERTS_WEBHOOK') === 'true',
    'webhook_url' => getenv('SECURITY_ALERTS_WEBHOOK_URL') ?: '',
    'slack_enabled' => getenv('SECURITY_ALERTS_SLACK') === 'true',
    'slack_webhook' => getenv('SECURITY_ALERTS_SLACK_WEBHOOK') ?: ''
];

/**
 * Envoyer une alerte de sécurité
 */
function sendSecurityAlert($title, $message, $data = [], $priority = 'medium') {
    global $alertsConfig;
    
    $alert = [
        'timestamp' => date('Y-m-d H:i:s'),
        'title' => $title,
        'message' => $message,
        'data' => $data,
        'priority' => $priority,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    // Logger l'alerte
    $logFile = __DIR__ . '/../logs/security_alerts.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    file_put_contents($logFile, json_encode($alert) . "\n", FILE_APPEND);
    
    // Envoyer par email si configuré
    if ($alertsConfig['email_enabled'] && !empty($alertsConfig['email_to'])) {
        sendEmailAlert($alert);
    }
    
    // Envoyer par webhook si configuré
    if ($alertsConfig['webhook_enabled'] && !empty($alertsConfig['webhook_url'])) {
        sendWebhookAlert($alert);
    }
    
    // Envoyer par Slack si configuré
    if ($alertsConfig['slack_enabled'] && !empty($alertsConfig['slack_webhook'])) {
        sendSlackAlert($alert);
    }
}

/**
 * Envoyer une alerte par email
 */
function sendEmailAlert($alert) {
    global $alertsConfig;
    
    $subject = "[ALERTE SÉCURITÉ] " . $alert['title'];
    $body = "Alerte de sécurité détectée\n\n";
    $body .= "Titre: " . $alert['title'] . "\n";
    $body .= "Message: " . $alert['message'] . "\n";
    $body .= "Date: " . $alert['timestamp'] . "\n";
    $body .= "Priorité: " . $alert['priority'] . "\n";
    $body .= "IP: " . $alert['ip'] . "\n\n";
    
    if (!empty($alert['data'])) {
        $body .= "Détails:\n";
        $body .= json_encode($alert['data'], JSON_PRETTY_PRINT) . "\n";
    }
    
    $headers = "From: security@" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    @mail($alertsConfig['email_to'], $subject, $body, $headers);
}

/**
 * Envoyer une alerte par webhook
 */
function sendWebhookAlert($alert) {
    global $alertsConfig;
    
    $ch = curl_init($alertsConfig['webhook_url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($alert));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    @curl_exec($ch);
    curl_close($ch);
}

/**
 * Envoyer une alerte par Slack
 */
function sendSlackAlert($alert) {
    global $alertsConfig;
    
    $color = 'warning';
    if ($alert['priority'] === 'high' || $alert['priority'] === 'critical') {
        $color = 'danger';
    } elseif ($alert['priority'] === 'low') {
        $color = 'good';
    }
    
    $slackMessage = [
        'attachments' => [
            [
                'color' => $color,
                'title' => $alert['title'],
                'text' => $alert['message'],
                'fields' => [
                    [
                        'title' => 'Date',
                        'value' => $alert['timestamp'],
                        'short' => true
                    ],
                    [
                        'title' => 'IP',
                        'value' => $alert['ip'],
                        'short' => true
                    ],
                    [
                        'title' => 'Priorité',
                        'value' => $alert['priority'],
                        'short' => true
                    ]
                ],
                'footer' => 'GoGoPD Security System',
                'ts' => time()
            ]
        ]
    ];
    
    if (!empty($alert['data'])) {
        $slackMessage['attachments'][0]['fields'][] = [
            'title' => 'Détails',
            'value' => '```' . json_encode($alert['data'], JSON_PRETTY_PRINT) . '```',
            'short' => false
        ];
    }
    
    $ch = curl_init($alertsConfig['slack_webhook']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($slackMessage));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    @curl_exec($ch);
    curl_close($ch);
}

/**
 * Notification de backup
 */
function sendBackupNotification($message, $data = [], $isError = false) {
    $title = $isError ? '❌ ERREUR Backup' : '✅ Backup Réussi';
    sendSecurityAlert($title, $message, $data, $isError ? 'high' : 'low');
}


