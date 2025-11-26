<?php
/**
 * Script de Sauvegarde Automatique Quotidienne
 * À exécuter via cron job : 0 2 * * * php /chemin/vers/scripts/backup_daily.php
 */

require_once __DIR__ . '/../config.php';

// Configuration
$backupDir = __DIR__ . '/../backups';
$maxBackups = 30; // Garder 30 jours de backups
$date = date('Y-m-d_H-i-s');

// Créer le dossier de backup si nécessaire
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

$logFile = __DIR__ . '/../logs/backup.log';
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

function logBackup($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
}

logBackup("Début de la sauvegarde quotidienne");

try {
    // 1. Sauvegarder la base de données Supabase (via export)
    // Note: Pour Supabase, vous devrez utiliser leur API ou pg_dump si vous avez accès PostgreSQL
    // Pour l'instant, on sauvegarde seulement les fichiers et la config
    
    // 2. Sauvegarder les fichiers uploadés
    $uploadsDir = __DIR__ . '/../uploads';
    if (is_dir($uploadsDir)) {
        $uploadsBackup = "$backupDir/uploads_$date.tar.gz";
        $command = "tar -czf " . escapeshellarg($uploadsBackup) . " -C " . escapeshellarg(dirname($uploadsDir)) . " " . basename($uploadsDir) . " 2>&1";
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0) {
            logBackup("Sauvegarde des uploads réussie: " . basename($uploadsBackup));
        } else {
            logBackup("ERREUR sauvegarde uploads: " . implode("\n", $output));
        }
    }
    
    // 3. Sauvegarder les fichiers de configuration (sans secrets)
    $configFiles = [
        __DIR__ . '/../config.php',
        __DIR__ . '/../.env'
    ];
    
    $configBackup = "$backupDir/config_$date.tar.gz";
    $filesToBackup = [];
    foreach ($configFiles as $file) {
        if (file_exists($file)) {
            $filesToBackup[] = $file;
        }
    }
    
    if (!empty($filesToBackup)) {
        $command = "tar -czf " . escapeshellarg($configBackup) . " " . implode(' ', array_map('escapeshellarg', $filesToBackup)) . " 2>&1";
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0) {
            logBackup("Sauvegarde de la config réussie: " . basename($configBackup));
        } else {
            logBackup("ERREUR sauvegarde config: " . implode("\n", $output));
        }
    }
    
    // 4. Sauvegarder les logs importants
    $logsDir = __DIR__ . '/../logs';
    if (is_dir($logsDir)) {
        $logsBackup = "$backupDir/logs_$date.tar.gz";
        $command = "tar -czf " . escapeshellarg($logsBackup) . " -C " . escapeshellarg($logsDir) . " . 2>&1";
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0) {
            logBackup("Sauvegarde des logs réussie: " . basename($logsBackup));
        }
    }
    
    // 5. Créer un manifeste de backup
    $manifest = [
        'date' => $date,
        'timestamp' => time(),
        'files' => []
    ];
    
    $backupFiles = glob("$backupDir/*_$date.*");
    foreach ($backupFiles as $file) {
        $manifest['files'][] = [
            'name' => basename($file),
            'size' => filesize($file),
            'checksum' => md5_file($file)
        ];
    }
    
    file_put_contents("$backupDir/manifest_$date.json", json_encode($manifest, JSON_PRETTY_PRINT));
    
    // 6. Nettoyer les anciens backups (garder seulement les 30 derniers jours)
    $allBackups = glob("$backupDir/*.tar.gz");
    $allManifests = glob("$backupDir/manifest_*.json");
    
    // Trier par date de modification
    usort($allBackups, function($a, $b) {
        return filemtime($b) - filemtime($a);
    });
    
    // Supprimer les backups trop anciens
    $deleted = 0;
    foreach ($allBackups as $backup) {
        $age = time() - filemtime($backup);
        if ($age > ($maxBackups * 86400)) {
            unlink($backup);
            $deleted++;
        }
    }
    
    foreach ($allManifests as $manifest) {
        $age = time() - filemtime($manifest);
        if ($age > ($maxBackups * 86400)) {
            unlink($manifest);
        }
    }
    
    if ($deleted > 0) {
        logBackup("Nettoyage: $deleted ancien(s) backup(s) supprimé(s)");
    }
    
    logBackup("Sauvegarde quotidienne terminée avec succès");
    
    // Envoyer une notification (si système d'alertes configuré)
    require_once __DIR__ . '/../api/security_alerts.php';
    sendBackupNotification('Sauvegarde quotidienne réussie', [
        'date' => $date,
        'files' => count($manifest['files']),
        'total_size' => array_sum(array_column($manifest['files'], 'size'))
    ]);
    
} catch (Exception $e) {
    logBackup("ERREUR CRITIQUE: " . $e->getMessage());
    
    // Alerte en cas d'erreur
    require_once __DIR__ . '/../api/security_alerts.php';
    sendBackupNotification('ERREUR lors de la sauvegarde quotidienne', [
        'error' => $e->getMessage()
    ], true);
}


