# rfgdfvgvdsf

Projet CALITEK V4 - Application e-commerce avec panel admin

## Structure du projet

- **CALITEKV4-main** : Application principale (frontend + API)
- **CALITEKV4-panel-admin** : Panel d'administration

## Installation

```bash
# Installer les dépendances pour chaque projet
cd CALITEKV4-main
npm install

cd ../CALITEKV4-panel-admin
npm install
```

## Configuration

Les variables d'environnement doivent être configurées dans Vercel Dashboard :

- `JWT_SECRET` : Clé secrète pour les tokens JWT
- `ALLOWED_ORIGINS` : Origines autorisées pour CORS
- `UPSTASH_REDIS_REST_URL` : URL Redis Upstash
- `UPSTASH_REDIS_REST_TOKEN` : Token Redis Upstash
- `DEFAULT_ADMIN_USERNAME` : Nom d'utilisateur admin
- `DEFAULT_ADMIN_PASSWORD` : Mot de passe admin
- `BLOB_READ_WRITE_TOKEN` : Token Vercel Blob

## Déploiement

Les deux projets sont configurés pour être déployés sur Vercel.

