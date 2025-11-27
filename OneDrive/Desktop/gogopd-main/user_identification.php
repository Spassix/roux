<?php
/**
 * Système d'identification unique des utilisateurs
 * Génère un ID unique pour chaque utilisateur basé sur Telegram ou fingerprint
 */

if (!function_exists('getUserUniqueId')) {
    function getUserUniqueId() {
        try {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            
            // Si l'ID est déjà en session, le retourner
            if (isset($_SESSION['user_unique_id']) && !empty($_SESSION['user_unique_id'])) {
                return $_SESSION['user_unique_id'];
            }
        } catch (Exception $e) {
            // En cas d'erreur de session, continuer avec le fingerprint
        }
        
        // Essayer de récupérer depuis Telegram WebApp (si disponible)
        $telegramUserId = null;
        
        // Vérifier dans les paramètres GET (Telegram peut passer l'ID via initData)
        if (isset($_GET['tg_user_id'])) {
            $telegramUserId = $_GET['tg_user_id'];
        }
        
        // Vérifier dans les cookies (si déjà défini)
        if (!$telegramUserId && isset($_COOKIE['tg_user_id'])) {
            $telegramUserId = $_COOKIE['tg_user_id'];
        }
        
        // Si on a un ID Telegram, l'utiliser
        if ($telegramUserId) {
            $uniqueId = 'tg_' . $telegramUserId;
            $_SESSION['user_unique_id'] = $uniqueId;
            setcookie('user_unique_id', $uniqueId, time() + (365 * 24 * 60 * 60), '/', '', false, true);
            return $uniqueId;
        }
        
        // Sinon, créer un fingerprint basé sur plusieurs facteurs
        $fingerprint = generateFingerprint();
        $uniqueId = 'fp_' . $fingerprint;
        
        // Stocker en session et cookie
        $_SESSION['user_unique_id'] = $uniqueId;
        setcookie('user_unique_id', $uniqueId, time() + (365 * 24 * 60 * 60), '/', '', false, true);
        
        return $uniqueId;
    }
    
    function generateFingerprint() {
        // Créer un fingerprint basé sur plusieurs facteurs
        $components = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? '',
            // Ajouter d'autres facteurs si disponibles
        ];
        
        // Si on a des cookies persistants, les inclure
        if (isset($_COOKIE['browser_fingerprint'])) {
            $components[] = $_COOKIE['browser_fingerprint'];
        } else {
            // Créer un cookie de fingerprint si pas encore créé
            $browserFp = md5(uniqid(rand(), true));
            setcookie('browser_fingerprint', $browserFp, time() + (365 * 24 * 60 * 60), '/', '', false, true);
            $components[] = $browserFp;
        }
        
        // Créer un hash unique
        $fingerprint = md5(implode('|', $components));
        
        return $fingerprint;
    }
    
    function getUserTelegramId() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Vérifier dans les paramètres GET
        if (isset($_GET['tg_user_id'])) {
            return $_GET['tg_user_id'];
        }
        
        // Vérifier dans les cookies
        if (isset($_COOKIE['tg_user_id'])) {
            return $_COOKIE['tg_user_id'];
        }
        
        // Vérifier dans la session
        if (isset($_SESSION['telegram_user_id'])) {
            return $_SESSION['telegram_user_id'];
        }
        
        return null;
    }
    
    function getUserTelegramUsername() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Vérifier dans les paramètres GET
        if (isset($_GET['tg_username'])) {
            return $_GET['tg_username'];
        }
        
        // Vérifier dans les cookies
        if (isset($_COOKIE['tg_username'])) {
            return $_COOKIE['tg_username'];
        }
        
        // Vérifier dans la session
        if (isset($_SESSION['telegram_username'])) {
            return $_SESSION['telegram_username'];
        }
        
        return null;
    }
}

