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
 * GET /api/reviews/[id] - Récupère un avis (public)
 * PUT /api/reviews/[id] - Met à jour un avis (authentifié)
 * DELETE /api/reviews/[id] - Supprime un avis (authentifié)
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
    const reviewId = Array.isArray(id) ? id[0] : id;

    if (!reviewId) {
      res.status(400).json({ error: 'ID avis requis' });
      return;
    }

    if (req.method === 'GET') {
      // Lecture publique
      const reviews = await redis.get('data:reviews') || [];
      const review = reviews.find(r => r.id === parseInt(reviewId) || r.id === reviewId || String(r.id) === String(reviewId));

      if (!review) {
        res.status(404).json({ error: 'Avis non trouvé' });
        return;
      }

      res.status(200).json(review);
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
        const reviews = await redis.get('data:reviews') || [];
        const reviewIndex = reviews.findIndex(r => r.id === parseInt(reviewId) || r.id === reviewId || String(r.id) === String(reviewId));

        if (reviewIndex === -1) {
          res.status(404).json({ error: 'Avis non trouvé' });
          return;
        }

        // Mettre à jour l'avis
        reviews[reviewIndex] = {
          ...reviews[reviewIndex],
          ...updateData,
          id: reviews[reviewIndex].id, // Garder l'ID original
          updatedAt: new Date().toISOString(),
        };

        await redis.set('data:reviews', reviews);

        res.status(200).json({ success: true, review: reviews[reviewIndex] });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur mise à jour avis:', error);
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

        const reviews = await redis.get('data:reviews') || [];
        const reviewIndex = reviews.findIndex(r => r.id === parseInt(reviewId) || r.id === reviewId || String(r.id) === String(reviewId));

        if (reviewIndex === -1) {
          res.status(404).json({ error: 'Avis non trouvé' });
          return;
        }

        reviews.splice(reviewIndex, 1);
        await redis.set('data:reviews', reviews);

        res.status(200).json({ success: true });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur suppression avis:', error);
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur reviews/[id]:', error);
    res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
