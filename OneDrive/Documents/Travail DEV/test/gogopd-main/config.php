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


// Telegram Guard (DÉSACTIVÉ - Site web standard)
define('TELEGRAM_BYPASS', true); // Désactivé car site web standard (pas Telegram Mini App)

// SSL Verification (pour le développement local uniquement)
// ⚠️ Mettre à false uniquement en développement local si vous avez des problèmes de certificat SSL
// ⚠️ NE JAMAIS mettre à false en production !
$disableSslVerify = getenv('SUPABASE_DISABLE_SSL_VERIFY') === 'true' || getenv('SUPABASE_DISABLE_SSL_VERIFY') === '1';
define('SUPABASE_DISABLE_SSL_VERIFY', $disableSslVerify);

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
// Détecter si on est en production (via variable d'environnement ou hostname)
$isProduction = getenv('APP_ENV') === 'production' 
    || getenv('APP_ENV') === 'prod'
    || (isset($_SERVER['HTTP_HOST']) && !in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1']) && strpos($_SERVER['HTTP_HOST'], 'localhost:') === false);

if ($isProduction) {
    // PRODUCTION: Ne pas afficher les erreurs, mais les logger
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
} else {
    // DÉVELOPPEMENT: Afficher les erreurs
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
}
