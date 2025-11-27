-- ============================================
-- 🔧 CORRECTION RLS POUR LA BOUTIQUE
-- Ce script corrige toutes les politiques RLS
-- pour permettre l'affichage dans la boutique
-- ============================================

-- ============================================
-- 1️⃣ TABLE: PRODUCTS
-- ============================================
ALTER TABLE products ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read active products" ON products;
DROP POLICY IF EXISTS "products_select_public" ON products;

-- Créer la politique de lecture publique pour les produits actifs
CREATE POLICY "Public can read active products"
ON products FOR SELECT
TO public
USING (active = true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage products" ON products;
CREATE POLICY "Service role can manage products"
ON products FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 2️⃣ TABLE: CATEGORIES
-- ============================================
ALTER TABLE categories ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read enabled categories" ON categories;
DROP POLICY IF EXISTS "categories_select_public" ON categories;

-- Créer la politique de lecture publique pour les catégories activées
CREATE POLICY "Public can read enabled categories"
ON categories FOR SELECT
TO public
USING (enabled = true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage categories" ON categories;
CREATE POLICY "Service role can manage categories"
ON categories FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 3️⃣ TABLE: FARMS
-- ============================================
ALTER TABLE farms ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read enabled farms" ON farms;
DROP POLICY IF EXISTS "farms_select_public" ON farms;

-- Créer la politique de lecture publique pour les farms activées
CREATE POLICY "Public can read enabled farms"
ON farms FOR SELECT
TO public
USING (enabled = true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage farms" ON farms;
CREATE POLICY "Service role can manage farms"
ON farms FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 4️⃣ TABLE: SOCIALS
-- ============================================
ALTER TABLE socials ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read enabled socials" ON socials;
DROP POLICY IF EXISTS "socials_select_public" ON socials;

-- Créer la politique de lecture publique pour les réseaux sociaux activés
CREATE POLICY "Public can read enabled socials"
ON socials FOR SELECT
TO public
USING (enabled = true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage socials" ON socials;
CREATE POLICY "Service role can manage socials"
ON socials FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 5️⃣ TABLE: SETTINGS
-- ============================================
ALTER TABLE settings ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read settings" ON settings;
DROP POLICY IF EXISTS "settings_select_public" ON settings;

-- Créer la politique de lecture publique pour tous les settings
CREATE POLICY "Public can read settings"
ON settings FOR SELECT
TO public
USING (true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage settings" ON settings;
CREATE POLICY "Service role can manage settings"
ON settings FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 6️⃣ TABLE: MAINTENANCE
-- ============================================
ALTER TABLE maintenance ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read maintenance" ON maintenance;
DROP POLICY IF EXISTS "maintenance_select_public" ON maintenance;

-- Créer la politique de lecture publique
CREATE POLICY "Public can read maintenance"
ON maintenance FOR SELECT
TO public
USING (true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage maintenance" ON maintenance;
CREATE POLICY "Service role can manage maintenance"
ON maintenance FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 7️⃣ TABLE: LOADING_PAGE
-- ============================================
ALTER TABLE loading_page ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read loading page" ON loading_page;
DROP POLICY IF EXISTS "loading_page_select_public" ON loading_page;

-- Créer la politique de lecture publique
CREATE POLICY "Public can read loading page"
ON loading_page FOR SELECT
TO public
USING (true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage loading page" ON loading_page;
CREATE POLICY "Service role can manage loading page"
ON loading_page FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 8️⃣ TABLE: SEASON_EVENTS
-- ============================================
ALTER TABLE season_events ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read season events" ON season_events;
DROP POLICY IF EXISTS "season_events_select_public" ON season_events;

-- Créer la politique de lecture publique
CREATE POLICY "Public can read season events"
ON season_events FOR SELECT
TO public
USING (true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage season events" ON season_events;
CREATE POLICY "Service role can manage season events"
ON season_events FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 9️⃣ TABLE: COUPONS
-- ============================================
ALTER TABLE coupons ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "Public can read enabled coupons" ON coupons;
DROP POLICY IF EXISTS "coupons_select_public" ON coupons;

-- Créer la politique de lecture publique pour les coupons activés
CREATE POLICY "Public can read enabled coupons"
ON coupons FOR SELECT
TO public
USING (enabled = true);

-- Politique pour service_role (admin)
DROP POLICY IF EXISTS "Service role can manage coupons" ON coupons;
CREATE POLICY "Service role can manage coupons"
ON coupons FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- ✅ FIN DU SCRIPT
-- ============================================
-- 
-- INSTRUCTIONS:
-- 1. Allez sur https://supabase.com/dashboard
-- 2. Sélectionnez votre projet
-- 3. Allez dans SQL Editor
-- 4. Collez ce script et exécutez-le
-- 5. Vérifiez que toutes les politiques sont créées
-- 
-- ============================================

