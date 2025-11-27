-- ============================================
-- 🎡 SCHEMA ROUE DE LA CHANCE
-- ============================================

-- Table de configuration de la roue
CREATE TABLE IF NOT EXISTS wheel_config (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    min_cart_amount DECIMAL(10, 2) DEFAULT 300.00,
    enabled BOOLEAN DEFAULT true,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Table des gains de la roue
CREATE TABLE IF NOT EXISTS wheel_prizes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    description TEXT,
    discount_type VARCHAR(50) DEFAULT 'percentage', -- 'percentage' ou 'fixed'
    discount_value DECIMAL(10, 2) NOT NULL,
    color VARCHAR(7) DEFAULT '#FFD700', -- Couleur hex pour la roue
    probability INTEGER DEFAULT 10, -- Probabilité en pourcentage (1-100)
    enabled BOOLEAN DEFAULT true,
    sort_order INTEGER DEFAULT 0,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Table des codes promo générés par la roue
CREATE TABLE IF NOT EXISTS wheel_codes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    code VARCHAR(50) UNIQUE NOT NULL,
    prize_id UUID REFERENCES wheel_prizes(id) ON DELETE CASCADE,
    user_telegram_id VARCHAR(255),
    user_telegram_username VARCHAR(255),
    used BOOLEAN DEFAULT false,
    used_at TIMESTAMPTZ,
    expires_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

-- Table des logs d'utilisation de la roue
CREATE TABLE IF NOT EXISTS wheel_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_telegram_id VARCHAR(255),
    user_telegram_username VARCHAR(255),
    action VARCHAR(50) NOT NULL, -- 'spin', 'fraud_attempt', 'code_used', etc.
    cart_amount DECIMAL(10, 2),
    prize_id UUID REFERENCES wheel_prizes(id) ON DELETE SET NULL,
    code_id UUID REFERENCES wheel_codes(id) ON DELETE SET NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    details JSONB,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

-- Table pour suivre les utilisations quotidiennes (1 roue par jour)
CREATE TABLE IF NOT EXISTS wheel_daily_usage (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_telegram_id VARCHAR(255) NOT NULL,
    date DATE NOT NULL,
    spin_count INTEGER DEFAULT 1,
    last_spin_at TIMESTAMPTZ DEFAULT NOW(),
    UNIQUE(user_telegram_id, date)
);

-- Index pour améliorer les performances
CREATE INDEX IF NOT EXISTS idx_wheel_prizes_enabled ON wheel_prizes(enabled);
CREATE INDEX IF NOT EXISTS idx_wheel_codes_code ON wheel_codes(code);
CREATE INDEX IF NOT EXISTS idx_wheel_codes_used ON wheel_codes(used);
CREATE INDEX IF NOT EXISTS idx_wheel_codes_user ON wheel_codes(user_telegram_id);
-- Index unique pour garantir qu'un utilisateur ne peut avoir qu'un seul code (optionnel, peut être commenté si on veut permettre plusieurs tentatives)
-- CREATE UNIQUE INDEX IF NOT EXISTS idx_wheel_codes_user_unique ON wheel_codes(user_telegram_id) WHERE user_telegram_id IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_wheel_logs_user ON wheel_logs(user_telegram_id);
CREATE INDEX IF NOT EXISTS idx_wheel_logs_date ON wheel_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_wheel_daily_usage_user_date ON wheel_daily_usage(user_telegram_id, date);

-- Trigger pour mettre à jour updated_at
CREATE OR REPLACE FUNCTION update_wheel_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Supprimer les triggers s'ils existent déjà avant de les recréer
DROP TRIGGER IF EXISTS update_wheel_config_updated_at ON wheel_config;
CREATE TRIGGER update_wheel_config_updated_at 
    BEFORE UPDATE ON wheel_config 
    FOR EACH ROW EXECUTE FUNCTION update_wheel_updated_at();

DROP TRIGGER IF EXISTS update_wheel_prizes_updated_at ON wheel_prizes;
CREATE TRIGGER update_wheel_prizes_updated_at 
    BEFORE UPDATE ON wheel_prizes 
    FOR EACH ROW EXECUTE FUNCTION update_wheel_updated_at();

-- Insérer la configuration par défaut
INSERT INTO wheel_config (min_cart_amount, enabled) 
VALUES (300.00, true)
ON CONFLICT DO NOTHING;

-- Insérer quelques gains par défaut
INSERT INTO wheel_prizes (name, description, discount_type, discount_value, color, probability, enabled, sort_order) VALUES
('Réduction 5%', '5% de réduction sur votre commande', 'percentage', 5.00, '#FF6B6B', 30, true, 1),
('Réduction 10%', '10% de réduction sur votre commande', 'percentage', 10.00, '#4ECDC4', 20, true, 2),
('Réduction 15%', '15% de réduction sur votre commande', 'percentage', 15.00, '#45B7D1', 15, true, 3),
('Réduction 20%', '20% de réduction sur votre commande', 'percentage', 20.00, '#FFA07A', 10, true, 4),
('Réduction 5€', '5€ de réduction sur votre commande', 'fixed', 5.00, '#98D8C8', 15, true, 5),
('Réduction 10€', '10€ de réduction sur votre commande', 'fixed', 10.00, '#F7DC6F', 8, true, 6),
('Réduction 15€', '15€ de réduction sur votre commande', 'fixed', 15.00, '#BB8FCE', 2, true, 7)
ON CONFLICT DO NOTHING;

