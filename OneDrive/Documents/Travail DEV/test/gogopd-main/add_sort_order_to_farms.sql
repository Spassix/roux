-- Ajouter le champ sort_order à la table farms si elle n'existe pas
ALTER TABLE farms ADD COLUMN IF NOT EXISTS sort_order INTEGER DEFAULT 0;

-- Créer un index pour améliorer les performances
CREATE INDEX IF NOT EXISTS idx_farms_sort_order ON farms(sort_order);

