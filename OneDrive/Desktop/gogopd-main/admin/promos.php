<?php
require_once __DIR__ . '/config.php';
checkAuth();

require_once __DIR__ . '/../supabase_client.php';

$promos = [];
$error = null;
$success = null;
$showModal = false;
$editingPromo = null;

// Gérer les actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            // Supprimer un code promo
            try {
                $supabase->request('DELETE', 'coupons?id=eq.' . $_POST['id'], null, true);
                header('Location: promos.php?success=deleted');
                exit;
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        } elseif ($_POST['action'] === 'save') {
            // Sauvegarder un code promo
            try {
                $promoData = [
                    'code' => strtoupper(trim($_POST['code'] ?? '')),
                    'type' => $_POST['discount_type'] ?? 'fixed',
                    'value' => floatval($_POST['discount'] ?? 0),
                    'min_amount' => floatval($_POST['min_amount'] ?? 0),
                    'enabled' => isset($_POST['enabled']),
                    'updated_at' => date('Y-m-d\TH:i:s.u\Z')
                ];
                
                // Gérer la date d'expiration si fournie
                if (!empty($_POST['expires_at'])) {
                    $promoData['expires_at'] = date('Y-m-d\TH:i:s.u\Z', strtotime($_POST['expires_at']));
                }
                
                // Gérer le nombre maximum d'utilisations
                if (!empty($_POST['max_usage'])) {
                    $promoData['max_usage'] = intval($_POST['max_usage']);
                }
                
                if (isset($_POST['id']) && !empty($_POST['id'])) {
                    // Mise à jour
                    $supabase->request('PATCH', 'coupons?id=eq.' . $_POST['id'], $promoData, true);
                    header('Location: promos.php?success=updated');
                    exit;
                } else {
                    // Création
                    $promoData['created_at'] = date('Y-m-d\TH:i:s.u\Z');
                    $promoData['usage_count'] = 0;
                    $supabase->request('POST', 'coupons', $promoData, true);
                    header('Location: promos.php?success=created');
                    exit;
                }
            } catch (Exception $e) {
                $error = 'Erreur: ' . $e->getMessage();
            }
        }
    }
}

if (isset($_GET['edit'])) {
    try {
        $result = $supabase->request('GET', 'coupons?id=eq.' . $_GET['edit'], null, true);
        if (!empty($result)) {
            $editingPromo = $result[0];
            $showModal = true;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['add'])) {
    $showModal = true;
}

// Afficher le message de succès après redirection
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'deleted') {
        $success = 'Code promo supprimé avec succès !';
    } elseif ($_GET['success'] === 'updated') {
        $success = 'Code promo modifié avec succès !';
    } else {
        $success = 'Code promo créé avec succès !';
    }
}

// Charger les codes promo
try {
    $promos = $supabase->request('GET', 'coupons?order=created_at.desc', null, true);
} catch (Exception $e) {
    $error = $e->getMessage();
    $promos = [];
}

