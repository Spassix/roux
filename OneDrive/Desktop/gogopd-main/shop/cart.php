<?php
// Démarrer la session avant tout output
if (session_status() === PHP_SESSION_NONE) {
session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../user_identification.php';
require_once __DIR__ . '/../telegram_guard.php';
require_once __DIR__ . '/config.php';

// Générer/récupérer l'ID unique de l'utilisateur
$userUniqueId = getUserUniqueId();
$userTelegramId = getUserTelegramId();
$userTelegramUsername = getUserTelegramUsername();

// Vérifier si la maintenance est activée
checkMaintenance();

// Récupérer l'image de fond
$backgroundImage = getBackgroundImage();

// Récupérer l'événement saisonnier actif
$activeEvent = getActiveSeasonalEvent();
$eventName = $activeEvent ? $activeEvent['name'] : null;

// Actions du panier
$action = $_GET['action'] ?? '';
$step = intval($_SESSION['cart_step'] ?? 1);

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $item = [
        'product_id' => $_POST['product_id'],
        'product_name' => $_POST['product_name'],
        'variant_name' => $_POST['variant_name'] ?? '',
        'price' => floatval($_POST['price']),
        'quantity' => intval($_POST['quantity'])
    ];
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $_SESSION['cart'][] = $item;
    $_SESSION['success_message'] = '✅ Produit ajouté au panier avec succès !';
    header('Location: cart.php');
    exit;
}

if ($action === 'remove') {
    $index = intval($_GET['index']);
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        $_SESSION['success_message'] = '✅ Produit retiré du panier';
    }
    header('Location: cart.php');
    exit;
}

if ($action === 'update_quantity') {
    $index = intval($_GET['index']);
    $quantity = intval($_GET['quantity']);
    if (isset($_SESSION['cart'][$index]) && $quantity > 0) {
        $_SESSION['cart'][$index]['quantity'] = $quantity;
        $_SESSION['success_message'] = '✅ Quantité mise à jour';
    }
    header('Location: cart.php');
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    $_SESSION['cart_step'] = 1;
    header('Location: cart.php');
    exit;
}

if ($action === 'set_step') {
    $_SESSION['cart_step'] = intval($_GET['step']);
    header('Location: cart.php');
    exit;
}

