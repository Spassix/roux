-- ============================================
-- 🔧 CORRECTION RLS - Rétablir l'accès
-- ============================================
-- 
-- Si le site ne fonctionne plus après avoir activé RLS,
-- exécutez ce script pour corriger les politiques
-- ============================================

-- ============================================
-- SOLUTION 1: Désactiver RLS temporairement
-- ============================================
-- (Décommentez si vous voulez désactiver RLS complètement)

-- ALTER TABLE products DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE categories DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE farms DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE orders DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE socials DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE settings DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE theme_settings DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE typography DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE maintenance DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE loading_page DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE season_events DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE coupons DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE reviews DISABLE ROW LEVEL SECURITY;
-- ALTER TABLE admins DISABLE ROW LEVEL SECURITY;

-- ============================================
-- SOLUTION 2: Corriger les politiques (RECOMMANDÉ)
-- ============================================

-- Supprimer toutes les anciennes politiques
DROP POLICY IF EXISTS "Public can read active products" ON products;
DROP POLICY IF EXISTS "Service role can manage products" ON products;
DROP POLICY IF EXISTS "Public can read enabled categories" ON categories;
DROP POLICY IF EXISTS "Service role can manage categories" ON categories;
DROP POLICY IF EXISTS "Public can read enabled farms" ON farms;
DROP POLICY IF EXISTS "Service role can manage farms" ON farms;
DROP POLICY IF EXISTS "Service role can manage orders" ON orders;
DROP POLICY IF EXISTS "Public can read enabled socials" ON socials;
DROP POLICY IF EXISTS "Service role can manage socials" ON socials;
DROP POLICY IF EXISTS "Public can read settings" ON settings;
DROP POLICY IF EXISTS "Service role can manage settings" ON settings;
DROP POLICY IF EXISTS "Public can read theme settings" ON theme_settings;
DROP POLICY IF EXISTS "Service role can manage theme settings" ON theme_settings;
DROP POLICY IF EXISTS "Public can read typography" ON typography;
DROP POLICY IF EXISTS "Service role can manage typography" ON typography;
DROP POLICY IF EXISTS "Public can read maintenance" ON maintenance;
DROP POLICY IF EXISTS "Service role can manage maintenance" ON maintenance;
DROP POLICY IF EXISTS "Public can read loading page" ON loading_page;
DROP POLICY IF EXISTS "Service role can manage loading page" ON loading_page;
DROP POLICY IF EXISTS "Public can read season events" ON season_events;
DROP POLICY IF EXISTS "Service role can manage season events" ON season_events;
DROP POLICY IF EXISTS "Public can read enabled coupons" ON coupons;
DROP POLICY IF EXISTS "Service role can manage coupons" ON coupons;
DROP POLICY IF EXISTS "Public can read approved reviews" ON reviews;
DROP POLICY IF EXISTS "Public can create reviews" ON reviews;
DROP POLICY IF EXISTS "Service role can manage reviews" ON reviews;
DROP POLICY IF EXISTS "No public access to admins" ON admins;
DROP POLICY IF EXISTS "Service role can manage admins" ON admins;

-- ============================================
-- NOUVELLES POLITIQUES SIMPLIFIÉES
-- ============================================

-- PRODUCTS: Lecture publique + Service role complet
CREATE POLICY "products_select_public" ON products FOR SELECT TO public USING (active = true);
CREATE POLICY "products_all_service" ON products FOR ALL TO service_role USING (true) WITH CHECK (true);

-- CATEGORIES: Lecture publique + Service role complet
CREATE POLICY "categories_select_public" ON categories FOR SELECT TO public USING (enabled = true);
CREATE POLICY "categories_all_service" ON categories FOR ALL TO service_role USING (true) WITH CHECK (true);

-- FARMS: Lecture publique + Service role complet
CREATE POLICY "farms_select_public" ON farms FOR SELECT TO public USING (enabled = true);
CREATE POLICY "farms_all_service" ON farms FOR ALL TO service_role USING (true) WITH CHECK (true);

-- ORDERS: Service role uniquement
CREATE POLICY "orders_all_service" ON orders FOR ALL TO service_role USING (true) WITH CHECK (true);
-- Permettre aussi la création publique (pour le checkout)
CREATE POLICY "orders_insert_public" ON orders FOR INSERT TO public WITH CHECK (true);

-- SOCIALS: Lecture publique + Service role complet
CREATE POLICY "socials_select_public" ON socials FOR SELECT TO public USING (enabled = true);
CREATE POLICY "socials_all_service" ON socials FOR ALL TO service_role USING (true) WITH CHECK (true);

-- SETTINGS: Lecture publique + Service role complet
CREATE POLICY "settings_select_public" ON settings FOR SELECT TO public USING (true);
CREATE POLICY "settings_all_service" ON settings FOR ALL TO service_role USING (true) WITH CHECK (true);

-- THEME_SETTINGS: Lecture publique + Service role complet
CREATE POLICY "theme_settings_select_public" ON theme_settings FOR SELECT TO public USING (true);
CREATE POLICY "theme_settings_all_service" ON theme_settings FOR ALL TO service_role USING (true) WITH CHECK (true);

-- TYPOGRAPHY: Lecture publique + Service role complet
CREATE POLICY "typography_select_public" ON typography FOR SELECT TO public USING (true);
CREATE POLICY "typography_all_service" ON typography FOR ALL TO service_role USING (true) WITH CHECK (true);

-- MAINTENANCE: Lecture publique + Service role complet
CREATE POLICY "maintenance_select_public" ON maintenance FOR SELECT TO public USING (true);
CREATE POLICY "maintenance_all_service" ON maintenance FOR ALL TO service_role USING (true) WITH CHECK (true);

-- LOADING_PAGE: Lecture publique + Service role complet
CREATE POLICY "loading_page_select_public" ON loading_page FOR SELECT TO public USING (true);
CREATE POLICY "loading_page_all_service" ON loading_page FOR ALL TO service_role USING (true) WITH CHECK (true);

-- SEASON_EVENTS: Lecture publique + Service role complet
CREATE POLICY "season_events_select_public" ON season_events FOR SELECT TO public USING (true);
CREATE POLICY "season_events_all_service" ON season_events FOR ALL TO service_role USING (true) WITH CHECK (true);

-- COUPONS: Lecture publique + Service role complet
CREATE POLICY "coupons_select_public" ON coupons FOR SELECT TO public USING (enabled = true);
CREATE POLICY "coupons_all_service" ON coupons FOR ALL TO service_role USING (true) WITH CHECK (true);

-- REVIEWS: Lecture publique (approuvés) + Création publique + Service role complet
CREATE POLICY "reviews_select_public" ON reviews FOR SELECT TO public USING (approved = true);
CREATE POLICY "reviews_insert_public" ON reviews FOR INSERT TO public WITH CHECK (true);
CREATE POLICY "reviews_all_service" ON reviews FOR ALL TO service_role USING (true) WITH CHECK (true);

-- ADMINS: Service role uniquement (pas d'accès public)
CREATE POLICY "admins_all_service" ON admins FOR ALL TO service_role USING (true) WITH CHECK (true);

-- ============================================
-- ✅ FIN DE LA CORRECTION
-- ============================================
-- 
-- Après avoir exécuté ce script:
-- ✅ La boutique peut lire les données (lecture publique)
-- ✅ Le panel admin peut tout gérer (service_role)
-- ✅ Le site devrait fonctionner normalement
-- ============================================

