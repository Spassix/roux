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
 * GET /api/socials/[id] - Récupère un réseau social (public)
 * PUT /api/socials/[id] - Met à jour un réseau social (authentifié)
 * DELETE /api/socials/[id] - Supprime un réseau social (authentifié)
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
    const socialId = Array.isArray(id) ? id[0] : id;

    if (!socialId) {
      res.status(400).json({ error: 'ID réseau social requis' });
      return;
    }

    if (req.method === 'GET') {
      // Lecture publique
      const socials = await redis.get('data:socials') || [];
      const social = socials.find(s => s.id === parseInt(socialId) || s.id === socialId || String(s.id) === String(socialId));

      if (!social) {
        res.status(404).json({ error: 'Réseau social non trouvé' });
        return;
      }

      res.status(200).json(social);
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
        const socials = await redis.get('data:socials') || [];
        const socialIndex = socials.findIndex(s => s.id === parseInt(socialId) || s.id === socialId || String(s.id) === String(socialId));

        if (socialIndex === -1) {
          res.status(404).json({ error: 'Réseau social non trouvé' });
          return;
        }

        // Mettre à jour le réseau social
        socials[socialIndex] = {
          ...socials[socialIndex],
          ...updateData,
          id: socials[socialIndex].id, // Garder l'ID original
          updatedAt: new Date().toISOString(),
        };

        await redis.set('data:socials', socials);

        res.status(200).json({ success: true, social: socials[socialIndex] });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur mise à jour réseau social:', error);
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

        const socials = await redis.get('data:socials') || [];
        const socialIndex = socials.findIndex(s => s.id === parseInt(socialId) || s.id === socialId || String(s.id) === String(socialId));

        if (socialIndex === -1) {
          res.status(404).json({ error: 'Réseau social non trouvé' });
          return;
        }

        socials.splice(socialIndex, 1);
        await redis.set('data:socials', socials);

        res.status(200).json({ success: true });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur suppression réseau social:', error);
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur socials/[id]:', error);
    res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
