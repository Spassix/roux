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
 * GET /api/farms/[id] - Récupère une farm (public)
 * PUT /api/farms/[id] - Met à jour une farm (authentifié)
 * DELETE /api/farms/[id] - Supprime une farm (authentifié)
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
    const farmId = Array.isArray(id) ? id[0] : id;

    if (!farmId) {
      res.status(400).json({ error: 'ID farm requis' });
      return;
    }

    if (req.method === 'GET') {
      // Lecture publique
      const farms = await redis.get('data:farms') || [];
      const farm = farms.find(f => f.id === parseInt(farmId) || f.id === farmId || String(f.id) === String(farmId));

      if (!farm) {
        res.status(404).json({ error: 'Farm non trouvée' });
        return;
      }

      res.status(200).json(farm);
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
        const farms = await redis.get('data:farms') || [];
        const farmIndex = farms.findIndex(f => f.id === parseInt(farmId) || f.id === farmId || String(f.id) === String(farmId));

        if (farmIndex === -1) {
          res.status(404).json({ error: 'Farm non trouvée' });
          return;
        }

        // Mettre à jour la farm
        farms[farmIndex] = {
          ...farms[farmIndex],
          ...updateData,
          id: farms[farmIndex].id, // Garder l'ID original
          updatedAt: new Date().toISOString(),
        };

        await redis.set('data:farms', farms);

        res.status(200).json({ success: true, farm: farms[farmIndex] });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur mise à jour farm:', error);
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

        const farms = await redis.get('data:farms') || [];
        const farmIndex = farms.findIndex(f => f.id === parseInt(farmId) || f.id === farmId || String(f.id) === String(farmId));

        if (farmIndex === -1) {
          res.status(404).json({ error: 'Farm non trouvée' });
          return;
        }

        farms.splice(farmIndex, 1);
        await redis.set('data:farms', farms);

        res.status(200).json({ success: true });
      } catch (error) {
        if (error.message === 'Token expiré' || error.message === 'Token invalide') {
          res.status(401).json({ error: error.message || 'Non autorisé' });
          return;
        }
        console.error('Erreur suppression farm:', error);
        res.status(500).json({ error: 'Erreur serveur', details: error.message });
      }
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur farms/[id]:', error);
    res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
