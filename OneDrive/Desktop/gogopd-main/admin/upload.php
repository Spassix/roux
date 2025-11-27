<?php
/**
 * Endpoint pour l'upload de fichiers vers Supabase Storage
 */

// Démarrer le buffer de sortie pour capturer tout output avant
ob_start();

// Désactiver l'affichage des erreurs pour éviter du HTML
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Définir le Content-Type JSON en premier
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/config.php';

    // Vérifier l'authentification (retournera du JSON si erreur)
    checkAuth();

    require_once __DIR__ . '/../supabase_storage.php';
    
    // Nettoyer le buffer (au cas où des fichiers inclus auraient généré du contenu)
    ob_end_clean();
    
} catch (Exception $e) {
    // Nettoyer le buffer en cas d'erreur
    ob_end_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur de configuration: ' . $e->getMessage()
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

try {
    // Vérifier les limites PHP avant de traiter le fichier
    $uploadMaxSize = ini_get('upload_max_filesize');
    $postMaxSize = ini_get('post_max_size');
    
    // Convertir en bytes
    function convertToBytes($val) {
        $val = trim($val);
        $last = strtolower($val[strlen($val)-1]);
        $val = (int)$val;
        switch($last) {
            case 'g': $val *= 1024;
            case 'm': $val *= 1024;
            case 'k': $val *= 1024;
        }
        return $val;
    }
    
    $uploadMaxBytes = convertToBytes($uploadMaxSize);
    $postMaxBytes = convertToBytes($postMaxSize);
    
    // Vérifier si $_FILES est vide (peut indiquer que post_max_size est dépassé)
    if (empty($_FILES) && !empty($_POST)) {
        throw new Exception('Fichier trop volumineux. Limite PHP: ' . $postMaxSize . ' (post_max_size). Contactez l\'administrateur pour augmenter cette limite.');
    }
    
    if (!isset($_FILES['file'])) {
        throw new Exception('Aucun fichier reçu. Vérifiez que le fichier n\'est pas trop volumineux (max: ' . $uploadMaxSize . ') et que votre connexion est stable.');
    }
    
    if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Aucun fichier uploadé';
        $errorCode = $_FILES['file']['error'];
        
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                $errorMsg = 'Fichier trop volumineux. Limite PHP (upload_max_filesize): ' . $uploadMaxSize . '. Contactez l\'administrateur pour augmenter cette limite.';
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $errorMsg = 'Fichier trop volumineux. Limite du formulaire dépassée.';
                break;
            case UPLOAD_ERR_PARTIAL:
                $errorMsg = 'Fichier partiellement uploadé. Vérifiez votre connexion internet et réessayez.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $errorMsg = 'Aucun fichier sélectionné ou fichier vide.';
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $errorMsg = 'Dossier temporaire manquant sur le serveur. Contactez l\'administrateur.';
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $errorMsg = 'Échec de l\'écriture du fichier sur le serveur. Contactez l\'administrateur.';
                break;
            case UPLOAD_ERR_EXTENSION:
                $errorMsg = 'Extension PHP a bloqué le téléchargement. Contactez l\'administrateur.';
                break;
            default:
                $errorMsg = 'Erreur d\'upload inconnue (code: ' . $errorCode . ').';
        }
        throw new Exception($errorMsg);
    }
    
    $file = $_FILES['file'];
    $type = $_POST['type'] ?? 'photo'; // 'photo' ou 'video'
    
    // Vérifier le type de fichier
    $mimeType = $file['type'] ?? '';
    $fileName = $file['name'] ?? '';
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // Si le MIME type n'est pas détecté (problème courant sur mobile), essayer de le détecter
    if (empty($mimeType) && file_exists($file['tmp_name'])) {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        } elseif (function_exists('mime_content_type')) {
            $mimeType = mime_content_type($file['tmp_name']);
        }
    }
    
    // Si toujours vide, détecter par extension (fallback pour mobile)
    if (empty($mimeType)) {
        $extensionMimeMap = [
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'webm' => 'video/webm',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp'
        ];
        if (isset($extensionMimeMap[$fileExtension])) {
            $mimeType = $extensionMimeMap[$fileExtension];
        }
    }
    
    $isImage = strpos($mimeType, 'image/') === 0;
    $isVideo = strpos($mimeType, 'video/') === 0;
    
    // Vérifier aussi par extension si le MIME type n'est pas fiable
    $videoExtensions = ['mp4', 'mov', 'avi', 'webm', 'mkv', 'm4v'];
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!$isVideo && !$isImage) {
        if (in_array($fileExtension, $videoExtensions)) {
            $isVideo = true;
            $mimeType = $mimeType ?: 'video/mp4';
        } elseif (in_array($fileExtension, $imageExtensions)) {
            $isImage = true;
            $mimeType = $mimeType ?: 'image/jpeg';
        }
    }
    
    // Déterminer le bucket
    if ($type === 'video' || $isVideo) {
        $bucket = 'videos';
        if (!$isVideo) {
            throw new Exception('Le fichier doit être une vidéo (détecté: ' . $mimeType . ')');
        }
    } else {
        $bucket = 'photos';
        if (!$isImage) {
            throw new Exception('Le fichier doit être une image (détecté: ' . $mimeType . ')');
        }
    }
    
    // Vérifier la taille (max 200MB pour les vidéos, 20MB pour les photos)
    $maxSize = $bucket === 'videos' ? 200 * 1024 * 1024 : 20 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new Exception('Fichier trop volumineux. Maximum: ' . ($maxSize / 1024 / 1024) . 'MB');
    }
    
    // Vérifier que le fichier temporaire existe
    if (!file_exists($file['tmp_name'])) {
        throw new Exception('Fichier temporaire introuvable');
    }
    
    // Upload vers Supabase Storage
    $url = $supabaseStorage->uploadFile(
        $bucket,
        $file['tmp_name'],
        $file['name'],
        $mimeType
    );
    
    // S'assurer que nous retournons du JSON valide
    $response = [
        'success' => true,
        'url' => $url,
        'bucket' => $bucket,
        'filename' => $file['name'],
        'size' => $file['size']
    ];
    
    echo json_encode($response, JSON_UNESCAPED_SLASHES);
    exit;
    
} catch (Exception $e) {
    // S'assurer qu'aucun output HTML n'est envoyé
    ob_clean();
    http_response_code(400);
    
    $response = [
        'success' => false,
        'error' => $e->getMessage()
    ];
    
    echo json_encode($response, JSON_UNESCAPED_SLASHES);
    exit;
}

