<?php
/**
 * Gestionnaire de Backups
 * Permet de visualiser, créer et restaurer les backups
 */

require_once __DIR__ . '/config.php';
checkAuth();

$backupDir = __DIR__ . '/../backups';
$backups = [];

if (is_dir($backupDir)) {
    $files = glob($backupDir . '/*.tar.gz');
    foreach ($files as $file) {
        $backups[] = [
            'name' => basename($file),
            'path' => $file,
            'size' => filesize($file),
            'date' => date('Y-m-d H:i:s', filemtime($file)),
            'age' => time() - filemtime($file)
        ];
    }
    
    // Trier par date (plus récent en premier)
    usort($backups, function($a, $b) {
        return $b['age'] - $a['age'];
    });
}

$pageTitle = 'Gestionnaire de Backups';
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        .btn-info { background: #3b82f6; color: #fff; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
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
    <h1 class="mb-4">💾 Gestionnaire de Backups</h1>
    
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Backups Disponibles</h5>
                    <button class="btn btn-primary" onclick="createBackup()">Créer un Backup</button>
                </div>
                <div class="card-body">
                    <?php if (empty($backups)): ?>
                        <p class="text-muted">Aucun backup disponible</p>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Date</th>
                                    <th>Taille</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($backups as $backup): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($backup['name']); ?></code></td>
                                        <td><?php echo htmlspecialchars($backup['date']); ?></td>
                                        <td><?php echo number_format($backup['size'] / 1024 / 1024, 2); ?> MB</td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="downloadBackup('<?php echo htmlspecialchars($backup['name']); ?>')">Télécharger</button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteBackup('<?php echo htmlspecialchars($backup['name']); ?>')">Supprimer</button>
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
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">📋 Informations</h5>
                </div>
                <div class="card-body">
                    <p><strong>Backup automatique :</strong> Configuré pour s'exécuter quotidiennement à 2h du matin</p>
                    <p><strong>Rétention :</strong> 30 jours (les backups plus anciens sont automatiquement supprimés)</p>
                    <p><strong>Emplacement :</strong> <code><?php echo htmlspecialchars($backupDir); ?></code></p>
                    <p class="text-muted"><small>Pour configurer le cron job : <code>0 2 * * * php <?php echo __DIR__; ?>/../scripts/backup_daily.php</code></small></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function createBackup() {
    if (!confirm('Créer un nouveau backup maintenant ?')) return;
    
    fetch('backup_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'create' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Backup créé avec succès !');
            location.reload();
        } else {
            alert('Erreur: ' + data.error);
        }
    });
}

function downloadBackup(name) {
    window.location.href = 'backup_actions.php?action=download&name=' + encodeURIComponent(name);
}

function deleteBackup(name) {
    if (!confirm('Supprimer ce backup ? Cette action est irréversible.')) return;
    
    fetch('backup_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ action: 'delete', name: name })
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
</script>
        </main>
    </div>
</body>
</html>

