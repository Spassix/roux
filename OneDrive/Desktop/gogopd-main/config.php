<?php
/**
 * Configuration Supabase
 * ⚠️ REMPLACEZ LES VALEURS PAR VOS VRAIES CLÉS SUPABASE
 */

// Charger .env en premier (optionnel)
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            // Supprimer les guillemets si présents
            $value = trim($value, '"\'');
            if (!empty($key) && !getenv($key)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }
}

// URL Supabase (priorité: .env > config.php)
// ⚠️ REMPLACEZ PAR VOTRE URL SUPABASE
$supabaseUrl = getenv('SUPABASE_URL') ?: '';
define('SUPABASE_URL', $supabaseUrl);

// Clé anon (publique – utilisée par le site / API) (priorité: .env > config.php)
// ⚠️ REMPLACEZ PAR VOTRE CLÉ ANON
$supabaseAnonKey = getenv('SUPABASE_ANON_KEY') ?: '';
define('SUPABASE_ANON_KEY', $supabaseAnonKey);

// Clé service (ULTRA sensible — admin uniquement) (priorité: .env > config.php)
// ⚠️ REMPLACEZ PAR VOTRE CLÉ SERVICE (NE JAMAIS PARTAGER)
$supabaseServiceKey = getenv('SUPABASE_SERVICE_KEY') ?: '';
define('SUPABASE_SERVICE_KEY', $supabaseServiceKey);

// (⚠️ Déprécié — on ne l'utilise plus)
define('SUPABASE_KEY', SUPABASE_ANON_KEY);


// Telegram Guard
define('TELEGRAM_BYPASS', false); // Mettre true pour désactiver Telegram en développement

// Configuration générale
define('APP_NAME', 'Panel Admin');
define('SESSION_NAME', 'admin_session');
define('SESSION_LIFETIME', 3600 * 24);

// Timezone
date_default_timezone_set('Europe/Paris');

// Clé API backend (auth interne) (priorité: .env > config.php)
$apiSecretKey = getenv('API_SECRET_KEY') ?: '';
if (!defined('API_SECRET_KEY')) {
    define('API_SECRET_KEY', $apiSecretKey);
}

// Debug (désactiver en production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// SSL Verification (désactiver en développement local si problème de certificat)
// ⚠️ Mettre à false uniquement en développement local, JAMAIS en production
define('SUPABASE_SSL_VERIFY', false); // false pour développement local, true pour production
