<?php
/**
 * API Reviews
 * GET  /api/reviews.php  -> Liste des avis approuvés
 * POST /api/reviews.php  -> Ajout d'un avis
 */

// Interdire l'accès direct à ce fichier (doit passer par api/proxy.php ou api/index.php)
if (!defined('API_PROXY_ENTRY')) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Accès direct interdit']);
    exit;
}

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../reviews_sqlite.php';

// Activer la protection CSRF pour POST (création d'avis)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    initSecurity(['rate_limit' => true, 'cors' => true, 'auth' => false, 'csrf' => true]);
} else {
    initSecurity(['rate_limit' => true, 'cors' => true, 'auth' => false, 'csrf' => false]);
}

// Définir les fonctions JSON si elles n'existent pas (au cas où le fichier est appelé directement)
if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

if (!function_exists('jsonError')) {
    function jsonError($message, $statusCode = 400) {
        jsonResponse(['error' => $message], $statusCode);
    }
}

global $reviewsDB;
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        // Récupère tous les avis approuvés depuis SQLite
        $reviews = $reviewsDB->getReviews(['approved' => true]);
        jsonResponse($reviews);
    } catch (Exception $e) {
        jsonError('Erreur: ' . $e->getMessage(), 500);
    }
}

/* ============================================================
   POST : Ajouter un avis public
   ============================================================ */
elseif ($method === 'POST') {

    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['author']) || empty($data['text']) || empty($data['rating'])) {
        jsonError('Champs requis: author, text, rating', 400);
    }

    try {
        $reviewData = [
            'author'      => trim($data['author']),
            'text'        => trim($data['text']),
            'rating'      => max(1, min(5, (int)$data['rating'])),
            'image_url'   => $data['image_url'] ?? $data['image'] ?? null,
            'product_id'  => !empty($data['product_id']) ? trim($data['product_id']) : null
        ];

        // Utiliser SQLite pour créer l'avis
        $reviewId = $reviewsDB->createReview($reviewData);
        $review = $reviewsDB->getReview($reviewId);
        
        jsonResponse(['success' => true, 'review' => $review], 201);

    } catch (Exception $e) {
        jsonError('Erreur: ' . $e->getMessage(), 500);
    }
}

/* ------------------------------------------------------------ */
else {
    jsonError('Méthode non autorisée', 405);
}
