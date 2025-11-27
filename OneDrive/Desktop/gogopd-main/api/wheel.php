<?php
/**
 * API Roue de la chance
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../supabase_client.php';
require_once __DIR__ . '/../user_identification.php';

session_start();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    $supabase = new SupabaseClient();
    
    if ($action === 'spin') {
        // Tourner la roue
        if ($method !== 'POST') {
            throw new Exception('Méthode non autorisée');
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        $userTelegramId = $data['user_telegram_id'] ?? getUserTelegramId();
        $userTelegramUsername = $data['user_telegram_username'] ?? getUserTelegramUsername();
        $userUniqueId = getUserUniqueId();
        
        // SÉCURITÉ : Recalculer le montant du panier depuis la session (ne pas faire confiance au client)
        $cartAmount = 0;
        if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                if (isset($item['price']) && isset($item['quantity'])) {
                    $cartAmount += floatval($item['price']) * intval($item['quantity']);
                }
            }
        }
        
        // Vérifier la configuration
        $configResult = $supabase->request('GET', 'wheel_config?order=created_at.desc&limit=1', null, true);
        if (empty($configResult)) {
            throw new Exception('Configuration de la roue non trouvée');
        }
        
        $config = $configResult[0];
        
        // Vérifier si la roue est activée
        if (!($config['enabled'] ?? true)) {
            throw new Exception('La roue de la chance est désactivée');
        }
        
        // Vérifier le montant minimum
        $minAmount = floatval($config['min_cart_amount'] ?? 300);
        if ($cartAmount < $minAmount) {
            throw new Exception("Montant minimum requis: {$minAmount}€. Votre panier: " . number_format($cartAmount, 2, ',', ' ') . "€");
        }
        
        // Vérifier si l'utilisateur a déjà tourné la roue (une seule fois au total)
        // Utiliser user_telegram_id si disponible, sinon utiliser user_unique_id
        $existingCode = null;
        if ($userTelegramId) {
            $existingCode = $supabase->request('GET', "wheel_codes?user_telegram_id=eq.$userTelegramId", null, true);
        }
        
        // Si pas trouvé avec telegram_id, chercher avec user_unique_id (pour les utilisateurs sans Telegram)
        if (empty($existingCode) && $userUniqueId) {
            // Chercher un code avec un identifiant unique similaire
            $uniqueIdForSearch = 'UNIQUE_' . substr($userUniqueId, 0, 50);
            $existingCode = $supabase->request('GET', "wheel_codes?user_telegram_id=eq.$uniqueIdForSearch", null, true);
        }
        
        if (!empty($existingCode)) {
            // Logger la tentative de fraude
            $logData = [
                'user_telegram_id' => $userTelegramId ?: ('UNIQUE_' . substr($userUniqueId, 0, 50)),
                'user_telegram_username' => $userTelegramUsername ?: ('User_' . substr($userUniqueId, 0, 20)),
                'action' => 'fraud_attempt',
                'cart_amount' => $cartAmount,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'details' => json_encode(['reason' => 'already_spun', 'first_spin' => $existingCode[0]['created_at']]),
                'created_at' => date('c')
            ];
            $supabase->request('POST', 'wheel_logs', $logData, true);
            
            throw new Exception('Vous avez déjà tourné la roue de la chance ! Chaque utilisateur ne peut tourner qu\'une seule fois.');
        }
        
        // Récupérer les gains actifs
        $prizes = $supabase->request('GET', 'wheel_prizes?enabled=eq.true&order=sort_order.asc', null, true);
        if (empty($prizes) || !is_array($prizes)) {
            throw new Exception('Aucun gain disponible');
        }
        
        // Calculer la probabilité totale
        $totalProbability = 0;
        foreach ($prizes as $prize) {
            $totalProbability += intval($prize['probability'] ?? 0);
        }
        
        if ($totalProbability === 0) {
            throw new Exception('Configuration des probabilités invalide');
        }
        
        // Sélectionner un gain aléatoire basé sur les probabilités
        $random = mt_rand(1, $totalProbability);
        $selectedPrize = null;
        $cumulative = 0;
        
        foreach ($prizes as $prize) {
            $cumulative += intval($prize['probability'] ?? 0);
            if ($random <= $cumulative) {
                $selectedPrize = $prize;
                break;
            }
        }
        
        if (!$selectedPrize) {
            $selectedPrize = $prizes[0]; // Fallback
        }
        
        // Générer un code promo unique
        $code = 'WHEEL-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
        
        // Vérifier que le code n'existe pas déjà
        $existingCode = $supabase->request('GET', "wheel_codes?code=eq.$code", null, true);
        $attempts = 0;
        while (!empty($existingCode) && $attempts < 10) {
            $code = 'WHEEL-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
            $existingCode = $supabase->request('GET', "wheel_codes?code=eq.$code", null, true);
            $attempts++;
        }
        
        // Créer le code promo
        // Si pas d'ID Telegram, utiliser user_unique_id comme identifiant
        $codeData = [
            'code' => $code,
            'prize_id' => $selectedPrize['id'],
            'user_telegram_id' => $userTelegramId ?: ('UNIQUE_' . substr($userUniqueId, 0, 50)), // Limiter à 50 caractères
            'user_telegram_username' => $userTelegramUsername ?: ('User_' . substr($userUniqueId, 0, 20)),
            'used' => false,
            'expires_at' => date('c', strtotime('+30 days')),
            'created_at' => date('c')
        ];
        
        $codeResult = $supabase->request('POST', 'wheel_codes', $codeData, true);
        
        // Plus besoin de wheel_daily_usage car on limite à 1 seule fois au total
        
        // Logger l'action
        $logData = [
            'user_telegram_id' => $userTelegramId,
            'user_telegram_username' => $userTelegramUsername,
            'action' => 'spin',
            'cart_amount' => $cartAmount,
            'prize_id' => $selectedPrize['id'],
            'code_id' => isset($codeResult[0]['id']) ? $codeResult[0]['id'] : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'details' => json_encode(['code' => $code]),
            'created_at' => date('c')
        ];
        $supabase->request('POST', 'wheel_logs', $logData, true);
        
        // Retourner le résultat
        echo json_encode([
            'success' => true,
            'prize' => [
                'id' => $selectedPrize['id'],
                'name' => $selectedPrize['name'],
                'description' => $selectedPrize['description'],
                'discount_type' => $selectedPrize['discount_type'],
                'discount_value' => floatval($selectedPrize['discount_value']),
                'color' => $selectedPrize['color']
            ],
            'code' => $code
        ]);
        
    } elseif ($action === 'check') {
        // Vérifier si l'utilisateur peut tourner
        $userTelegramId = $_GET['user_telegram_id'] ?? getUserTelegramId();
        $userUniqueId = getUserUniqueId();
        $cartAmount = floatval($_GET['cart_amount'] ?? 0);
        
        // Vérifier la configuration
        $configResult = $supabase->request('GET', 'wheel_config?order=created_at.desc&limit=1', null, true);
        if (empty($configResult)) {
            echo json_encode(['available' => false, 'reason' => 'config_not_found']);
            exit;
        }
        
        $config = $configResult[0];
        
        if (!($config['enabled'] ?? true)) {
            echo json_encode(['available' => false, 'reason' => 'disabled']);
            exit;
        }
        
        $minAmount = floatval($config['min_cart_amount'] ?? 300);
        if ($cartAmount < $minAmount) {
            echo json_encode([
                'available' => false, 
                'reason' => 'min_amount',
                'min_amount' => $minAmount,
                'current_amount' => $cartAmount
            ]);
            exit;
        }
        
        // Vérifier si l'utilisateur a déjà tourné la roue (une seule fois au total)
        // Utiliser user_telegram_id si disponible, sinon utiliser user_unique_id
        $existingCode = null;
        if ($userTelegramId) {
            $existingCode = $supabase->request('GET', "wheel_codes?user_telegram_id=eq.$userTelegramId", null, true);
        }
        
        // Si pas trouvé avec telegram_id, chercher avec user_unique_id (pour les utilisateurs sans Telegram)
        if (empty($existingCode) && $userUniqueId) {
            // Chercher un code avec un identifiant unique similaire
            $uniqueIdForSearch = 'UNIQUE_' . substr($userUniqueId, 0, 50);
            $existingCode = $supabase->request('GET', "wheel_codes?user_telegram_id=eq.$uniqueIdForSearch", null, true);
        }
        
        if (!empty($existingCode)) {
            echo json_encode(['available' => false, 'reason' => 'already_spun']);
            exit;
        }
        
        echo json_encode(['available' => true]);
        
    } elseif ($action === 'prizes') {
        // Récupérer les gains pour afficher sur la roue
        $prizes = $supabase->request('GET', 'wheel_prizes?enabled=eq.true&order=sort_order.asc', null, true);
        if (!is_array($prizes)) {
            $prizes = [];
        }
        
        echo json_encode([
            'success' => true,
            'prizes' => $prizes
        ]);
        
    } else {
        throw new Exception('Action non reconnue');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

