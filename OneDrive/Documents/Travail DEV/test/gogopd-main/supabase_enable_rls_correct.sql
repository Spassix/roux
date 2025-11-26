-- ============================================
-- ✅ RÉACTIVER RLS AVEC LES BONNES POLITIQUES
-- ============================================
-- 
-- Ce script active RLS avec des politiques qui permettent:
-- - La boutique de lire les données (lecture publique)
-- - Le panel admin de tout gérer (service_role)
-- ============================================

-- ============================================
-- 1️⃣ TABLE: PRODUCTS
-- ============================================

ALTER TABLE products ENABLE ROW LEVEL SECURITY;

-- Supprimer les anciennes politiques
DROP POLICY IF EXISTS "products_select_public" ON products;
DROP POLICY IF EXISTS "products_all_service" ON products;
DROP POLICY IF EXISTS "Public can read active products" ON products;
DROP POLICY IF EXISTS "Service role can manage products" ON products;

-- Lecture publique (boutique)
CREATE POLICY "products_select_public" 
ON products FOR SELECT 
TO public 
USING (active = true);

-- Service role peut tout faire (panel admin)
CREATE POLICY "products_all_service" 
ON products FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 2️⃣ TABLE: CATEGORIES
-- ============================================

ALTER TABLE categories ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "categories_select_public" ON categories;
DROP POLICY IF EXISTS "categories_all_service" ON categories;
DROP POLICY IF EXISTS "Public can read enabled categories" ON categories;
DROP POLICY IF EXISTS "Service role can manage categories" ON categories;

CREATE POLICY "categories_select_public" 
ON categories FOR SELECT 
TO public 
USING (enabled = true);

CREATE POLICY "categories_all_service" 
ON categories FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 3️⃣ TABLE: FARMS
-- ============================================

ALTER TABLE farms ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "farms_select_public" ON farms;
DROP POLICY IF EXISTS "farms_all_service" ON farms;
DROP POLICY IF EXISTS "Public can read enabled farms" ON farms;
DROP POLICY IF EXISTS "Service role can manage farms" ON farms;

CREATE POLICY "farms_select_public" 
ON farms FOR SELECT 
TO public 
USING (enabled = true);

CREATE POLICY "farms_all_service" 
ON farms FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 4️⃣ TABLE: ORDERS
-- ============================================

ALTER TABLE orders ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "orders_all_service" ON orders;
DROP POLICY IF EXISTS "orders_insert_public" ON orders;
DROP POLICY IF EXISTS "Service role can manage orders" ON orders;

-- Service role peut tout faire (panel admin)
CREATE POLICY "orders_all_service" 
ON orders FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- Public peut créer des commandes (checkout)
CREATE POLICY "orders_insert_public" 
ON orders FOR INSERT 
TO public 
WITH CHECK (true);

-- ============================================
-- 5️⃣ TABLE: SOCIALS
-- ============================================

ALTER TABLE socials ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "socials_select_public" ON socials;
DROP POLICY IF EXISTS "socials_all_service" ON socials;
DROP POLICY IF EXISTS "Public can read enabled socials" ON socials;
DROP POLICY IF EXISTS "Service role can manage socials" ON socials;

CREATE POLICY "socials_select_public" 
ON socials FOR SELECT 
TO public 
USING (enabled = true);

CREATE POLICY "socials_all_service" 
ON socials FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 6️⃣ TABLE: SETTINGS
-- ============================================

ALTER TABLE settings ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "settings_select_public" ON settings;
DROP POLICY IF EXISTS "settings_all_service" ON settings;
DROP POLICY IF EXISTS "Public can read settings" ON settings;
DROP POLICY IF EXISTS "Service role can manage settings" ON settings;

CREATE POLICY "settings_select_public" 
ON settings FOR SELECT 
TO public 
USING (true);

CREATE POLICY "settings_all_service" 
ON settings FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 7️⃣ TABLE: THEME_SETTINGS
-- ============================================

ALTER TABLE theme_settings ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "theme_settings_select_public" ON theme_settings;
DROP POLICY IF EXISTS "theme_settings_all_service" ON theme_settings;
DROP POLICY IF EXISTS "Public can read theme settings" ON theme_settings;
DROP POLICY IF EXISTS "Service role can manage theme settings" ON theme_settings;

CREATE POLICY "theme_settings_select_public" 
ON theme_settings FOR SELECT 
TO public 
USING (true);

CREATE POLICY "theme_settings_all_service" 
ON theme_settings FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 8️⃣ TABLE: TYPOGRAPHY
-- ============================================

