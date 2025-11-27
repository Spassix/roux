<?php
/**
 * API Promos
 * GET /api/promos.php?code=X - Vérifier un code promo
 */

// S'assurer que les fonctions JSON sont disponibles
if (!function_exists('jsonResponse')) {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../user_identification.php';
    require_once __DIR__ . '/../supabase_client.php';
    
    function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    function jsonError($message, $statusCode = 400) {
        jsonResponse(['error' => $message], $statusCode);
    }
} else {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../user_identification.php';
    require_once __DIR__ . '/../supabase_client.php';
}

global $supabase;
$method = $_SERVER['REQUEST_METHOD'];

// Headers pour éviter les problèmes de cache
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if ($method === 'GET') {
    $code = $_GET['code'] ?? null;
    
    if (!$code) {
        jsonError('Paramètre "code" requis', 400);
    }
    
    // Récupérer l'ID unique de l'utilisateur
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    try {
        $userUniqueId = getUserUniqueId();
        $userTelegramId = getUserTelegramId();
        $userTelegramUsername = getUserTelegramUsername();
    } catch (Exception $e) {
        // Si erreur dans l'identification, continuer quand même
        $userUniqueId = 'unknown_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $userTelegramId = null;
        $userTelegramUsername = null;
    }
    
    try {
        // Vérifier d'abord les codes de la roue (wheel_codes)
        $wheelCodeResult = $supabase->request('GET', 'wheel_codes?code=eq.' . strtoupper($code), null, true);
        
        if (!empty($wheelCodeResult) && isset($wheelCodeResult[0])) {
            $wheelCode = $wheelCodeResult[0];
            
            // Vérifier si le code a déjà été utilisé
            if ($wheelCode['used'] ?? false) {
                jsonResponse(['valid' => false, 'message' => 'Ce code a déjà été utilisé'], 200);
                return;
            }
            
            // Vérifier la date d'expiration
            $now = time();
            $expiresAt = isset($wheelCode['expires_at']) ? strtotime($wheelCode['expires_at']) : null;
            if ($expiresAt !== null && $now > $expiresAt) {
                jsonResponse(['valid' => false, 'message' => 'Code promo expiré'], 200);
                return;
            }
            
            // Récupérer le gain associé
            if (isset($wheelCode['prize_id'])) {
                $prizeResult = $supabase->request('GET', 'wheel_prizes?id=eq.' . $wheelCode['prize_id'], null, true);
                if (!empty($prizeResult)) {
                    $prize = $prizeResult[0];
                    
                    // Vérifier si cet utilisateur a déjà utilisé ce code
                    $existingUsage = $supabase->request('GET', "coupon_usage?coupon_code=eq.$code&user_unique_id=eq.$userUniqueId", null, true);
                    
                    if (!empty($existingUsage)) {
                        jsonResponse(['valid' => false, 'message' => 'Vous avez déjà utilisé ce code promo'], 200);
                        return;
                    }
                    
                    // Marquer le code comme utilisé
                    $supabase->request('PATCH', 'wheel_codes?id=eq.' . $wheelCode['id'], [
                        'used' => true,
                        'used_at' => date('c')
                    ], true);
                    
                    // Enregistrer l'utilisation dans coupon_usage
                    $usageData = [
                        'coupon_code' => strtoupper($code),
                        'user_unique_id' => $userUniqueId,
                        'user_telegram_id' => $userTelegramId ?? $wheelCode['user_telegram_id'],
                        'user_telegram_username' => $userTelegramUsername ?? $wheelCode['user_telegram_username'],
                        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                        'used_at' => date('c'),
                        'created_at' => date('c')
                    ];
                    $supabase->request('POST', 'coupon_usage', $usageData, true);
                    
                    // Logger l'utilisation
                    $logData = [
                        'user_telegram_id' => $userTelegramId ?? $wheelCode['user_telegram_id'],
                        'user_telegram_username' => $userTelegramUsername ?? $wheelCode['user_telegram_username'],
                        'action' => 'code_used',
                        'prize_id' => $prize['id'],
                        'code_id' => $wheelCode['id'],
                        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                        'details' => json_encode(['code' => $code, 'user_unique_id' => $userUniqueId]),
                        'created_at' => date('c')
                    ];
                    $supabase->request('POST', 'wheel_logs', $logData, true);
                    
                    jsonResponse([
                        'valid' => true,
                        'code' => $wheelCode['code'],
                        'type' => $prize['discount_type'] ?? 'percentage',
                        'value' => floatval($prize['discount_value'] ?? 0),
                        'min_amount' => 0 // Pas de montant minimum pour les codes de la roue
                    ]);
                    return;
                }
            }
        }
        
        // Si ce n'est pas un code de la roue, vérifier les codes promo classiques
        $result = $supabase->request('GET', 'coupons?code=eq.' . strtoupper($code) . '&enabled=eq.true', null, false);
        
        if (!empty($result) && isset($result[0])) {
            $coupon = $result[0];
            
            // Vérifier si le coupon est encore valide (date d'expiration)
            $now = time();
            $expiresAt = isset($coupon['expires_at']) ? strtotime($coupon['expires_at']) : null;
            
            if ($expiresAt !== null && $now > $expiresAt) {
                jsonResponse(['valid' => false, 'message' => 'Code promo expiré'], 200);
                return;
            }
            
            // Vérifier le nombre maximum d'utilisations
            if (isset($coupon['max_usage']) && $coupon['max_usage'] > 0) {
                $usageCount = intval($coupon['usage_count'] ?? 0);
                if ($usageCount >= $coupon['max_usage']) {
                    jsonResponse(['valid' => false, 'message' => 'Code promo épuisé'], 200);
                    return;
                }
            }
            
            // Vérifier si cet utilisateur a déjà utilisé ce code
            $existingUsage = $supabase->request('GET', "coupon_usage?coupon_code=eq.$code&user_unique_id=eq.$userUniqueId", null, true);
            
            if (!empty($existingUsage)) {
                jsonResponse(['valid' => false, 'message' => 'Vous avez déjà utilisé ce code promo'], 200);
                return;
            }
            
            // Enregistrer l'utilisation (même pour les codes classiques)
            $usageData = [
                'coupon_code' => strtoupper($code),
                'user_unique_id' => $userUniqueId,
                'user_telegram_id' => $userTelegramId,
                'user_telegram_username' => $userTelegramUsername,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'used_at' => date('c'),
                'created_at' => date('c')
            ];
            try {
                $supabase->request('POST', 'coupon_usage', $usageData, true);
            } catch (Exception $e) {
                // Si erreur (peut-être déjà utilisé), vérifier à nouveau
                $existingUsage = $supabase->request('GET', "coupon_usage?coupon_code=eq.$code&user_unique_id=eq.$userUniqueId", null, true);
                if (!empty($existingUsage)) {
                    jsonResponse(['valid' => false, 'message' => 'Vous avez déjà utilisé ce code promo'], 200);
                    return;
                }
            }
            
            // Gérer les différents formats de colonnes (type/discount_type, value/discount)
            $discountType = $coupon['type'] ?? $coupon['discount_type'] ?? 'fixed';
            $discountValue = floatval($coupon['value'] ?? $coupon['discount'] ?? 0);
            
            jsonResponse([
                'valid' => true,
                'code' => $coupon['code'],
                'type' => $discountType,
                'value' => $discountValue,
                'min_amount' => floatval($coupon['min_amount'] ?? 0)
            ]);
        } else {
            jsonResponse(['valid' => false, 'message' => 'Code promo invalide'], 200);
        }
    } catch (Exception $e) {
        // Logger l'erreur mais retourner une réponse valide
        error_log('Erreur API promos: ' . $e->getMessage());
        jsonResponse([
            'valid' => false,
            'message' => 'Erreur lors de la vérification du code promo. Veuillez réessayer.'
        ], 200);
    }
} else {
    jsonError('Méthode non autorisée', 405);
}

