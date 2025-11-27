# 🚀 Guide Complet Supabase - PISTACHIO420

## ⚠️ IMPORTANT : Configuration Supabase

Ce guide vous évitera de refaire les mêmes erreurs lors de la configuration Supabase.

---

## 📋 ÉTAPE 1 : Configuration des Clés API

### 1.1 Récupérer vos clés Supabase

1. Connectez-vous à [Supabase Dashboard](https://app.supabase.com)
2. Sélectionnez votre projet
3. Allez dans **Settings** > **API**
4. Vous trouverez :
   - **Project URL** → `SUPABASE_URL`
   - **anon public** key → `SUPABASE_ANON_KEY`
   - **service_role** secret key → `SUPABASE_SERVICE_KEY` ⚠️

### 1.2 Configurer les clés

**Option A : Fichier `.env` (Recommandé)**

1. Copiez `.env.example` et renommez-le en `.env`
2. Remplissez avec vos vraies clés :

```env
# URL Supabase
SUPABASE_URL=https://VOTRE_PROJET.supabase.co

# Clé anonyme (publique) - Utilisée par la boutique
SUPABASE_ANON_KEY=eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...

# Clé service (ULTRA SENSIBLE - Admin uniquement)
# ⚠️ NE JAMAIS PARTAGER CETTE CLÉ PUBLIQUEMENT ⚠️
SUPABASE_SERVICE_KEY=eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
```

**Option B : Fichier `config.php`**

Modifiez `config.php` directement (moins sécurisé) :

```php
define('SUPABASE_URL', 'https://VOTRE_PROJET.supabase.co');
define('SUPABASE_ANON_KEY', 'VOTRE_CLE_ANON');
define('SUPABASE_SERVICE_KEY', 'VOTRE_CLE_SERVICE');
```

⚠️ **Important** : Ajoutez `.env` à votre `.gitignore` !

---

## 📋 ÉTAPE 2 : Création de la Base de Données

### 2.1 Ordre d'exécution des scripts SQL

**IMPORTANT : Exécutez les scripts dans cet ordre exact !**

1. **`supabase_schema.sql`** - Crée toutes les tables
2. **`create_reviews_table.sql`** - Table des avis (si nécessaire)
3. **`create_seasonal_events_table.sql`** - Table des événements saisonniers
4. **`supabase_storage_setup.sql`** - Configuration du stockage
5. **`fix_rls_boutique.sql`** - ⚠️ **CRUCIAL** : Politiques RLS pour la boutique

### 2.2 Comment exécuter les scripts

1. Allez sur [Supabase Dashboard](https://app.supabase.com)
2. Sélectionnez votre projet
3. Allez dans **SQL Editor**
4. Collez le contenu du script SQL
5. Cliquez sur **Run** ou **Exécuter**
6. Répétez pour chaque script dans l'ordre

---

## 📋 ÉTAPE 3 : Configuration RLS (Row Level Security)

### ⚠️ ERREUR FRÉQUENTE : RLS bloque l'accès

**Symptôme :** La boutique ne s'affiche rien (pas de produits, catégories, etc.)

**Cause :** Les politiques RLS ne permettent pas la lecture publique

**Solution :** Exécutez **`fix_rls_boutique.sql`** dans Supabase SQL Editor

Ce script crée les politiques nécessaires pour :
- ✅ Lecture publique des produits actifs
- ✅ Lecture publique des catégories activées
- ✅ Lecture publique des farms activées
- ✅ Lecture publique des réseaux sociaux activés
- ✅ Lecture publique des settings
- ✅ Lecture publique de la maintenance
- ✅ Permissions admin complètes (service_role)

---

## 📋 ÉTAPE 4 : Configuration du Storage

### 4.1 Créer les buckets

1. Allez dans **Storage** > **New bucket**
2. Créez les buckets suivants :
   - **`photos`** - Public: Oui, File size limit: 10 MB
   - **`videos`** - Public: Oui, File size limit: 50 MB

### 4.2 Configurer les politiques Storage

Les politiques Storage doivent être configurées via l'interface Supabase :

1. Allez dans **Storage** > **Policies**
2. Pour chaque bucket, créez :
   - **Public Access** (SELECT pour public)
   - **Authenticated Upload** (INSERT pour authenticated)
   - **Authenticated Update** (UPDATE pour authenticated)
   - **Authenticated Delete** (DELETE pour authenticated)

---

## 📋 ÉTAPE 5 : Vérification

### 5.1 Vérifier la configuration

Créez un fichier `check_config.php` simple ou vérifiez manuellement :
- ✅ Les clés API sont définies dans `.env` ou `config.php`
- ✅ La connexion Supabase fonctionne
- ✅ Les tables existent dans Supabase Dashboard

### 5.2 Vérifier les données

Dans Supabase Dashboard > **Table Editor**, vérifiez que :
- Les produits ont `active = true` pour s'afficher dans la boutique
- Les catégories ont `enabled = true`
- Les farms ont `enabled = true`
- Les réseaux sociaux ont `enabled = true`

---

## 🔧 PROBLÈMES COURANTS ET SOLUTIONS

### Problème 1 : "Could not find the 'sort_order' column"

**Solution :** Exécutez `add_sort_order_to_farms.sql` dans Supabase SQL Editor

### Problème 2 : La boutique ne s'affiche rien

**Solution :** 
1. Vérifiez que `fix_rls_boutique.sql` a été exécuté
2. Vérifiez que les données ont `enabled = true` ou `active = true`
3. Vérifiez que `TELEGRAM_BYPASS = true` dans `config.php` pour le développement

### Problème 3 : La maintenance ne s'affiche pas

**Solution :**
1. Vérifiez que la table `maintenance` existe
2. Vérifiez que RLS permet la lecture publique (exécutez `fix_rls_boutique.sql`)
3. Vérifiez que `enabled = true` dans la base de données

### Problème 4 : Les produits n'apparaissent pas dans le panel admin

**Solution :** Le panel admin utilise la clé SERVICE, vérifiez que `SUPABASE_SERVICE_KEY` est correctement configurée

### Problème 5 : Telegram Guard bloque l'accès

**Solution :** Dans `config.php`, définissez `TELEGRAM_BYPASS = true` pour le développement

---

## 📝 CHECKLIST DE CONFIGURATION

- [ ] Clés API configurées (`.env` ou `config.php`)
- [ ] Scripts SQL exécutés dans l'ordre
- [ ] `fix_rls_boutique.sql` exécuté (CRUCIAL !)
- [ ] Buckets Storage créés (photos, videos)
- [ ] Politiques Storage configurées
- [ ] Données de test créées avec `enabled = true` / `active = true`
- [ ] Compte admin créé via `create_admin.php`
- [ ] Boutique accessible et affiche les données

---

## 🔐 SÉCURITÉ

### ⚠️ IMPORTANT

1. **Ne jamais commiter** le fichier `.env` dans Git
2. **Ne jamais partager** la clé `SUPABASE_SERVICE_KEY` publiquement
3. **Supprimer** `create_admin.php` après avoir créé votre compte admin
4. **Désactiver** `TELEGRAM_BYPASS` en production

---

## 📚 RESSOURCES

- [Documentation Supabase](https://supabase.com/docs)
- [Guide RLS Supabase](https://supabase.com/docs/guides/auth/row-level-security)
- [API Supabase](https://supabase.com/docs/reference/javascript/introduction)

---

## 🆘 EN CAS DE PROBLÈME

1. Vérifiez les logs PHP (fichier `error_log`)
2. Vérifiez les politiques RLS dans Supabase Dashboard > **Authentication** > **Policies**
3. Vérifiez que les données existent et ont les bons statuts (`enabled`, `active`)
4. Vérifiez que `fix_rls_boutique.sql` a été exécuté

---

**Dernière mise à jour :** 2024

