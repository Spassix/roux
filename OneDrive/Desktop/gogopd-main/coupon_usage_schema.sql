-- ============================================
-- 📋 TABLE POUR SUIVRE L'UTILISATION DES CODES PROMO
-- ============================================

-- Table pour enregistrer qui a utilisé quel code promo
CREATE TABLE IF NOT EXISTS coupon_usage (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    coupon_code VARCHAR(50) NOT NULL,
    user_unique_id VARCHAR(255) NOT NULL,
    user_telegram_id VARCHAR(255),
    user_telegram_username VARCHAR(255),
    ip_address VARCHAR(45),
    user_agent TEXT,
    used_at TIMESTAMPTZ DEFAULT NOW(),
    created_at TIMESTAMPTZ DEFAULT NOW(),
    UNIQUE(coupon_code, user_unique_id)
);

-- Index pour améliorer les performances
CREATE INDEX IF NOT EXISTS idx_coupon_usage_code ON coupon_usage(coupon_code);
CREATE INDEX IF NOT EXISTS idx_coupon_usage_user ON coupon_usage(user_unique_id);
CREATE INDEX IF NOT EXISTS idx_coupon_usage_telegram ON coupon_usage(user_telegram_id);


