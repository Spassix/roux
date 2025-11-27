# Configuration de la Boutique

## ⚠️ IMPORTANT : Configuration des clés API

Avant de déployer cette boutique, vous devez configurer les clés API dans le fichier `config.php`.

### 📍 Où trouver vos clés Supabase ?

1. Connectez-vous à votre [Dashboard Supabase](https://app.supabase.com)
2. Sélectionnez votre projet
3. Allez dans **Settings** > **API**
4. Vous trouverez :
   - **Project URL** → C'est votre `SUPABASE_URL`
   - **anon public** key → C'est votre `SUPABASE_ANON_KEY`
   - **service_role** secret key → C'est votre `SUPABASE_SERVICE_KEY` ⚠️

### 1. Configuration Supabase

Ouvrez le fichier `config.php` et remplissez les valeurs suivantes :

```php
// URL Supabase (ex: https://abcdefghijklmnop.supabase.co)
define('SUPABASE_URL', 'https://VOTRE_PROJET.supabase.co');

// Clé anon (publique – utilisée par le site / API)
// Format: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
define('SUPABASE_ANON_KEY', 'VOTRE_CLE_ANON_ICI');

// Clé service (ULTRA sensible — admin uniquement)
// Format: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
// ⚠️ NE JAMAIS PARTAGER CETTE CLÉ PUBLIQUEMENT
define('SUPABASE_SERVICE_KEY', 'VOTRE_CLE_SERVICE_ICI');
```

### 2. Configuration via fichier .env (Recommandé)

Pour une meilleure sécurité, vous pouvez créer un fichier `.env` à la racine du projet :

```env
# URL Supabase
SUPABASE_URL=https://VOTRE_PROJET.supabase.co

# Clé anonyme (publique)
SUPABASE_ANON_KEY=VOTRE_CLE_ANON_ICI

# Clé service (ULTRA sensible)
SUPABASE_SERVICE_KEY=VOTRE_CLE_SERVICE_ICI

# Clé API backend (optionnel)
API_SECRET_KEY=VOTRE_CLE_SECRETE_ICI
```

⚠️ **Important** : Ajoutez `.env` à votre `.gitignore` pour ne pas commiter vos clés !

### 3. Configuration API Backend (optionnel)

Si vous utilisez une clé API backend pour l'authentification interne :

```php
define('API_SECRET_KEY', 'VOTRE_CLE_SECRETE_ICI');
```

Ou via un fichier `.env` (voir section 2 ci-dessus).

## 📋 Structure des fichiers

- `config.php` - Configuration principale (clés API)
- `supabase_client.php` - Client Supabase
- `supabase_storage.php` - Gestion du stockage Supabase
- `telegram_guard.php` - Protection Telegram WebApp
- `router.php` - Routeur simple
- `index.php` - Point d'entrée (redirige vers shop/)
- `checkout.php` - Traitement des commandes
- `create_admin.php` - Script de création d'admin (⚠️ À supprimer après utilisation)

### Dossiers

- `admin/` - Panel d'administration
- `api/` - API REST
- `shop/` - Boutique publique

## 🗄️ Base de données

Exécutez les fichiers SQL dans l'ordre suivant pour créer la structure de base de données :

1. `supabase_schema.sql` - Schéma principal
2. `create_reviews_table.sql` - Table des avis
3. `create_seasonal_events_table.sql` - Table des événements saisonniers
4. `supabase_storage_setup.sql` - Configuration du stockage
5. `supabase_rls_policies.sql` - Politiques RLS (Row Level Security)

## 🚀 Déploiement - Guide étape par étape

### Étape 1 : Configuration des clés API

1. Ouvrez `config.php` et remplissez les valeurs Supabase
2. Ou créez un fichier `.env` avec vos clés (recommandé)
3. Vérifiez votre configuration avec `check_config.php` (voir ci-dessous)

### Étape 2 : Configuration de la base de données Supabase

1. Connectez-vous à votre [Dashboard Supabase](https://app.supabase.com)
2. Allez dans **SQL Editor**
3. Exécutez les fichiers SQL dans l'ordre suivant :
   - `supabase_schema.sql` - Schéma principal
   - `create_reviews_table.sql` - Table des avis
   - `create_seasonal_events_table.sql` - Table des événements saisonniers
   - `supabase_storage_setup.sql` - Configuration du stockage
   - `supabase_rls_policies.sql` - Politiques RLS (Row Level Security)

### Étape 3 : Création du compte administrateur

1. Accédez à `create_admin.php` dans votre navigateur
2. Remplissez le formulaire pour créer votre compte admin
3. ⚠️ **IMPORTANT** : Supprimez `create_admin.php` après utilisation pour la sécurité

### Étape 4 : Configuration du serveur web

- **Apache** : Configurez le DocumentRoot pour pointer vers ce dossier
- **Nginx** : Configurez le root pour pointer vers ce dossier
- **PHP** : Assurez-vous que PHP 7.4+ est installé avec les extensions :
  - `curl` (requis pour Supabase)
  - `json` (requis pour le traitement JSON)
  - `session` (requis pour l'authentification)

### Étape 5 : Vérification

1. Accédez à `check_config.php` pour vérifier votre configuration
2. Testez la connexion à Supabase
3. Vérifiez que vous pouvez vous connecter au panel admin

## 🔒 Sécurité

### ⚠️ Règles de sécurité importantes

1. **Clés API** :
   - Ne partagez JAMAIS les clés API publiquement
   - Ne commitez JAMAIS `config.php` avec des clés réelles dans Git
   - Utilisez un fichier `.env` et ajoutez-le à `.gitignore`
   - La clé `SUPABASE_SERVICE_KEY` est ULTRA sensible - ne l'exposez jamais côté client

2. **Fichiers sensibles** :
   - Supprimez `create_admin.php` après création du compte admin
   - Ne laissez pas de fichiers de configuration avec des clés en production

3. **Production** :
   - Activez HTTPS en production (obligatoire)
   - Désactivez l'affichage des erreurs PHP en production
   - Configurez correctement les politiques RLS dans Supabase
   - Utilisez des mots de passe forts pour les comptes admin

4. **Supabase** :
   - Vérifiez que les politiques RLS sont correctement configurées
   - Ne désactivez pas RLS en production
   - Limitez les permissions de la clé anon au strict nécessaire

## 🧪 Vérification de la configuration

Un script `check_config.php` est disponible pour vérifier votre configuration :
- Vérifie que les clés API sont définies
- Teste la connexion à Supabase
- Vérifie que les tables existent
- Affiche les erreurs de configuration

Accédez à `check_config.php` dans votre navigateur après avoir configuré vos clés.

