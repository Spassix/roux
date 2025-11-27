-- ============================================
-- 📋 TABLE POUR LES LOGS DE COMMANDES
-- ============================================
-- Cette table enregistre toutes les commandes copiées par les clients

CREATE TABLE IF NOT EXISTS order_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    order_text TEXT NOT NULL,
    client_first_name VARCHAR(255),
    client_last_name VARCHAR(255),
    client_phone VARCHAR(50),
    client_address TEXT,
    client_complement TEXT,
    subtotal DECIMAL(10, 2) NOT NULL,
    service_fee DECIMAL(10, 2) DEFAULT 0,
    promo_discount DECIMAL(10, 2) DEFAULT 0,
    promo_code VARCHAR(50),
    total DECIMAL(10, 2) NOT NULL,
    selected_service VARCHAR(100),
    selected_slot VARCHAR(100),
    selected_payment VARCHAR(100),
    user_telegram_id VARCHAR(255),
    user_telegram_username VARCHAR(255),
    user_unique_id VARCHAR(255),
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

-- Index pour améliorer les performances
CREATE INDEX IF NOT EXISTS idx_order_logs_created_at ON order_logs(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_order_logs_user_telegram_id ON order_logs(user_telegram_id);
CREATE INDEX IF NOT EXISTS idx_order_logs_user_unique_id ON order_logs(user_unique_id);
CREATE INDEX IF NOT EXISTS idx_order_logs_phone ON order_logs(client_phone);

-- Commentaires pour la documentation
COMMENT ON TABLE order_logs IS 'Logs de toutes les commandes copiées par les clients';
COMMENT ON COLUMN order_logs.order_text IS 'Texte complet de la commande copiée';
COMMENT ON COLUMN order_logs.user_unique_id IS 'ID unique de l''utilisateur (pour tracking)';


