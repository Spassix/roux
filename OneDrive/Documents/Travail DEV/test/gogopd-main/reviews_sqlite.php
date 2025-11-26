<?php
/**
 * Gestion sécurisée des avis avec SQLite
 * Remplace Supabase uniquement pour les avis
 */

class ReviewsSQLite {
    private $pdo;
    private $dbPath;
    
    public function __construct() {
        // Vérifier que l'extension PDO SQLite est disponible
        if (!extension_loaded('pdo_sqlite')) {
            throw new Exception("L'extension PDO SQLite n'est pas installée sur le serveur. Installez-la avec: apt-get install php-sqlite3 (ou php8.3-sqlite3 selon votre version PHP)");
        }
        
        // Fichier en dehors du répertoire web accessible
        $this->dbPath = __DIR__ . '/data/reviews.db';
        $this->initDatabase();
    }
    
    private function initDatabase() {
        $dbDir = dirname($this->dbPath);
        
        // Créer le dossier avec permissions restrictives
        if (!is_dir($dbDir)) {
            @mkdir($dbDir, 0700, true);
            // Si la création échoue, essayer avec les permissions par défaut
            if (!is_dir($dbDir)) {
                @mkdir($dbDir, 0755, true);
            }
        }
        
        // Vérifier que le dossier existe maintenant
        if (!is_dir($dbDir)) {
            error_log("Impossible de créer le dossier data/: " . $dbDir);
            throw new Exception("Impossible de créer le dossier de stockage des avis. Veuillez créer manuellement: mkdir -p " . $dbDir . " && chmod 755 " . $dbDir . " && chown -R www-data:www-data " . $dbDir);
        }
        
        // Créer .htaccess pour protéger le dossier data (optionnel, ne pas bloquer si échec)
        $htaccessPath = $dbDir . '/.htaccess';
        if (!file_exists($htaccessPath)) {
            @file_put_contents($htaccessPath, "Deny from all\n");
            // Si l'écriture échoue, ce n'est pas bloquant, on continue
            if (!file_exists($htaccessPath)) {
                error_log("Attention: Impossible de créer .htaccess dans data/ (permissions insuffisantes). Le dossier n'est pas protégé par .htaccess.");
            }
        }
        
        // Vérifier que le dossier est accessible en écriture
        if (!is_writable($dbDir)) {
            $perms = @fileperms($dbDir);
            $permsStr = $perms ? substr(sprintf('%o', $perms), -4) : 'inconnues';
            error_log("Erreur: Le dossier data/ n'est pas accessible en écriture: " . $dbDir);
            error_log("Permissions actuelles: " . $permsStr);
            throw new Exception("Le dossier data/ n'est pas accessible en écriture. Veuillez configurer les permissions: chmod 755 " . $dbDir . " && chown -R www-data:www-data " . $dbDir);
        }
        
        // Connexion PDO avec mode exception
        try {
            $this->pdo = new PDO('sqlite:' . $this->dbPath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5
            ]);
        } catch (PDOException $e) {
            $errorMsg = $e->getMessage();
            error_log("Erreur connexion SQLite: " . $errorMsg);
            error_log("Chemin de la base: " . $this->dbPath);
            error_log("Dossier parent existe: " . (is_dir($dbDir) ? 'Oui' : 'Non'));
            error_log("Dossier parent accessible en écriture: " . (is_writable($dbDir) ? 'Oui' : 'Non'));
            
            // Message d'erreur plus détaillé
            if (strpos($errorMsg, 'could not find driver') !== false || strpos($errorMsg, 'driver not found') !== false) {
                throw new Exception("L'extension PDO SQLite n'est pas installée. Installez-la avec: apt-get install php-sqlite3 (ou php8.3-sqlite3) puis redémarrez PHP-FPM");
            } elseif (strpos($errorMsg, 'unable to open') !== false || strpos($errorMsg, 'Permission denied') !== false) {
                throw new Exception("Impossible de créer/accéder à la base de données. Vérifiez les permissions du dossier data/: chmod 755 " . $dbDir . " && chown -R www-data:www-data " . $dbDir);
            } else {
                throw new Exception("Impossible de se connecter à la base de données des avis: " . $errorMsg);
            }
        }
        
