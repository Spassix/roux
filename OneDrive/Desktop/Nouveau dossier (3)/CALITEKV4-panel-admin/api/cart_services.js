import { verifyToken } from './auth-utils-simple.js';
import { Redis } from '@upstash/redis';
import { logSecurityEvent, getClientIP } from '../security-utils.js';
import { verifyMobileTelegramAccess } from '../security/mobile-telegram-guard.js';
import { applySecureCORS, getCORSHeaders } from '../utils/cors-secure.js';

const redis = new Redis({
  url: process.env.UPSTASH_REDIS_REST_URL,
  token: process.env.UPSTASH_REDIS_REST_TOKEN,
});

/**
 * GET /api/cart_services - Récupère la configuration des services (public)
 * PUT /api/cart_services - Met à jour la configuration (authentifié)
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
    if (req.method === 'GET') {
      // Lecture publique
      const cartServices = await redis.get('data:cart_services') || { home: true, postal: true, meet: true };
      res.status(200).json(cartServices);
      return;
    }

    if (req.method === 'PUT') {
      // Mise à jour nécessite authentification
      const authHeader = req.headers.authorization;
      if (!authHeader || !authHeader.startsWith('Bearer ')) {
        res.status(401).json({ error: 'Token manquant' });
        return;
      }

      const token = authHeader.substring(7);
      try {
        const decoded = verifyToken(token);
        req.user = decoded;
      } catch (error) {
        res.status(401).json({ error: error.message || 'Non autorisé' });
        return;
      }

      let body = '';
      await new Promise(resolve => {
        req.on('data', chunk => (body += chunk));
        req.on('end', resolve);
      });

      const servicesData = JSON.parse(body || '{}');

      if (typeof servicesData !== 'object' || Array.isArray(servicesData)) {
        res.status(400).json({ error: 'Format invalide, objet attendu' });
        return;
      }

      await redis.set('data:cart_services', servicesData);

      res.status(200).json({ success: true });
      return;
    }

    res.status(405).json({ error: 'Méthode non supportée' });
  } catch (error) {
    console.error('Erreur cart_services:', error);
    res.status(500).json({ error: 'Erreur serveur', details: error.message });
  }
}

export const config = {
  api: {
    bodyParser: false,
    maxDuration: 60,
  },
};
