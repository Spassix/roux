<?php
/**
 * Client Supabase pour PHP (VERSION CORRIGÉE)
 */

require_once __DIR__ . '/config.php';

class SupabaseClient {

    private $url;
    private $anonKey;
    private $serviceKey;

    public function __construct() {
        $this->url = rtrim(SUPABASE_URL, '/');
        $this->anonKey = SUPABASE_ANON_KEY;
        $this->serviceKey = SUPABASE_SERVICE_KEY;
    }

    /**
     * Requête générique vers Supabase
     */
    public function request($method, $endpoint, $data = null, $useServiceKey = false) {

        // 🔐 Clé à utiliser
        $key = $useServiceKey ? $this->serviceKey : $this->anonKey;

        // Construire l'URL (sans cache buster dans l'URL car cela casse le parsing Supabase)
        $url = $this->url . '/rest/v1/' . ltrim($endpoint, '/');

        $ch = curl_init($url);

        $headers = [
            "apikey: $key",
            "Authorization: Bearer $key",
            "Content-Type: application/json",
            "Prefer: return=representation",
            "Cache-Control: no-cache, no-store, must-revalidate",
            "Pragma: no-cache",
            "Expires: 0"
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        
        // Configuration SSL
        // En développement local, désactiver la vérification SSL pour éviter les problèmes de certificats
        $isCli = php_sapi_name() === 'cli';
        $isLocalhost = isset($_SERVER['HTTP_HOST']) && (
            $_SERVER['HTTP_HOST'] === 'localhost' ||
            $_SERVER['HTTP_HOST'] === '127.0.0.1' ||
            strpos($_SERVER['HTTP_HOST'], 'localhost:') === 0 ||
            strpos($_SERVER['HTTP_HOST'], '127.0.0.1:') === 0
        );
        
        // Vérifier si la désactivation SSL est explicitement configurée
        $disableSslVerify = defined('SUPABASE_DISABLE_SSL_VERIFY') && SUPABASE_DISABLE_SSL_VERIFY === true;
        $disableSslVerify = $disableSslVerify || getenv('SUPABASE_DISABLE_SSL_VERIFY') === 'true' || getenv('SUPABASE_DISABLE_SSL_VERIFY') === '1';
        
        // En local (CLI ou localhost), désactiver la vérification SSL par défaut
        // ⚠️ Cela est sûr en local mais NE DOIT JAMAIS être fait en production
        if ($isCli || $isLocalhost || $disableSslVerify) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        } else {
            // En production, toujours vérifier SSL
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        }

        if ($data !== null && in_array($method, ['POST', 'PATCH', 'PUT'])) {
            $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // Log détaillé pour debug (surtout pour les reviews)
        if ($endpoint === 'reviews' && $method === 'POST') {
            error_log("Supabase Request: $method $endpoint | Key: " . ($useServiceKey ? 'service' : 'anon'));
            error_log("Supabase Data: " . json_encode($data));
            error_log("Supabase HTTP Code: $httpCode");
            error_log("Supabase Response: " . substr($response, 0, 500));
        }

        if ($error) {
            throw new Exception("Erreur cURL: " . $error);
        }

        // Si la réponse est vide mais le code HTTP est 200/201, c'est OK (insertion réussie)
        if (empty($response) && ($httpCode === 200 || $httpCode === 201)) {
            return [];
        }

        $decoded = json_decode($response, true);

        // Si le JSON est null mais pas d'erreur HTTP, retourner un tableau vide
        if ($decoded === null && ($httpCode === 200 || $httpCode === 201)) {
            // Mais si Prefer: return=representation est utilisé, Supabase devrait retourner les données
            // Si pas de réponse, c'est peut-être OK (insertion réussie sans retour)
            return [];
        }

        if ($httpCode >= 400) {
            $errorMsg = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? $decoded['hint'] ?? json_encode($decoded)) : $response;
            
            // Log détaillé de l'erreur
            if ($endpoint === 'reviews' && $method === 'POST') {
                error_log("=== ERREUR SUPABASE INSERTION REVIEWS ===");
                error_log("HTTP Code: $httpCode");
                error_log("Error Message: $errorMsg");
                error_log("Full Response: " . $response);
                error_log("Decoded Response: " . json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                error_log("Request URL: $url");
                error_log("Request Method: $method");
                error_log("Request Data: " . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                error_log("Using Key: " . ($useServiceKey ? 'SERVICE' : 'ANON'));
                error_log("==========================================");
            }
            
            throw new Exception("Erreur Supabase ($httpCode): " . $errorMsg, $httpCode);
        }

        // Pour POST avec Prefer: return=representation, Supabase retourne un tableau avec l'objet créé
        // Exemple: [{"id": "...", "author": "...", ...}]
        // On retourne le tableau tel quel
        return $decoded;
    }

    /* ------- ORDERS ------- */
    public function createOrder($orderData) {
        return $this->request('POST', 'orders', $orderData, false);
    }

    public function getOrders($filters = []) {
        $query = "orders?order=created_at.desc";
        if (!empty($filters['status'])) {
            $query .= '&status=eq.' . urlencode($filters['status']);
        }
        return $this->request('GET', $query, null, true);
    }

    public function getOrder($id) {
        $result = $this->request('GET', "orders?id=eq.$id", null, true);
        return $result[0] ?? null;
    }

    public function updateOrderStatus($id, $status) {
        return $this->request('PATCH', "orders?id=eq.$id", ['status' => $status], true);
    }

    /* ------- PRODUCTS ------- */
    public function getProducts($filters = []) {
        $query = "products?select=*,categories(*),farms(*)&order=created_at.desc";

        if (!empty($filters['active'])) {
            $query .= '&active=eq.' . ($filters['active'] ? 'true' : 'false');
        }

        return $this->request('GET', $query, null, false);
    }

    public function getProduct($id) {
        $result = $this->request('GET', "products?id=eq.$id&select=*,categories(*),farms(*)", null, false);
        return $result[0] ?? null;
    }

    /* ------- ADMIN-ONLY CRUD (SERVICE KEY) ------- */
    public function createProduct($data) { return $this->request('POST', 'products', $data, true); }
    public function updateProduct($id, $data) { return $this->request('PATCH', "products?id=eq.$id", $data, true); }
    public function deleteProduct($id) { return $this->request('DELETE', "products?id=eq.$id", null, true); }

    public function createCategory($data) { return $this->request('POST', 'categories', $data, true); }
    public function updateCategory($id, $data) { return $this->request('PATCH', "categories?id=eq.$id", $data, true); }
    public function deleteCategory($id) { return $this->request('DELETE', "categories?id=eq.$id", null, true); }

    public function createFarm($data) { return $this->request('POST', 'farms', $data, true); }
    public function updateFarm($id, $data) { return $this->request('PATCH', "farms?id=eq.$id", $data, true); }
    public function deleteFarm($id) { return $this->request('DELETE', "farms?id=eq.$id", null, true); }

    public function getSettings($key) {
        $result = $this->request('GET', "settings?key=eq.$key", null, true);
        return $result[0]['value'] ?? null;
    }

    public function saveSetting($key, $value) {
        return $this->request('POST', 'rpc/save_setting', ['key' => $key, 'value' => $value], true);
    }

    /* ------- REVIEWS ------- */
    public function getReviews($filters = []) {
        $query = "reviews?order=created_at.desc";

        if (isset($filters['approved'])) {
            $query .= '&approved=eq.' . ($filters['approved'] ? 'true' : 'false');
        }

        return $this->request('GET', $query, null, true);
    }

    public function updateReview($id, $data) {
        return $this->request('PATCH', "reviews?id=eq.$id", $data, true);
    }

    public function deleteReview($id) {
        return $this->request('DELETE', "reviews?id=eq.$id", null, true);
    }

    /* REVIEW PUBLIC — IMPORTANT POUR RLS */
    public function createReview($data) {
        return $this->request('POST', 'reviews', $data, false);
    }

    /* ------- AUTH ADMIN ------- */
    public function verifyAdmin($username, $password) {
        $result = $this->request('GET', "admins?username=eq.$username&active=eq.true", null, true);

        if (empty($result)) {
            password_verify($password, '$2y$12$dummy.hash.prevent.timing.attack');
            return false;
        }

        $admin = $result[0];

        if (password_verify($password, $admin['password_hash'])) {
            unset($admin['password_hash']);
            return $admin;
        }

        return false;
    }

    /* SOCIALS */
    public function getSocials() {
        return $this->request('GET', 'socials?enabled=eq.true&order=sort_order.asc', null, false);
    }
}

$supabase = new SupabaseClient();
