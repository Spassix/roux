import { verifyToken } from '../auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { logSecurityEvent, getClientIP } from '../../security-utils.js';
import { verifyMobileTelegramAccess } from '../../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../../utils/cors-secure.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * GET /api/categories/[id] - Récupère une catégorie (public)
 * PUT /api/categories/[id] - Met à jour une catégorie (authentifié)
 * DELETE /api/categories/[id] - Supprime une catégorie (authentifié)
 */
export default async function handler(req, res) {
  if (req.method === 'OPTIONS') {
    // ✅ SÉCURITÉ: CORS sécurisé
    const corsHeaders = getCORSHeaders(req);
    res.writeHead(200, corsHeaders);
    res.end();
    return;
  }

  // Vérifier CORS pour les autres méthodes
  const corsAllowed = applySecureCORS(req, res);
  if (!corsAllowed) {
    return res.status(403).json({ error: 'Origin not allowed' });
  });
    res.end();
    return;
  }

  try {
    const { id } = req.query;
    const categoryId = Array.isArray(id) ? id[0] : id;

    if (!categoryId) {
      res.status(400).json({ error: 'ID catégorie requis' });
      return;
    }

    if (req.method === 'GET') {
      // Lecture publique
      const categories = await redis.get('data:categories') || [];
      const category = categories.find(c => c.id === parseInt(categoryId) || c.id === categoryId || String(c.id) === String(categoryId));

      if (!category) {
        res.status(404).json({ error: 'Catégorie non trouvée' });
        return;
      }

      res.status(200).json(category);
      return;
    }

    if (req.method === 'PUT') {
      // Mise à jour - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          res.status(401).json({ error: 'Token manquant' });
          return;
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        req.user = decoded;

        let body = '';
        await new Promise(resolve => {
          req.on('data', chunk => (body += chunk));
          req.on('end', resolve);
        });

        const updateData = JSON.parse(body || '{}');
        const categories = await redis.get('data:categories') || [];
        const categoryIndex = categories.findIndex(c => c.id === parseInt(categoryId) || c.id === categoryId || String(c.id) === String(categoryId));

        if (categoryIndex === -1) {
          res.status(404).json({ error: 'Catégorie non trouvée' });
          return;
        }

        // Mettre à jour la catégorie
        categories[categoryIndex] = {
          ...categories[categoryIndex],
          ...updateData,
          id: categories[categoryIndex].id, // Garder l'ID original
          updatedAt: new Date().toISOString(),
        };

        await redis.set('data:categories', categories);

        res.status(200).json({ success: true, category: categories[categoryIndex] });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur mise à jour catégorie:', error);
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    if (req.method === 'DELETE') {
      // Suppression - nécessite authentification
      try {
        const authHeader = req.headers.authorization;
        
        if (!authHeader || !authHeader.startsWith('Bearer ')) {
          res.status(401).json({ error: 'Token manquant' });
          return;
        }

        const token = authHeader.substring(7);
        const decoded = verifyToken(token);
        req.user = decoded;

        const categories = await redis.get('data:categories') || [];
        const categoryIndex = categories.findIndex(c => c.id === parseInt(categoryId) || c.id === categoryId || String(c.id) === String(categoryId));

        if (categoryIndex === -1) {
          res.status(404).json({ error: 'Catégorie non trouvée' });
          return;
        }

        categories.splice(categoryIndex, 1);
        await redis.set('data:categories', categories);

        res.status(200).json({ success: true });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur suppression catégorie:', error);
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur categories/[id]:', error);
    res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
