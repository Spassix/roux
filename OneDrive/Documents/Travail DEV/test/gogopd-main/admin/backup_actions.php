<?php
/**
 * Actions sur les backups (créer, télécharger, supprimer)
 */

require_once __DIR__ . '/config.php';
checkAuth();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'create') {
    // Créer un backup manuel
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Exécuter le script de backup
    $scriptPath = __DIR__ . '/../scripts/backup_daily.php';
    $output = [];
    $returnCode = 0;
    
    exec("php " . escapeshellarg($scriptPath) . " 2>&1", $output, $returnCode);
    
    if ($returnCode === 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Backup créé avec succès']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Erreur lors de la création du backup: ' . implode("\n", $output)]);
    }
    exit;
    
} elseif ($action === 'download') {
    $name = $_GET['name'] ?? '';
    $backupDir = __DIR__ . '/../backups';
    $file = $backupDir . '/' . basename($name);
    
    if (file_exists($file) && strpos(realpath($file), realpath($backupDir)) === 0) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    } else {
        http_response_code(404);
        echo 'Backup non trouvé';
        exit;
    }
    
} elseif ($action === 'delete') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = $data['name'] ?? '';
    
    $backupDir = __DIR__ . '/../backups';
    $file = $backupDir . '/' . basename($name);
    
    if (file_exists($file) && strpos(realpath($file), realpath($backupDir)) === 0) {
        unlink($file);
        
        // Supprimer aussi le manifeste si existe
        $manifest = $backupDir . '/manifest_' . str_replace(['.tar.gz', '.zip'], '', basename($name)) . '.json';
        if (file_exists($manifest)) {
            unlink($manifest);
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Backup non trouvé']);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Action invalide']);


