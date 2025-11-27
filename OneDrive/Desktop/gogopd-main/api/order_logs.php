<?php
/**
 * API pour enregistrer les logs de commandes
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../supabase_client.php';
require_once __DIR__ . '/../user_identification.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

try {
    $supabase = new SupabaseClient();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['order_text'])) {
        throw new Exception('Texte de commande manquant');
    }
    
    // Récupérer les informations utilisateur
    $userTelegramId = getUserTelegramId();
    $userTelegramUsername = getUserTelegramUsername();
    $userUniqueId = getUserUniqueId();
    
    // Préparer les données du log
    $logData = [
        'order_text' => $data['order_text'],
        'client_first_name' => $data['client_first_name'] ?? null,
        'client_last_name' => $data['client_last_name'] ?? null,
        'client_phone' => $data['client_phone'] ?? null,
        'client_address' => $data['client_address'] ?? null,
        'client_complement' => $data['client_complement'] ?? null,
        'subtotal' => floatval($data['subtotal'] ?? 0),
        'service_fee' => floatval($data['service_fee'] ?? 0),
        'promo_discount' => floatval($data['promo_discount'] ?? 0),
        'promo_code' => $data['promo_code'] ?? null,
        'total' => floatval($data['total'] ?? 0),
        'selected_service' => $data['selected_service'] ?? null,
        'selected_slot' => $data['selected_slot'] ?? null,
        'selected_payment' => $data['selected_payment'] ?? null,
        'user_telegram_id' => $userTelegramId,
        'user_telegram_username' => $userTelegramUsername,
        'user_unique_id' => $userUniqueId,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'created_at' => date('c')
    ];
    
    // Enregistrer le log
    $result = $supabase->request('POST', 'order_logs', $logData, true);
    
    echo json_encode([
        'success' => true,
        'message' => 'Commande enregistrée avec succès'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}


