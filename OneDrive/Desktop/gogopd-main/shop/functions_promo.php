<?php
/**
 * Fonction pour vérifier un code promo directement (sans cURL)
 * Plus rapide en développement local
 */

if (!function_exists('checkPromoCodeDirect')) {
    function checkPromoCodeDirect($code) {
        require_once __DIR__ . '/../config.php';
        require_once __DIR__ . '/../user_identification.php';
        require_once __DIR__ . '/../supabase_client.php';
        
        try {
            // Récupérer l'ID unique de l'utilisateur
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            try {
                $userUniqueId = getUserUniqueId();
                $userTelegramId = getUserTelegramId();
                $userTelegramUsername = getUserTelegramUsername();
            } catch (Exception $e) {
                $userUniqueId = 'unknown_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                $userTelegramId = null;
                $userTelegramUsername = null;
            }
            
            $supabase = new SupabaseClient();
            
            // Vérifier d'abord les codes de la roue (wheel_codes)
            $wheelCodeResult = $supabase->request('GET', 'wheel_codes?code=eq.' . strtoupper($code), null, true);
            
            if (!empty($wheelCodeResult) && isset($wheelCodeResult[0])) {
                $wheelCode = $wheelCodeResult[0];
                
                // Vérifier si le code a déjà été utilisé
                if ($wheelCode['used'] ?? false) {
                    return ['valid' => false, 'message' => 'Ce code a déjà été utilisé'];
                }
                
                // Vérifier la date d'expiration
                $now = time();
                $expiresAt = isset($wheelCode['expires_at']) ? strtotime($wheelCode['expires_at']) : null;
                if ($expiresAt !== null && $now > $expiresAt) {
                    return ['valid' => false, 'message' => 'Code promo expiré'];
                }
                
                // Récupérer le gain associé
                if (isset($wheelCode['prize_id'])) {
                    $prizeResult = $supabase->request('GET', 'wheel_prizes?id=eq.' . $wheelCode['prize_id'], null, true);
                    if (!empty($prizeResult)) {
                        $prize = $prizeResult[0];
                        
                        // Vérifier si cet utilisateur a déjà utilisé ce code
                        $existingUsage = $supabase->request('GET', "coupon_usage?coupon_code=eq.$code&user_unique_id=eq.$userUniqueId", null, true);
                        
                        if (!empty($existingUsage)) {
                            return ['valid' => false, 'message' => 'Vous avez déjà utilisé ce code promo'];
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
                        try {
                            $supabase->request('POST', 'coupon_usage', $usageData, true);
                        } catch (Exception $e) {
                            // Ignorer si déjà enregistré
                        }
                        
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
                        try {
                            $supabase->request('POST', 'wheel_logs', $logData, true);
                        } catch (Exception $e) {
                            // Ignorer les erreurs de log
                        }
                        
                        return [
                            'valid' => true,
                            'code' => $wheelCode['code'],
                            'type' => $prize['discount_type'] ?? 'percentage',
                            'value' => floatval($prize['discount_value'] ?? 0),
                            'min_amount' => 0,
                            'is_wheel_code' => true,
                            'prize_id' => $prize['id'],
                            'prize_name' => $prize['name'] ?? 'Gain de la roue',
                            'prize_description' => $prize['description'] ?? '',
                            'prize_color' => $prize['color'] ?? '#667eea'
                        ];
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
                    return ['valid' => false, 'message' => 'Code promo expiré'];
                }
                
                // Vérifier le nombre maximum d'utilisations
                if (isset($coupon['max_usage']) && $coupon['max_usage'] > 0) {
                    $usageCount = intval($coupon['usage_count'] ?? 0);
                    if ($usageCount >= $coupon['max_usage']) {
                        return ['valid' => false, 'message' => 'Code promo épuisé'];
                    }
                }
                
                // Vérifier si cet utilisateur a déjà utilisé ce code
                $existingUsage = $supabase->request('GET', "coupon_usage?coupon_code=eq.$code&user_unique_id=eq.$userUniqueId", null, true);
                
                if (!empty($existingUsage)) {
                    return ['valid' => false, 'message' => 'Vous avez déjà utilisé ce code promo'];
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
                        return ['valid' => false, 'message' => 'Vous avez déjà utilisé ce code promo'];
                    }
                }
                
                // Gérer les différents formats de colonnes
                $discountType = $coupon['type'] ?? $coupon['discount_type'] ?? 'fixed';
                $discountValue = floatval($coupon['value'] ?? $coupon['discount'] ?? 0);
                
                return [
                    'valid' => true,
                    'code' => $coupon['code'],
                    'type' => $discountType,
                    'value' => $discountValue,
                    'min_amount' => floatval($coupon['min_amount'] ?? 0)
                ];
            } else {
                return ['valid' => false, 'message' => 'Code promo invalide'];
            }
        } catch (Exception $e) {
            error_log('Erreur vérification code promo: ' . $e->getMessage());
            return ['valid' => false, 'message' => 'Erreur lors de la vérification du code promo. Veuillez réessayer.'];
        }
    }
}

