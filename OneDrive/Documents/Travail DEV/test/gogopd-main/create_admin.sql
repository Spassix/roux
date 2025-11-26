-- ============================================
-- Script SQL pour créer un compte admin
-- 
-- INSTRUCTIONS:
-- 1. Allez sur https://app.supabase.com/dashboard
-- 2. Sélectionnez votre projet
-- 3. Allez dans SQL Editor
-- 4. Remplacez les valeurs entre <...> ci-dessous
-- 5. Exécutez ce script
-- ============================================

-- IMPORTANT: Remplacez les valeurs suivantes:
-- <VOTRE_USERNAME> : Le nom d'utilisateur souhaité
-- <VOTRE_EMAIL> : Votre adresse email
-- <VOTRE_MOT_DE_PASSE_HACHE> : Le hash du mot de passe (voir instructions ci-dessous)

-- ============================================
-- GÉNÉRER LE HASH DU MOT DE PASSE
-- ============================================
-- Pour générer le hash du mot de passe, utilisez PHP:
-- 
-- php -r "echo password_hash('VOTRE_MOT_DE_PASSE', PASSWORD_DEFAULT);"
-- 
-- Ou utilisez le script PHP create_admin.php qui le fait automatiquement
-- ============================================

INSERT INTO admins (username, email, password_hash, role, active)
VALUES (
    '<VOTRE_USERNAME>',           -- Remplacez par votre nom d'utilisateur
    '<VOTRE_EMAIL>',              -- Remplacez par votre email
    '<VOTRE_MOT_DE_PASSE_HACHE>', -- Remplacez par le hash du mot de passe
    'admin',                      -- Rôle (par défaut: admin)
    true                          -- Actif (true = actif, false = désactivé)
);

-- Vérifier que l'admin a été créé
SELECT id, username, email, role, active, created_at 
FROM admins 
WHERE username = '<VOTRE_USERNAME>';

-- ============================================
-- EXEMPLE COMPLET (à adapter)
-- ============================================
-- INSERT INTO admins (username, email, password_hash, role, active)
-- VALUES (
--     'admin',
--     'admin@example.com',
--     '$2y$10$VotreHashGenereParPasswordHash',
--     'admin',
--     true
-- );