// Gérer les étapes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step'])) {
    $_SESSION['cart_step'] = intval($_POST['step']);
    if (isset($_POST['service'])) $_SESSION['selected_service'] = $_POST['service'];
    if (isset($_POST['slot'])) $_SESSION['selected_slot'] = $_POST['slot'];
    if (isset($_POST['payment'])) $_SESSION['selected_payment'] = $_POST['payment'];
    if (isset($_POST['firstName'])) $_SESSION['client_firstName'] = $_POST['firstName'];
    if (isset($_POST['lastName'])) $_SESSION['client_lastName'] = $_POST['lastName'];
    if (isset($_POST['phone'])) $_SESSION['client_phone'] = $_POST['phone'];
    if (isset($_POST['address'])) $_SESSION['client_address'] = $_POST['address'];
    if (isset($_POST['complement'])) $_SESSION['client_complement'] = $_POST['complement'];
    header('Location: cart.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$selectedService = $_SESSION['selected_service'] ?? '';
$selectedSlot = $_SESSION['selected_slot'] ?? '';
$selectedPayment = $_SESSION['selected_payment'] ?? '';
$clientInfo = [
    'firstName' => $_SESSION['client_firstName'] ?? '',
    'lastName' => $_SESSION['client_lastName'] ?? '',
    'phone' => $_SESSION['client_phone'] ?? '',
    'address' => $_SESSION['client_address'] ?? '',
    'complement' => $_SESSION['client_complement'] ?? ''
];

// Calculer le total
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Gérer le code promo
$promoCode = $_SESSION['promo_code'] ?? '';
$promoDiscount = 0;
$promoApplied = false;
$promoError = $_SESSION['promo_error'] ?? '';
$promoSuccess = $_SESSION['promo_success'] ?? '';

// Nettoyer les messages après affichage
unset($_SESSION['promo_error']);
unset($_SESSION['promo_success']);

if (isset($_POST['apply_promo'])) {
    $code = strtoupper(trim($_POST['promo_code'] ?? ''));
    if ($code) {
        try {
            // Utiliser la fonction directe (plus rapide, pas de cURL qui peut timeout)
            require_once __DIR__ . '/functions_promo.php';
            $result = checkPromoCodeDirect($code);
            
            if (isset($result['valid']) && $result['valid']) {
                // Vérifier le montant minimum
                if (isset($result['min_amount']) && $result['min_amount'] > 0 && $subtotal < $result['min_amount']) {
                    $_SESSION['promo_error'] = 'Le montant minimum de ' . number_format($result['min_amount'], 2, ',', ' ') . '€ n\'est pas atteint';
                } else {
                    $_SESSION['promo_code'] = $code;
                    $_SESSION['promo_data'] = $result;
                    $_SESSION['promo_success'] = 'Code promo appliqué avec succès !';
                }
            } else {
                $_SESSION['promo_error'] = isset($result['message']) ? htmlspecialchars($result['message']) : 'Code promo invalide';
            }
        } catch (Exception $e) {
            $_SESSION['promo_error'] = 'Erreur: ' . htmlspecialchars($e->getMessage());
        }
        
        // TOUJOURS rediriger pour éviter le rechargement infini
        header('Location: cart.php');
        exit;
    } else {
        header('Location: cart.php');
        exit;
    }
} elseif (isset($_POST['remove_promo'])) {
    unset($_SESSION['promo_code']);
    unset($_SESSION['promo_data']);
    $promoCode = '';
    $promoDiscount = 0;
    header('Location: cart.php');
    exit;
} elseif (!empty($promoCode) && isset($_SESSION['promo_data'])) {
    // Recalculer la réduction si un code est déjà appliqué
    $promoData = $_SESSION['promo_data'];
    if ($promoData['min_amount'] <= $subtotal) {
        if ($promoData['type'] === 'percentage') {
            $promoDiscount = ($subtotal * $promoData['value']) / 100;
        } else {
            $promoDiscount = $promoData['value'];
        }
        if ($promoDiscount > $subtotal) {
            $promoDiscount = $subtotal;
        }
        $promoApplied = true;
    } else {
        unset($_SESSION['promo_code']);
        unset($_SESSION['promo_data']);
        $promoCode = '';
        $promoDiscount = 0;
        $promoError = 'Le montant minimum n\'est plus atteint';
    }
}

// Récupérer les paramètres du panier
$cartSettings = getSettings('cart');
$defaultSettings = [
    'services' => [
        ['name' => 'Livraison', 'label' => '🚚 Livraison', 'description' => 'Livraison à domicile', 'fee' => 5, 'enabled' => true, 'slots' => ['9h-12h', '12h-15h', '15h-18h', '18h-21h']],
        ['name' => 'Meetup', 'label' => '🤝 Meetup', 'description' => 'Rendez-vous en personne', 'fee' => 0, 'enabled' => true, 'slots' => ['10h', '14h', '16h', '20h']],
        ['name' => 'Envoi', 'label' => '📦 Envoi postal', 'description' => 'Envoi par la poste', 'fee' => 3, 'enabled' => true, 'slots' => ['Envoi sous 24h', 'Envoi sous 48h', 'Envoi express']]
    ],
    'payments' => [
        ['label' => '💵 Espèces', 'enabled' => true],
        ['label' => '💳 Carte bancaire', 'enabled' => true],
        ['label' => '🏦 Virement', 'enabled' => true]
    ],
    'alertEnabled' => false,
    'alertMessage' => '',
    'promosEnabled' => false,
    'contactLinks' => []
];

// Fusionner les settings récupérés avec les valeurs par défaut
if ($cartSettings && is_array($cartSettings)) {
    $settings = array_merge($defaultSettings, $cartSettings);
    // S'assurer que services et payments sont des tableaux
    if (!isset($settings['services']) || !is_array($settings['services'])) {
        $settings['services'] = $defaultSettings['services'];
    }
    if (!isset($settings['payments']) || !is_array($settings['payments'])) {
        $settings['payments'] = $defaultSettings['payments'];
    }
} else {
    $settings = $defaultSettings;
}

$serviceFee = 0;
if ($selectedService) {
    foreach ($settings['services'] ?? [] as $service) {
        if ($service['name'] === $selectedService) {
            $serviceFee = $service['fee'] ?? 0;
            break;
        }
    }
}

$total = $subtotal - $promoDiscount + $serviceFee;
if ($total < 0) {
    $total = 0;
}

// Fonction helper pour les couleurs
function getColor($settings, $category, $property, $default) {
    return $settings['colors'][$category][$property] ?? $default;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier - Boutique</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <?php include __DIR__ . '/components/seasonal-head.php'; ?>
    <style>
        .cart-page {
            padding-top: 6rem;
            padding-bottom: 4rem;
        }
        @media (max-width: 767px) {
            .cart-page {
                padding-top: 5.5rem;
            }
        }
        .progress-steps {
            margin-bottom: 2rem;
        }
        .steps-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }
        .step-item {
            display: flex;
            align-items: center;
        }
        .step-circle {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1rem;
        }
        .step-circle.completed {
            background: #10b981;
            color: #fff;
        }
        .step-circle.active {
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            border: 2px solid rgba(255, 255, 255, 0.5);
        }
        .step-circle.inactive {
            background: rgba(0, 0, 0, 0.7);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .step-label {
            margin-left: 0.5rem;
            color: #fff;
            font-size: 0.875rem;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
        }
        @media (max-width: 640px) {
            .step-label {
                display: none;
            }
            .cart-page {
                padding-top: 5rem;
                padding-bottom: 2rem;
            }
            .cart-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .summary-card {
                position: relative;
                top: 0;
            }
            .step-title {
                font-size: 1.5rem;
                padding: 0.75rem 1rem;
            }
            .cart-item-card {
                flex-direction: column;
            }
            .cart-item-image {
                width: 100%;
                height: 200px;
            }
            .quantity-controls {
                flex-wrap: wrap;
            }
        }
        .step-connector {
            width: 2rem;
            height: 0.125rem;
            background: rgba(55, 65, 81, 1);
            margin: 0 0.5rem;
        }
        .alert-message {
            margin-bottom: 1.5rem;
            padding: 1.25rem 1.5rem;
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.95) 0%, rgba(234, 179, 8, 0.95) 100%);
            border: 3px solid rgba(239, 68, 68, 1);
            border-radius: 0.75rem;
            box-shadow: 0 4px 20px rgba(239, 68, 68, 0.5), 0 0 30px rgba(234, 179, 8, 0.3);
            backdrop-filter: blur(8px);
            animation: pulse-alert 2s ease-in-out infinite;
        }
        .alert-message p {
            color: #fff;
            text-align: center;
            font-weight: 700;
            font-size: 1.125rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5);
            margin: 0;
        }
        @keyframes pulse-alert {
            0%, 100% {
                box-shadow: 0 4px 20px rgba(239, 68, 68, 0.5), 0 0 30px rgba(234, 179, 8, 0.3);
            }
            50% {
                box-shadow: 0 4px 30px rgba(239, 68, 68, 0.7), 0 0 40px rgba(234, 179, 8, 0.5);
            }
        }
        .cart-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }
        @media (min-width: 1024px) {
            .cart-grid {
                grid-template-columns: 2fr 1fr;
            }
        }
        .cart-items {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .cart-item-card {
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid rgba(55, 65, 81, 1);
            border-radius: 0.75rem;
            padding: 1rem;
            display: flex;
            gap: 1rem;
        }
        .cart-item-image {
            width: 6rem;
            height: 6rem;
            border-radius: 0.5rem;
            overflow: hidden;
            background: rgba(30, 41, 59, 1);
            flex-shrink: 0;
        }
        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .cart-item-info {
            flex: 1;
        }
        .cart-item-name {
            font-size: 1.125rem;
            font-weight: 700;
            color: #fff;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            display: inline-block;
            margin-bottom: 0.25rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .cart-item-variant {
            font-size: 0.875rem;
            color: #fff;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            display: inline-block;
            margin-bottom: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .cart-item-price {
            font-weight: 700;
            color: #fff;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            display: inline-block;
            margin-top: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            font-size: 1.125rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-top: 0.75rem;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 0.75rem;
        }
        .quantity-btn {
            width: 2.5rem;
            height: 2.5rem;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 0.5rem;
            color: #fff;
            font-weight: 700;
            font-size: 1.25rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            transition: all 0.3s;
        }
        .quantity-btn:hover {
            background: rgba(0, 0, 0, 1);
            border-color: rgba(255, 255, 255, 0.5);
            transform: scale(1.1);
        }
        .quantity-value {
            color: #fff;
            font-weight: 700;
            min-width: 3rem;
            text-align: center;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 1.125rem;
        }
        .remove-btn {
            margin-left: auto;
            color: rgba(248, 113, 113, 1);
            background: none;
            border: none;
            font-weight: 700;
            cursor: pointer;
        }
        .remove-btn:hover {
            color: rgba(252, 165, 165, 1);
        }
        .summary-card {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 0.75rem;
            padding: 1.5rem;
            position: sticky;
            top: 6rem;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
        }
        .summary-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #fff;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(8px);
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            display: inline-block;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        .promo-section {
            margin-bottom: 1rem;
        }
        .promo-input-group {
            display: flex;
            gap: 0.5rem;
        }
        .promo-input {
            flex: 1;
            padding: 0.75rem 1rem;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 0.5rem;
            color: #fff;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .promo-input::placeholder {
            color: #9ca3af;
        }
        .promo-btn {
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 700;
            font-size: 0.875rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            cursor: pointer;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            color: #fff;
            transition: all 0.3s;
        }
        .promo-btn:hover {
            background: rgba(0, 0, 0, 1);
            border-color: rgba(255, 255, 255, 0.5);
        }
        .summary-totals {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            color: #fff;
            margin-bottom: 1rem;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            margin-bottom: 0.5rem;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .summary-total {
            font-size: 1.5rem;
            font-weight: 700;
            color: rgba(34, 197, 94, 1);
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(8px);
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            margin-top: 0.5rem;
            border-top: 2px solid rgba(34, 197, 94, 0.5);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        }
        .action-button {
            width: 100%;
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: all 0.3s;
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            backdrop-filter: blur(8px);
        }
        .action-button-primary {
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .action-button-primary:hover {
            background: rgba(0, 0, 0, 1);
            border-color: rgba(255, 255, 255, 0.5);
        }
        .action-button-secondary {
            margin-top: 0.5rem;
            background: transparent;
            color: rgba(248, 113, 113, 1);
        }
        .action-button-secondary:hover {
            color: rgba(252, 165, 165, 1);
        }
        .step-content {
            max-width: 42rem;
            margin: 0 auto;
        }
        .step-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #fff;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(8px);
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            display: inline-block;
            margin-bottom: 1.5rem;
        }
        .service-card {
            padding: 1.5rem;
            border-radius: 0.75rem;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            cursor: pointer;
            border: 2px solid rgba(255, 255, 255, 0.2);
            color: #fff;
            margin-bottom: 1rem;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
        }
        .service-card.selected {
            border-color: #fff;
        }
        .service-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .service-name {
            font-size: 1.25rem;
            font-weight: 700;
            color: #fff;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            display: inline-block;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            margin-bottom: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .service-fee {
            font-weight: 700;
            color: #fff;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            display: inline-block;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            font-size: 1.125rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .service-description {
            font-size: 0.875rem;
            color: #fff;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            display: inline-block;
            margin-top: 0.75rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            line-height: 1.6;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .slots-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        .slot-button {
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-weight: 700;
            border: 2px solid;
            cursor: pointer;
        }
        .slot-button.selected {
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(8px);
        }
        .slot-button.unselected {
            background: rgba(0, 0, 0, 0.7);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(4px);
        }
        .slot-button.unselected:hover {
            background: rgba(0, 0, 0, 0.9);
            border-color: rgba(255, 255, 255, 0.5);
        }
        .form-card {
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid rgba(55, 65, 81, 1);
            border-radius: 0.75rem;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        .form-label {
            display: block;
            color: #fff;
            font-size: 0.875rem;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            padding: 0.25rem 0.75rem;
            border-radius: 0.25rem;
            display: inline-block;
            margin-bottom: 0.5rem;
        }
        .form-input,
        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: rgba(30, 41, 59, 1);
            border: 1px solid rgba(55, 65, 81, 1);
            border-radius: 0.5rem;
            color: #fff;
        }
        .form-input::placeholder,
        .form-select::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        .payment-options {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .payment-button {
            width: 100%;
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-weight: 700;
            border: 2px solid;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .payment-button.selected {
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(8px);
        }
        .payment-button.unselected {
            background: rgba(0, 0, 0, 0.7);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(4px);
        }
        .payment-button.unselected:hover {
            background: rgba(0, 0, 0, 0.9);
            border-color: rgba(255, 255, 255, 0.5);
        }
        .navigation-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        .nav-button {
            flex: 1;
            padding: 0.75rem;
            border-radius: 0.5rem;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: all 0.3s;
        }
        .nav-button-back {
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            backdrop-filter: blur(8px);
        }
        .nav-button-back:hover {
            background: rgba(0, 0, 0, 1);
            border-color: rgba(255, 255, 255, 0.5);
        }
        .nav-button-continue {
            background: rgba(0, 0, 0, 0.9);
            color: #fff;
            backdrop-filter: blur(8px);
        }
        .nav-button-continue:hover {
            background: rgba(0, 0, 0, 1);
            border-color: rgba(255, 255, 255, 0.5);
        }
        .nav-button-continue:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: rgba(0, 0, 0, 0.5);
        }
        .empty-cart {
            text-align: center;
            padding: 4rem 1rem;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            border-radius: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
        }
        .empty-cart p {
            color: #fff;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(12px);
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            display: inline-block;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-weight: 700;
        }
        .recap-section {
            margin-bottom: 1.5rem;
        }
        .recap-title {
            font-weight: 700;
            color: #fff;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            padding: 0.25rem 0.75rem;
            border-radius: 0.25rem;
            display: inline-block;
            margin-bottom: 0.5rem;
        }
        .recap-item {
            color: #fff;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            padding: 0.25rem 0.75rem;
            border-radius: 0.25rem;
            display: inline-block;
            margin-bottom: 0.25rem;
        }
        <?php if ($backgroundImage): ?>
        body {
            background-image: url('<?php echo htmlspecialchars($backgroundImage); ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }
        .cosmic-bg {
            background-image: url('<?php echo htmlspecialchars($backgroundImage); ?>');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
        }
        .cosmic-bg::before {
            background: rgba(15, 23, 42, 0.2);
        }
        <?php endif; ?>
    </style>
    <script src="devtools_blocker.js"></script>
    <script src="assets/js/loading.js"></script>
</head>
<body class="<?php echo $eventName ? 'seasonal-' . normalizeEventName($eventName) : ''; ?>" 
      <?php if ($eventName): ?>data-seasonal-event="<?php echo htmlspecialchars($eventName); ?>"<?php endif; ?>>
    <?php include __DIR__ . '/components/header.php'; ?>
    
    <div class="cosmic-bg cart-page">
        <div class="max-w-6xl mx-auto px-4">
            <?php if (empty($cart) && $step === 1): ?>
                <div class="empty-cart">
                    <div style="background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(55, 65, 81, 1); border-radius: 0.75rem; padding: 2rem;">
                        <p>🛒 Votre panier est vide</p>
                        <a href="products.php" style="display: inline-block; padding: 0.75rem 1.5rem; background: #fff; color: #000; border-radius: 0.5rem; text-decoration: none; font-weight: 700; margin-top: 1rem;">
                            Continuer mes achats
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Progress Steps -->
                <div class="progress-steps">
                    <div class="steps-container">
                        <?php 
                        $steps = ['Panier', 'Service', 'Informations', 'Récapitulatif'];
                        foreach ($steps as $index => $label): 
                            $stepNum = $index + 1;
                            $class = $step > $stepNum ? 'completed' : ($step === $stepNum ? 'active' : 'inactive');
                        ?>
                            <div class="step-item">
                                <div class="step-circle <?php echo $class; ?>">
                                    <?php echo $step > $stepNum ? '✓' : $stepNum; ?>
                                </div>
                                <span class="step-label"><?php echo $label; ?></span>
                                <?php if ($index < count($steps) - 1): ?>
                                    <div class="step-connector"></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Messages de succès/erreur -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert-message" style="background: rgba(20, 83, 45, 0.5); border: 1px solid rgba(34, 197, 94, 0.5);">
                        <p style="color: rgba(74, 222, 128, 1);"><?php echo htmlspecialchars($_SESSION['success_message']); ?></p>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <!-- Alert Message -->
                <?php if (!empty($settings['alertEnabled']) && !empty($settings['alertMessage'])): ?>
                    <div class="alert-message" style="position: relative; z-index: 40;">
                        <p style="display: flex; align-items: center; justify-content: center; gap: 0.75rem;">
                            <span style="font-size: 1.5rem; filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.5));">⚠️</span>
                            <span><?php echo htmlspecialchars($settings['alertMessage']); ?></span>
                        </p>
                    </div>
        <?php endif; ?>
        
                <!-- ÉTAPE 1 : PANIER -->
                <?php if ($step === 1): ?>
                    <div class="cart-grid">
                        <div class="cart-items">
                            <h1 class="step-title">Mon Panier (<?php echo count($cart); ?>)</h1>
                            
                            <?php 
                            $categories = getCategories();
                            foreach ($cart as $index => $item): 
                                $itemTotal = $item['price'] * $item['quantity'];
                                $product = getProduct($item['product_id']);
                                
                                // Construire les médias (priorité: photo_url, puis les autres)
                                $allMedias = [];
                                if (!empty($product['photo_url'])) {
                                    $allMedias[] = $product['photo_url'];
                                }
                                if (!empty($product['photo']) && !in_array($product['photo'], $allMedias)) {
                                    $allMedias[] = $product['photo'];
                                }
                                if (!empty($product['image']) && !in_array($product['image'], $allMedias)) {
                                    $allMedias[] = $product['image'];
                                }
                                if (!empty($product['medias']) && is_array($product['medias'])) {
                                    foreach ($product['medias'] as $media) {
                                        if ($media && !in_array($media, $allMedias)) {
                                            $allMedias[] = $media;
                                        }
                                    }
                                }
                                
                                // Pour la carte, chercher une photo (pas vidéo)
                                $image = null;
                                foreach ($allMedias as $media) {
                                    if ($media && !preg_match('/\.(mp4|webm|mov|MOV|avi|mkv|m4v|3gp)$/i', $media)) {
                                        $image = $media;
                                        break;
                                    }
                                }
                                if (!$image && !empty($allMedias)) {
                                    $image = $allMedias[0];
                                }
                                
                                // Trouver le nom de la catégorie pour l'afficher à la place de l'emoji
                                $categoryName = null;
                                $productCategory = $product['category'] ?? $product['category_id'] ?? null;
                                if ($productCategory !== null) {
                                    // Chercher par ID (UUID)
                                    $cat = array_filter($categories, function($c) use ($productCategory) {
                                        return (string)$c['id'] === (string)$productCategory;
                                    });
                                    if (!empty($cat)) {
                                        $catData = reset($cat);
                                        $categoryName = $catData['name'] ?? null;
                                    } else {
                                        // Si pas trouvé par ID, chercher par nom
                                        $cat = array_filter($categories, fn($c) => $c['name'] === $productCategory);
                                        if (!empty($cat)) {
                                            $catData = reset($cat);
                                            $categoryName = $catData['name'] ?? null;
                                        }
                                    }
                                    // Vérifier si c'est un UUID (format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx)
                                    if ($categoryName) {
                                        $isUUIDPattern = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $categoryName);
                                        if ($isUUIDPattern || $categoryName === $productCategory || $categoryName === (string)$productCategory) {
                                            $categoryName = null;
                                        }
                                    }
                                }
                            ?>
                                <div class="cart-item-card neon-border">
                                    <div class="cart-item-image">
                                        <?php if ($image): ?>
                                            <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                        <?php else: ?>
                                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: rgba(30, 41, 59, 1); padding: 1rem;">
                                                <?php if ($categoryName): ?>
                                                    <div style="color: #fff; font-size: 0.875rem; font-weight: 600; text-align: center; line-height: 1.4;">
                                                        <?php echo htmlspecialchars($categoryName); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
            </div>
                                    <div class="cart-item-info">
                                        <div class="cart-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                        <?php if (!empty($item['variant_name'])): ?>
                                            <div class="cart-item-variant"><?php echo htmlspecialchars($item['variant_name']); ?></div>
                        <?php endif; ?>
                                        <div class="cart-item-price"><?php echo number_format($itemTotal, 2, ',', ' '); ?>€</div>
                                        
                                        <div class="quantity-controls">
                                            <a href="cart.php?action=update_quantity&index=<?php echo $index; ?>&quantity=<?php echo max(1, $item['quantity'] - 1); ?>" class="quantity-btn">-</a>
                                            <span class="quantity-value"><?php echo $item['quantity']; ?></span>
                                            <a href="cart.php?action=update_quantity&index=<?php echo $index; ?>&quantity=<?php echo $item['quantity'] + 1; ?>" class="quantity-btn">+</a>
                                            <a href="cart.php?action=remove&index=<?php echo $index; ?>" class="remove-btn">🗑️ Supprimer</a>
                    </div>
                    </div>
                </div>
            <?php endforeach; ?>
                        </div>

                        <div class="summary-card neon-border" data-subtotal="<?php echo $subtotal; ?>">
                            <h2 class="summary-title">Résumé</h2>
                            
                            <?php if (!empty($settings['promosEnabled'])): ?>
                            <div class="promo-section">
                                <?php if ($promoApplied): ?>
                                    <div style="margin-bottom: 0.5rem; padding: 0.5rem; background: rgba(34, 197, 94, 0.2); border: 1px solid rgba(74, 222, 128, 0.5); border-radius: 0.5rem;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                                            <span style="color: rgba(74, 222, 128, 1); font-size: 0.875rem; font-weight: 600; flex: 1;">
                                                ✅ Code: <span id="applied-promo-code"><?php echo htmlspecialchars($promoCode); ?></span>
                                            </span>
                                            <button type="button" 
                                                    onclick="copyPromoCode('<?php echo htmlspecialchars($promoCode); ?>')"
                                                    id="copy-promo-code-btn"
                                                    style="padding: 0.375rem 0.75rem; background: rgba(74, 222, 128, 0.3); color: rgba(74, 222, 128, 1); border: 1px solid rgba(74, 222, 128, 0.5); border-radius: 0.375rem; cursor: pointer; font-size: 0.75rem; font-weight: 600; white-space: nowrap; transition: all 0.3s;"
                                                    onmouseover="this.style.background='rgba(74, 222, 128, 0.5)'"
                                                    onmouseout="this.style.background='rgba(74, 222, 128, 0.3)'">
                                                📋 Copier
                                            </button>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="remove_promo" value="1">
                                                <button type="submit" style="background: none; border: none; color: rgba(248, 113, 113, 1); cursor: pointer; font-size: 0.875rem; padding: 0.25rem;">✕</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <form method="POST" class="promo-input-group">
                                        <input type="text" 
                                               name="promo_code" 
                                               value="<?php echo htmlspecialchars($promoCode); ?>"
                                               placeholder="Code promo"
                                               class="promo-input"
                                               style="text-transform: uppercase;"
                                               oninput="this.value = this.value.toUpperCase();">
                                        <button type="submit" name="apply_promo" class="promo-btn">Appliquer</button>
                                    </form>
                                    <?php if ($promoError): ?>
                                        <div style="margin-top: 0.5rem; padding: 0.5rem; background: rgba(127, 29, 29, 0.2); border: 1px solid rgba(239, 68, 68, 0.5); border-radius: 0.5rem;">
                                            <span style="color: rgba(248, 113, 113, 1); font-size: 0.75rem;"><?php echo htmlspecialchars($promoError); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($promoSuccess): ?>
                                        <div style="margin-top: 0.5rem; padding: 0.5rem; background: rgba(34, 197, 94, 0.2); border: 1px solid rgba(74, 222, 128, 0.5); border-radius: 0.5rem;">
                                            <span style="color: rgba(74, 222, 128, 1); font-size: 0.75rem;"><?php echo htmlspecialchars($promoSuccess); ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="summary-totals">
                                <div class="summary-row">
                                    <span>Sous-total</span>
                                    <span style="font-weight: 700;"><?php echo number_format($subtotal, 2, ',', ' '); ?>€</span>
                                </div>
                                <?php if ($promoDiscount > 0): ?>
                                    <div class="summary-row" style="color: rgba(74, 222, 128, 1);">
                                        <span>Réduction (<?php echo htmlspecialchars($promoCode); ?>)</span>
                                        <span style="font-weight: 700;">-<?php echo number_format($promoDiscount, 2, ',', ' '); ?>€</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Bouton Roue de la chance -->
                            <div id="wheel-button-container" style="margin: 1.5rem 0; display: none;">
                                <button type="button" id="wheel-trigger-btn" class="action-button" style="background: linear-gradient(135deg, #FF6B6B 0%, #FFD93D 50%, #6BCF7F 100%); color: #000; font-weight: 700; font-size: 1.125rem; padding: 1rem 2rem; border: none; border-radius: 0.75rem; cursor: pointer; box-shadow: 0 4px 20px rgba(255, 215, 0, 0.4); transition: all 0.3s; width: 100%;">
                                    🎡 Tourner la roue de la chance !
                                </button>
                            </div>

                            <form method="POST" action="cart.php">
                                <input type="hidden" name="step" value="2">
                                <button type="submit" class="action-button action-button-primary">
                                    Continuer →
                                </button>
                            </form>

                            <a href="cart.php?action=clear" class="action-button action-button-secondary" style="text-align: center; text-decoration: none; display: block;">
                                Vider le panier
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- ÉTAPE 2 : SERVICE -->
                <?php if ($step === 2): ?>
                    <div class="step-content">
                        <h1 class="step-title">Choisissez votre service</h1>

                        <form method="POST" action="cart.php">
                            <input type="hidden" name="step" value="3">
                            
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <?php 
                                $hasServices = false;
                                foreach ($settings['services'] ?? [] as $service): 
                                    // Vérifier si le service est activé (enabled peut être bool ou int)
                                    $isEnabled = isset($service['enabled']) && ($service['enabled'] === true || $service['enabled'] === 1 || $service['enabled'] === '1');
                                    if (!$isEnabled) continue;
                                    $hasServices = true;
                                    $isSelected = $selectedService === $service['name'];
                                ?>
                                    <div class="service-card <?php echo $isSelected ? 'selected' : ''; ?>" 
                                         data-service-name="<?php echo htmlspecialchars($service['name']); ?>"
                                         onclick="selectService('<?php echo htmlspecialchars($service['name']); ?>', <?php echo htmlspecialchars(json_encode($service['slots'] ?? [])); ?>);">
                                        <input type="radio" 
                                               name="service" 
                                               id="service_<?php echo $service['name']; ?>" 
                                               value="<?php echo htmlspecialchars($service['name']); ?>" 
                                               <?php echo $isSelected ? 'checked' : ''; ?>
                                               style="display: none;">
                                        <div class="service-header">
                                            <h3 class="service-name"><?php echo htmlspecialchars($service['label'] ?? $service['name']); ?></h3>
                                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                <?php if (!empty($service['fee']) && $service['fee'] > 0): ?>
                                                    <span class="service-fee">+<?php echo number_format($service['fee'], 2, ',', ' '); ?>€</span>
                                                <?php endif; ?>
                                                <?php if ($isSelected): ?>
                                                    <span style="font-size: 1.5rem;">✓</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if (!empty($service['description'])): ?>
                                            <p class="service-description"><?php echo htmlspecialchars($service['description']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if (!$hasServices): ?>
                                    <div style="padding: 2rem; text-align: center; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 0.5rem;">
                                        <p style="color: #fff; background: rgba(239, 68, 68, 0.9); backdrop-filter: blur(8px); padding: 1rem 1.5rem; border-radius: 0.5rem; border: 2px solid rgba(255, 255, 255, 0.3); font-weight: 600; font-size: 1rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5);">
                                            ⚠️ Aucun service de livraison disponible pour le moment. Veuillez contacter l'administrateur.
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Conteneur pour les créneaux horaires (affiché dynamiquement) -->
                            <div id="slots-container" style="margin-top: 1.5rem; display: none;">
                                <!-- Message de sélection de créneau -->
                                <div style="background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 1rem; padding: 1.5rem; margin-bottom: 1.5rem;">
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <span style="font-size: 1.5rem;">⏰</span>
                                        <h3 style="color: #fff; font-size: 1.125rem; font-weight: 600; margin: 0;">Choisissez vos horaires</h3>
                                    </div>
                                </div>
                                
                                <!-- Créneaux (seront générés dynamiquement) -->
                                <div class="slots-grid" id="slots-grid"></div>
                            </div>
                            
                            <!-- Afficher les horaires si un service est déjà sélectionné au chargement -->
                            <?php if ($selectedService): 
                                $currentService = null;
                                foreach ($settings['services'] ?? [] as $s) {
                                    if ($s['name'] === $selectedService) {
                                        $currentService = $s;
                                        break;
                                    }
                                }
                                if ($currentService && !empty($currentService['slots'])):
                            ?>
                                <script>
                                    // Afficher les horaires au chargement si un service est déjà sélectionné
                                    document.addEventListener('DOMContentLoaded', function() {
                                        selectService('<?php echo htmlspecialchars($selectedService); ?>', <?php echo htmlspecialchars(json_encode($currentService['slots'])); ?>, '<?php echo htmlspecialchars($selectedSlot ?? ''); ?>');
                                    });
                                </script>
                            <?php endif; endif; ?>

                            <div class="navigation-buttons">
                                <a href="cart.php?action=set_step&step=1" class="nav-button nav-button-back">← Retour</a>
                                <button type="submit" class="nav-button nav-button-continue" <?php echo !$selectedService || !$selectedSlot ? 'disabled' : ''; ?>>
                                    Continuer →
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- ÉTAPE 3 : INFORMATIONS CLIENT -->
                <?php if ($step === 3): ?>
                    <div class="step-content">
                        <h1 class="step-title">Vos informations</h1>

                        <form method="POST" action="cart.php" class="form-card neon-border">
                            <input type="hidden" name="step" value="4">
                            <input type="hidden" name="service" value="<?php echo htmlspecialchars($selectedService); ?>">
                            <input type="hidden" name="slot" value="<?php echo htmlspecialchars($selectedSlot); ?>">

                            <div class="form-group-row">
                                <div class="form-group">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" name="firstName" value="<?php echo htmlspecialchars($clientInfo['firstName']); ?>" class="form-input" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" name="lastName" value="<?php echo htmlspecialchars($clientInfo['lastName']); ?>" class="form-input" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Téléphone *</label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($clientInfo['phone']); ?>" class="form-input" required>
                            </div>

                            <?php if ($selectedService !== 'Meetup'): ?>
                                <div class="form-group">
                                    <label class="form-label">Adresse *</label>
                                    <input type="text" name="address" value="<?php echo htmlspecialchars($clientInfo['address']); ?>" class="form-input" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Complément d'adresse</label>
                                    <input type="text" name="complement" value="<?php echo htmlspecialchars($clientInfo['complement']); ?>" class="form-input">
                                </div>
                            <?php endif; ?>

                            <div class="form-group">
                                <label class="form-label">Moyen de paiement *</label>
                                <div class="payment-options">
                                    <?php foreach ($settings['payments'] ?? [] as $payment): 
                                        if (empty($payment['enabled'])) continue;
                                        $isSelected = $selectedPayment === $payment['label'];
                                    ?>
                                        <button type="button" 
                                                class="payment-button <?php echo $isSelected ? 'selected' : 'unselected'; ?>"
                                                onclick="document.getElementById('payment_<?php echo md5($payment['label']); ?>').checked = true; this.closest('.payment-options').querySelectorAll('.payment-button').forEach(b => { b.classList.remove('selected'); b.classList.add('unselected'); }); this.classList.remove('unselected'); this.classList.add('selected');">
                                            <input type="radio" 
                                                   name="payment" 
                                                   id="payment_<?php echo md5($payment['label']); ?>" 
                                                   value="<?php echo htmlspecialchars($payment['label']); ?>" 
                                                   <?php echo $isSelected ? 'checked' : ''; ?>
                                                   required
                                                   style="display: none;">
                                            <span><?php echo htmlspecialchars($payment['label']); ?></span>
                                            <?php if ($isSelected): ?>
                                                <span style="font-size: 1.5rem;">✓</span>
                                            <?php endif; ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="navigation-buttons">
                                <a href="cart.php?action=set_step&step=2" class="nav-button nav-button-back">← Retour</a>
                                <button type="submit" class="nav-button nav-button-continue" 
                                        <?php echo empty($clientInfo['firstName']) || empty($clientInfo['lastName']) || empty($clientInfo['phone']) || empty($selectedPayment) || ($selectedService !== 'Meetup' && empty($clientInfo['address'])) ? 'disabled' : ''; ?>>
                                    Continuer →
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- ÉTAPE 4 : RÉCAPITULATIF -->
                <?php if ($step === 4): ?>
                    <div class="step-content">
                        <h1 class="step-title">Récapitulatif de votre commande</h1>

                        <div class="form-card neon-border">
                            <div class="recap-section">
                                <h3 class="recap-title">👤 Informations client</h3>
                                <div class="recap-item">Nom: <?php echo htmlspecialchars($clientInfo['firstName'] . ' ' . $clientInfo['lastName']); ?></div>
                                <div class="recap-item">Téléphone: <?php echo htmlspecialchars($clientInfo['phone']); ?></div>
                                <?php if ($selectedService !== 'Meetup' && !empty($clientInfo['address'])): ?>
                                    <div class="recap-item">Adresse: <?php echo htmlspecialchars($clientInfo['address']); ?></div>
                                    <?php if (!empty($clientInfo['complement'])): ?>
                                        <div class="recap-item">Complément: <?php echo htmlspecialchars($clientInfo['complement']); ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>

                            <div class="recap-section">
                                <h3 class="recap-title">📦 Produits</h3>
                                <?php foreach ($cart as $item): 
                                    $itemTotal = $item['price'] * $item['quantity'];
                                ?>
                                    <div class="recap-item">
                                        <?php echo htmlspecialchars($item['product_name']); ?> 
                                        <?php if (!empty($item['variant_name'])): ?>
                                            (<?php echo htmlspecialchars($item['variant_name']); ?>)
                                        <?php endif; ?>
                                        x<?php echo $item['quantity']; ?> = <?php echo number_format($itemTotal, 2, ',', ' '); ?>€
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="recap-section">
                                <h3 class="recap-title">🚚 Service</h3>
                                <div class="recap-item"><?php echo htmlspecialchars($selectedService); ?></div>
                                <?php if ($selectedSlot): ?>
                                    <div class="recap-item">Horaire: <?php echo htmlspecialchars($selectedSlot); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="recap-section">
                                <h3 class="recap-title">💳 Paiement</h3>
                                <div class="recap-item"><?php echo htmlspecialchars($selectedPayment); ?></div>
                            </div>

                            <?php 
                            // Afficher la section Roue de la chance si un code promo de la roue est utilisé
                            $wheelPrizeInfo = null;
                            if ($promoApplied && !empty($_SESSION['promo_data']) && isset($_SESSION['promo_data']['is_wheel_code']) && $_SESSION['promo_data']['is_wheel_code']) {
                                $wheelPrizeInfo = $_SESSION['promo_data'];
                            }
                            ?>
                            
                            <?php if ($wheelPrizeInfo): ?>
                            <div class="recap-section" style="background: linear-gradient(135deg, <?php echo htmlspecialchars($wheelPrizeInfo['prize_color'] ?? '#667eea'); ?>20 0%, <?php echo htmlspecialchars($wheelPrizeInfo['prize_color'] ?? '#764ba2'); ?>20 100%); border: 1px solid <?php echo htmlspecialchars($wheelPrizeInfo['prize_color'] ?? '#667eea'); ?>50;">
                                <h3 class="recap-title" style="color: <?php echo htmlspecialchars($wheelPrizeInfo['prize_color'] ?? '#667eea'); ?>;">
                                    🎰 Roue de la chance
                                </h3>
                                <div class="recap-item" style="color: rgba(255, 255, 255, 0.9);">
                                    <div style="margin-bottom: 0.5rem;">
                                        <strong style="color: <?php echo htmlspecialchars($wheelPrizeInfo['prize_color'] ?? '#667eea'); ?>;">
                                            🎁 <?php echo htmlspecialchars($wheelPrizeInfo['prize_name'] ?? 'Gain de la roue'); ?>
                                        </strong>
                                    </div>
                                    <?php if (!empty($wheelPrizeInfo['prize_description'])): ?>
                                        <div style="font-size: 0.875rem; color: rgba(255, 255, 255, 0.7); margin-bottom: 0.5rem;">
                                            <?php echo htmlspecialchars($wheelPrizeInfo['prize_description']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.875rem; color: rgba(255, 255, 255, 0.8);">
                                        Code utilisé: <strong style="color: <?php echo htmlspecialchars($wheelPrizeInfo['prize_color'] ?? '#667eea'); ?>;"><?php echo htmlspecialchars($promoCode); ?></strong>
                                    </div>
                                    <div style="font-size: 0.875rem; color: rgba(255, 255, 255, 0.8); margin-top: 0.25rem;">
                                        Réduction: <strong style="color: rgba(74, 222, 128, 1);">
                                            <?php 
                                            if ($wheelPrizeInfo['type'] === 'percentage') {
                                                echo number_format($wheelPrizeInfo['value'], 0) . '%';
                                            } else {
                                                echo number_format($wheelPrizeInfo['value'], 2, ',', ' ') . '€';
                                            }
                                            ?>
                                        </strong>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="recap-section" style="border-top: 1px solid rgba(55, 65, 81, 1); padding-top: 1rem; margin-top: 1rem;">
                                <div class="summary-totals">
                                    <div class="summary-row">
                                        <span>Sous-total</span>
                                        <span style="font-weight: 700;"><?php echo number_format($subtotal, 2, ',', ' '); ?>€</span>
                                    </div>
                                    <?php if ($serviceFee > 0): ?>
                                        <div class="summary-row">
                                            <span>Frais (<?php echo htmlspecialchars($selectedService); ?>)</span>
                                            <span style="font-weight: 700;"><?php echo number_format($serviceFee, 2, ',', ' '); ?>€</span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="summary-row summary-total">
                                        <span>TOTAL</span>
                                        <span><?php echo number_format($total, 2, ',', ' '); ?>€</span>
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-top: 1rem;">
                                <?php 
                                // Générer le texte de commande (format amélioré)
                                $orderText = "🛒 NOUVELLE COMMANDE\n\n";
                                $orderText .= "👤 Informations client\n";
                                $orderText .= "Nom: " . $clientInfo['firstName'] . " " . $clientInfo['lastName'] . "\n";
                                $orderText .= "Téléphone: " . $clientInfo['phone'] . "\n";
                                if ($selectedService !== 'Meetup' && !empty($clientInfo['address'])) {
                                    $orderText .= "Adresse: " . $clientInfo['address'] . "\n";
                                    if (!empty($clientInfo['complement'])) {
                                        $orderText .= "Complément: " . $clientInfo['complement'] . "\n";
                                    }
                                }
                                $orderText .= "\n📦 Produits\n";
                                foreach ($cart as $item) {
                                    $itemTotal = $item['price'] * $item['quantity'];
                                    $orderText .= $item['product_name'];
                                    if (!empty($item['variant_name'])) {
                                        $orderText .= " (" . $item['variant_name'] . ")";
                                    }
                                    $orderText .= " x" . $item['quantity'] . " = " . number_format($itemTotal, 2, ',', ' ') . "€\n";
                                }
                                $orderText .= "\n🚚 Service\n";
                                $orderText .= $selectedService . "\n";
                                if ($selectedSlot) {
                                    $orderText .= "Horaire: " . $selectedSlot . "\n";
                                }
                                $orderText .= "\n💳 Paiement\n";
                                $orderText .= $selectedPayment . "\n";
                                $orderText .= "\n💰 Total\n";
                                $orderText .= "Sous-total: " . number_format($subtotal, 2, ',', ' ') . "€\n";
                                if ($serviceFee > 0) {
                                    $orderText .= "Frais (" . $selectedService . "): " . number_format($serviceFee, 2, ',', ' ') . "€\n";
                                }
                                $orderText .= "TOTAL: " . number_format($total, 2, ',', ' ') . "€\n";
                                $encodedText = urlencode($orderText);
                                
                                // Afficher les liens de contact
                                $hasContactLinks = false;
                                foreach ($settings['contactLinks'] ?? [] as $link):
                                    $linkServices = $link['services'] ?? [];
                                    if (!empty($linkServices) && !in_array($selectedService, $linkServices)) continue;
                                    $hasContactLinks = true;
                                    
                                    // Construire l'URL - si c'est WhatsApp, utiliser le format WhatsApp, sinon utiliser l'URL directement
                                    $url = $link['url'];
                                    if (stripos($link['name'], 'whatsapp') !== false || stripos($url, 'whatsapp') !== false || stripos($url, 'wa.me') !== false) {
                                        // Format WhatsApp avec texte
                                        if (strpos($url, '?') !== false) {
                                            $url .= '&text=' . $encodedText;
                                        } else {
                                            $url .= '?text=' . $encodedText;
                                        }
                                    } else {
                                        // Pour les autres liens, ajouter le texte en paramètre
                                        if (strpos($url, '?') !== false) {
                                            $url .= '&text=' . $encodedText;
                                        } else {
                                            $url .= '?text=' . $encodedText;
                                        }
                                    }
                                ?>
                                    <a href="<?php echo htmlspecialchars($url); ?>" 
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="action-button action-button-primary"
                                       style="text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                                        <span>📱</span>
                                        <span>Envoyer via <?php echo htmlspecialchars($link['name']); ?></span>
                                    </a>
                                <?php endforeach; ?>
                                
                                <button onclick="copyOrderToClipboard()" class="action-button" style="background: rgba(55, 65, 81, 1); color: #fff; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                                    <span>📋</span>
                                    <span>Copier la commande</span>
                                </button>
                                
                                <script>
                                    // Stocker le texte de commande pour la fonction de copie
                                    const orderTextToCopy = <?php echo json_encode($orderText, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
                                    
                                    // Fonction pour copier la commande dans le presse-papiers et l'enregistrer
                                    function copyOrderToClipboard() {
                                        if (navigator.clipboard && orderTextToCopy) {
                                            navigator.clipboard.writeText(orderTextToCopy).then(() => {
                                                // Enregistrer le log de commande
                                                logOrderCopy();
                                                alert('✅ Commande copiée dans le presse-papiers !');
                                            }).catch(() => {
                                                // Fallback si clipboard API échoue
                                                const textArea = document.createElement('textarea');
                                                textArea.value = orderTextToCopy;
                                                textArea.style.position = 'fixed';
                                                textArea.style.opacity = '0';
                                                document.body.appendChild(textArea);
                                                textArea.select();
                                                try {
                                                    document.execCommand('copy');
                                                    // Enregistrer le log de commande
                                                    logOrderCopy();
                                                    alert('✅ Commande copiée dans le presse-papiers !');
                                                } catch (err) {
                                                    alert('❌ Erreur lors de la copie');
                                                }
                                                document.body.removeChild(textArea);
                                            });
                                        } else {
                                            alert('❌ Fonction non disponible sur ce navigateur');
                                        }
                                    }
                                    
                                    // Fonction pour enregistrer le log de commande
                                    function logOrderCopy() {
                                        const orderData = {
                                            order_text: orderTextToCopy,
                                            client_first_name: '<?php echo addslashes($clientInfo['firstName'] ?? ''); ?>',
                                            client_last_name: '<?php echo addslashes($clientInfo['lastName'] ?? ''); ?>',
                                            client_phone: '<?php echo addslashes($clientInfo['phone'] ?? ''); ?>',
                                            client_address: '<?php echo addslashes($clientInfo['address'] ?? ''); ?>',
                                            client_complement: '<?php echo addslashes($clientInfo['complement'] ?? ''); ?>',
                                            subtotal: <?php echo $subtotal; ?>,
                                            service_fee: <?php echo $serviceFee; ?>,
                                            promo_discount: <?php echo $promoDiscount; ?>,
                                            promo_code: '<?php echo addslashes($promoCode ?? ''); ?>',
                                            total: <?php echo $total; ?>,
                                            selected_service: '<?php echo addslashes($selectedService ?? ''); ?>',
                                            selected_slot: '<?php echo addslashes($selectedSlot ?? ''); ?>',
                                            selected_payment: '<?php echo addslashes($selectedPayment ?? ''); ?>'
                                        };
                                        
                                        // Envoyer les données au serveur (en arrière-plan, ne pas bloquer)
                                        fetch('../api/order_logs.php', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json'
                                            },
                                            body: JSON.stringify(orderData)
                                        }).catch(err => {
                                            // Ignorer les erreurs silencieusement pour ne pas perturber l'utilisateur
                                            console.error('Erreur enregistrement log commande:', err);
                                        });
                                    }
                                </script>
                            </div>

                            <a href="cart.php?action=set_step&step=3" class="nav-button nav-button-back" style="margin-top: 1rem; text-align: center; text-decoration: none; display: block;">
                                ← Retour
                            </a>
                        </div>
            </div>
        <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Fonction pour sélectionner un service et afficher ses horaires
        function selectService(serviceName, slots, selectedSlot = '') {
            // Sélectionner visuellement le service
            document.querySelectorAll('.service-card').forEach(card => {
                card.classList.remove('selected');
                const checkmark = card.querySelector('.service-header span[style*="font-size: 1.5rem"]');
                if (checkmark) checkmark.remove();
            });
            
            const selectedCard = document.querySelector(`[data-service-name="${serviceName}"]`);
            if (selectedCard) {
                selectedCard.classList.add('selected');
                const radio = document.getElementById(`service_${serviceName}`);
                if (radio) radio.checked = true;
                
                // Ajouter la coche visuelle
                const header = selectedCard.querySelector('.service-header > div');
                if (header && !header.querySelector('span[style*="font-size: 1.5rem"]')) {
                    const checkmark = document.createElement('span');
                    checkmark.style.cssText = 'font-size: 1.5rem;';
                    checkmark.textContent = '✓';
                    header.appendChild(checkmark);
                }
            }
            
            // Afficher ou masquer les horaires
            const slotsContainer = document.getElementById('slots-container');
            const slotsGrid = document.getElementById('slots-grid');
            
            if (!slots || slots.length === 0) {
                slotsContainer.style.display = 'none';
                // Désactiver le bouton continuer si pas de créneaux
                updateContinueButton();
                return;
            }
            
            // Afficher le conteneur
            slotsContainer.style.display = 'block';
            
            // Générer les boutons de créneaux
            slotsGrid.innerHTML = '';
            slots.forEach(slot => {
                const isSelected = selectedSlot === slot;
                const slotId = 'slot_' + btoa(slot).replace(/[^a-zA-Z0-9]/g, '');
                
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'slot-button ' + (isSelected ? 'selected' : 'unselected');
                button.innerHTML = `
                    <input type="radio" 
                           name="slot" 
                           id="${slotId}" 
                           value="${slot.replace(/"/g, '&quot;')}" 
                           ${isSelected ? 'checked' : ''}
                           style="display: none;">
                    ${slot.replace(/</g, '&lt;').replace(/>/g, '&gt;')}
                `;
                
                button.onclick = function() {
                    document.getElementById(slotId).checked = true;
                    slotsGrid.querySelectorAll('.slot-button').forEach(b => {
                        b.classList.remove('selected');
                        b.classList.add('unselected');
                    });
                    this.classList.remove('unselected');
                    this.classList.add('selected');
                    updateContinueButton();
                };
                
                slotsGrid.appendChild(button);
            });
            
            // Mettre à jour le bouton continuer
            updateContinueButton();
        }
        
        // Fonction pour mettre à jour l'état du bouton continuer
        function updateContinueButton() {
            const serviceSelected = document.querySelector('input[name="service"]:checked');
            const slotSelected = document.querySelector('input[name="slot"]:checked');
            const continueBtn = document.querySelector('.nav-button-continue');
            
            if (continueBtn) {
                if (serviceSelected && slotSelected) {
                    continueBtn.disabled = false;
                } else {
                    continueBtn.disabled = true;
                }
            }
        }
        
        // Écouter les changements de sélection de créneau
        document.addEventListener('change', function(e) {
            if (e.target.name === 'slot') {
                updateContinueButton();
            }
        });
        
        // Activer le bouton Continuer quand les champs du formulaire sont remplis (étape 3)
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form[action="cart.php"]');
            if (form && form.querySelector('input[name="step"][value="4"]')) {
                const continueBtn = form.querySelector('button.nav-button-continue');
                if (!continueBtn) return;
                
                // Fonction pour vérifier si le formulaire est valide
                function checkFormValidity() {
                    const firstName = form.querySelector('input[name="firstName"]')?.value.trim() || '';
                    const lastName = form.querySelector('input[name="lastName"]')?.value.trim() || '';
                    const phone = form.querySelector('input[name="phone"]')?.value.trim() || '';
                    const payment = form.querySelector('input[name="payment"]:checked');
                    const address = form.querySelector('input[name="address"]');
                    const service = form.querySelector('input[name="service"]')?.value;
                    
                    let isValid = firstName.length > 0 && lastName.length > 0 && phone.length > 0 && payment !== null;
                    
                    // Si ce n'est pas Meetup, l'adresse est requise
                    if (address && service !== 'Meetup') {
                        isValid = isValid && address.value.trim().length > 0;
                    }
                    
                    continueBtn.disabled = !isValid;
                    if (isValid) {
                        continueBtn.style.opacity = '1';
                        continueBtn.style.cursor = 'pointer';
                    } else {
                        continueBtn.style.opacity = '0.5';
                        continueBtn.style.cursor = 'not-allowed';
                    }
                }
                
                // Écouter les changements sur tous les champs texte
                form.querySelectorAll('input[type="text"], input[type="tel"]').forEach(input => {
                    input.addEventListener('input', checkFormValidity);
                    input.addEventListener('keyup', checkFormValidity);
                    input.addEventListener('paste', function() {
                        setTimeout(checkFormValidity, 10);
                    });
                });
                
                // Écouter les changements sur les boutons de paiement
                form.querySelectorAll('input[name="payment"]').forEach(radio => {
                    radio.addEventListener('change', checkFormValidity);
                    radio.addEventListener('click', checkFormValidity);
                });
                
                // Écouter les clics sur les boutons de paiement personnalisés
                form.querySelectorAll('.payment-button').forEach(button => {
                    button.addEventListener('click', function() {
                        setTimeout(checkFormValidity, 50);
                    });
                });
                
                // Vérifier au chargement
                checkFormValidity();
                
                // Vérifier périodiquement (fallback)
                setInterval(checkFormValidity, 500);
            }
        });
        
        function copyOrder() {
            const orderText = `<?php echo addslashes($orderText); ?>`;
            navigator.clipboard.writeText(orderText).then(() => {
                alert('✅ Commande copiée dans le presse-papiers !');
            });
        }
        
        // Envoyer l'ID utilisateur unique au serveur si disponible
        (function() {
            // Récupérer l'ID Telegram depuis window.Telegram.WebApp si disponible
            let telegramUserId = null;
            let telegramUsername = null;
            
            if (typeof window.Telegram !== 'undefined' && window.Telegram.WebApp) {
                const initData = window.Telegram.WebApp.initDataUnsafe;
                if (initData && initData.user) {
                    telegramUserId = initData.user.id.toString();
                    telegramUsername = initData.user.username || initData.user.first_name || null;
                }
            }
            
            // Stocker dans localStorage pour persistance
            if (telegramUserId) {
                localStorage.setItem('tg_user_id', telegramUserId);
                if (telegramUsername) {
                    localStorage.setItem('tg_username', telegramUsername);
                }
            }
            
            // Envoyer au serveur via une requête silencieuse
            if (telegramUserId) {
                fetch('?tg_user_id=' + encodeURIComponent(telegramUserId) + 
                      (telegramUsername ? '&tg_username=' + encodeURIComponent(telegramUsername) : ''), {
                    method: 'GET',
                    credentials: 'include'
                }).catch(() => {
                    // Ignorer les erreurs silencieusement
                });
            }
        })();
    </script>
    <script src="assets/js/wheel.js"></script>
    <script>
        // Fonction pour copier le code promo dans le panier
        function copyPromoCode(code) {
            navigator.clipboard.writeText(code).then(() => {
                const btn = document.getElementById('copy-promo-code-btn');
                if (btn) {
                    const originalText = btn.innerHTML;
                    btn.innerHTML = '✅ Copié !';
                    btn.style.background = 'rgba(16, 185, 129, 0.5)';
                    btn.style.color = '#fff';
                    setTimeout(() => {
                        btn.innerHTML = originalText;
                        btn.style.background = 'rgba(74, 222, 128, 0.3)';
                        btn.style.color = 'rgba(74, 222, 128, 1)';
                    }, 2000);
                }
            }).catch(err => {
                console.error('Erreur lors de la copie:', err);
                // Fallback pour les navigateurs plus anciens
                const textArea = document.createElement('textarea');
                textArea.value = code;
                textArea.style.position = 'fixed';
                textArea.style.opacity = '0';
                document.body.appendChild(textArea);
                textArea.select();
                try {
                    document.execCommand('copy');
                    const btn = document.getElementById('copy-promo-code-btn');
                    if (btn) {
                        const originalText = btn.innerHTML;
                        btn.innerHTML = '✅ Copié !';
                        btn.style.background = 'rgba(16, 185, 129, 0.5)';
                        btn.style.color = '#fff';
                        setTimeout(() => {
                            btn.innerHTML = originalText;
                            btn.style.background = 'rgba(74, 222, 128, 0.3)';
                            btn.style.color = 'rgba(74, 222, 128, 1)';
                        }, 2000);
                    }
                } catch (err) {
                    alert('Impossible de copier. Code: ' + code);
                }
                document.body.removeChild(textArea);
            });
        }
    </script>
    <?php include __DIR__ . '/components/seasonal-scripts.php'; ?>
</body>
</html>