ALTER TABLE typography ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "typography_select_public" ON typography;
DROP POLICY IF EXISTS "typography_all_service" ON typography;
DROP POLICY IF EXISTS "Public can read typography" ON typography;
DROP POLICY IF EXISTS "Service role can manage typography" ON typography;

CREATE POLICY "typography_select_public" 
ON typography FOR SELECT 
TO public 
USING (true);

CREATE POLICY "typography_all_service" 
ON typography FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 9️⃣ TABLE: MAINTENANCE
-- ============================================

ALTER TABLE maintenance ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "maintenance_select_public" ON maintenance;
DROP POLICY IF EXISTS "maintenance_all_service" ON maintenance;
DROP POLICY IF EXISTS "Public can read maintenance" ON maintenance;
DROP POLICY IF EXISTS "Service role can manage maintenance" ON maintenance;

CREATE POLICY "maintenance_select_public" 
ON maintenance FOR SELECT 
TO public 
USING (true);

CREATE POLICY "maintenance_all_service" 
ON maintenance FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 🔟 TABLE: LOADING_PAGE
-- ============================================

ALTER TABLE loading_page ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "loading_page_select_public" ON loading_page;
DROP POLICY IF EXISTS "loading_page_all_service" ON loading_page;
DROP POLICY IF EXISTS "Public can read loading page" ON loading_page;
DROP POLICY IF EXISTS "Service role can manage loading page" ON loading_page;

CREATE POLICY "loading_page_select_public" 
ON loading_page FOR SELECT 
TO public 
USING (true);

CREATE POLICY "loading_page_all_service" 
ON loading_page FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 1️⃣1️⃣ TABLE: SEASON_EVENTS
-- ============================================

ALTER TABLE season_events ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "season_events_select_public" ON season_events;
DROP POLICY IF EXISTS "season_events_all_service" ON season_events;
DROP POLICY IF EXISTS "Public can read season events" ON season_events;
DROP POLICY IF EXISTS "Service role can manage season events" ON season_events;

CREATE POLICY "season_events_select_public" 
ON season_events FOR SELECT 
TO public 
USING (true);

CREATE POLICY "season_events_all_service" 
ON season_events FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 1️⃣2️⃣ TABLE: COUPONS
-- ============================================

ALTER TABLE coupons ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "coupons_select_public" ON coupons;
DROP POLICY IF EXISTS "coupons_all_service" ON coupons;
DROP POLICY IF EXISTS "Public can read enabled coupons" ON coupons;
DROP POLICY IF EXISTS "Service role can manage coupons" ON coupons;

CREATE POLICY "coupons_select_public" 
ON coupons FOR SELECT 
TO public 
USING (enabled = true);

CREATE POLICY "coupons_all_service" 
ON coupons FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 1️⃣3️⃣ TABLE: REVIEWS
-- ============================================

ALTER TABLE reviews ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "reviews_select_public" ON reviews;
DROP POLICY IF EXISTS "reviews_insert_public" ON reviews;
DROP POLICY IF EXISTS "reviews_all_service" ON reviews;
DROP POLICY IF EXISTS "Public can read approved reviews" ON reviews;
DROP POLICY IF EXISTS "Public can create reviews" ON reviews;
DROP POLICY IF EXISTS "Service role can manage reviews" ON reviews;

-- Lecture publique des avis approuvés (boutique)
CREATE POLICY "reviews_select_public" 
ON reviews FOR SELECT 
TO public 
USING (approved = true);

-- Création publique d'avis (boutique)
CREATE POLICY "reviews_insert_public" 
ON reviews FOR INSERT 
TO public 
WITH CHECK (true);

-- Service role peut tout faire (panel admin)
CREATE POLICY "reviews_all_service" 
ON reviews FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- 1️⃣4️⃣ TABLE: ADMINS
-- ============================================

ALTER TABLE admins ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "admins_all_service" ON admins;
DROP POLICY IF EXISTS "No public access to admins" ON admins;
DROP POLICY IF EXISTS "Service role can manage admins" ON admins;

-- Service role uniquement (pas d'accès public)
CREATE POLICY "admins_all_service" 
ON admins FOR ALL 
TO service_role 
USING (true) 
WITH CHECK (true);

-- ============================================
-- ✅ RLS RÉACTIVÉ AVEC LES BONNES POLITIQUES
-- ============================================
-- 
-- Après avoir exécuté ce script:
-- ✅ RLS est activé sur toutes les tables
-- ✅ La boutique peut lire les données (lecture publique)
-- ✅ Le panel admin peut tout gérer (service_role)
-- ✅ Le site devrait fonctionner normalement
-- ============================================

