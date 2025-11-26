-- ============================================
-- 🗄️ CONFIGURATION SUPABASE STORAGE
-- Pour Panel Admin - Upload Photos/Vidéos
-- ============================================
-- 
-- INSTRUCTIONS:
-- 1. Allez sur https://supabase.com/dashboard
-- 2. Sélectionnez votre projet
-- 3. Allez dans SQL Editor
-- 4. Collez ce script et exécutez-le
-- 
-- IMPORTANT: Créez d'abord les buckets via l'interface:
--   - Storage > New bucket > Nom: "photos" > Public: Oui
--   - Storage > New bucket > Nom: "videos" > Public: Oui
-- ============================================

-- ============================================
-- 1️⃣ POLITIQUES POUR LE BUCKET "photos"
-- ============================================

-- Politique: Lecture publique (pour afficher les images)
DROP POLICY IF EXISTS "Public Access - photos" ON storage.objects;
CREATE POLICY "Public Access - photos"
ON storage.objects
FOR SELECT
TO public
USING (bucket_id = 'photos');

-- Politique: Upload pour les utilisateurs authentifiés (via service key)
DROP POLICY IF EXISTS "Authenticated Upload - photos" ON storage.objects;
CREATE POLICY "Authenticated Upload - photos"
ON storage.objects
FOR INSERT
TO authenticated
WITH CHECK (bucket_id = 'photos');

-- Politique: Mise à jour pour les utilisateurs authentifiés
DROP POLICY IF EXISTS "Authenticated Update - photos" ON storage.objects;
CREATE POLICY "Authenticated Update - photos"
ON storage.objects
FOR UPDATE
TO authenticated
USING (bucket_id = 'photos');

-- Politique: Suppression pour les utilisateurs authentifiés
DROP POLICY IF EXISTS "Authenticated Delete - photos" ON storage.objects;
CREATE POLICY "Authenticated Delete - photos"
ON storage.objects
FOR DELETE
TO authenticated
USING (bucket_id = 'photos');

-- ============================================
-- 2️⃣ POLITIQUES POUR LE BUCKET "videos"
-- ============================================

-- Politique: Lecture publique (pour afficher les vidéos)
DROP POLICY IF EXISTS "Public Access - videos" ON storage.objects;
CREATE POLICY "Public Access - videos"
ON storage.objects
FOR SELECT
TO public
USING (bucket_id = 'videos');

-- Politique: Upload pour les utilisateurs authentifiés (via service key)
DROP POLICY IF EXISTS "Authenticated Upload - videos" ON storage.objects;
CREATE POLICY "Authenticated Upload - videos"
ON storage.objects
FOR INSERT
TO authenticated
WITH CHECK (bucket_id = 'videos');

-- Politique: Mise à jour pour les utilisateurs authentifiés
DROP POLICY IF EXISTS "Authenticated Update - videos" ON storage.objects;
CREATE POLICY "Authenticated Update - videos"
ON storage.objects
FOR UPDATE
TO authenticated
USING (bucket_id = 'videos');

-- Politique: Suppression pour les utilisateurs authentifiés
DROP POLICY IF EXISTS "Authenticated Delete - videos" ON storage.objects;
CREATE POLICY "Authenticated Delete - videos"
ON storage.objects
FOR DELETE
TO authenticated
USING (bucket_id = 'videos');

-- ============================================
-- 3️⃣ ACTIVER RLS SUR STORAGE.OBJECTS
-- ============================================

-- S'assurer que RLS est activé (normalement déjà activé par défaut)
ALTER TABLE storage.objects ENABLE ROW LEVEL SECURITY;

-- ============================================
-- 4️⃣ VÉRIFICATION DES BUCKETS
-- ============================================

-- Vérifier que les buckets existent (cette requête ne les crée pas, juste vérifie)
-- Note: Les buckets doivent être créés via l'interface Supabase ou l'API REST
-- 
-- Pour créer les buckets via l'interface:
-- 1. Allez dans Storage
-- 2. Cliquez sur "New bucket"
-- 3. Nom: "photos" | Public: Oui | File size limit: 10 MB
-- 4. Nom: "videos" | Public: Oui | File size limit: 50 MB

-- ============================================
-- 5️⃣ PERMISSIONS SUPPLÉMENTAIRES
-- ============================================

-- Permettre l'accès public aux métadonnées des fichiers
DROP POLICY IF EXISTS "Public Metadata Access - photos" ON storage.objects;
CREATE POLICY "Public Metadata Access - photos"
ON storage.objects
FOR SELECT
TO public
USING (bucket_id = 'photos');

DROP POLICY IF EXISTS "Public Metadata Access - videos" ON storage.objects;
CREATE POLICY "Public Metadata Access - videos"
ON storage.objects
FOR SELECT
TO public
USING (bucket_id = 'videos');

-- ============================================
-- ✅ FIN DE LA CONFIGURATION STORAGE
-- ============================================
-- 
-- Après avoir exécuté ce script:
-- 1. Vérifiez que les buckets "photos" et "videos" existent dans Storage
-- 2. Testez l'upload dans le panel admin
-- 3. Vérifiez que les images s'affichent dans la boutique
-- ============================================

