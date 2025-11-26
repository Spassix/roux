-- ============================================
-- 🔐 POLITIQUES RLS (Row Level Security)
-- Pour synchroniser Panel Admin et Boutique
-- ============================================
-- 
-- INSTRUCTIONS:
-- 1. Allez sur https://supabase.com/dashboard
-- 2. Sélectionnez votre projet
-- 3. Allez dans SQL Editor
-- 4. Collez ce script et exécutez-le
-- ============================================

-- ============================================
-- 1️⃣ TABLE: PRODUCTS
-- ============================================

-- Activer RLS
ALTER TABLE products ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read active products" ON products;
CREATE POLICY "Public can read active products"
ON products
FOR SELECT
TO public
USING (active = true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage products" ON products;
CREATE POLICY "Service role can manage products"
ON products
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 2️⃣ TABLE: CATEGORIES
-- ============================================

-- Activer RLS
ALTER TABLE categories ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read enabled categories" ON categories;
CREATE POLICY "Public can read enabled categories"
ON categories
FOR SELECT
TO public
USING (enabled = true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage categories" ON categories;
CREATE POLICY "Service role can manage categories"
ON categories
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 3️⃣ TABLE: FARMS
-- ============================================

-- Activer RLS
ALTER TABLE farms ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read enabled farms" ON farms;
CREATE POLICY "Public can read enabled farms"
ON farms
FOR SELECT
TO public
USING (enabled = true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage farms" ON farms;
CREATE POLICY "Service role can manage farms"
ON farms
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 4️⃣ TABLE: ORDERS
-- ============================================

-- Activer RLS
ALTER TABLE orders ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture/Écriture uniquement pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage orders" ON orders;
CREATE POLICY "Service role can manage orders"
ON orders
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 5️⃣ TABLE: SOCIALS
-- ============================================

-- Activer RLS
ALTER TABLE socials ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read enabled socials" ON socials;
CREATE POLICY "Public can read enabled socials"
ON socials
FOR SELECT
TO public
USING (enabled = true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage socials" ON socials;
CREATE POLICY "Service role can manage socials"
ON socials
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 6️⃣ TABLE: SETTINGS
-- ============================================

-- Activer RLS
ALTER TABLE settings ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read settings" ON settings;
CREATE POLICY "Public can read settings"
ON settings
FOR SELECT
TO public
USING (true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage settings" ON settings;
CREATE POLICY "Service role can manage settings"
ON settings
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 7️⃣ TABLE: THEME_SETTINGS
-- ============================================

-- Activer RLS
ALTER TABLE theme_settings ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read theme settings" ON theme_settings;
CREATE POLICY "Public can read theme settings"
ON theme_settings
FOR SELECT
TO public
USING (true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage theme settings" ON theme_settings;
CREATE POLICY "Service role can manage theme settings"
ON theme_settings
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 8️⃣ TABLE: TYPOGRAPHY
-- ============================================

-- Activer RLS
ALTER TABLE typography ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read typography" ON typography;
CREATE POLICY "Public can read typography"
ON typography
FOR SELECT
TO public
USING (true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage typography" ON typography;
CREATE POLICY "Service role can manage typography"
ON typography
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 9️⃣ TABLE: MAINTENANCE
-- ============================================

-- Activer RLS
ALTER TABLE maintenance ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read maintenance" ON maintenance;
CREATE POLICY "Public can read maintenance"
ON maintenance
FOR SELECT
TO public
USING (true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage maintenance" ON maintenance;
CREATE POLICY "Service role can manage maintenance"
ON maintenance
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 🔟 TABLE: LOADING_PAGE
-- ============================================

-- Activer RLS
ALTER TABLE loading_page ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read loading page" ON loading_page;
CREATE POLICY "Public can read loading page"
ON loading_page
FOR SELECT
TO public
USING (true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage loading page" ON loading_page;
CREATE POLICY "Service role can manage loading page"
ON loading_page
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 1️⃣1️⃣ TABLE: SEASON_EVENTS
-- ============================================

-- Activer RLS
ALTER TABLE season_events ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read season events" ON season_events;
CREATE POLICY "Public can read season events"
ON season_events
FOR SELECT
TO public
USING (true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage season events" ON season_events;
CREATE POLICY "Service role can manage season events"
ON season_events
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 1️⃣2️⃣ TABLE: COUPONS
-- ============================================

-- Activer RLS
ALTER TABLE coupons ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique (pour la boutique)
DROP POLICY IF EXISTS "Public can read enabled coupons" ON coupons;
CREATE POLICY "Public can read enabled coupons"
ON coupons
FOR SELECT
TO public
USING (enabled = true);

-- Politique: Écriture pour service_role (panel admin)
DROP POLICY IF EXISTS "Service role can manage coupons" ON coupons;
CREATE POLICY "Service role can manage coupons"
ON coupons
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 1️⃣3️⃣ TABLE: REVIEWS
-- ============================================

-- Activer RLS
ALTER TABLE reviews ENABLE ROW LEVEL SECURITY;

-- Politique: Lecture publique des avis approuvés (pour la boutique)
DROP POLICY IF EXISTS "Public can read approved reviews" ON reviews;
CREATE POLICY "Public can read approved reviews"
ON reviews
FOR SELECT
TO public
USING (approved = true);

-- Politique: Écriture publique pour créer des avis (pour la boutique)
DROP POLICY IF EXISTS "Public can create reviews" ON reviews;
CREATE POLICY "Public can create reviews"
ON reviews
FOR INSERT
TO public
WITH CHECK (true);

-- Politique: Écriture pour service_role (panel admin - pour approuver)
DROP POLICY IF EXISTS "Service role can manage reviews" ON reviews;
CREATE POLICY "Service role can manage reviews"
ON reviews
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- 1️⃣4️⃣ TABLE: ADMINS
-- ============================================

-- Activer RLS
ALTER TABLE admins ENABLE ROW LEVEL SECURITY;

-- Politique: Aucun accès public (sécurité)
DROP POLICY IF EXISTS "No public access to admins" ON admins;
CREATE POLICY "No public access to admins"
ON admins
FOR SELECT
TO public
USING (false);

-- Politique: Écriture pour service_role uniquement (panel admin)
DROP POLICY IF EXISTS "Service role can manage admins" ON admins;
CREATE POLICY "Service role can manage admins"
ON admins
FOR ALL
TO service_role
USING (true)
WITH CHECK (true);

-- ============================================
-- ✅ FIN DES POLITIQUES RLS
-- ============================================
-- 
-- Après avoir exécuté ce script:
-- ✅ La boutique peut lire les produits, catégories, etc. (lecture publique)
-- ✅ Le panel admin peut créer/modifier/supprimer (service_role)
-- ✅ Les données sont synchronisées en temps réel
-- ============================================

