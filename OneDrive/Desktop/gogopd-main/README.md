# 🛒 Roux - Boutique E-commerce Telegram

Boutique e-commerce intégrée avec Telegram WebApp, système de panier, codes promo, roue de la chance et panel d'administration complet.

## 🚀 Fonctionnalités

### Boutique
- ✅ Catalogue de produits avec variantes
- ✅ Panier multi-étapes (Panier → Service → Informations → Récapitulatif)
- ✅ Codes promo avec suivi d'utilisation
- ✅ 🎡 Roue de la chance (gains configurables)
- ✅ Avis clients
- ✅ Événements saisonniers
- ✅ Protection Telegram WebApp

### Panel Admin
- ✅ Gestion des produits, catégories, farms
- ✅ Configuration du panier (services, paiements, liens de contact)
- ✅ Gestion des codes promo
- ✅ Configuration de la roue de la chance
- ✅ Gestion des avis clients
- ✅ Logs des commandes
- ✅ Événements saisonniers
- ✅ Maintenance mode

## 📋 Prérequis

- PHP 7.4+ (avec extensions: cURL, JSON, PDO)
- Compte Supabase (base de données PostgreSQL)
- Serveur web (Apache/Nginx) ou PHP built-in server pour développement

## 🔧 Installation

1. **Cloner le dépôt**
```bash
git clone https://github.com/Spassix/roux.git
cd roux
```

2. **Configurer les variables d'environnement**

Créer un fichier `.env` à la racine :
```env
SUPABASE_URL=https://votre-projet.supabase.co
SUPABASE_ANON_KEY=votre_cle_anon
SUPABASE_SERVICE_KEY=votre_cle_service
```

3. **Exécuter les scripts SQL**

Dans Supabase SQL Editor, exécuter dans l'ordre :
- `wheel_schema.sql` - Schéma de la roue de la chance
- `coupon_usage_schema.sql` - Suivi des codes promo
- `order_logs_schema.sql` - Logs des commandes
- `wheel_reset_function.sql` - Fonction de réinitialisation
- `create_reviews_table.sql` - Table des avis
- `create_seasonal_events_table.sql` - Table des événements

4. **Créer un compte admin**

Accéder à `create_admin.php` (à supprimer après utilisation) ou utiliser le panel admin.

5. **Lancer le serveur de développement**

```bash
# Windows
lancer_local.bat

# Linux/Mac
php -S localhost:8000
```

## 🔐 Sécurité

- ⚠️ **NE JAMAIS** commiter le fichier `.env` (déjà dans `.gitignore`)
- ⚠️ **NE JAMAIS** partager les clés Supabase publiquement
- ⚠️ La protection Telegram est activée par défaut (`TELEGRAM_BYPASS = false`)
- ⚠️ Supprimer `create_admin.php` après création du compte admin

## 📁 Structure du projet

```
roux/
├── admin/              # Panel d'administration
├── api/                # Endpoints API
├── shop/               # Boutique frontend
├── assets/             # CSS, JS, images
├── config.php          # Configuration principale
├── telegram_guard.php  # Protection Telegram
└── .env                # Variables d'environnement (à créer)
```

## 🎯 Utilisation

### Accès boutique
- URL : `http://localhost:8000/shop/`
- Accessible uniquement via Telegram WebApp (ou localhost en développement)

### Accès admin
- URL : `http://localhost:8000/admin/`
- Connexion avec identifiants admin

## 🛠️ Développement

### Désactiver la protection Telegram (développement)
Dans `config.php` :
```php
define('TELEGRAM_BYPASS', true);
```

### SSL Verification (développement local)
Dans `config.php` :
```php
define('SUPABASE_SSL_VERIFY', false);
```

## 📝 License

Propriétaire - Tous droits réservés

## 👤 Auteur

Spassix

---

⭐ Si ce projet vous est utile, n'hésitez pas à mettre une étoile !
