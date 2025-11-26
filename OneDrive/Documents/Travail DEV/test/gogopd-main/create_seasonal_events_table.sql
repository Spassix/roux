-- ============================================
-- CRÉATION DE LA TABLE season_events DANS SUPABASE
-- ============================================
-- Ce script crée la table pour gérer les événements saisonniers
-- Usage: Exécutez ce script dans l'éditeur SQL de Supabase

-- Créer la table season_events
CREATE TABLE IF NOT EXISTS season_events (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL UNIQUE,
    enabled BOOLEAN DEFAULT false,
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Créer les index pour améliorer les performances
CREATE INDEX IF NOT EXISTS idx_season_events_enabled ON season_events(enabled);
CREATE INDEX IF NOT EXISTS idx_season_events_dates ON season_events(start_date, end_date);

-- Insérer les événements par défaut
-- IMPORTANT: Les noms doivent correspondre exactement à ceux dans admin/events.php
INSERT INTO season_events (name, enabled, created_at, updated_at) VALUES 
    ('Noël', false, NOW(), NOW()),
    ('Halloween', false, NOW(), NOW()),
    ('St-Valentin', false, NOW(), NOW()),
    ('Pâques', false, NOW(), NOW()),
    ('Nouvel An', false, NOW(), NOW())
ON CONFLICT (name) DO UPDATE SET updated_at = NOW();

-- Créer une fonction pour mettre à jour automatiquement updated_at
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Créer un trigger pour mettre à jour automatiquement updated_at
DROP TRIGGER IF EXISTS update_season_events_updated_at ON season_events;
CREATE TRIGGER update_season_events_updated_at
    BEFORE UPDATE ON season_events
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- Vérifier que les données ont été insérées
SELECT * FROM season_events ORDER BY name;

-- ============================================
-- NOTES IMPORTANTES
-- ============================================
-- 1. Un seul événement peut être enabled=true à la fois
-- 2. Les événements ne sont actifs que si:
--    - enabled = true
--    - start_date <= date_actuelle <= end_date
-- 3. La table est automatiquement mise à jour avec updated_at lors des modifications
-- ============================================