$pageTitle = 'Codes Promo - Panel Admin';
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
        }
        .page-header {
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        @media (min-width: 640px) {
            .page-title {
                font-size: 1.875rem;
            }
        }
        @media (min-width: 1024px) {
            .page-title {
                font-size: 2.25rem;
            }
        }
        .page-subtitle {
            color: #fff;
            font-size: 0.875rem;
        }
        .add-button {
            padding: 0.75rem 1.5rem;
            background: linear-gradient(to right, #9333ea, #db2777);
            color: #fff;
            font-weight: 600;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            white-space: nowrap;
            width: 100%;
        }
        @media (min-width: 640px) {
            .add-button {
                width: auto;
            }
        }
        .add-button:hover {
            background: linear-gradient(to right, #7e22ce, #be185d);
        }
        .promos-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        @media (min-width: 640px) {
            .promos-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (min-width: 1024px) {
            .promos-grid {
                display: none;
            }
        }
        .promo-card {
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            padding: 1.5rem;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            transition: all 0.3s;
        }
        .promo-card:hover {
            background: rgba(15, 23, 42, 0.7);
            transform: translateY(-2px);
        }
        .promo-code-display {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(to right, rgba(139, 92, 246, 0.2), rgba(236, 72, 153, 0.2));
            padding: 0.75rem 1.25rem;
            border-radius: 0.75rem;
            border: 1px solid rgba(139, 92, 246, 0.3);
            text-align: center;
            margin-bottom: 1rem;
        }
        .promo-info {
            margin-bottom: 1rem;
        }
        .promo-info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .promo-info-item:last-child {
            border-bottom: none;
        }
        .promo-info-label {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.875rem;
            font-weight: 500;
        }
        .promo-info-value {
            color: #fff;
            font-weight: 600;
            text-align: right;
        }
        .promo-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        @media (min-width: 1024px) {
            .promos-table {
                display: block;
            }
            .promos-grid {
                display: none;
            }
        }
        .promos-table {
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            overflow: hidden;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
        }
        .table-header {
            background: rgba(30, 41, 59, 0.5);
        }
        .table-header th {
            padding: 1rem 1.5rem;
            text-align: left;
            font-size: 0.875rem;
            font-weight: 600;
            color: #fff;
        }
        .table-body tr {
            border-top: 1px solid rgba(30, 41, 59, 1);
            transition: background 0.3s;
        }
        .table-body tr:hover {
            background: rgba(30, 41, 59, 0.3);
        }
        .table-body td {
            padding: 1rem 1.5rem;
            color: #fff;
        }
        .promo-code {
            font-weight: 700;
            font-size: 1.125rem;
        }
        .promo-discount {
            color: rgba(34, 197, 94, 1);
            font-weight: 700;
        }
        .promo-status {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .promo-status.active {
            background: rgba(34, 197, 94, 0.2);
            color: rgba(74, 222, 128, 1);
        }
        .promo-status.inactive {
            background: rgba(107, 114, 128, 0.2);
            color: #fff;
        }
        .action-buttons {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .action-btn {
            padding: 0.5rem 0.75rem;
            background: rgba(55, 65, 81, 0.2);
            border: 1px solid rgba(75, 85, 99, 0.5);
            border-radius: 0.5rem;
            color: #fff;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            white-space: nowrap;
            min-width: auto;
        }
        .action-btn:hover {
            background: rgba(75, 85, 99, 0.3);
            border-color: rgba(75, 85, 99, 0.7);
        }
        @media (min-width: 641px) {
            .action-buttons {
                justify-content: flex-end;
            }
            .action-btn {
                flex: 0 0 auto;
            }
        }
        @media (max-width: 1023px) {
            .promos-table {
                display: none !important;
            }
            .promos-grid {
                display: grid !important;
            }
        }
        @media (min-width: 1024px) {
            .promos-table {
                display: block !important;
            }
            .promos-grid {
                display: none !important;
            }
        }
        @media (max-width: 640px) {
            .page-header {
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
            }
            .page-header > div {
                width: 100%;
            }
            .add-button {
                width: 100%;
                justify-content: center;
                padding: 1rem;
                font-size: 1rem;
                white-space: normal;
                word-wrap: break-word;
            }
            .modal-content {
                max-width: 95%;
                margin: 1rem;
                padding: 1.5rem;
            }
            .form-group {
                margin-bottom: 1rem;
            }
            .form-input,
            .form-select {
                font-size: 16px; /* Évite le zoom sur iOS */
            }
        }
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal-content {
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 10px rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            padding: 1.5rem;
            width: 100%;
            max-width: 28rem;
            max-height: 90vh;
            overflow-y: auto;
        }
        @media (max-width: 640px) {
            .modal-content {
                padding: 1rem;
                max-width: 100%;
                margin: 0.5rem;
                max-height: 95vh;
            }
            .modal-title {
                font-size: 1.25rem;
                margin-bottom: 1rem;
            }
            .form-group {
                margin-bottom: 1rem;
            }
            .modal-actions {
                flex-direction: column;
                gap: 0.5rem;
            }
            .btn-primary,
            .btn-secondary {
                width: 100%;
            }
        }
        .modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 1.5rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            display: block;
            color: #fff;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        .form-input,
        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(30, 41, 59, 1);
            border: 1px solid rgba(55, 65, 81, 0.3);
            border-radius: 0.5rem;
            color: #fff;
            font-size: 1rem;
        }
        .form-input::placeholder {
            color: #6b7280;
        }
        .form-help {
            color: #fff;
            font-size: 0.75rem;
            margin-top: 0.25rem;
            opacity: 0.7;
        }
        .form-checkbox {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
        }
        .form-checkbox input[type="checkbox"] {
            width: 1.25rem;
            height: 1.25rem;
            border-radius: 0.25rem;
            border: 1px solid rgba(75, 85, 99, 1);
            background: rgba(30, 41, 59, 1);
            cursor: pointer;
        }
        .form-checkbox input[type="checkbox"]:checked {
            background: rgba(37, 99, 235, 1);
            border-color: rgba(37, 99, 235, 1);
        }
        .form-checkbox label {
            color: #fff;
            cursor: pointer;
        }
        .modal-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        .btn-primary {
            flex: 1;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(to right, #9333ea, #db2777);
            color: #fff;
            font-weight: 700;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: linear-gradient(to right, #7e22ce, #be185d);
        }
        .btn-secondary {
            flex: 1;
            padding: 0.75rem 1.5rem;
            background: rgba(55, 65, 81, 1);
            color: #fff;
            font-weight: 700;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-secondary:hover {
            background: rgba(75, 85, 99, 1);
        }
        .empty-state {
            text-align: center;
            padding: 4rem 1rem;
            color: #fff;
        }
        .error-message,
        .success-message {
            padding: 1rem;
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
        }
        .error-message {
            background: rgba(127, 29, 29, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
        }
        .error-message p {
            color: rgba(248, 113, 113, 1);
        }
        .success-message {
            background: rgba(20, 83, 45, 0.2);
            border: 1px solid rgba(34, 197, 94, 0.5);
        }
        .success-message p {
            color: rgba(74, 222, 128, 1);
        }
        #mobile-menu-btn {
            display: none;
        }
        @media (max-width: 1024px) {
            #mobile-menu-btn {
                display: block !important;
            }
            .admin-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            .admin-sidebar.open {
                transform: translateX(0);
            }
            .admin-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem;
            }
            .promos-table {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            table {
                min-width: 600px;
            }
        }
        @media (max-width: 640px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            .add-button {
                width: 100%;
                justify-content: center;
                padding: 1rem;
                font-size: 1rem;
            }
            .modal-content {
                max-width: 95%;
                margin: 1rem;
                padding: 1.5rem;
            }
            .form-group {
                margin-bottom: 1rem;
            }
            .form-input,
            .form-select {
                font-size: 16px; /* Évite le zoom sur iOS */
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <button id="mobile-menu-btn" 
                style="position: fixed; top: 1rem; left: 1rem; z-index: 60; padding: 0.75rem; background: #000; border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; cursor: pointer;"
                onclick="toggleMobileMenu()">
            <span style="font-size: 1.5rem;">☰</span>
        </button>
        <div id="mobile-overlay" 
             style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.6); z-index: 40; backdrop-filter: blur(4px);"
             onclick="closeMobileMenu()"></div>
        <?php include __DIR__ . '/components/sidebar.php'; ?>
        <main class="admin-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title">🎟️ Codes Promo</h1>
                    <p class="page-subtitle"><?php echo count($promos); ?> code(s) promo</p>
                </div>
                <a href="?add=1" class="add-button">
                    <span>➕</span>
                    <span>Ajouter un code</span>
                </a>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <p>Erreur: <?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message">
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            <?php endif; ?>

            <!-- Vue mobile (cartes) -->
            <div class="promos-grid">
                <?php if (empty($promos)): ?>
                    <div class="empty-state" style="grid-column: 1 / -1; text-align: center; padding: 3rem 1rem;">
                        <p style="font-size: 1.125rem; margin-bottom: 1rem; color: #fff;">Aucun code promo</p>
                        <a href="?add=1" class="add-button" style="display: inline-flex; max-width: 300px; margin: 0 auto;">
                            <span>Créer mon premier code</span>
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($promos as $promo): ?>
                        <div class="promo-card neon-border">
                            <div class="promo-code-display">
                                <?php echo htmlspecialchars($promo['code'] ?? ''); ?>
                            </div>
                            <div class="promo-info">
                                <div class="promo-info-item">
                                    <span class="promo-info-label">Réduction</span>
                                    <span class="promo-info-value">
                                        <?php 
                                        $value = $promo['value'] ?? 0;
                                        $type = $promo['type'] ?? 'fixed';
                                        if ($type === 'percentage') {
                                            echo '<span class="promo-discount">-' . number_format($value, 0) . '%</span>';
                                        } else {
                                            echo '<span class="promo-discount">-' . number_format($value, 2) . '€</span>';
                                        }
                                        ?>
                                    </span>
                                </div>
                                <?php if (($promo['min_amount'] ?? 0) > 0): ?>
                                <div class="promo-info-item">
                                    <span class="promo-info-label">Montant minimum</span>
                                    <span class="promo-info-value"><?php echo number_format($promo['min_amount'], 2); ?>€</span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($promo['expires_at'])): ?>
                                <div class="promo-info-item">
                                    <span class="promo-info-label">Expire le</span>
                                    <span class="promo-info-value"><?php echo date('d/m/Y', strtotime($promo['expires_at'])); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="promo-info-item">
                                    <span class="promo-info-label">Statut</span>
                                    <span class="promo-status <?php echo ($promo['enabled'] ?? false) ? 'active' : 'inactive'; ?>">
                                        <?php echo ($promo['enabled'] ?? false) ? '✅ Actif' : '❌ Inactif'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="promo-actions">
                                <a href="?edit=<?php echo $promo['id']; ?>" class="action-btn">✏️ Modifier</a>
                                <form method="POST" style="display: inline; flex: 1;" onsubmit="return confirm('Supprimer ce code promo ?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $promo['id']; ?>">
                                    <button type="submit" class="action-btn" style="border: none; background: none; cursor: pointer; width: 100%;">🗑️ Supprimer</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Vue desktop (tableau) -->
            <div class="promos-table neon-border">
                <?php if (empty($promos)): ?>
                    <div class="empty-state">
                        <p style="font-size: 1.125rem; margin-bottom: 1rem;">Aucun code promo</p>
                        <a href="?add=1" class="add-button" style="display: inline-flex;">
                            <span>Créer mon premier code</span>
                        </a>
                    </div>
                <?php else: ?>
                    <table style="width: 100%;">
                        <thead class="table-header">
                            <tr>
                                <th>Code</th>
                                <th>Réduction</th>
                                <th>Statut</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="table-body">
                            <?php foreach ($promos as $promo): ?>
                                <tr>
                                    <td data-label="Code">
                                        <span class="promo-code"><?php echo htmlspecialchars($promo['code'] ?? ''); ?></span>
                                    </td>
                                    <td data-label="Réduction">
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-end;">
                                            <?php 
                                            $value = $promo['value'] ?? 0;
                                            $type = $promo['type'] ?? 'fixed';
                                            if ($type === 'percentage') {
                                                echo '<span class="promo-discount">-' . number_format($value, 0) . '%</span>';
                                            } else {
                                                echo '<span class="promo-discount">-' . number_format($value, 2) . '€</span>';
                                            }
                                            ?>
                                            <?php if (($promo['min_amount'] ?? 0) > 0): ?>
                                                <span style="color: rgba(255, 255, 255, 0.6); font-size: 0.75rem;">Min: <?php echo number_format($promo['min_amount'], 2); ?>€</span>
                                            <?php endif; ?>
                                            <?php if (!empty($promo['expires_at'])): ?>
                                                <span style="color: rgba(255, 255, 255, 0.5); font-size: 0.75rem;">Expire: <?php echo date('d/m/Y', strtotime($promo['expires_at'])); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Statut">
                                        <span class="promo-status <?php echo ($promo['enabled'] ?? false) ? 'active' : 'inactive'; ?>">
                                            <?php echo ($promo['enabled'] ?? false) ? '✅ Actif' : '❌ Inactif'; ?>
                                        </span>
                                    </td>
                                    <td data-label="Actions">
                                        <div class="action-buttons">
                                            <a href="?edit=<?php echo $promo['id']; ?>" class="action-btn">✏️ Modifier</a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Supprimer ce code promo ?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $promo['id']; ?>">
                                                <button type="submit" class="action-btn">🗑️ Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Modal -->
    <?php if ($showModal || isset($_GET['add']) || isset($_GET['edit'])): ?>
    <div class="modal-overlay" id="promo-modal" onclick="if(event.target === this) window.location.href='promos.php';">
        <div class="modal-content" onclick="event.stopPropagation();">
            <h2 class="modal-title"><?php echo $editingPromo ? 'Modifier le code' : 'Nouveau code promo'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="save">
                <?php if ($editingPromo): ?>
                    <input type="hidden" name="id" value="<?php echo $editingPromo['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label">Code</label>
                    <input type="text" 
                           name="code" 
                           value="<?php echo htmlspecialchars($editingPromo['code'] ?? ''); ?>"
                           placeholder="BIENVENUE10"
                           required
                           class="form-input"
                           style="text-transform: uppercase;"
                           oninput="this.value = this.value.toUpperCase();">
                </div>

                <div class="form-group">
                    <label class="form-label">Type de réduction</label>
                    <select name="discount_type" id="discount-type" class="form-select" onchange="updateDiscountLabel()">
                        <option value="fixed" <?php echo ($editingPromo['type'] ?? 'fixed') === 'fixed' ? 'selected' : ''; ?>>Montant fixe (€)</option>
                        <option value="percentage" <?php echo ($editingPromo['type'] ?? '') === 'percentage' ? 'selected' : ''; ?>>Pourcentage (%)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" id="discount-label">Réduction (€)</label>
                    <input type="number" 
                           name="discount" 
                           id="discount-input"
                           min="0" 
                           step="0.01" 
                           value="<?php echo htmlspecialchars($editingPromo['value'] ?? '5.00'); ?>"
                           placeholder="5.00"
                           required
                           class="form-input">
                </div>

                <div class="form-group">
                    <label class="form-label">Date d'expiration (optionnel)</label>
                    <input type="datetime-local" 
                           name="expires_at" 
                           value="<?php echo !empty($editingPromo['expires_at']) ? date('Y-m-d\TH:i', strtotime($editingPromo['expires_at'])) : ''; ?>"
                           class="form-input">
                </div>

                <div class="form-group">
                    <label class="form-label">Nombre maximum d'utilisations (optionnel)</label>
                    <input type="number" 
                           name="max_usage" 
                           min="1"
                           value="<?php echo htmlspecialchars($editingPromo['max_usage'] ?? ''); ?>"
                           placeholder="Illimité"
                           class="form-input">
                    <p class="form-help">Laisser vide pour un usage illimité</p>
                </div>

                <div class="form-group">
                    <label class="form-label">Montant minimum (€)</label>
                    <input type="number" 
                           name="min_amount" 
                           min="0" 
                           step="0.01" 
                           value="<?php echo htmlspecialchars($editingPromo['min_amount'] ?? '0'); ?>"
                           placeholder="0 (pas de minimum)"
                           class="form-input">
                    <p class="form-help">Le panier doit atteindre ce montant pour utiliser le code</p>
                </div>

                <div class="form-group">
                    <div class="form-checkbox">
                        <input type="checkbox" 
                               name="enabled" 
                               id="enabled"
                               <?php echo ($editingPromo['enabled'] ?? true) ? 'checked' : ''; ?>>
                        <label for="enabled">Code actif</label>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-primary">Enregistrer</button>
                    <button type="button" 
                            class="btn-secondary"
                            onclick="window.location.href='promos.php';">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function updateDiscountLabel() {
            const type = document.getElementById('discount-type').value;
            const label = document.getElementById('discount-label');
            const input = document.getElementById('discount-input');
            if (type === 'percentage') {
                label.textContent = 'Réduction (%)';
                input.step = '1';
                input.min = '0';
                input.max = '100';
            } else {
                label.textContent = 'Réduction (€)';
                input.step = '0.01';
                input.min = '0';
                input.max = '';
            }
        }
        
        // Initialiser le label au chargement
        updateDiscountLabel();
        
        // Gestion du menu mobile
        function toggleMobileMenu() {
            const sidebar = document.querySelector('.admin-sidebar');
            const overlay = document.getElementById('mobile-overlay');
            if (sidebar) {
                sidebar.classList.toggle('open');
                if (overlay) {
                    overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
                }
            }
        }
        
        function closeMobileMenu() {
            const sidebar = document.querySelector('.admin-sidebar');
            const overlay = document.getElementById('mobile-overlay');
            if (sidebar) {
                sidebar.classList.remove('open');
            }
            if (overlay) {
                overlay.style.display = 'none';
            }
        }
        
        // Afficher le bouton sur mobile
        function checkMobileMenu() {
            const menuBtn = document.getElementById('mobile-menu-btn');
            if (window.innerWidth <= 1024) {
                if (menuBtn) menuBtn.style.display = 'block';
            } else {
                if (menuBtn) menuBtn.style.display = 'none';
                closeMobileMenu();
            }
        }
        
        // Vérifier au chargement
        checkMobileMenu();
        
        // Vérifier au redimensionnement
        window.addEventListener('resize', checkMobileMenu);
        
        // Fermer la sidebar quand on clique sur un lien
        const sidebar = document.querySelector('.admin-sidebar');
        if (sidebar) {
            document.querySelectorAll('.admin-sidebar a').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 1024) {
                        closeMobileMenu();
                    }
                });
            });
        }
    </script>
</body>
</html>
