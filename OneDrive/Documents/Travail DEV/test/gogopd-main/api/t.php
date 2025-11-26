<?php
/**
 * Endpoint pour générer/récupérer le token de session API
 * Utilisé par le wrapper JavaScript
 * Nom obfusqué pour réduire la visibilité
 */

require_once __DIR__ . '/security.php';

// Headers de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Content-Type: application/json; charset=utf-8');

session_start();

// Générer un token de session unique
if (!isset($_SESSION['api_token'])) {
    $_SESSION['api_token'] = bin2hex(random_bytes(32));
    $_SESSION['api_token_time'] = time();
}

// Régénérer le token toutes les 30 minutes
if (time() - $_SESSION['api_token_time'] > 1800) {
    $_SESSION['api_token'] = bin2hex(random_bytes(32));
    $_SESSION['api_token_time'] = time();
}

// Retourner le token (sans exposer d'informations sensibles)
$response = [
    'token' => $_SESSION['api_token'],
    'expires_in' => 1800 - (time() - $_SESSION['api_token_time'])
];

// Ne pas exposer le token complet dans les logs
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

echo json_encode($response);