        // Créer la table si elle n'existe pas
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS reviews (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                author TEXT NOT NULL,
                text TEXT NOT NULL,
                rating INTEGER NOT NULL CHECK (rating >= 1 AND rating <= 5),
                image_url TEXT,
                product_id TEXT,
                approved INTEGER DEFAULT 0,
                ip_address TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Créer les index pour améliorer les performances
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_reviews_approved ON reviews(approved)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_reviews_created ON reviews(created_at DESC)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_reviews_product_id ON reviews(product_id)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_reviews_product_approved ON reviews(product_id, approved) WHERE approved = 1");
        
        // Permissions restrictives sur le fichier (optionnel, ne pas bloquer si échec)
        if (file_exists($this->dbPath)) {
            @chmod($this->dbPath, 0600);
            // Si le chmod échoue, essayer avec des permissions moins restrictives
            if (@fileperms($this->dbPath) !== false) {
                $perms = @fileperms($this->dbPath);
                // Si les permissions sont trop ouvertes (plus de 0644), essayer de les restreindre
                if ($perms && ($perms & 0777) > 0644) {
                    @chmod($this->dbPath, 0644);
                }
            }
        }
    }
    
    /**
     * Créer un nouvel avis
     */
    public function createReview($data) {
        // Validation et sanitization stricte
        $author = $this->sanitizeString($data['author'] ?? '', 255);
        $text = $this->sanitizeString($data['text'] ?? '', 5000);
        $rating = max(1, min(5, intval($data['rating'] ?? 5)));
        $imageUrl = !empty($data['image_url']) ? $this->validateUrl($data['image_url']) : null;
        $productId = !empty($data['product_id']) ? trim($data['product_id']) : null;

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Validation
        if (empty($author)) {
            throw new Exception('Le nom est requis');
        }
        if (empty($text)) {
            throw new Exception('Le texte de l\'avis est requis');
        }
        if (strlen($author) > 255) {
            throw new Exception('Le nom est trop long (max 255 caractères)');
        }
        if (strlen($text) > 5000) {
            throw new Exception('Le texte est trop long (max 5000 caractères)');
        }
        
        // Rate limiting (max 5 avis par heure par IP)
        if (!$this->checkRateLimit($ipAddress)) {
            throw new Exception('Trop de requêtes. Veuillez patienter avant de poster un nouvel avis.');
        }
        
        // Requête préparée (protection contre les injections SQL)
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO reviews (author, text, rating, image_url, product_id, ip_address, approved)
                VALUES (?, ?, ?, ?, ?, ?, 0)
            ");
            
            $stmt->execute([$author, $text, $rating, $imageUrl, $productId, $ipAddress]);
            
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erreur insertion avis SQLite: " . $e->getMessage());
            throw new Exception("Erreur lors de l'enregistrement de l'avis");
        }
    }
    
    /**
     * Récupérer les avis
     * @param array $filters Options: 'approved' => true/false/null (null = tous), 'product_id' => string
     */
    public function getReviews($filters = []) {
        // Vérifier explicitement si 'approved' est dans les filtres
        $hasApprovedFilter = array_key_exists('approved', $filters);
        $approvedFilter = $hasApprovedFilter ? $filters['approved'] : true; // Par défaut, seulement approuvés
        $productId = $filters['product_id'] ?? null;
        
        $query = "SELECT * FROM reviews WHERE 1=1";
        $params = [];
        
        // Filtrer par approved seulement si spécifié explicitement (true ou false)
        // Si 'approved' est null explicitement dans les filtres, on récupère TOUS les avis (pas de filtre)
        // Si 'approved' n'est pas dans les filtres, on retourne seulement les approuvés (par défaut)
        if ($hasApprovedFilter) {
            if ($approvedFilter !== null) {
                // On a une valeur explicite (true ou false), on filtre
                $query .= " AND approved = ?";
                $params[] = $approvedFilter ? 1 : 0;
            }
            // Si $approvedFilter est null, on ne filtre pas (récupère tous les avis)
        } else {
            // 'approved' n'est pas dans les filtres, on retourne seulement les approuvés
            $query .= " AND approved = ?";
            $params[] = 1;
        }
        
        if ($productId) {
            $query .= " AND product_id = ?";
            $params[] = $productId;
        }
        
        $query .= " ORDER BY created_at DESC";
        
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            $reviews = $stmt->fetchAll();
            
            // Convertir les types pour compatibilité avec Supabase
            foreach ($reviews as &$review) {
                $review['approved'] = (bool)$review['approved'];
                // Convertir id en string pour compatibilité
                $review['id'] = (string)$review['id'];
            }
            
            return $reviews;
        } catch (PDOException $e) {
            error_log("Erreur récupération avis SQLite: " . $e->getMessage());
            error_log("Query: " . $query);
            error_log("Params: " . json_encode($params));
            return [];
        }
    }
    
    /**
     * Récupérer un avis par ID
     */
    public function getReview($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM reviews WHERE id = ?");
            $stmt->execute([$id]);
            $review = $stmt->fetch();
            
            if ($review) {
                $review['approved'] = (bool)$review['approved'];
                $review['id'] = (string)$review['id'];
            }
            
            return $review;
        } catch (PDOException $e) {
            error_log("Erreur récupération avis SQLite: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Mettre à jour un avis (pour l'admin)
     */
    public function updateReview($id, $data) {
        $updates = [];
        $params = [];
        
        if (isset($data['approved'])) {
            $updates[] = "approved = ?";
            $params[] = $data['approved'] ? 1 : 0;
        }
        
        if (isset($data['author'])) {
            $updates[] = "author = ?";
            $params[] = $this->sanitizeString($data['author'], 255);
        }
        
        if (isset($data['text'])) {
            $updates[] = "text = ?";
            $params[] = $this->sanitizeString($data['text'], 5000);
        }
        
        if (isset($data['rating'])) {
            $updates[] = "rating = ?";
            $params[] = max(1, min(5, intval($data['rating'])));
        }
        
        if (empty($updates)) {
            throw new Exception('Aucune donnée à mettre à jour');
        }
        
        $updates[] = "updated_at = CURRENT_TIMESTAMP";
        $params[] = $id;
        
        try {
            $stmt = $this->pdo->prepare("
                UPDATE reviews 
                SET " . implode(', ', $updates) . "
                WHERE id = ?
            ");
            $stmt->execute($params);
            
            return true;
        } catch (PDOException $e) {
            error_log("Erreur mise à jour avis SQLite: " . $e->getMessage());
            throw new Exception("Erreur lors de la mise à jour de l'avis");
        }
    }
    
    /**
     * Supprimer un avis
     */
    public function deleteReview($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$id]);
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Erreur suppression avis SQLite: " . $e->getMessage());
            throw new Exception("Erreur lors de la suppression de l'avis");
        }
    }
    
    /**
     * Vérifier le rate limiting
     */
    private function checkRateLimit($ip) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM reviews 
                WHERE ip_address = ? 
                AND created_at > datetime('now', '-1 hour')
            ");
            $stmt->execute([$ip]);
            $result = $stmt->fetch();
            
            return ($result['count'] ?? 0) < 5; // Max 5 avis par heure par IP
        } catch (PDOException $e) {
            error_log("Erreur rate limit SQLite: " . $e->getMessage());
            // En cas d'erreur, autoriser (pour ne pas bloquer le site)
            return true;
        }
    }
    
    /**
     * Sanitize une chaîne de caractères
     */
    private function sanitizeString($value, $maxLength = null) {
        $value = trim($value);
        $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        
        if ($maxLength && strlen($value) > $maxLength) {
            $value = substr($value, 0, $maxLength);
        }
        
        return $value;
    }
    
    /**
     * Valider une URL
     */
    private function validateUrl($url) {
        $url = trim($url);
        
        if (empty($url)) {
            return null;
        }
        
        // Validation URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new Exception('URL d\'image invalide');
        }
        
        // Vérifier que c'est bien une URL http/https
        if (!preg_match('/^https?:\/\//i', $url)) {
            throw new Exception('L\'URL doit commencer par http:// ou https://');
        }
        
        return $url;
    }
}

// Instance globale
$reviewsDB = new ReviewsSQLite();

