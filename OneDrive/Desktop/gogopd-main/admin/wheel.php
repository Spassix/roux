<?php
require_once __DIR__ . '/config.php';
checkAuth();

require_once __DIR__ . '/../supabase_client.php';

$error = null;
$success = null;
$showModal = false;
$editingPrize = null;
$activeTab = $_GET['tab'] ?? 'prizes'; // 'prizes', 'config', 'logs'

// Charger la configuration
$wheelConfig = [
    'min_cart_amount' => 300.00,
    'enabled' => true
];

try {
    $configResult = $supabase->request('GET', 'wheel_config?order=created_at.desc&limit=1', null, true);
    if (!empty($configResult)) {
        $wheelConfig = array_merge($wheelConfig, $configResult[0]);
    }
} catch (Exception $e) {
    error_log("Erreur chargement config roue: " . $e->getMessage());
}

// Gérer les actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'save_config') {
            try {
                $configData = [
                    'min_cart_amount' => floatval($_POST['min_cart_amount'] ?? 300),
                    'enabled' => isset($_POST['enabled']),
                    'updated_at' => date('c')
                ];
                
                $existing = $supabase->request('GET', 'wheel_config?order=created_at.desc&limit=1', null, true);
                if (!empty($existing)) {
                    $supabase->request('PATCH', 'wheel_config?id=eq.' . $existing[0]['id'], $configData, true);
                } else {
                    $supabase->request('POST', 'wheel_config', $configData, true);
                }
                
                header('Location: wheel.php?tab=config&success=config_saved');
                exit;
            } catch (Exception $e) {
                $error = 'Erreur: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'delete_prize' && isset($_POST['id'])) {
            try {
                $supabase->request('DELETE', 'wheel_prizes?id=eq.' . $_POST['id'], null, true);
                header('Location: wheel.php?tab=prizes&success=deleted');
                exit;
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        } elseif ($_POST['action'] === 'delete_all_prizes') {
            try {
                // Supprimer tous les gains
                $allPrizes = $supabase->request('GET', 'wheel_prizes', null, true);
                if (!empty($allPrizes) && is_array($allPrizes)) {
                    foreach ($allPrizes as $prize) {
                        $supabase->request('DELETE', 'wheel_prizes?id=eq.' . $prize['id'], null, true);
                    }
                }
                header('Location: wheel.php?tab=prizes&success=all_prizes_deleted');
                exit;
            } catch (Exception $e) {
                $error = 'Erreur lors de la suppression: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'save_prize') {
            try {
                $prizeData = [
                    'name' => trim($_POST['name'] ?? ''),
                    'description' => trim($_POST['description'] ?? ''),
                    'discount_type' => $_POST['discount_type'] ?? 'percentage',
                    'discount_value' => floatval($_POST['discount_value'] ?? 0),
                    'color' => $_POST['color'] ?? '#FFD700',
                    'probability' => intval($_POST['probability'] ?? 10),
                    'enabled' => isset($_POST['enabled']),
                    'sort_order' => intval($_POST['sort_order'] ?? 0),
                    'updated_at' => date('c')
                ];
                
                if (isset($_POST['id']) && !empty($_POST['id'])) {
                    $supabase->request('PATCH', 'wheel_prizes?id=eq.' . $_POST['id'], $prizeData, true);
                    header('Location: wheel.php?tab=prizes&success=updated');
                    exit;
                } else {
                    $prizeData['created_at'] = date('c');
                    $supabase->request('POST', 'wheel_prizes', $prizeData, true);
                    header('Location: wheel.php?tab=prizes&success=created');
                    exit;
                }
            } catch (Exception $e) {
                $error = 'Erreur: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'reset_wheel') {
            // Réinitialiser la roue : supprimer tous les codes et utilisations
            try {
                $resetSuccess = false;
                $deletedCount = 0;
                
                // Méthode 1: Utiliser la fonction SQL si elle existe
                try {
                    $result = $supabase->request('POST', 'rpc/reset_wheel_of_fortune', [], true);
                    if (!empty($result) && isset($result['success']) && $result['success']) {
                        $resetSuccess = true;
                        $deletedCount = ($result['deleted_codes'] ?? 0) + ($result['deleted_usage'] ?? 0) + ($result['deleted_daily'] ?? 0);
                    }
                } catch (Exception $e) {
                    // Si la fonction n'existe pas, utiliser la méthode manuelle
                    error_log('Fonction RPC non disponible, utilisation de la méthode manuelle: ' . $e->getMessage());
                }
                
                // Méthode 2: Supprimer manuellement si la fonction RPC n'a pas fonctionné
                if (!$resetSuccess) {
                    // Supprimer les utilisations de codes de la roue dans coupon_usage
                    // On essaie d'abord de supprimer tous les codes qui commencent par 'WHEEL-'
                    try {
                        $allCouponUsage = $supabase->request('GET', 'coupon_usage', null, true);
                        if (!empty($allCouponUsage) && is_array($allCouponUsage)) {
                            foreach ($allCouponUsage as $usage) {
                                if (stripos($usage['coupon_code'] ?? '', 'WHEEL-') === 0) {
                                    try {
                                        $supabase->request('DELETE', "coupon_usage?id=eq." . $usage['id'], null, true);
                                        $deletedCount++;
                                    } catch (Exception $e) {
                                        // Ignorer les erreurs individuelles
                                    }
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log('Erreur lors de la suppression des utilisations: ' . $e->getMessage());
                    }
                    
                    // Récupérer tous les codes de la roue et les supprimer
                    try {
                        $wheelCodes = $supabase->request('GET', 'wheel_codes', null, true);
                        if (!empty($wheelCodes) && is_array($wheelCodes)) {
                            foreach ($wheelCodes as $wheelCode) {
                                try {
                                    $supabase->request('DELETE', "wheel_codes?id=eq." . $wheelCode['id'], null, true);
                                    $deletedCount++;
                                } catch (Exception $e) {
                                    // Ignorer les erreurs individuelles
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log('Erreur lors de la suppression des codes: ' . $e->getMessage());
                    }
                    
                    // Supprimer toutes les utilisations quotidiennes
                    try {
                        $dailyUsages = $supabase->request('GET', 'wheel_daily_usage', null, true);
                        if (!empty($dailyUsages) && is_array($dailyUsages)) {
                            foreach ($dailyUsages as $usage) {
                                try {
                                    $supabase->request('DELETE', "wheel_daily_usage?id=eq." . $usage['id'], null, true);
                                    $deletedCount++;
                                } catch (Exception $e) {
                                    // Ignorer les erreurs individuelles
                                }
                            }
                        }
                    } catch (Exception $e) {
                        error_log('Erreur lors de la suppression des utilisations quotidiennes: ' . $e->getMessage());
                    }
                    
                    $resetSuccess = true;
                }
                
                if ($resetSuccess) {
                    $_SESSION['success_message'] = "La roue de la chance a été réinitialisée avec succès ! ($deletedCount enregistrements supprimés)";
                    header('Location: wheel.php?tab=config&success=wheel_reset');
                    exit;
                } else {
                    throw new Exception('Impossible de réinitialiser la roue');
                }
            } catch (Exception $e) {
                $error = 'Erreur lors de la réinitialisation: ' . $e->getMessage();
                error_log('Erreur réinitialisation roue: ' . $e->getMessage());
            }
        }
    }
}

if (isset($_GET['edit'])) {
    try {
        $result = $supabase->request('GET', 'wheel_prizes?id=eq.' . $_GET['edit'], null, true);
        if (!empty($result)) {
            $editingPrize = $result[0];
            $showModal = true;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['add'])) {
    $showModal = true;
}

// Afficher le message de succès
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
} elseif (isset($_GET['success'])) {
    if ($_GET['success'] === 'deleted') {
        $success = 'Gain supprimé avec succès !';
    } elseif ($_GET['success'] === 'updated') {
        $success = 'Gain modifié avec succès !';
    } elseif ($_GET['success'] === 'created') {
        $success = 'Gain créé avec succès !';
    } elseif ($_GET['success'] === 'config_saved') {
        $success = 'Configuration sauvegardée avec succès !';
    } elseif ($_GET['success'] === 'wheel_reset') {
        $success = 'Roue de la chance réinitialisée avec succès ! Tous les utilisateurs peuvent maintenant la tourner à nouveau.';
    } elseif ($_GET['success'] === 'all_prizes_deleted') {
        $success = 'Tous les gains ont été supprimés avec succès !';
    }
}

// Charger les gains
$prizes = [];
try {
    $prizes = $supabase->request('GET', 'wheel_prizes?order=sort_order.asc,created_at.desc', null, true);
    if (!is_array($prizes)) {
        $prizes = [];
    }
} catch (Exception $e) {
    $error = $e->getMessage();
    $prizes = [];
}

// Charger les logs
$logs = [];
$logsPage = intval($_GET['logs_page'] ?? 1);
$logsPerPage = 50;
try {
    $logsOffset = ($logsPage - 1) * $logsPerPage;
    $logs = $supabase->request('GET', "wheel_logs?order=created_at.desc&limit=$logsPerPage&offset=$logsOffset", null, true);
    if (!is_array($logs)) {
        $logs = [];
    }
} catch (Exception $e) {
    error_log("Erreur chargement logs: " . $e->getMessage());
    $logs = [];
}

require_once __DIR__ . '/components/layout.php';
?>

<div style="margin-left: 18rem; padding: 2rem; min-height: 100vh; background: #0a0a0a;">
    <div style="max-width: 1400px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="font-size: 2rem; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 2.5rem;">🎡</span>
                <span>Roue de la chance</span>
            </h1>
        </div>

        <?php if ($error): ?>
            <div style="background: #ef4444; color: #fff; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: #10b981; color: #fff; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- Tabs -->
        <div style="display: flex; gap: 0.5rem; margin-bottom: 2rem; border-bottom: 2px solid rgba(255, 255, 255, 0.1);">
            <a href="?tab=prizes" 
               style="padding: 0.75rem 1.5rem; text-decoration: none; color: #fff; border-bottom: 2px solid <?php echo $activeTab === 'prizes' ? '#8b5cf6' : 'transparent'; ?>; transition: all 0.3s;">
                🎁 Gains
            </a>
            <a href="?tab=config" 
               style="padding: 0.75rem 1.5rem; text-decoration: none; color: #fff; border-bottom: 2px solid <?php echo $activeTab === 'config' ? '#8b5cf6' : 'transparent'; ?>; transition: all 0.3s;">
                ⚙️ Configuration
            </a>
            <a href="?tab=logs" 
               style="padding: 0.75rem 1.5rem; text-decoration: none; color: #fff; border-bottom: 2px solid <?php echo $activeTab === 'logs' ? '#8b5cf6' : 'transparent'; ?>; transition: all 0.3s;">
                📊 Logs
            </a>
        </div>

        <!-- Tab: Gains -->
        <?php if ($activeTab === 'prizes'): ?>
            <div style="background: rgba(26, 29, 41, 0.9); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1rem; padding: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                    <h2 style="font-size: 1.5rem; font-weight: 600; color: #fff;">Gains disponibles</h2>
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <?php if (!empty($prizes)): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ ATTENTION : Cette action va supprimer TOUS les gains créés. Êtes-vous sûr de vouloir continuer ?');">
                                <input type="hidden" name="action" value="delete_all_prizes">
                                <button type="submit" 
                                        style="padding: 0.75rem 1.5rem; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 0.875rem; transition: all 0.3s;"
                                        onmouseover="this.style.transform='scale(1.05)'"
                                        onmouseout="this.style.transform='scale(1)'">
                                    🗑️ Supprimer tous les gains
                                </button>
                            </form>
                        <?php endif; ?>
                        <a href="?tab=prizes&add=1" 
                           style="padding: 0.75rem 1.5rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border-radius: 0.5rem; text-decoration: none; font-weight: 600;">
                            ➕ Ajouter un gain
                        </a>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
                    <?php foreach ($prizes as $prize): ?>
                        <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                <div style="width: 60px; height: 60px; border-radius: 50%; background: <?php echo htmlspecialchars($prize['color']); ?>; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 700; color: #000;">
                                    🎁
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="?tab=prizes&edit=<?php echo $prize['id']; ?>" 
                                       style="padding: 0.5rem; background: rgba(139, 92, 246, 0.3); color: #fff; border-radius: 0.375rem; text-decoration: none;">
                                        ✏️
                                    </a>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce gain ?');">
                                        <input type="hidden" name="action" value="delete_prize">
                                        <input type="hidden" name="id" value="<?php echo $prize['id']; ?>">
                                        <button type="submit" style="padding: 0.5rem; background: rgba(239, 68, 68, 0.3); color: #fff; border: none; border-radius: 0.375rem; cursor: pointer;">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <h3 style="font-size: 1.25rem; font-weight: 600; color: #fff; margin-bottom: 0.5rem;">
                                <?php echo htmlspecialchars($prize['name']); ?>
                            </h3>
                            <p style="color: #999; margin-bottom: 1rem; font-size: 0.875rem;">
                                <?php echo htmlspecialchars($prize['description'] ?? ''); ?>
                            </p>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                                <span style="padding: 0.25rem 0.75rem; background: rgba(139, 92, 246, 0.2); color: #fff; border-radius: 0.375rem; font-size: 0.875rem;">
                                    <?php echo $prize['discount_type'] === 'percentage' ? htmlspecialchars($prize['discount_value']) . '%' : htmlspecialchars($prize['discount_value']) . '€'; ?>
                                </span>
                                <span style="padding: 0.25rem 0.75rem; background: rgba(16, 185, 129, 0.2); color: #fff; border-radius: 0.375rem; font-size: 0.875rem;">
                                    Probabilité: <?php echo htmlspecialchars($prize['probability']); ?>%
                                </span>
                                <span style="padding: 0.25rem 0.75rem; background: <?php echo ($prize['enabled'] ?? true) ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)'; ?>; color: #fff; border-radius: 0.375rem; font-size: 0.875rem;">
                                    <?php echo ($prize['enabled'] ?? true) ? '✅ Actif' : '❌ Inactif'; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tab: Configuration -->
        <?php if ($activeTab === 'config'): ?>
            <div style="background: rgba(26, 29, 41, 0.9); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1rem; padding: 2rem;">
                <h2 style="font-size: 1.5rem; font-weight: 600; color: #fff; margin-bottom: 2rem;">Configuration</h2>
                
                <form method="POST">
                    <input type="hidden" name="action" value="save_config">
                    
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">
                            Montant minimum du panier (€)
                        </label>
                        <input type="number" 
                               name="min_cart_amount" 
                               value="<?php echo htmlspecialchars($wheelConfig['min_cart_amount'] ?? 300); ?>" 
                               step="0.01" 
                               min="0"
                               required
                               style="width: 100%; max-width: 300px; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                    </div>
                    
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.75rem; color: #fff; cursor: pointer;">
                            <input type="checkbox" 
                                   name="enabled" 
                                   <?php echo ($wheelConfig['enabled'] ?? true) ? 'checked' : ''; ?>
                                   style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                            <span>Activer la roue de la chance</span>
                        </label>
                    </div>
                    
                    <button type="submit" 
                            style="padding: 0.75rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem;">
                        💾 Sauvegarder
                    </button>
                </form>
                
                <!-- Section Réinitialisation -->
                <div style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid rgba(255, 255, 255, 0.1);">
                    <h3 style="font-size: 1.25rem; font-weight: 600; color: #fff; margin-bottom: 1rem;">🔄 Réinitialisation</h3>
                    <p style="color: #999; margin-bottom: 1.5rem; font-size: 0.875rem;">
                        Réinitialiser la roue de la chance permettra à tous les utilisateurs de la tourner à nouveau. 
                        Cette action supprimera tous les codes générés et les enregistrements d'utilisation.
                    </p>
                    
                    <form method="POST" onsubmit="return confirm('⚠️ ATTENTION : Cette action va supprimer tous les codes promo générés et permettre à tous les utilisateurs de tourner la roue à nouveau. Êtes-vous sûr de vouloir continuer ?');">
                        <input type="hidden" name="action" value="reset_wheel">
                        <button type="submit" 
                                style="padding: 0.75rem 2rem; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem; transition: all 0.3s;"
                                onmouseover="this.style.transform='scale(1.05)'"
                                onmouseout="this.style.transform='scale(1)'">
                            🔄 Réinitialiser la roue de la chance
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tab: Logs -->
        <?php if ($activeTab === 'logs'): ?>
            <div style="background: rgba(26, 29, 41, 0.9); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1rem; padding: 2rem;">
                <h2 style="font-size: 1.5rem; font-weight: 600; color: #fff; margin-bottom: 2rem;">Logs d'activité</h2>
                
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 2px solid rgba(255, 255, 255, 0.1);">
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600;">Date</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600;">Utilisateur</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600;">Action</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600;">Montant panier</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600;">Gain</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600;">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr>
                                    <td colspan="6" style="padding: 2rem; text-align: center; color: #999;">
                                        Aucun log trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                                        <td style="padding: 1rem; color: #ccc;">
                                            <?php echo isset($log['created_at']) ? date('d/m/Y H:i', strtotime($log['created_at'])) : 'N/A'; ?>
                                        </td>
                                        <td style="padding: 1rem; color: #ccc;">
                                            <?php 
                                            $username = $log['user_telegram_username'] ?? 'N/A';
                                            $userId = $log['user_telegram_id'] ?? '';
                                            echo htmlspecialchars($username);
                                            if ($userId) {
                                                echo ' <small style="color: #666;">(' . htmlspecialchars($userId) . ')</small>';
                                            }
                                            ?>
                                        </td>
                                        <td style="padding: 1rem;">
                                            <?php 
                                            $action = $log['action'] ?? 'unknown';
                                            $badgeColor = $action === 'fraud_attempt' ? '#ef4444' : ($action === 'spin' ? '#10b981' : '#6b7280');
                                            ?>
                                            <span style="padding: 0.25rem 0.75rem; background: <?php echo $badgeColor; ?>; color: #fff; border-radius: 0.375rem; font-size: 0.875rem;">
                                                <?php echo htmlspecialchars($action); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 1rem; color: #ccc;">
                                            <?php echo isset($log['cart_amount']) ? number_format($log['cart_amount'], 2, ',', ' ') . '€' : 'N/A'; ?>
                                        </td>
                                        <td style="padding: 1rem; color: #ccc;">
                                            <?php 
                                            if (isset($log['prize_id'])) {
                                                // Trouver le gain
                                                $prize = null;
                                                foreach ($prizes as $p) {
                                                    if ($p['id'] === $log['prize_id']) {
                                                        $prize = $p;
                                                        break;
                                                    }
                                                }
                                                echo $prize ? htmlspecialchars($prize['name']) : 'Gain supprimé';
                                            } else {
                                                echo 'N/A';
                                            }
                                            ?>
                                        </td>
                                        <td style="padding: 1rem; color: #999; font-size: 0.875rem;">
                                            <?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal pour ajouter/modifier un gain -->
<?php if ($showModal): ?>
    <div id="prizeModal" style="position: fixed; inset: 0; background: rgba(0, 0, 0, 0.8); display: flex; align-items: center; justify-content: center; z-index: 1000;">
        <div style="background: rgba(26, 29, 41, 0.95); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 1rem; padding: 2rem; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.5rem; font-weight: 600; color: #fff;">
                    <?php echo $editingPrize ? 'Modifier le gain' : 'Ajouter un gain'; ?>
                </h2>
                <button onclick="document.getElementById('prizeModal').style.display='none'" 
                        style="background: transparent; border: none; color: #fff; font-size: 1.5rem; cursor: pointer;">
                    ✕
                </button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="save_prize">
                <?php if ($editingPrize): ?>
                    <input type="hidden" name="id" value="<?php echo $editingPrize['id']; ?>">
                <?php endif; ?>
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Nom *</label>
                    <input type="text" 
                           name="name" 
                           value="<?php echo htmlspecialchars($editingPrize['name'] ?? ''); ?>" 
                           required
                           style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Description</label>
                    <textarea name="description" 
                              rows="3"
                              style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; font-size: 1rem; resize: vertical;"><?php echo htmlspecialchars($editingPrize['description'] ?? ''); ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                    <div>
                        <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Type de réduction *</label>
                        <select name="discount_type" 
                                required
                                style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                            <option value="percentage" <?php echo ($editingPrize['discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : ''; ?>>Pourcentage (%)</option>
                            <option value="fixed" <?php echo ($editingPrize['discount_type'] ?? '') === 'fixed' ? 'selected' : ''; ?>>Montant fixe (€)</option>
                        </select>
                    </div>
                    
                    <div>
                        <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Valeur *</label>
                        <input type="number" 
                               name="discount_value" 
                               value="<?php echo htmlspecialchars($editingPrize['discount_value'] ?? 0); ?>" 
                               step="0.01" 
                               min="0"
                               required
                               style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                    <div>
                        <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Couleur *</label>
                        <input type="color" 
                               name="color" 
                               value="<?php echo htmlspecialchars($editingPrize['color'] ?? '#FFD700'); ?>" 
                               required
                               style="width: 100%; height: 50px; padding: 0; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; cursor: pointer;">
                    </div>
                    
                    <div>
                        <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Probabilité (%) *</label>
                        <input type="number" 
                               name="probability" 
                               value="<?php echo htmlspecialchars($editingPrize['probability'] ?? 10); ?>" 
                               min="1" 
                               max="100"
                               required
                               style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                    <div>
                        <label style="display: block; color: #fff; margin-bottom: 0.5rem; font-weight: 500;">Ordre d'affichage</label>
                        <input type="number" 
                               name="sort_order" 
                               value="<?php echo htmlspecialchars($editingPrize['sort_order'] ?? 0); ?>" 
                               style="width: 100%; padding: 0.75rem; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; color: #fff; font-size: 1rem;">
                    </div>
                    
                    <div style="display: flex; align-items: end;">
                        <label style="display: flex; align-items: center; gap: 0.75rem; color: #fff; cursor: pointer;">
                            <input type="checkbox" 
                                   name="enabled" 
                                   <?php echo ($editingPrize['enabled'] ?? true) ? 'checked' : ''; ?>
                                   style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                            <span>Actif</span>
                        </label>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" 
                            onclick="document.getElementById('prizeModal').style.display='none'"
                            style="padding: 0.75rem 2rem; background: rgba(255, 255, 255, 0.1); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem;">
                        Annuler
                    </button>
                    <button type="submit" 
                            style="padding: 0.75rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; border-radius: 0.5rem; font-weight: 600; cursor: pointer; font-size: 1rem;">
                        💾 Sauvegarder
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

