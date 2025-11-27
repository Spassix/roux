-- ============================================
-- 🚨 DÉSACTIVER RLS - Rétablir le site rapidement
-- ============================================
-- 
-- Si le site ne fonctionne plus, exécutez ce script
-- pour désactiver RLS et rétablir l'accès
-- ============================================

-- Désactiver RLS sur toutes les tables
ALTER TABLE products DISABLE ROW LEVEL SECURITY;
ALTER TABLE categories DISABLE ROW LEVEL SECURITY;
ALTER TABLE farms DISABLE ROW LEVEL SECURITY;
ALTER TABLE orders DISABLE ROW LEVEL SECURITY;
ALTER TABLE socials DISABLE ROW LEVEL SECURITY;
ALTER TABLE settings DISABLE ROW LEVEL SECURITY;
ALTER TABLE theme_settings DISABLE ROW LEVEL SECURITY;
ALTER TABLE typography DISABLE ROW LEVEL SECURITY;
ALTER TABLE maintenance DISABLE ROW LEVEL SECURITY;
ALTER TABLE loading_page DISABLE ROW LEVEL SECURITY;
ALTER TABLE season_events DISABLE ROW LEVEL SECURITY;
ALTER TABLE coupons DISABLE ROW LEVEL SECURITY;
ALTER TABLE reviews DISABLE ROW LEVEL SECURITY;
ALTER TABLE admins DISABLE ROW LEVEL SECURITY;

-- ============================================
-- ✅ RLS DÉSACTIVÉ
-- ============================================
-- 
-- Le site devrait maintenant fonctionner normalement
-- Toutes les tables sont accessibles sans restrictions
-- ============================================

