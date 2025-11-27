<?php
require_once __DIR__ . '/config.php';
checkAuth();

require_once __DIR__ . '/../supabase_client.php';

$error = null;
$logs = [];
$page = intval($_GET['page'] ?? 1);
$perPage = 20;
$totalPages = 1;

try {
    $supabase = new SupabaseClient();
    
    // Calculer l'offset
    $offset = ($page - 1) * $perPage;
    
    // Récupérer les logs avec pagination
    $logs = $supabase->request('GET', "order_logs?order=created_at.desc&limit=$perPage&offset=$offset", null, true);
    
    if (!is_array($logs)) {
        $logs = [];
    }
    
    // Récupérer le nombre total de logs pour la pagination
    $totalLogs = $supabase->request('GET', 'order_logs?select=count', null, true);
    if (is_array($totalLogs) && isset($totalLogs[0]['count'])) {
        $totalCount = intval($totalLogs[0]['count']);
        $totalPages = ceil($totalCount / $perPage);
    } else {
        // Fallback : compter manuellement
        $allLogs = $supabase->request('GET', 'order_logs', null, true);
        $totalCount = is_array($allLogs) ? count($allLogs) : 0;
        $totalPages = ceil($totalCount / $perPage);
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
    error_log("Erreur chargement logs commandes: " . $e->getMessage());
    $logs = [];
}

require_once __DIR__ . '/components/layout.php';
?>

<div style="margin-left: 18rem; padding: 2rem; min-height: 100vh; background: #0a0a0a;">
    <div style="max-width: 1400px; margin: 0 auto;">
        <h1 style="font-size: 2rem; font-weight: 700; color: #fff; margin-bottom: 2rem; display: flex; align-items: center; gap: 0.75rem;">
            <span>📋</span>
            <span>Logs des Commandes</span>
        </h1>

        <?php if ($error): ?>
            <div style="padding: 1rem; background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.5); border-radius: 0.5rem; color: #fff; margin-bottom: 1.5rem;">
                <strong>Erreur:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($logs)): ?>
            <div style="padding: 3rem; text-align: center; background: rgba(255, 255, 255, 0.05); border-radius: 1rem; border: 1px solid rgba(255, 255, 255, 0.1);">
                <div style="font-size: 3rem; margin-bottom: 1rem;">📭</div>
                <h2 style="color: #fff; font-size: 1.5rem; margin-bottom: 0.5rem;">Aucune commande enregistrée</h2>
                <p style="color: #999;">Les commandes copiées par les clients apparaîtront ici.</p>
            </div>
        <?php else: ?>
            <div style="background: rgba(255, 255, 255, 0.05); border-radius: 1rem; border: 1px solid rgba(255, 255, 255, 0.1); overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: rgba(255, 255, 255, 0.1); border-bottom: 1px solid rgba(255, 255, 255, 0.2);">
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600; font-size: 0.875rem;">Date</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600; font-size: 0.875rem;">Client</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600; font-size: 0.875rem;">Téléphone</th>
                                <th style="padding: 1rem; text-align: left; color: #fff; font-weight: 600; font-size: 0.875rem;">Service</th>
                                <th style="padding: 1rem; text-align: right; color: #fff; font-weight: 600; font-size: 0.875rem;">Total</th>
                                <th style="padding: 1rem; text-align: center; color: #fff; font-weight: 600; font-size: 0.875rem;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): 
                                $createdAt = new DateTime($log['created_at']);
                                $formattedDate = $createdAt->format('d/m/Y H:i');
                                $clientName = trim(($log['client_first_name'] ?? '') . ' ' . ($log['client_last_name'] ?? ''));
                                if (empty($clientName)) $clientName = 'Non renseigné';
                            ?>
                                <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.1); transition: background 0.2s;" 
                                    onmouseover="this.style.background='rgba(255, 255, 255, 0.05)'"
                                    onmouseout="this.style.background='transparent'">
                                    <td style="padding: 1rem; color: #999; font-size: 0.875rem;">
                                        <?php echo htmlspecialchars($formattedDate); ?>
                                    </td>
                                    <td style="padding: 1rem; color: #fff; font-weight: 500;">
                                        <?php echo htmlspecialchars($clientName); ?>
                                    </td>
                                    <td style="padding: 1rem; color: #fff;">
                                        <?php echo htmlspecialchars($log['client_phone'] ?? 'N/A'); ?>
                                    </td>
                                    <td style="padding: 1rem; color: #fff;">
                                        <?php echo htmlspecialchars($log['selected_service'] ?? 'N/A'); ?>
                                        <?php if (!empty($log['selected_slot'])): ?>
                                            <br><small style="color: #999; font-size: 0.75rem;"><?php echo htmlspecialchars($log['selected_slot']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 1rem; text-align: right; color: #fff; font-weight: 600;">
                                        <?php echo number_format(floatval($log['total'] ?? 0), 2, ',', ' '); ?>€
                                        <?php if (!empty($log['promo_code'])): ?>
                                            <br><small style="color: rgba(74, 222, 128, 1); font-size: 0.75rem;">Code: <?php echo htmlspecialchars($log['promo_code']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 1rem; text-align: center;">
                                        <button onclick="showOrderDetails('<?php echo htmlspecialchars($log['id']); ?>')" 
                                                style="padding: 0.5rem 1rem; background: rgba(139, 92, 246, 0.3); color: #fff; border: 1px solid rgba(139, 92, 246, 0.5); border-radius: 0.5rem; cursor: pointer; font-size: 0.875rem; font-weight: 600; transition: all 0.3s;"
                                                onmouseover="this.style.background='rgba(139, 92, 246, 0.5)'"
                                                onmouseout="this.style.background='rgba(139, 92, 246, 0.3)'">
                                            👁️ Voir
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div style="display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 2rem;">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" 
                           style="padding: 0.75rem 1.5rem; background: rgba(255, 255, 255, 0.1); color: #fff; border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; text-decoration: none; font-weight: 600;">
                            ← Précédent
                        </a>
                    <?php endif; ?>
                    
                    <span style="color: #fff; padding: 0.75rem 1.5rem;">
                        Page <?php echo $page; ?> sur <?php echo $totalPages; ?>
                    </span>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" 
                           style="padding: 0.75rem 1.5rem; background: rgba(255, 255, 255, 0.1); color: #fff; border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; text-decoration: none; font-weight: 600;">
                            Suivant →
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal pour afficher les détails de la commande -->
<div id="orderModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.9); z-index: 10000; align-items: center; justify-content: center; padding: 2rem;">
    <div style="background: rgba(26, 29, 41, 0.95); border: 2px solid rgba(139, 92, 246, 0.5); border-radius: 1rem; padding: 2rem; max-width: 800px; width: 90%; max-height: 90vh; overflow-y: auto; position: relative;">
        <button onclick="closeOrderModal()" 
                style="position: absolute; top: 1rem; right: 1rem; background: transparent; border: none; color: #fff; font-size: 2rem; cursor: pointer; z-index: 10;">
            ✕
        </button>
        <div id="orderModalContent" style="color: #fff;">
            <!-- Le contenu sera chargé dynamiquement -->
        </div>
    </div>
</div>

<script>
const orderLogs = <?php echo json_encode($logs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function showOrderDetails(orderId) {
    const order = orderLogs.find(log => log.id === orderId);
    if (!order) {
        alert('Commande introuvable');
        return;
    }
    
    const modal = document.getElementById('orderModal');
    const content = document.getElementById('orderModalContent');
    
    let html = '<h2 style="color: #fff; font-size: 1.5rem; margin-bottom: 1.5rem;">📋 Détails de la commande</h2>';
    
    html += '<div style="background: rgba(255, 255, 255, 0.05); padding: 1.5rem; border-radius: 0.5rem; margin-bottom: 1rem;">';
    html += '<h3 style="color: #fff; font-size: 1.125rem; margin-bottom: 1rem;">👤 Informations client</h3>';
    html += '<div style="color: #fff; margin-bottom: 0.5rem;"><strong>Nom:</strong> ' + escapeHtml((order.client_first_name || '') + ' ' + (order.client_last_name || '')) + '</div>';
    html += '<div style="color: #fff; margin-bottom: 0.5rem;"><strong>Téléphone:</strong> ' + escapeHtml(order.client_phone || 'N/A') + '</div>';
    if (order.client_address) {
        html += '<div style="color: #fff; margin-bottom: 0.5rem;"><strong>Adresse:</strong> ' + escapeHtml(order.client_address) + '</div>';
    }
    if (order.client_complement) {
        html += '<div style="color: #fff;"><strong>Complément:</strong> ' + escapeHtml(order.client_complement) + '</div>';
    }
    html += '</div>';
    
    html += '<div style="background: rgba(255, 255, 255, 0.05); padding: 1.5rem; border-radius: 0.5rem; margin-bottom: 1rem;">';
    html += '<h3 style="color: #fff; font-size: 1.125rem; margin-bottom: 1rem;">💰 Montants</h3>';
    html += '<div style="color: #fff; margin-bottom: 0.5rem;"><strong>Sous-total:</strong> ' + parseFloat(order.subtotal || 0).toFixed(2).replace('.', ',') + '€</div>';
    if (order.service_fee > 0) {
        html += '<div style="color: #fff; margin-bottom: 0.5rem;"><strong>Frais de service:</strong> ' + parseFloat(order.service_fee || 0).toFixed(2).replace('.', ',') + '€</div>';
    }
    if (order.promo_discount > 0) {
        html += '<div style="color: rgba(74, 222, 128, 1); margin-bottom: 0.5rem;"><strong>Réduction:</strong> -' + parseFloat(order.promo_discount || 0).toFixed(2).replace('.', ',') + '€';
        if (order.promo_code) {
            html += ' (Code: ' + escapeHtml(order.promo_code) + ')';
        }
        html += '</div>';
    }
    html += '<div style="color: #fff; font-size: 1.25rem; font-weight: 700; margin-top: 0.5rem;"><strong>TOTAL:</strong> ' + parseFloat(order.total || 0).toFixed(2).replace('.', ',') + '€</div>';
    html += '</div>';
    
    html += '<div style="background: rgba(255, 255, 255, 0.05); padding: 1.5rem; border-radius: 0.5rem; margin-bottom: 1rem;">';
    html += '<h3 style="color: #fff; font-size: 1.125rem; margin-bottom: 1rem;">🚚 Service & Paiement</h3>';
    html += '<div style="color: #fff; margin-bottom: 0.5rem;"><strong>Service:</strong> ' + escapeHtml(order.selected_service || 'N/A') + '</div>';
    if (order.selected_slot) {
        html += '<div style="color: #fff; margin-bottom: 0.5rem;"><strong>Horaire:</strong> ' + escapeHtml(order.selected_slot) + '</div>';
    }
    html += '<div style="color: #fff;"><strong>Paiement:</strong> ' + escapeHtml(order.selected_payment || 'N/A') + '</div>';
    html += '</div>';
    
    html += '<div style="background: rgba(255, 255, 255, 0.05); padding: 1.5rem; border-radius: 0.5rem; margin-bottom: 1rem;">';
    html += '<h3 style="color: #fff; font-size: 1.125rem; margin-bottom: 1rem;">📝 Texte de la commande</h3>';
    html += '<pre style="background: rgba(0, 0, 0, 0.5); padding: 1rem; border-radius: 0.5rem; color: #fff; white-space: pre-wrap; font-family: monospace; font-size: 0.875rem; overflow-x: auto;">' + escapeHtml(order.order_text || '') + '</pre>';
    html += '</div>';
    
    html += '<div style="display: flex; gap: 1rem; justify-content: flex-end;">';
    html += '<button onclick="copyOrderText(' + JSON.stringify(order.order_text || '') + ')" style="padding: 0.75rem 1.5rem; background: rgba(139, 92, 246, 0.3); color: #fff; border: 1px solid rgba(139, 92, 246, 0.5); border-radius: 0.5rem; cursor: pointer; font-weight: 600;">📋 Copier le texte</button>';
    html += '<button onclick="closeOrderModal()" style="padding: 0.75rem 1.5rem; background: rgba(255, 255, 255, 0.1); color: #fff; border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 0.5rem; cursor: pointer; font-weight: 600;">Fermer</button>';
    html += '</div>';
    
    content.innerHTML = html;
    modal.style.display = 'flex';
}

function closeOrderModal() {
    document.getElementById('orderModal').style.display = 'none';
}

function copyOrderText(text) {
    navigator.clipboard.writeText(text).then(() => {
        alert('✅ Texte copié dans le presse-papiers !');
    }).catch(() => {
        alert('❌ Erreur lors de la copie');
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Fermer la modale en cliquant en dehors
document.getElementById('orderModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeOrderModal();
    }
});
</script>


